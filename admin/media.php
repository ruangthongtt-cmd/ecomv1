<?php
$pageTitle = 'Media Library';
require_once __DIR__ . '/includes/header.php';
?>

<main class="p-4 lg:p-6 bg-gray-50">
    <div class="mb-4 flex items-center justify-between">
        <div>
            <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-photo-film text-brand-600"></i> Media Library
            </h2>
            <p class="text-xs text-gray-500 mt-1">Browse and manage every file under <code class="bg-gray-100 px-1 rounded">assets/uploads/</code>. Use this page to re-use existing images across Banners, Posts, Products, Locations and Settings without re-uploading.</p>
        </div>
        <button type="button" id="media-open" class="bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold px-4 py-2 rounded-lg">
            <i class="fas fa-folder-open mr-1"></i> Open library
        </button>
    </div>

    <div class="bg-white border border-gray-200 rounded-xl p-5 text-sm text-gray-600 space-y-3">
        <p><strong class="text-gray-800">How it works</strong></p>
        <ul class="list-disc pl-5 space-y-1">
            <li>Click <em>Open library</em> (or the <em>Browse library</em> button on any form) to search / upload / pick files.</li>
            <li>Files uploaded here are placed in the folder you select (Products, Banners, Posts, etc.).</li>
            <li>Deleting a file only removes it from disk &mdash; any products/posts already using the path will show a broken image, so double-check usage before deleting.</li>
            <li>Paths returned from the picker are relative like <code class="bg-gray-100 px-1 rounded">assets/uploads/products/xyz.jpg</code> &mdash; the storefront resolves those automatically.</li>
        </ul>
    </div>
</main>

<script>
document.getElementById('media-open').addEventListener('click', function () {
    AdminMediaPicker.open({
        folder: 'products',
        onSelect: function (item) {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(item.web).then(function () {
                    showToast('Copied: ' + item.web, 'success');
                }, function () {
                    showToast(item.web, 'info');
                });
            } else {
                showToast(item.web, 'info');
            }
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
