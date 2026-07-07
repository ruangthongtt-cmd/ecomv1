/**
 * Admin Media Picker
 * Reusable modal that lets admins browse / search / upload / pick files from
 * assets/uploads/** via admin/media_api.php.
 *
 * Usage:
 *   AdminMediaPicker.open({
 *     folder: 'products',        // default folder key (optional)
 *     accept: 'image/*',         // upload accept filter (optional)
 *     onSelect: (item) => { ... } // item: { name, web, url, ... }
 *   });
 *
 * Requires a global CSRF token in `window.__CSRF` or a hidden input[name=csrf_token].
 */
(function () {
    const API = (window.__ADMIN_BASE || '') + '/media_api.php';

    const DEFAULT_FOLDER = 'site';

    function getCsrf() {
        if (window.__CSRF) return window.__CSRF;
        const el = document.querySelector('input[name="csrf_token"]');
        return el ? el.value : '';
    }

    function bytesToLabel(n) {
        if (!n || n < 1024) return (n || 0) + ' B';
        if (n < 1024 * 1024) return (n / 1024).toFixed(1) + ' KB';
        return (n / 1024 / 1024).toFixed(1) + ' MB';
    }

    function h(tag, attrs, children) {
        const el = document.createElement(tag);
        if (attrs) {
            for (const k in attrs) {
                if (k === 'class') el.className = attrs[k];
                else if (k === 'style') el.style.cssText = attrs[k];
                else if (k.startsWith('on') && typeof attrs[k] === 'function') el.addEventListener(k.slice(2), attrs[k]);
                else if (attrs[k] !== false && attrs[k] !== null && attrs[k] !== undefined) el.setAttribute(k, attrs[k]);
            }
        }
        if (children) {
            (Array.isArray(children) ? children : [children]).forEach((c) => {
                if (c == null) return;
                el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
            });
        }
        return el;
    }

    let state = {
        folder: DEFAULT_FOLDER,
        q: '',
        items: [],
        loading: false,
        onSelect: null,
        modal: null,
        grid: null,
        countEl: null,
        folders: [],
    };

    async function apiFolders() {
        const res = await fetch(API + '?action=folders', { credentials: 'same-origin' });
        return res.json();
    }

    async function apiList(folder, q) {
        const url = API + '?action=list&folder=' + encodeURIComponent(folder) + '&q=' + encodeURIComponent(q || '');
        const res = await fetch(url, { credentials: 'same-origin' });
        return res.json();
    }

    async function apiUpload(folder, file) {
        const fd = new FormData();
        fd.append('action', 'upload');
        fd.append('folder', folder);
        fd.append('csrf_token', getCsrf());
        fd.append('file', file);
        const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        return res.json();
    }

    async function apiDelete(folder, name) {
        const fd = new FormData();
        fd.append('action', 'delete');
        fd.append('folder', folder);
        fd.append('name', name);
        fd.append('csrf_token', getCsrf());
        const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        return res.json();
    }

    function renderGrid() {
        state.grid.innerHTML = '';
        if (state.loading) {
            state.grid.appendChild(h('div', { class: 'col-span-full text-center text-gray-400 text-sm py-10' }, 'Loading…'));
            return;
        }
        if (!state.items.length) {
            state.grid.appendChild(h('div', { class: 'col-span-full text-center text-gray-400 text-sm py-10' }, 'No files in this folder.'));
            return;
        }

        state.items.forEach((item) => {
            const thumb = item.is_image
                ? h('img', { src: item.url, loading: 'lazy', class: 'w-full h-28 object-cover bg-gray-100' })
                : h('div', { class: 'w-full h-28 flex items-center justify-center bg-gray-100 text-gray-400 text-xs uppercase font-bold' }, item.ext || 'file');

            const card = h('div', { class: 'group relative border border-gray-200 rounded-lg overflow-hidden bg-white hover:shadow-md transition cursor-pointer' }, [
                thumb,
                h('div', { class: 'p-2' }, [
                    h('div', { class: 'text-[11px] text-gray-700 truncate font-medium', title: item.name }, item.name),
                    h('div', { class: 'text-[10px] text-gray-400 mt-0.5' }, bytesToLabel(item.size)),
                ]),
                h('button', {
                    type: 'button',
                    class: 'absolute top-1 right-1 bg-red-600/90 text-white text-[10px] px-1.5 py-0.5 rounded opacity-0 group-hover:opacity-100 transition',
                    title: 'Delete',
                    onclick: async (ev) => {
                        ev.stopPropagation();
                        if (!confirm('Delete ' + item.name + '? This cannot be undone.')) return;
                        const r = await apiDelete(state.folder, item.name);
                        if (r && r.ok) {
                            state.items = state.items.filter((x) => x.name !== item.name);
                            renderGrid();
                            updateCount();
                        } else {
                            alert((r && r.error) || 'Failed to delete.');
                        }
                    },
                }, '\u2715'),
            ]);

            card.addEventListener('click', () => {
                if (typeof state.onSelect === 'function') {
                    state.onSelect(item);
                }
                close();
            });
            state.grid.appendChild(card);
        });
    }

    function updateCount() {
        if (state.countEl) state.countEl.textContent = state.items.length + ' file(s)';
    }

    async function refresh() {
        state.loading = true;
        renderGrid();
        try {
            const r = await apiList(state.folder, state.q);
            state.items = (r && r.items) || [];
        } catch (e) {
            state.items = [];
        } finally {
            state.loading = false;
            renderGrid();
            updateCount();
        }
    }

    function close() {
        if (state.modal) {
            state.modal.remove();
            state.modal = null;
        }
        document.body.style.overflow = '';
    }

    async function open(opts) {
        opts = opts || {};
        state.folder = opts.folder || DEFAULT_FOLDER;
        state.q = '';
        state.onSelect = opts.onSelect || null;
        state.items = [];

        if (!state.folders.length) {
            try {
                const r = await apiFolders();
                state.folders = (r && r.folders) || [];
            } catch (_) {}
        }

        const folderSelect = h('select', {
            class: 'border border-gray-200 rounded-lg px-3 py-2 text-sm bg-white focus:border-brand-600 focus:ring-1 focus:ring-brand-600',
            onchange: (e) => { state.folder = e.target.value; refresh(); },
        });
        state.folders.forEach((f) => {
            const o = h('option', { value: f.key }, f.label);
            if (f.key === state.folder) o.selected = true;
            folderSelect.appendChild(o);
        });

        const searchInput = h('input', {
            type: 'search',
            placeholder: 'Search filename…',
            class: 'border border-gray-200 rounded-lg px-3 py-2 text-sm w-full sm:w-64 focus:border-brand-600 focus:ring-1 focus:ring-brand-600',
        });
        let searchTimer = null;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => { state.q = e.target.value; refresh(); }, 200);
        });

        const uploadInput = h('input', {
            type: 'file',
            accept: opts.accept || 'image/*',
            multiple: true,
            style: 'display:none',
            onchange: async (e) => {
                const files = Array.from(e.target.files || []);
                if (!files.length) return;
                uploadBtn.disabled = true;
                uploadBtn.textContent = 'Uploading…';
                for (const f of files) {
                    const r = await apiUpload(state.folder, f);
                    if (r && r.item) {
                        state.items.unshift(r.item);
                    } else if (r && r.error) {
                        alert(r.error + ' (' + f.name + ')');
                    }
                }
                uploadBtn.disabled = false;
                uploadBtn.textContent = 'Upload';
                uploadInput.value = '';
                renderGrid();
                updateCount();
            },
        });
        const uploadBtn = h('button', {
            type: 'button',
            class: 'bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold px-4 py-2 rounded-lg',
            onclick: () => uploadInput.click(),
        }, 'Upload');

        state.countEl = h('span', { class: 'text-xs text-gray-400' }, '');

        state.grid = h('div', { class: 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3 p-4 overflow-y-auto flex-1' });

        const panel = h('div', { class: 'bg-white w-full max-w-5xl max-h-[90vh] rounded-xl shadow-xl flex flex-col' }, [
            h('div', { class: 'flex items-center justify-between border-b border-gray-200 px-4 py-3' }, [
                h('div', { class: 'flex items-center gap-2' }, [
                    h('i', { class: 'fas fa-photo-film text-brand-600' }),
                    h('h3', { class: 'font-semibold text-gray-800' }, 'Media library'),
                ]),
                h('button', {
                    type: 'button',
                    class: 'text-gray-400 hover:text-gray-700 p-1',
                    onclick: close,
                }, [h('i', { class: 'fas fa-times text-lg' })]),
            ]),
            h('div', { class: 'flex flex-col sm:flex-row sm:items-center gap-2 px-4 py-3 border-b border-gray-100 bg-gray-50' }, [
                folderSelect,
                searchInput,
                h('div', { class: 'flex-1' }),
                state.countEl,
                uploadBtn,
                uploadInput,
            ]),
            state.grid,
            h('div', { class: 'border-t border-gray-100 px-4 py-2 text-[11px] text-gray-400' },
                'Click an item to select it. Files are stored under assets/uploads/.'),
        ]);

        const modal = h('div', {
            class: 'fixed inset-0 z-[2000] bg-black/60 flex items-center justify-center p-4',
            onclick: (e) => { if (e.target === modal) close(); },
        }, [panel]);

        document.body.appendChild(modal);
        document.body.style.overflow = 'hidden';
        state.modal = modal;

        refresh();
    }

    window.AdminMediaPicker = { open, close };
})();
