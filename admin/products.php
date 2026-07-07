<?php
$pageTitle = 'Products';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/includes/erp_price_markup.php';
products_ensure_markup_columns();

$action = $_GET['action'] ?? 'list';
$editId = intval($_GET['id'] ?? 0);
$message = '';
$saveUploadFailed = false;
$messageIsError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
        $postAction = $_POST['form_action'] ?? '';

        if ($postAction === 'save') {
            $mainUpload = admin_products_process_image_upload($_FILES['image_file'] ?? []);
            $galleryUploadPaths = [];
            $galleryUploadError = '';

            if ($mainUpload['ok']) {
                $gal = $_FILES['gallery_upload'] ?? [];
                if (!empty($gal['name']) && is_array($gal['name'])) {
                    $n = count($gal['name']);
                    for ($i = 0; $i < $n; $i++) {
                        if (($gal['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                            continue;
                        }
                        $chunk = [
                            'name'     => $gal['name'][$i],
                            'type'     => $gal['type'][$i] ?? '',
                            'tmp_name' => $gal['tmp_name'][$i] ?? '',
                            'error'    => $gal['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                            'size'     => $gal['size'][$i] ?? 0,
                        ];
                        $gr = admin_products_process_image_upload($chunk);
                        if (!$gr['ok']) {
                            $galleryUploadError = $gr['error'] ?? 'Gallery upload failed';
                            break;
                        }
                        if (!empty($gr['path'])) {
                            $galleryUploadPaths[] = $gr['path'];
                        }
                    }
                }
            }

            if (!$mainUpload['ok']) {
                $message = $mainUpload['error'] ?? 'Main image upload failed';
                $saveUploadFailed = true;
            } elseif ($galleryUploadError !== '') {
                foreach ($galleryUploadPaths as $gp) {
                    admin_products_unlink_if_uploaded($gp);
                }
                $message = 'แกลเลอรี: ' . $galleryUploadError;
                $saveUploadFailed = true;
            } else {
                $oldMain = trim((string) ($_POST['image_existing'] ?? ''));
                $textMain = trim((string) ($_POST['image'] ?? ''));
                $finalMain = $textMain;
                if (!empty($mainUpload['path'])) {
                    $finalMain = $mainUpload['path'];
                    if ($oldMain !== '' && $oldMain !== $finalMain) {
                        admin_products_unlink_if_uploaded($oldMain);
                    }
                } elseif ($textMain === '' && $oldMain !== '') {
                    $finalMain = $oldMain;
                }

                $data = [
                    'name' => trim($_POST['name']),
                    'name_en' => trim((string) ($_POST['name_en'] ?? '')),
                    'name_th' => trim((string) ($_POST['name_th'] ?? '')),
                    'name_cn' => trim((string) ($_POST['name_cn'] ?? '')),
                    'slug' => trim($_POST['slug']) ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', trim($_POST['name']))),
                    'category_id' => intval($_POST['category_id']),
                    'deal_group_id' => intval($_POST['deal_group_id']) ?: null,
                    'description' => trim($_POST['description']),
                    'description_en' => trim((string) ($_POST['description_en'] ?? '')),
                    'description_th' => trim((string) ($_POST['description_th'] ?? '')),
                    'description_cn' => trim((string) ($_POST['description_cn'] ?? '')),
                    'price' => floatval($_POST['price']),
                    'wholesale_price' => floatval($_POST['wholesale_price']) ?: null,
                    'wholesale_min_qty' => intval($_POST['wholesale_min_qty']) ?: 50,
                    'stock' => intval($_POST['stock']),
                    'image' => $finalMain,
                    'weight_grams' => intval($_POST['weight_grams']) ?: 100,
                    'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
                    'is_new' => isset($_POST['is_new']) ? 1 : 0,
                    'is_active' => isset($_POST['is_active']) ? 1 : 0,
                ];
                foreach (['name_en', 'name_th', 'name_cn', 'description_en', 'description_th', 'description_cn'] as $mlCol) {
                    if ($data[$mlCol] === '') {
                        $data[$mlCol] = null;
                    }
                }

                $id = intval($_POST['product_id'] ?? 0);
                $savedId = 0;
                if ($id > 0) {
                    // Detect ERP-synced edits → flip override flags so the next
                    // ERP sync respects the admin's manual edit (Phase 1 rule).
                    $erpRow = null;
                    try {
                        $erpStmt = $pdo->prepare('SELECT name, image, price, erp_price, erp_sku, is_synced_from_erp, name_override, image_override, price_override FROM products WHERE id = ?');
                        $erpStmt->execute([$id]);
                        $erpRow = $erpStmt->fetch();
                    } catch (Throwable $e) {
                        $erpRow = null;
                    }

                    $stmt = $pdo->prepare("UPDATE products SET name=?, name_en=?, name_th=?, name_cn=?, slug=?, category_id=?, deal_group_id=?, description=?, description_en=?, description_th=?, description_cn=?, price=?, wholesale_price=?, wholesale_min_qty=?, stock=?, image=?, weight_grams=?, is_featured=?, is_new=?, is_active=? WHERE id=?");
                    $stmt->execute([...array_values($data), $id]);
                    $savedId = $id;
                    $message = 'Product updated successfully!';

                    $isErpLinked = $erpRow && (
                        (int) ($erpRow['is_synced_from_erp'] ?? 0) === 1
                        || trim((string) ($erpRow['erp_sku'] ?? '')) !== ''
                    );
                    if ($isErpLinked) {
                        $nameChanged = trim((string) ($erpRow['name'] ?? '')) !== trim((string) $data['name']);
                        $imageChanged = trim((string) ($erpRow['image'] ?? '')) !== trim((string) $data['image']);
                        $priceChanged = abs((float) ($erpRow['price'] ?? 0) - (float) $data['price']) > 0.009;
                        if ($nameChanged || $imageChanged || $priceChanged) {
                            try {
                                $pdo->prepare('UPDATE products SET name_override = ?, image_override = ?, price_override = ? WHERE id = ?')
                                    ->execute([
                                        $nameChanged ? 1 : (int) ($erpRow['name_override'] ?? 0),
                                        $imageChanged ? 1 : (int) ($erpRow['image_override'] ?? 0),
                                        $priceChanged ? 1 : (int) ($erpRow['price_override'] ?? 0),
                                        $id,
                                    ]);
                                if ($imageChanged && !$priceChanged) {
                                    $erpBase = isset($erpRow['erp_price']) && $erpRow['erp_price'] !== null && $erpRow['erp_price'] !== ''
                                        ? (float) $erpRow['erp_price'] : 0.0;
                                    if ($erpBase > 0) {
                                        $pdo->prepare('UPDATE products SET price = ?, price_override = 0 WHERE id = ?')
                                            ->execute([$erpBase, $id]);
                                    }
                                }
                            } catch (Throwable $e) { /* override columns may not exist on legacy DB */ }
                        }
                    }
                } else {
                    $stmt = $pdo->prepare("INSERT INTO products (name, name_en, name_th, name_cn, slug, category_id, deal_group_id, description, description_en, description_th, description_cn, price, wholesale_price, wholesale_min_qty, stock, image, weight_grams, is_featured, is_new, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                    $stmt->execute(array_values($data));
                    $savedId = (int) $pdo->lastInsertId();
                    $message = 'Product created successfully!';
                }

                if ($savedId > 0) {
                try {
                    $pdo->prepare('DELETE FROM product_images WHERE product_id = ?')->execute([$savedId]);
                    $sort = 0;
                    foreach (preg_split('/\r\n|\r|\n/', (string) ($_POST['gallery_extra'] ?? '')) as $line) {
                        $line = trim($line);
                        if ($line === '') {
                            continue;
                        }
                        $pdo->prepare('INSERT INTO product_images (product_id, image, sort_order) VALUES (?,?,?)')->execute([$savedId, $line, $sort++]);
                    }
                    foreach ($galleryUploadPaths as $gp) {
                        $pdo->prepare('INSERT INTO product_images (product_id, image, sort_order) VALUES (?,?,?)')->execute([$savedId, $gp, $sort++]);
                    }

                    $pdo->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$savedId]);
                    $pvSort = 0;
                    foreach ($_POST['pv_row'] ?? [] as $row) {
                        if (!is_array($row)) {
                            continue;
                        }
                        $label = trim((string) ($row['label'] ?? ''));
                        if ($label === '') {
                            continue;
                        }
                        $labelEn = trim((string) ($row['label_en'] ?? ''));
                        $labelTh = trim((string) ($row['label_th'] ?? ''));
                        $labelCn = trim((string) ($row['label_cn'] ?? ''));
                        $sku = trim((string) ($row['sku'] ?? ''));
                        $adj = (float) ($row['price_adj'] ?? 0);
                        $stk = (int) ($row['stock'] ?? 0);
                        $sord = (int) ($row['sort'] ?? $pvSort);
                        $active = !empty($row['active']) ? 1 : 0;
                        $pdo->prepare('INSERT INTO product_variants (product_id, sku, label, label_en, label_th, label_cn, price_adjust, stock, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)')
                            ->execute([
                                $savedId,
                                $sku !== '' ? $sku : null,
                                $label,
                                $labelEn !== '' ? $labelEn : null,
                                $labelTh !== '' ? $labelTh : null,
                                $labelCn !== '' ? $labelCn : null,
                                $adj,
                                $stk,
                                $sord,
                                $active,
                            ]);
                        $pvSort++;
                    }

                    $stc = $pdo->prepare('SELECT COUNT(*) FROM product_variants WHERE product_id = ?');
                    $stc->execute([$savedId]);
                    $vc = (int) $stc->fetchColumn();
                    if ($vc > 0) {
                        $sumSt = $pdo->prepare('SELECT COALESCE(SUM(stock),0) FROM product_variants WHERE product_id = ? AND is_active = 1');
                        $sumSt->execute([$savedId]);
                        $sum = (int) $sumSt->fetchColumn();
                        $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?')->execute([$sum, $savedId]);
                    }

                    if (product_packs_table_exists()) {
                        $pdo->prepare('DELETE FROM product_packs WHERE product_id = ?')->execute([$savedId]);
                        $ppSort = 0;
                        $packRows = (array) ($_POST['pp_row'] ?? []);
                        $packDefault = (string) ($_POST['pp_default'] ?? '');
                        foreach ($packRows as $rowKey => $row) {
                            if (!is_array($row)) {
                                continue;
                            }
                            $label = trim((string) ($row['label'] ?? ''));
                            $labelEn = trim((string) ($row['label_en'] ?? ''));
                            $labelTh = trim((string) ($row['label_th'] ?? ''));
                            $labelCn = trim((string) ($row['label_cn'] ?? ''));
                            $size = max(1, (int) ($row['pack_size'] ?? 1));
                            $unit = trim((string) ($row['pack_unit'] ?? ''));
                            $unitEn = trim((string) ($row['pack_unit_en'] ?? ''));
                            $unitTh = trim((string) ($row['pack_unit_th'] ?? ''));
                            $unitCn = trim((string) ($row['pack_unit_cn'] ?? ''));
                            $price = (float) ($row['price'] ?? 0);
                            if ($label === '' || $price <= 0) {
                                continue;
                            }
                            $ws = trim((string) ($row['wholesale_price'] ?? ''));
                            $wsPrice = $ws === '' ? null : (float) $ws;
                            $wsMin = trim((string) ($row['wholesale_min_qty'] ?? ''));
                            $wsMinQty = $wsMin === '' ? null : max(1, (int) $wsMin);
                            $sord = (int) ($row['sort'] ?? $ppSort);
                            $active = !empty($row['active']) ? 1 : 0;
                            $isDefault = ((string) $rowKey === $packDefault) ? 1 : 0;
                            $pdo->prepare('INSERT INTO product_packs (product_id, label, label_en, label_th, label_cn, pack_size, pack_unit, pack_unit_en, pack_unit_th, pack_unit_cn, price, wholesale_price, wholesale_min_qty, is_default, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                                ->execute([
                                    $savedId,
                                    $label,
                                    $labelEn !== '' ? $labelEn : null,
                                    $labelTh !== '' ? $labelTh : null,
                                    $labelCn !== '' ? $labelCn : null,
                                    $size,
                                    $unit,
                                    $unitEn !== '' ? $unitEn : null,
                                    $unitTh !== '' ? $unitTh : null,
                                    $unitCn !== '' ? $unitCn : null,
                                    $price,
                                    $wsPrice,
                                    $wsMinQty,
                                    $isDefault,
                                    $active,
                                    $sord,
                                ]);
                            $ppSort++;
                        }
                        // Guarantee at most one default; if no default, make first active pack default.
                        try {
                            $chk = $pdo->prepare('SELECT COUNT(*) FROM product_packs WHERE product_id = ? AND is_default = 1 AND is_active = 1');
                            $chk->execute([$savedId]);
                            if ((int) $chk->fetchColumn() === 0) {
                                $pdo->prepare('UPDATE product_packs SET is_default = 1 WHERE product_id = ? AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 1')
                                    ->execute([$savedId]);
                            }
                        } catch (Throwable $e) {
                        }
                    }
                } catch (Throwable $e) {
                }
                }
                $action = 'list';
            }
        }

        if ($postAction === 'delete') {
            $id = intval($_POST['product_id']);
            $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?")->execute([$id]);
            $message = 'Product deactivated.';
        }

        $bulkActions = [
            'bulk_deactivate'    => ['col' => 'is_active',   'val' => 0,    'label' => 'Deactivated'],
            'bulk_restore'       => ['col' => 'is_active',   'val' => 1,    'label' => 'Restored'],
            'bulk_featured_on'   => ['col' => 'is_featured', 'val' => 1,    'label' => 'Marked as Featured'],
            'bulk_featured_off'  => ['col' => 'is_featured', 'val' => 0,    'label' => 'Removed Featured from'],
            'bulk_new_on'        => ['col' => 'is_new',      'val' => 1,    'label' => 'Marked as New Arrival'],
            'bulk_new_off'       => ['col' => 'is_new',      'val' => 0,    'label' => 'Removed New Arrival from'],
        ];

        if (isset($bulkActions[$postAction])) {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['product_ids'] ?? [])))));
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                $def = $bulkActions[$postAction];
                try {
                    $stmt = $pdo->prepare("UPDATE products SET `{$def['col']}` = ? WHERE id IN ($in)");
                    $stmt->execute(array_merge([$def['val']], $ids));
                    $message = $def['label'] . ' ' . count($ids) . ' product(s).';
                } catch (\Throwable $e) {
                    $message = 'Bulk error: ' . $e->getMessage();
                }
            } else {
                $message = 'No products selected.';
            }
        }

        if ($postAction === 'bulk_set_deal_group') {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['product_ids'] ?? [])))));
            $rawDg = $_POST['bulk_deal_group_id'] ?? '';
            if ($ids) {
                if ($rawDg === '' || $rawDg === 'none') {
                    $stmt = $pdo->prepare('UPDATE products SET deal_group_id = NULL WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
                    $stmt->execute($ids);
                    $message = 'Cleared deal group from ' . count($ids) . ' product(s).';
                } else {
                    $dgId = (int) $rawDg;
                    $chk = $pdo->prepare('SELECT id FROM deal_groups WHERE id = ?');
                    $chk->execute([$dgId]);
                    if ($chk->fetchColumn()) {
                        $stmt = $pdo->prepare('UPDATE products SET deal_group_id = ? WHERE id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')');
                        $stmt->execute(array_merge([$dgId], $ids));
                        $message = 'Assigned deal group to ' . count($ids) . ' product(s).';
                    } else {
                        $message = 'Invalid deal group selected.';
                    }
                }
            } else {
                $message = 'No products selected.';
            }
        }

        if ($postAction === 'toggle_featured') {
            $id = intval($_POST['product_id']);
            $pdo->prepare("UPDATE products SET is_featured = NOT is_featured WHERE id = ?")->execute([$id]);
        }

        if ($postAction === 'restore') {
            $id = intval($_POST['product_id']);
            $pdo->prepare("UPDATE products SET is_active = 1 WHERE id = ?")->execute([$id]);
            $message = 'Product restored.';
        }

        if ($postAction === 'permanent_delete') {
            $id = (int) ($_POST['product_id'] ?? 0);
            if ($id > 0) {
                $res = admin_product_perform_permanent_delete($pdo, $id);
                if ($res['ok']) {
                    $message = 'Product deleted permanently.';
                } else {
                    $message = $res['error'] ?? 'Could not delete.';
                    $messageIsError = true;
                }
            }
        }

        if ($postAction === 'reset_to_erp') {
            $id = (int) ($_POST['product_id'] ?? 0);
            if ($id > 0) {
                try {
                    $pdo->prepare('UPDATE products SET name_override = 0, price_override = 0 WHERE id = ?')
                        ->execute([$id]);
                    $recalc = erp_recalculate_product_prices(null, $id, true);
                    $message = 'Web overrides cleared. Price recalculated from ERP + markup'
                        . ($recalc['updated'] > 0 ? ' (฿ updated).' : '.');
                } catch (Throwable $e) {
                    $message = 'Could not reset: ' . $e->getMessage();
                    $messageIsError = true;
                }
            }
        }

        if ($postAction === 'bulk_permanent_delete') {
            $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['product_ids'] ?? [])))));
            if ($ids) {
                $deleted = 0;
                $skipped = [];
                foreach ($ids as $pid) {
                    if ($pid <= 0) {
                        continue;
                    }
                    $res = admin_product_perform_permanent_delete($pdo, $pid);
                    if ($res['ok']) {
                        $deleted++;
                    } else {
                        $skipped[] = '#' . $pid . ': ' . ($res['error'] ?? '?');
                    }
                }
                if ($deleted === 0) {
                    $message = 'No product could be removed. ' . (count($skipped) ? 'Example: ' . $skipped[0] : 'All selected are active, on an order, or not found.');
                    $messageIsError = true;
                } else {
                    $message = 'Permanently deleted ' . $deleted . ' product(s).';
                    if ($skipped !== []) {
                        $message .= ' Skipped ' . count($skipped) . ' — e.g. ' . implode(' ', array_slice($skipped, 0, 2));
                    }
                }
            } else {
                $message = 'No products selected.';
            }
        }
    }
}

if ($saveUploadFailed) {
    if (intval($_POST['product_id'] ?? 0) > 0) {
        $action = 'edit';
        $editId = intval($_POST['product_id']);
    } else {
        $action = 'add';
        $editId = 0;
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY sort_order")->fetchAll();
$dealGroups = $pdo->query("SELECT * FROM deal_groups ORDER BY quantity")->fetchAll();

$galleryExtraText = '';
$variantFormRows = [];
$packFormRows = [];
$packDefaultIdx = null;
if ($saveUploadFailed) {
    $galleryExtraText = (string) ($_POST['gallery_extra'] ?? '');
    $variantFormRows = [];
    foreach ($_POST['pv_row'] ?? [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $variantFormRows[] = [
            'label'         => trim((string) ($row['label'] ?? '')),
            'label_en'      => trim((string) ($row['label_en'] ?? '')),
            'label_th'      => trim((string) ($row['label_th'] ?? '')),
            'label_cn'      => trim((string) ($row['label_cn'] ?? '')),
            'sku'           => trim((string) ($row['sku'] ?? '')),
            'price_adjust'  => (float) ($row['price_adj'] ?? 0),
            'stock'         => (int) ($row['stock'] ?? 0),
            'sort_order'    => (int) ($row['sort'] ?? 0),
            'is_active'     => !empty($row['active']) ? 1 : 0,
        ];
    }
    while (count($variantFormRows) < 5) {
        $variantFormRows[] = ['label' => '', 'label_en' => '', 'label_th' => '', 'label_cn' => '', 'sku' => '', 'price_adjust' => 0, 'stock' => 0, 'sort_order' => count($variantFormRows), 'is_active' => 1];
    }
    $postedDefault = (string) ($_POST['pp_default'] ?? '');
    foreach ((array) ($_POST['pp_row'] ?? []) as $rk => $row) {
        if (!is_array($row)) {
            continue;
        }
        $packFormRows[] = [
            'label'             => trim((string) ($row['label'] ?? '')),
            'label_en'          => trim((string) ($row['label_en'] ?? '')),
            'label_th'          => trim((string) ($row['label_th'] ?? '')),
            'label_cn'          => trim((string) ($row['label_cn'] ?? '')),
            'pack_size'         => max(1, (int) ($row['pack_size'] ?? 1)),
            'pack_unit'         => trim((string) ($row['pack_unit'] ?? '')),
            'pack_unit_en'      => trim((string) ($row['pack_unit_en'] ?? '')),
            'pack_unit_th'      => trim((string) ($row['pack_unit_th'] ?? '')),
            'pack_unit_cn'      => trim((string) ($row['pack_unit_cn'] ?? '')),
            'price'             => (float) ($row['price'] ?? 0),
            'wholesale_price'   => trim((string) ($row['wholesale_price'] ?? '')) === '' ? null : (float) $row['wholesale_price'],
            'wholesale_min_qty' => trim((string) ($row['wholesale_min_qty'] ?? '')) === '' ? null : (int) $row['wholesale_min_qty'],
            'sort_order'        => (int) ($row['sort'] ?? 0),
            'is_active'         => !empty($row['active']) ? 1 : 0,
            'is_default'        => ((string) $rk === $postedDefault) ? 1 : 0,
        ];
        if (((string) $rk === $postedDefault)) {
            $packDefaultIdx = count($packFormRows) - 1;
        }
    }
    if ($action === 'edit' && $editId) {
        $editProduct = $pdo->prepare('SELECT * FROM products WHERE id = ?');
        $editProduct->execute([$editId]);
        $editProduct = $editProduct->fetch();
        if (!$editProduct) {
            $action = 'list';
        } else {
            $editProduct['name'] = trim((string) ($_POST['name'] ?? $editProduct['name']));
            $editProduct['name_en'] = trim((string) ($_POST['name_en'] ?? ($editProduct['name_en'] ?? '')));
            $editProduct['name_th'] = trim((string) ($_POST['name_th'] ?? ($editProduct['name_th'] ?? '')));
            $editProduct['name_cn'] = trim((string) ($_POST['name_cn'] ?? ($editProduct['name_cn'] ?? '')));
            $editProduct['slug'] = trim((string) ($_POST['slug'] ?? $editProduct['slug']));
            $editProduct['category_id'] = (int) ($_POST['category_id'] ?? $editProduct['category_id']);
            $editProduct['deal_group_id'] = (int) ($_POST['deal_group_id'] ?? 0) ?: null;
            $editProduct['description'] = trim((string) ($_POST['description'] ?? $editProduct['description']));
            $editProduct['description_en'] = trim((string) ($_POST['description_en'] ?? ($editProduct['description_en'] ?? '')));
            $editProduct['description_th'] = trim((string) ($_POST['description_th'] ?? ($editProduct['description_th'] ?? '')));
            $editProduct['description_cn'] = trim((string) ($_POST['description_cn'] ?? ($editProduct['description_cn'] ?? '')));
            $editProduct['price'] = $_POST['price'] ?? $editProduct['price'];
            $editProduct['wholesale_price'] = $_POST['wholesale_price'] ?? $editProduct['wholesale_price'];
            $editProduct['wholesale_min_qty'] = (int) ($_POST['wholesale_min_qty'] ?? $editProduct['wholesale_min_qty']);
            $editProduct['stock'] = (int) ($_POST['stock'] ?? $editProduct['stock']);
            $editProduct['weight_grams'] = (int) ($_POST['weight_grams'] ?? $editProduct['weight_grams']);
            $editProduct['is_featured'] = isset($_POST['is_featured']) ? 1 : 0;
            $editProduct['is_new'] = isset($_POST['is_new']) ? 1 : 0;
            $editProduct['is_active'] = isset($_POST['is_active']) ? 1 : 0;
        }
    } elseif ($action === 'add') {
        $editProduct = [
            'name'              => trim((string) ($_POST['name'] ?? '')),
            'name_en'           => trim((string) ($_POST['name_en'] ?? '')),
            'name_th'           => trim((string) ($_POST['name_th'] ?? '')),
            'name_cn'           => trim((string) ($_POST['name_cn'] ?? '')),
            'slug'              => trim((string) ($_POST['slug'] ?? '')),
            'category_id'       => (int) ($_POST['category_id'] ?? 0),
            'deal_group_id'     => (int) ($_POST['deal_group_id'] ?? 0) ?: null,
            'description'       => trim((string) ($_POST['description'] ?? '')),
            'description_en'    => trim((string) ($_POST['description_en'] ?? '')),
            'description_th'    => trim((string) ($_POST['description_th'] ?? '')),
            'description_cn'    => trim((string) ($_POST['description_cn'] ?? '')),
            'price'             => $_POST['price'] ?? '',
            'wholesale_price'   => $_POST['wholesale_price'] ?? '',
            'wholesale_min_qty' => (int) ($_POST['wholesale_min_qty'] ?? 50),
            'stock'             => (int) ($_POST['stock'] ?? 999),
            'image'             => trim((string) ($_POST['image_existing'] ?? $_POST['image'] ?? '')),
            'weight_grams'      => (int) ($_POST['weight_grams'] ?? 100),
            'is_featured'       => isset($_POST['is_featured']) ? 1 : 0,
            'is_new'            => isset($_POST['is_new']) ? 1 : 0,
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
        ];
    }
} elseif ($action === 'edit' && $editId) {
    $editProduct = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $editProduct->execute([$editId]);
    $editProduct = $editProduct->fetch();
    if (!$editProduct) {
        $action = 'list';
    } else {
        foreach (getProductImages($editId) as $im) {
            $galleryExtraText .= ($galleryExtraText !== '' ? "\n" : '') . $im['image'];
        }
        $variantFormRows = getProductVariants($editId, false);
        $packFormRows = getProductPacks($editId, false);
        foreach ($packFormRows as $i => $pp) {
            if ((int) ($pp['is_default'] ?? 0) === 1) {
                $packDefaultIdx = $i;
                break;
            }
        }
    }
}
while (count($variantFormRows) < 5) {
    $variantFormRows[] = ['label' => '', 'sku' => '', 'price_adjust' => 0, 'stock' => 0, 'sort_order' => count($variantFormRows), 'is_active' => 1];
}
while (count($packFormRows) < 3) {
    $packFormRows[] = ['label' => '', 'pack_size' => 1, 'pack_unit' => '', 'price' => 0, 'wholesale_price' => null, 'wholesale_min_qty' => null, 'sort_order' => count($packFormRows), 'is_active' => 1, 'is_default' => 0];
}

if (($action === 'add' || $action === 'edit') && !isset($editProduct)) {
    $editProduct = [];
}

$curImgForForm = (string) ($editProduct['image'] ?? '');
$imageTextValue = '';
if ($curImgForForm !== '') {
    $normImg = str_replace('\\', '/', $curImgForForm);
    if (preg_match('#^https?://#i', $curImgForForm) || !str_starts_with($normImg, 'assets/uploads/products/')) {
        $imageTextValue = $curImgForForm;
    }
}

$searchQuery = trim($_GET['q'] ?? '');
$catFilter   = intval($_GET['cat'] ?? 0);
$statusFilter = $_GET['st'] ?? '';
$erpSeriesFilter = strtolower(trim($_GET['erp'] ?? ''));
$erpSeriesAllowed = ['', 'rt', 'sv', 'ts', 'pm', 'other', 'any', 'empty'];
if (!in_array($erpSeriesFilter, $erpSeriesAllowed, true)) {
    $erpSeriesFilter = '';
}
$imageFilter = strtolower(trim($_GET['img'] ?? ''));
$imageFilterAllowed = ['', 'empty', 'any'];
if (!in_array($imageFilter, $imageFilterAllowed, true)) {
    $imageFilter = '';
}

/** ชุดรหัสขายจริงจาก ERP (ขึ้นต้น RT / SV / TS / PM) */
function admin_product_erp_series(?string $erpSku): ?string
{
    if ($erpSku === null || $erpSku === '') {
        return null;
    }
    $u = strtoupper(ltrim($erpSku));
    foreach (['RT', 'SV', 'TS', 'PM'] as $pfx) {
        if (str_starts_with($u, $pfx)) {
            return $pfx;
        }
    }

    return null;
}

/**
 * @return array{ok: bool, path?: string|null, error?: string}
 */
function admin_products_process_image_upload(array $file): array {
    $dirFs = __DIR__ . '/../assets/uploads/products/';
    $relPrefix = 'assets/uploads/products/';
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    $maxBytes = 5 * 1024 * 1024;

    if (empty($file) || !isset($file['error'])) {
        return ['ok' => true, 'path' => null];
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'อัปโหลดไม่สำเร็จ (รหัสข้อผิดพลาดของไฟล์)'];
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'error' => 'ไฟล์ใหญ่เกินไป (สูงสุด 5MB)'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'ชนิดไฟล์ไม่รองรับ ใช้ได้เฉพาะ JPG, PNG, WEBP, GIF'];
    }
    $extMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $ext = $extMap[$mime];
    $newName = 'p_' . dechex((int) (microtime(true) * 1000)) . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!is_dir($dirFs) && !mkdir($dirFs, 0755, true)) {
        return ['ok' => false, 'error' => 'สร้างโฟลเดอร์อัปโหลดไม่ได้'];
    }
    if (!move_uploaded_file($file['tmp_name'], $dirFs . $newName)) {
        return ['ok' => false, 'error' => 'บันทึกไฟล์ไม่สำเร็จ'];
    }

    return ['ok' => true, 'path' => $relPrefix . $newName];
}

function admin_products_unlink_if_uploaded(string $webRel): void {
    if ($webRel === '' || !str_starts_with($webRel, 'assets/uploads/products/')) {
        return;
    }
    $root = realpath(__DIR__ . '/..');
    if ($root === false) {
        return;
    }
    $full = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $webRel);
    $real = realpath($full);
    if ($real !== false && str_starts_with($real, $root) && is_file($real)) {
        @unlink($real);
    }
}

/**
 * Permanently remove one product: only if inactive and not referenced in order_items. Unlinks main + gallery files under assets/uploads/products/.
 *
 * @return array{ok: bool, error?: string}
 */
function admin_product_perform_permanent_delete(PDO $pdo, int $id): array
{
    $r = $pdo->prepare('SELECT is_active, image FROM products WHERE id = ?');
    $r->execute([$id]);
    $row = $r->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return ['ok' => false, 'error' => 'Product not found.'];
    }
    if ((int) $row['is_active'] === 1) {
        return ['ok' => false, 'error' => 'Only inactive products can be deleted permanently. Use deactivate first.'];
    }
    $c = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = ?');
    $c->execute([$id]);
    if ((int) $c->fetchColumn() > 0) {
        return ['ok' => false, 'error' => 'Cannot delete: this product is on one or more orders.'];
    }
    if (!empty($row['image'])) {
        admin_products_unlink_if_uploaded((string) $row['image']);
    }
    $gi = $pdo->prepare('SELECT image FROM product_images WHERE product_id = ?');
    $gi->execute([$id]);
    foreach ($gi->fetchAll(PDO::FETCH_COLUMN) as $pth) {
        admin_products_unlink_if_uploaded((string) $pth);
    }
    $del = $pdo->prepare('DELETE FROM products WHERE id = ? AND is_active = 0');
    $del->execute([$id]);
    if ($del->rowCount() === 0) {
        return ['ok' => false, 'error' => 'Delete failed.'];
    }

    return ['ok' => true];
}
?>

<?php if ($message): ?>
<script>document.addEventListener('DOMContentLoaded', () => showToast('<?= addslashes($message) ?>', '<?= ($saveUploadFailed || $messageIsError) ? 'error' : 'success' ?>'));</script>
<?php endif; ?>

<?php if ($action === 'list'): ?>
<!-- Products List -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-3 mb-5">
    <!-- Search & Filter -->
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <div class="relative">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" name="q" value="<?= htmlspecialchars($searchQuery) ?>" placeholder="Search products..."
                class="border border-gray-200 rounded-xl pl-9 pr-4 py-2 text-sm w-48 focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
        </div>
        <select name="cat" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
            <option value="0">All Categories</option>
            <?php foreach ($categories as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $catFilter == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="st" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white">
            <option value="">All Status</option>
            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            <option value="featured" <?= $statusFilter === 'featured' ? 'selected' : '' ?>>Featured</option>
            <option value="low" <?= $statusFilter === 'low' ? 'selected' : '' ?>>Low Stock</option>
        </select>
        <select name="erp" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white max-w-[200px]" title="รหัสจาก ERP (คอลัมน์ Code)">
            <option value="">รหัส ERP — ทั้งหมด</option>
            <option value="empty" <?= $erpSeriesFilter === 'empty' ? 'selected' : '' ?>>ไม่มีรหัส ERP</option>
            <option value="any" <?= $erpSeriesFilter === 'any' ? 'selected' : '' ?>>มีรหัส ERP</option>
            <option value="rt" <?= $erpSeriesFilter === 'rt' ? 'selected' : '' ?>>RT …</option>
            <option value="sv" <?= $erpSeriesFilter === 'sv' ? 'selected' : '' ?>>SV …</option>
            <option value="ts" <?= $erpSeriesFilter === 'ts' ? 'selected' : '' ?>>TS …</option>
            <option value="pm" <?= $erpSeriesFilter === 'pm' ? 'selected' : '' ?>>PM …</option>
            <option value="other" <?= $erpSeriesFilter === 'other' ? 'selected' : '' ?>>รหัสอื่น / ไม่ใช่ RT–PM</option>
        </select>
        <select name="img" onchange="this.form.submit()" class="border border-gray-200 rounded-xl px-3 py-2 text-sm bg-white max-w-[180px]" title="รูปหลักสินค้า (image)">
            <option value="">รูป — ทั้งหมด</option>
            <option value="empty" <?= $imageFilter === 'empty' ? 'selected' : '' ?>>ไม่มีรูป</option>
            <option value="any" <?= $imageFilter === 'any' ? 'selected' : '' ?>>มีรูป</option>
        </select>
    </form>
    <?php
    $exportQuery = array_filter([
        'q' => $searchQuery,
        'cat' => $catFilter > 0 ? $catFilter : '',
        'st' => $statusFilter,
        'erp' => $erpSeriesFilter,
        'img' => $imageFilter,
    ], static fn($v) => $v !== '' && $v !== 0);
    $exportSuffix = $exportQuery ? '&' . http_build_query($exportQuery) : '';
    ?>
    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="upload-products.php" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-3 py-2.5 rounded-xl text-sm font-medium flex items-center gap-2" title="Import products from .xlsx (ERP)">
            <i class="fas fa-file-import"></i> Import
        </a>
        <a href="products_export.php?format=csv<?= $exportSuffix ?>" class="bg-white border border-gray-200 hover:border-brand-500 text-gray-700 px-3 py-2.5 rounded-xl text-sm font-medium flex items-center gap-2" title="Export current filter as CSV">
            <i class="fas fa-file-csv text-emerald-600"></i> CSV
        </a>
        <a href="products_export.php?format=xlsx<?= $exportSuffix ?>" class="bg-white border border-gray-200 hover:border-brand-500 text-gray-700 px-3 py-2.5 rounded-xl text-sm font-medium flex items-center gap-2" title="Export current filter as XLSX">
            <i class="fas fa-file-excel text-green-700"></i> Excel
        </a>
        <a href="?action=add" class="bg-brand-600 hover:bg-brand-700 text-white px-4 py-2.5 rounded-xl text-sm font-medium transition flex items-center gap-2 shadow-lg shadow-red-200">
            <i class="fas fa-plus"></i> Add Product
        </a>
    </div>
</div>

<?php
[$listWhere, $listParams] = admin_products_list_filter([
    'q' => $searchQuery,
    'cat' => $catFilter,
    'st' => $statusFilter,
    'erp' => $erpSeriesFilter,
    'img' => $imageFilter,
]);

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM products p' . $listWhere);
$countStmt->execute($listParams);
$productTotal = (int) $countStmt->fetchColumn();

$perPage = 30;
$listPage = max(1, (int) ($_GET['p'] ?? 1));
$listPages = max(1, (int) ceil($productTotal / $perPage));
if ($listPage > $listPages) {
    $listPage = $listPages;
}
$listOffset = ($listPage - 1) * $perPage;

$sql = 'SELECT p.*, c.name as cat_name, c.icon as cat_icon, dg.badge_text FROM products p'
    . ' LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id'
    . $listWhere
    . ' ORDER BY p.id DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $listOffset;
$stmt = $pdo->prepare($sql);
$stmt->execute($listParams);
$products = $stmt->fetchAll();

$listQueryBase = [];
if ($searchQuery !== '') {
    $listQueryBase['q'] = $searchQuery;
}
if ($catFilter > 0) {
    $listQueryBase['cat'] = $catFilter;
}
if ($statusFilter !== '') {
    $listQueryBase['st'] = $statusFilter;
}
if ($erpSeriesFilter !== '') {
    $listQueryBase['erp'] = $erpSeriesFilter;
}
if ($imageFilter !== '') {
    $listQueryBase['img'] = $imageFilter;
}
?>

<div id="bulk-bar" class="hidden flex-wrap items-center gap-2 px-4 py-2.5 bg-amber-50 border border-amber-200 rounded-xl mb-3 text-sm">
    <i class="fas fa-check-square text-amber-700"></i>
    <span class="text-amber-800 font-semibold"><span id="bulk-count">0</span> selected</span>
    <button type="button" id="bulk-clear" class="text-amber-700 hover:text-amber-900 text-xs underline">Clear</button>

    <span class="mx-1 w-px h-5 bg-amber-200"></span>
    <span class="text-xs text-amber-700 font-medium">Featured:</span>
    <button type="button" data-bulk-action="bulk_featured_on" class="bg-yellow-500 hover:bg-yellow-600 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Mark as Featured">
        <i class="fas fa-star"></i> On
    </button>
    <button type="button" data-bulk-action="bulk_featured_off" class="bg-white border border-yellow-300 hover:border-yellow-500 text-yellow-700 px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Remove Featured">
        <i class="far fa-star"></i> Off
    </button>

    <span class="mx-1 w-px h-5 bg-amber-200"></span>
    <span class="text-xs text-amber-700 font-medium">New:</span>
    <button type="button" data-bulk-action="bulk_new_on" class="bg-blue-500 hover:bg-blue-600 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Mark as New Arrival">
        <i class="fas fa-bolt"></i> On
    </button>
    <button type="button" data-bulk-action="bulk_new_off" class="bg-white border border-blue-300 hover:border-blue-500 text-blue-700 px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Remove New Arrival">
        <i class="fas fa-times"></i> Off
    </button>

    <span class="mx-1 w-px h-5 bg-amber-200"></span>
    <span class="text-xs text-amber-700 font-medium">Deal:</span>
    <select id="bulk-deal-group" class="border border-amber-300 rounded-lg px-2 py-1.5 text-xs bg-white text-gray-700 focus:border-amber-500 focus:ring-0">
        <option value="">— Select deal —</option>
        <option value="none">Clear deal group</option>
        <?php foreach ($dealGroups as $dg): ?>
        <option value="<?= (int) $dg['id'] ?>"><?= htmlspecialchars($dg['badge_text']) ?> (<?= (int) $dg['quantity'] ?>pc = ฿<?= number_format((float) $dg['price']) ?>)</option>
        <?php endforeach; ?>
    </select>
    <button type="button" data-bulk-action="bulk_set_deal_group" class="bg-purple-600 hover:bg-purple-700 text-white px-2.5 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Apply deal group">
        <i class="fas fa-tags"></i> Apply
    </button>

    <span class="mx-1 w-px h-5 bg-amber-200"></span>
    <button type="button" data-bulk-action="bulk_deactivate" class="ml-auto bg-gray-800 hover:bg-black text-white px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1">
        <i class="fas fa-ban"></i> Deactivate
    </button>
    <button type="button" data-bulk-action="bulk_restore" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1">
        <i class="fas fa-undo"></i> Restore
    </button>
    <button type="button" data-bulk-action="bulk_permanent_delete" class="bg-rose-100 hover:bg-rose-200 border border-rose-200 text-rose-800 px-3 py-1.5 rounded-lg text-xs font-semibold flex items-center gap-1" title="Inactive &amp; not on any order only">
        <i class="fas fa-trash-alt"></i> Delete forever
    </button>
</div>

<!-- Custom confirm for bulk actions (replaces browser confirm) -->
<div id="bulk-confirm-modal" class="fixed inset-0 z-[200] flex items-center justify-center p-4 opacity-0 pointer-events-none invisible transition-opacity duration-200" aria-hidden="true" role="dialog" aria-labelledby="bulk-confirm-title" aria-modal="true">
    <div class="absolute inset-0 z-0 bg-slate-900/55 backdrop-blur-[2px] transition-opacity duration-200" data-bm-backdrop></div>
    <div class="relative z-10 w-full max-w-md transform scale-[0.96] opacity-0 transition duration-200 ease-out will-change-transform" data-bm-panel>
        <div class="bg-white rounded-2xl shadow-2xl shadow-slate-900/15 border border-gray-100/80 overflow-hidden">
            <div class="px-5 pt-5 pb-1 flex gap-4">
                <div class="flex-shrink-0 w-12 h-12 rounded-2xl flex items-center justify-center text-xl shadow-sm" data-bm-iconwrap>
                    <i class="fas fa-question" data-bm-icon></i>
                </div>
                <div class="min-w-0 flex-1 pt-0.5">
                    <h3 id="bulk-confirm-title" class="text-base font-bold text-gray-900 leading-snug" data-bm-title>Confirm</h3>
                    <p class="text-sm text-gray-600 mt-1.5 leading-relaxed" data-bm-text></p>
                </div>
            </div>
            <div class="px-5 py-4 mt-2 flex flex-col-reverse sm:flex-row sm:justify-end gap-2 sm:gap-2 bg-gradient-to-b from-white to-gray-50/90 border-t border-gray-100">
                <button type="button" data-bm-cancel class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 hover:border-gray-300 transition">Cancel</button>
                <button type="button" data-bm-ok class="w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-200/50 transition">Confirm</button>
            </div>
        </div>
    </div>
</div>

<div id="bulk-form" class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden" data-csrf="<?= htmlspecialchars(csrf_token()) ?>">
    <div class="px-4 py-3 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 bg-gray-50">
        <span class="text-xs text-gray-500 font-medium">
            <i class="fas fa-box mr-1"></i>
            <?= number_format($productTotal) ?> products
            <?php if ($productTotal > 0): ?>
            <span class="text-gray-400">·</span>
            แสดง <?= number_format($listOffset + 1) ?>–<?= number_format(min($listOffset + $perPage, $productTotal)) ?>
            <?php endif; ?>
        </span>
        <?php if ($listPages > 1): ?>
        <span class="text-xs text-gray-500">หน้า <?= $listPage ?> / <?= $listPages ?></span>
        <?php endif; ?>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/50 border-b border-gray-200">
                <tr>
                    <th class="px-3 py-3 w-10">
                        <input type="checkbox" id="bulk-all" class="rounded border-gray-300" title="Select all on this page">
                    </th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 w-12">ID</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500">Product</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 min-w-[120px]">รหัส ERP</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Category</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500">Price</th>
                    <th class="text-left px-4 py-3 font-medium text-gray-500 hidden lg:table-cell">Deal</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 hidden md:table-cell">Stock</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500 hidden sm:table-cell">Views</th>
                    <th class="text-center px-4 py-3 font-medium text-gray-500 w-16">Status</th>
                    <th class="text-right px-4 py-3 font-medium text-gray-500 w-28">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50">
                <?php foreach ($products as $p): ?>
                <tr class="hover:bg-gray-50/50 transition <?= !$p['is_active'] ? 'opacity-50' : '' ?>">
                    <td class="px-3 py-3 align-middle">
                        <input type="checkbox" name="product_ids[]" value="<?= $p['id'] ?>" class="bulk-item rounded border-gray-300" aria-label="Select product #<?= $p['id'] ?>">
                    </td>
                    <td class="px-4 py-3 text-xs text-gray-400 font-mono">#<?= $p['id'] ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <div class="w-11 h-11 rounded-lg bg-gray-100 overflow-hidden flex-shrink-0 border border-gray-200">
                                <img src="<?= productImage($p['image'], 100) ?>" class="w-full h-full object-cover" alt="" loading="lazy">
                            </div>
                            <div class="min-w-0">
                                <div class="font-semibold text-gray-800 truncate max-w-[220px] lg:max-w-[280px]"><?= htmlspecialchars($p['name']) ?></div>
                                <div class="flex items-center gap-1.5 mt-0.5">
                                    <?php if ($p['is_featured']): ?><span class="text-[10px] bg-yellow-100 text-yellow-700 px-1.5 py-0.5 rounded font-medium"><i class="fas fa-star"></i> Featured</span><?php endif; ?>
                                    <?php if ($p['is_new']): ?><span class="text-[10px] bg-blue-100 text-blue-700 px-1.5 py-0.5 rounded font-medium"><i class="fas fa-sparkles"></i> New</span><?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 align-top">
                        <?php
                        $erpSeries = admin_product_erp_series($p['erp_sku'] ?? null);
                        $seriesClass = match ($erpSeries) {
                            'RT' => 'bg-rose-100 text-rose-800 border-rose-200',
                            'SV' => 'bg-violet-100 text-violet-800 border-violet-200',
                            'TS' => 'bg-sky-100 text-sky-800 border-sky-200',
                            'PM' => 'bg-amber-100 text-amber-900 border-amber-200',
                            default => '',
                        };
                        ?>
                        <?php if (!empty($p['erp_sku'])): ?>
                        <div class="flex flex-col gap-1.5">
                            <?php if ($erpSeries): ?>
                            <span class="text-xs font-bold px-2 py-0.5 rounded border w-fit uppercase tracking-wide <?= $seriesClass ?>"><?= htmlspecialchars($erpSeries) ?></span>
                            <?php endif; ?>
                            <span class="text-base md:text-lg font-mono font-bold text-gray-900 leading-tight break-all"><?= htmlspecialchars($p['erp_sku']) ?></span>
                            <?php if (!empty($p['barcode'])): ?>
                            <span class="text-[11px] text-gray-400 font-mono">BC: <?= htmlspecialchars($p['barcode']) ?></span>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <span class="text-sm text-gray-300">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden md:table-cell">
                        <span class="text-xs text-gray-500 flex items-center gap-1"><i class="fas <?= htmlspecialchars($p['cat_icon'] ?? 'fa-tag') ?> text-gray-400"></i> <?= htmlspecialchars($p['cat_name'] ?? '-') ?></span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <span class="font-bold text-brand-700">฿<?= number_format($p['price']) ?></span>
                        <?php if ($p['wholesale_price']): ?>
                        <div class="text-[10px] text-green-600 font-medium">WS: ฿<?= number_format($p['wholesale_price']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden lg:table-cell">
                        <?php if ($p['badge_text']): ?>
                        <span class="bg-brand-100 text-brand-700 text-[10px] px-2 py-0.5 rounded-full font-bold"><?= htmlspecialchars($p['badge_text']) ?></span>
                        <?php else: ?>
                        <span class="text-gray-300">-</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right hidden md:table-cell">
                        <span class="<?= $p['stock'] < 10 ? 'text-red-600 font-bold' : 'text-gray-600' ?>"><?= number_format($p['stock']) ?></span>
                        <?php if ($p['stock'] < 10): ?><div class="text-[10px] text-red-500"><i class="fas fa-exclamation-triangle"></i> Low</div><?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-center hidden sm:table-cell text-xs text-gray-500"><?= number_format($p['views']) ?></td>
                    <td class="px-4 py-3 text-center">
                        <span class="inline-block w-2.5 h-2.5 rounded-full <?= $p['is_active'] ? 'bg-green-500' : 'bg-gray-300' ?> shadow-sm"></span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-0.5">
                            <a href="?action=edit&id=<?= $p['id'] ?>" class="p-2 text-gray-400 hover:text-blue-600 transition" title="Edit"><i class="fas fa-pen-to-square"></i></a>
                            <form method="POST" class="inline">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="toggle_featured">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="p-2 transition <?= $p['is_featured'] ? 'text-yellow-500 hover:text-yellow-600' : 'text-gray-300 hover:text-yellow-500' ?>" title="Toggle Featured"><i class="fas fa-star"></i></button>
                            </form>
                            <?php if ($p['is_active']): ?>
                            <form method="POST" class="inline" onsubmit="return confirmDelete('Deactivate this product?')">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-red-600 transition" title="Deactivate"><i class="fas fa-trash-alt"></i></button>
                            </form>
                            <?php else: ?>
                            <form method="POST" class="inline">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="restore">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-green-600 transition" title="Restore"><i class="fas fa-undo"></i></button>
                            </form>
                            <form method="POST" class="inline" onsubmit="return confirmDelete('Permanently delete this product? This cannot be undone.\n\nBlocked if the product appears on any order.')">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="form_action" value="permanent_delete">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <button type="submit" class="p-2 text-gray-400 hover:text-rose-600 transition" title="Delete permanently"><i class="fas fa-trash"></i></button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($products)): ?>
                <tr><td colspan="11" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-box-open text-4xl mb-3 block text-gray-300"></i>No products found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($listPages > 1): ?>
    <div class="px-4 py-3 border-t border-gray-100 flex flex-wrap items-center justify-center gap-2 bg-gray-50/80">
        <?php
        $win = 5;
        $from = max(1, $listPage - $win);
        $to = min($listPages, $listPage + $win);
        if ($from > 1) {
            $q = http_build_query(array_merge($listQueryBase, ['p' => 1]));
            echo '<a href="?' . htmlspecialchars($q) . '" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-white border border-gray-200 text-gray-600 hover:border-brand-500">1</a>';
            if ($from > 2) {
                echo '<span class="text-gray-300">…</span>';
            }
        }
        for ($i = $from; $i <= $to; $i++) {
            $q = http_build_query(array_merge($listQueryBase, ['p' => $i]));
            $active = $i === $listPage;
            ?>
        <a href="?<?= htmlspecialchars($q) ?>" class="min-w-[2.25rem] text-center px-2.5 py-1 rounded-lg text-xs font-bold transition <?= $active ? 'bg-brand-600 text-white shadow' : 'bg-white border border-gray-200 text-gray-600 hover:border-brand-500' ?>"><?= $i ?></a>
        <?php
        }
        if ($to < $listPages) {
            if ($to < $listPages - 1) {
                echo '<span class="text-gray-300">…</span>';
            }
            $q = http_build_query(array_merge($listQueryBase, ['p' => $listPages]));
            echo '<a href="?' . htmlspecialchars($q) . '" class="px-2.5 py-1 rounded-lg text-xs font-medium bg-white border border-gray-200 text-gray-600 hover:border-brand-500">' . $listPages . '</a>';
        }
        ?>
    </div>
    <?php endif; ?>
</div>

<script>
(function () {
    var container = document.getElementById('bulk-form');
    if (!container) return;
    var csrf = container.getAttribute('data-csrf') || '';
    var bar = document.getElementById('bulk-bar');
    var countEl = document.getElementById('bulk-count');
    var allBox = document.getElementById('bulk-all');
    var clearBtn = document.getElementById('bulk-clear');
    var dealSelect = document.getElementById('bulk-deal-group');

    function items() {
        return Array.prototype.slice.call(container.querySelectorAll('.bulk-item'));
    }

    function checkedIds() {
        return items().filter(function (c) { return c.checked; })
                      .map(function (c) { return c.value; });
    }

    function update() {
        var ids = checkedIds();
        countEl.textContent = ids.length;
        if (ids.length > 0) {
            bar.classList.remove('hidden');
            bar.classList.add('flex');
            bar.style.display = 'flex';
        } else {
            bar.classList.add('hidden');
            bar.classList.remove('flex');
            bar.style.display = 'none';
        }
        var all = items();
        allBox.checked = all.length > 0 && ids.length === all.length;
        allBox.indeterminate = ids.length > 0 && ids.length < all.length;
    }

    allBox.addEventListener('change', function () {
        items().forEach(function (c) { c.checked = allBox.checked; });
        update();
    });
    container.addEventListener('change', function (ev) {
        if (ev.target && ev.target.classList.contains('bulk-item')) update();
    });
    clearBtn.addEventListener('click', function () {
        items().forEach(function (c) { c.checked = false; });
        update();
    });

    var confirmMessages = {
        bulk_deactivate:     'This will set the selected product(s) to inactive. Deactivate {n} product(s)?',
        bulk_restore:        'Restore {n} product(s) to active?',
        bulk_featured_on:    'Mark {n} product(s) as Featured?',
        bulk_featured_off:   'Remove Featured from {n} product(s)?',
        bulk_new_on:         'Mark {n} product(s) as New Arrival?',
        bulk_new_off:        'Remove New Arrival from {n} product(s)?',
        bulk_set_deal_group: 'Apply the selected deal group to {n} product(s)?',
        bulk_permanent_delete: 'Permanently delete up to {n} product(s)? Only inactive items with no order history are removed; active items or products on any order are skipped. This cannot be undone.'
    };

    var confirmTitles = {
        bulk_deactivate:     'Deactivate products',
        bulk_restore:        'Restore products',
        bulk_featured_on:    'Set as Featured',
        bulk_featured_off:     'Remove Featured',
        bulk_new_on:         'Set as New Arrival',
        bulk_new_off:        'Remove New Arrival',
        bulk_set_deal_group:  'Apply deal group',
        bulk_permanent_delete:  'Delete permanently'
    };

    var variantForAct = {
        bulk_deactivate:     { icon: 'fas fa-circle-xmark', wrap: 'bg-slate-100 text-slate-600', ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-slate-800 hover:bg-black shadow-md transition' },
        bulk_restore:        { icon: 'fas fa-rotate-left',  wrap: 'bg-emerald-100 text-emerald-600',  ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-200/40 transition' },
        bulk_featured_on:    { icon: 'fas fa-star',         wrap: 'bg-amber-100 text-amber-600',   ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-amber-500 hover:bg-amber-600 shadow-md shadow-amber-200/50 transition' },
        bulk_featured_off:   { icon: 'far fa-star',         wrap: 'bg-amber-100 text-amber-700', ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-md shadow-amber-200/40 transition' },
        bulk_new_on:         { icon: 'fas fa-bolt',         wrap: 'bg-sky-100 text-sky-600',         ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-sky-500 hover:bg-sky-600 shadow-md shadow-sky-200/50 transition' },
        bulk_new_off:        { icon: 'fas fa-bolt',         wrap: 'bg-sky-100 text-sky-700',         ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 shadow-md shadow-sky-200/40 transition' },
        bulk_set_deal_group: { icon: 'fas fa-tags',         wrap: 'bg-violet-100 text-violet-600',  ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-violet-600 hover:bg-violet-700 shadow-md shadow-violet-200/40 transition' },
        bulk_permanent_delete: { icon: 'fas fa-triangle-exclamation', wrap: 'bg-rose-100 text-rose-600',  ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-200/40 transition' }
    };

    var modal = document.getElementById('bulk-confirm-modal');
    var bmPanel = modal && modal.querySelector('[data-bm-panel]');
    var bmText = modal && modal.querySelector('[data-bm-text]');
    var bmTitle = modal && modal.querySelector('[data-bm-title]');
    var bmIcon = modal && modal.querySelector('[data-bm-icon]');
    var bmIconwrap = modal && modal.querySelector('[data-bm-iconwrap]');
    var bmOk = modal && modal.querySelector('[data-bm-ok]');
    var bmCancel = modal && modal.querySelector('[data-bm-cancel]');
    var pendingOnConfirm = null;
    var escHandler = null;

    function setModalOpen(open) {
        if (!modal) return;
        if (open) {
            modal.classList.remove('invisible', 'pointer-events-none', 'opacity-0');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    if (bmPanel) {
                        bmPanel.classList.remove('scale-[0.96]', 'opacity-0');
                        bmPanel.classList.add('scale-100', 'opacity-100');
                    }
                });
            });
            escHandler = function (e) {
                if (e.key === 'Escape') { e.preventDefault(); closeConfirm(); }
            };
            document.addEventListener('keydown', escHandler);
        } else {
            if (escHandler) {
                document.removeEventListener('keydown', escHandler);
                escHandler = null;
            }
        }
    }

    function closeConfirm() {
        if (!modal || !bmPanel) return;
        bmPanel.classList.add('scale-[0.96]', 'opacity-0');
        bmPanel.classList.remove('scale-100', 'opacity-100');
        setTimeout(function () {
            modal.classList.add('invisible', 'pointer-events-none', 'opacity-0');
            document.body.style.overflow = '';
            modal.setAttribute('aria-hidden', 'true');
            pendingOnConfirm = null;
        }, 200);
    }

    function openInfoModal(message, opt) {
        opt = opt || {};
        if (!bmTitle || !bmText || !bmOk || !bmIcon || !bmIconwrap) {
            window.alert(message);
            return;
        }
        if (bmCancel) {
            if (opt.single) bmCancel.classList.add('hidden');
            else bmCancel.classList.remove('hidden');
        }
        bmTitle.textContent = opt.title || 'Notice';
        bmText.textContent = message;
        bmIcon.className = opt.icon || 'fas fa-triangle-exclamation';
        bmIconwrap.className = 'flex-shrink-0 w-12 h-12 rounded-2xl flex items-center justify-center text-xl shadow-sm ' + (opt.wrap || 'bg-amber-100 text-amber-700');
        bmOk.textContent = opt.okText || (opt.single ? 'OK' : 'Confirm');
        bmOk.className = opt.okClass || 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-md transition';
        pendingOnConfirm = function () { closeConfirm(); if (opt.onOk) opt.onOk(); };
        setModalOpen(true);
    }

    function openConfirmModal(act, message, onConfirm) {
        if (!bmTitle || !bmText || !bmOk || !bmIcon || !bmIconwrap || !bmCancel) {
            if (window.confirm(message)) { onConfirm(); }
            return;
        }
        var v = variantForAct[act] || { icon: 'fas fa-question', wrap: 'bg-brand-100 text-brand-600', ok: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-brand-600 hover:bg-brand-700 shadow-md shadow-brand-200/50 transition' };
        bmCancel.classList.remove('hidden');
        bmTitle.textContent = confirmTitles[act] || 'Confirm';
        bmText.textContent = message;
        bmIcon.className = v.icon;
        bmIconwrap.className = 'flex-shrink-0 w-12 h-12 rounded-2xl flex items-center justify-center text-xl shadow-sm ' + v.wrap;
        bmOk.textContent = 'Confirm';
        bmOk.className = v.ok;
        pendingOnConfirm = function () { closeConfirm(); onConfirm(); };
        setModalOpen(true);
    }

    if (bmOk) bmOk.addEventListener('click', function () { if (typeof pendingOnConfirm === 'function') { pendingOnConfirm(); } });
    if (bmCancel) bmCancel.addEventListener('click', function () { closeConfirm(); });
    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal || (e.target && e.target.hasAttribute('data-bm-backdrop'))) { closeConfirm(); }
        });
    }

    function submitBulk(act, ids, dealValue) {
        var targetUrl = window.location.pathname + window.location.search;
        var data = new URLSearchParams();
        data.append('csrf_token', csrf);
        data.append('form_action', act);
        if (act === 'bulk_set_deal_group') {
            data.append('bulk_deal_group_id', dealValue || '');
        }
        ids.forEach(function (id) { data.append('product_ids[]', id); });
        fetch(targetUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: data.toString(),
            credentials: 'same-origin',
            redirect: 'follow'
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
            window.location.href = targetUrl;
        }).catch(function (err) {
            var msg = err && err.message ? err.message : 'Unknown error';
            openInfoModal('Could not complete the action. ' + msg, {
                title: 'Action failed', single: true, okText: 'Close',
                wrap: 'bg-red-100 text-red-600', icon: 'fa-circle-exclamation',
                okClass: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-red-600 hover:bg-red-700 shadow-md transition'
            });
        });
    }

    var bulkButtons = document.querySelectorAll('[data-bulk-action]');
    bulkButtons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var act = btn.getAttribute('data-bulk-action');
            var ids = checkedIds();
            if (ids.length === 0) return;

            var dealValue = '';
            if (act === 'bulk_set_deal_group') {
                dealValue = dealSelect ? dealSelect.value : '';
                if (dealValue === '') {
                    openInfoModal('Select a deal group in the dropdown, or choose "Clear deal group" before applying.', {
                        title: 'Choose a deal',
                        single: true,
                        okText: 'OK',
                        wrap: 'bg-violet-100 text-violet-600',
                        icon: 'fa-hand-pointer',
                        okClass: 'w-full sm:w-auto px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-violet-600 hover:bg-violet-700 shadow-md transition'
                    });
                    return;
                }
            }

            var msg = (confirmMessages[act] || 'Apply bulk action to {n} product(s)?').replace('{n}', String(ids.length));
            openConfirmModal(act, msg, function () { submitBulk(act, ids, dealValue); });
        });
    });

    update();
})();
</script>

<?php elseif ($action === 'add' || $action === 'edit'): ?>
<!-- Add/Edit Form -->
<div class="max-w-4xl">
    <div class="flex items-center gap-3 mb-5">
        <a href="products.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left"></i></a>
        <h2 class="font-bold text-gray-800"><?= $action === 'edit' ? 'Edit Product' : 'Add New Product' ?></h2>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">
        <!-- Main Form -->
        <form method="POST" enctype="multipart/form-data" class="lg:col-span-2 bg-white rounded-xl border border-gray-100 shadow-sm p-6 space-y-5">
            <?php csrf_field(); ?>
            <input type="hidden" name="form_action" value="save">
            <?php if ($action === 'edit'): ?>
            <input type="hidden" name="product_id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">
            <input type="hidden" name="image_existing" value="<?= htmlspecialchars((string) ($editProduct['image'] ?? '')) ?>">
            <?php endif; ?>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tag text-brand-600 mr-1"></i> <?= at('name_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <input type="text" name="name" required value="<?= htmlspecialchars($editProduct['name'] ?? '') ?>"
                    class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600">
                <p class="text-[11px] text-gray-400 mt-1"><?= at('ml_hint') ?></p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('name_label') ?> (<?= at('lang_th') ?>)</label>
                    <input type="text" name="name_th" value="<?= htmlspecialchars((string) ($editProduct['name_th'] ?? '')) ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('name_label') ?> (<?= at('lang_en') ?>)</label>
                    <input type="text" name="name_en" value="<?= htmlspecialchars((string) ($editProduct['name_en'] ?? '')) ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('name_label') ?> (<?= at('lang_cn') ?>)</label>
                    <input type="text" name="name_cn" value="<?= htmlspecialchars((string) ($editProduct['name_cn'] ?? '')) ?>"
                        class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm">
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-link text-gray-400 mr-1"></i> Slug</label>
                    <input type="text" name="slug" value="<?= htmlspecialchars($editProduct['slug'] ?? '') ?>"
                        class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm" placeholder="auto-generated">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-layer-group text-purple-500 mr-1"></i> Category</label>
                    <select name="category_id" required class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white">
                        <option value="">Select category...</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($editProduct['category_id'] ?? '') == $c['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-align-left text-gray-400 mr-1"></i> <?= at('description_label') ?> <span class="text-xs text-gray-400">(<?= at('lang_default') ?>)</span></label>
                <textarea name="description" rows="4" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600"><?= htmlspecialchars($editProduct['description'] ?? '') ?></textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('description_label') ?> (<?= at('lang_th') ?>)</label>
                    <textarea name="description_th" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editProduct['description_th'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('description_label') ?> (<?= at('lang_en') ?>)</label>
                    <textarea name="description_en" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editProduct['description_en'] ?? '')) ?></textarea>
                </div>
                <div>
                    <label class="block text-xs font-medium text-gray-600 mb-1"><?= at('description_label') ?> (<?= at('lang_cn') ?>)</label>
                    <textarea name="description_cn" rows="3" class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm"><?= htmlspecialchars((string) ($editProduct['description_cn'] ?? '')) ?></textarea>
                </div>
            </div>

            <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                <h4 class="text-sm font-bold text-gray-700 mb-3 flex items-center gap-2"><i class="fas fa-coins text-yellow-500"></i> Pricing</h4>
                <?php
                $erpRefPrice = isset($editProduct['erp_price']) && $editProduct['erp_price'] !== null && $editProduct['erp_price'] !== ''
                    ? (float) $editProduct['erp_price'] : null;
                $catIdForMarkup = (int) ($editProduct['category_id'] ?? 0);
                $markupRules = erp_price_markup_rules_for_category($catIdForMarkup);
                $calcFromErp = $erpRefPrice !== null ? erp_apply_price_markup($erpRefPrice, $catIdForMarkup) : null;
                ?>
                <?php if ($erpRefPrice !== null && !empty($editProduct['is_synced_from_erp'])): ?>
                <p class="text-xs text-cyan-700 bg-cyan-50 border border-cyan-100 rounded-lg px-3 py-2 mb-3">
                    ERP: ฿<?= number_format($erpRefPrice, 0) ?>
                    → Markup: ฿<?= number_format((float) ($calcFromErp ?? 0), 0) ?>
                    <span class="text-gray-500">(<?= htmlspecialchars(erp_price_markup_summary($markupRules)) ?>)</span>
                    <?php if ((int) ($editProduct['price_override'] ?? 0) === 1): ?>
                    <br><i class="fas fa-lock text-amber-600 mr-1"></i> ราคานี้ lock แล้ว — sync จะไม่ทับ
                    <?php endif; ?>
                </p>
                <?php endif; ?>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Retail Price (฿)</label>
                        <input type="number" name="price" step="0.01" required value="<?= $editProduct['price'] ?? '' ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">Wholesale Price (฿)</label>
                        <input type="number" name="wholesale_price" step="0.01" value="<?= $editProduct['wholesale_price'] ?? '' ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-600 mb-1">WS Min Qty</label>
                        <input type="number" name="wholesale_min_qty" value="<?= $editProduct['wholesale_min_qty'] ?? 50 ?>"
                            class="w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600">
                    </div>
                </div>
            </div>

            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-fire text-orange-500 mr-1"></i> Deal Group</label>
                    <select name="deal_group_id" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm bg-white">
                        <option value="0">None</option>
                        <?php foreach ($dealGroups as $dg): ?>
                        <option value="<?= $dg['id'] ?>" <?= ($editProduct['deal_group_id'] ?? '') == $dg['id'] ? 'selected' : '' ?>><?= htmlspecialchars($dg['badge_text']) ?> (<?= $dg['quantity'] ?>pc = ฿<?= number_format($dg['price']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-warehouse text-indigo-500 mr-1"></i> Stock</label>
                    <input type="number" name="stock" value="<?= $editProduct['stock'] ?? 999 ?>"
                        class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-weight-hanging text-gray-400 mr-1"></i> Weight (g)</label>
                    <input type="number" name="weight_grams" value="<?= $editProduct['weight_grams'] ?? 100 ?>"
                        class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600">
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-image text-green-500 mr-1"></i> รูปหลัก</label>
                <p class="text-xs text-gray-500 bg-gray-50 border border-gray-100 rounded-lg px-3 py-2">รูปสินค้าไม่ sync จาก ERP — อัปโหลดหรือเลือกจาก Media Library เท่านั้น. ถ้าแก้รูปแล้ว ราคาจะใช้ราคา ERP ตรงๆ (ไม่บวก markup)</p>
                <input type="file" name="image_file" id="imageFileInput" accept="image/jpeg,image/png,image/webp,image/gif"
                    class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer">
                <p class="text-xs text-gray-400">อัปโหลด JPG / PNG / WEBP / GIF สูงสุด 5MB — เก็บเป็น <code class="bg-gray-100 px-1 rounded">assets/uploads/products/</code> (ย้าย Server แค่คัดลอกโฟลเดอร์นี้และตั้งค่า <code class="bg-gray-100 px-1 rounded">config/app.php</code>)</p>
                <label class="block text-xs font-medium text-gray-500 mt-2">หรือ URL / ชื่อไฟล์เดิมใน <code class="bg-gray-100 px-1 rounded">assets/images/products/</code></label>
                <div class="flex gap-2">
                    <input type="text" name="image" id="imageInput" value="<?= htmlspecialchars($imageTextValue) ?>"
                        class="flex-1 border border-gray-200 rounded-lg px-4 py-2.5 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="https://... หรือ kitchen-spatula.jpg">
                    <button type="button" onclick="AdminMediaPicker.open({ folder: 'products', onSelect: function(item){ document.getElementById('imageInput').value = item.web; } })" class="whitespace-nowrap bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm font-semibold px-3 py-2 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?></button>
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-images text-teal-500 mr-1"></i> แกลเลอรีเพิ่มเติม</label>
                <input type="file" name="gallery_upload[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple
                    class="block w-full text-sm text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-medium file:bg-teal-50 file:text-teal-800 hover:file:bg-teal-100 cursor-pointer">
                <p class="text-xs text-gray-400 mb-1">เลือกได้หลายไฟล์ — จะต่อท้ายรายการด้านล่าง หรือระบุ URL / path ทีละบรรทัด</p>
                <textarea name="gallery_extra" id="galleryExtraTa" rows="4" class="w-full border border-gray-200 rounded-lg px-4 py-2.5 text-sm font-mono focus:border-brand-600 focus:ring-1 focus:ring-brand-600" placeholder="extra-1.jpg&#10;https://..."><?= htmlspecialchars($galleryExtraText) ?></textarea>
                <button type="button" onclick="AdminMediaPicker.open({ folder: 'products', onSelect: function(item){ var ta = document.getElementById('galleryExtraTa'); ta.value = (ta.value.trim() ? ta.value.replace(/\s+$/,'') + '\n' : '') + item.web; } })" class="mt-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold px-3 py-1.5 rounded-lg"><i class="fas fa-photo-film mr-1"></i> <?= at('browse_library') ?> (append)</button>
            </div>

            <div class="bg-amber-50/80 rounded-xl p-4 border border-amber-100">
                <h4 class="text-sm font-bold text-gray-800 mb-3 flex items-center gap-2"><i class="fas fa-layer-group text-amber-600"></i> Variants (SKU / options)</h4>
                <p class="text-xs text-gray-500 mb-3">If any row has a label, stock is tracked per variant and main “Stock” is set to the sum of active variants on save.</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs min-w-[640px]">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-amber-200">
                                <th class="py-2 pr-2">Label *</th>
                                <th class="py-2 pr-2">SKU</th>
                                <th class="py-2 pr-2">Price ± (฿)</th>
                                <th class="py-2 pr-2">Stock</th>
                                <th class="py-2 pr-2">Sort</th>
                                <th class="py-2">Active</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-amber-100">
                            <?php foreach ($variantFormRows as $idx => $vr): ?>
                            <tr>
                                <td class="py-2 pr-2"><input type="text" name="pv_row[<?= $idx ?>][label]" value="<?= htmlspecialchars($vr['label'] ?? '') ?>" class="w-full border border-gray-200 rounded px-2 py-1.5" placeholder="e.g. Red / L"></td>
                                <td class="py-2 pr-2"><input type="text" name="pv_row[<?= $idx ?>][sku]" value="<?= htmlspecialchars($vr['sku'] ?? '') ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" step="0.01" name="pv_row[<?= $idx ?>][price_adj]" value="<?= htmlspecialchars((string) ($vr['price_adjust'] ?? 0)) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" name="pv_row[<?= $idx ?>][stock]" value="<?= (int) ($vr['stock'] ?? 0) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" name="pv_row[<?= $idx ?>][sort]" value="<?= (int) ($vr['sort_order'] ?? $idx) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 text-center"><input type="checkbox" name="pv_row[<?= $idx ?>][active]" value="1" <?= !empty($vr['is_active']) ? 'checked' : '' ?> class="rounded text-brand-600"></td>
                            </tr>
                            <tr class="bg-amber-50/40">
                                <td colspan="6" class="py-2 pr-2">
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                                        <div>
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('variant_label') ?> (<?= at('lang_th') ?>)</label>
                                            <input type="text" name="pv_row[<?= $idx ?>][label_th]" value="<?= htmlspecialchars((string) ($vr['label_th'] ?? '')) ?>" class="w-full border border-amber-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('variant_label') ?> (<?= at('lang_en') ?>)</label>
                                            <input type="text" name="pv_row[<?= $idx ?>][label_en]" value="<?= htmlspecialchars((string) ($vr['label_en'] ?? '')) ?>" class="w-full border border-amber-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div>
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('variant_label') ?> (<?= at('lang_cn') ?>)</label>
                                            <input type="text" name="pv_row[<?= $idx ?>][label_cn]" value="<?= htmlspecialchars((string) ($vr['label_cn'] ?? '')) ?>" class="w-full border border-amber-200 rounded px-2 py-1 text-xs">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if (product_packs_table_exists()): ?>
            <div class="bg-emerald-50/80 rounded-xl p-4 border border-emerald-100">
                <h4 class="text-sm font-bold text-gray-800 mb-1 flex items-center gap-2"><i class="fas fa-boxes-stacked text-emerald-600"></i> <?= at('packs_title') ?></h4>
                <p class="text-xs text-gray-500 mb-3"><?= at('packs_hint') ?></p>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs min-w-[820px]" id="packs-table">
                        <thead>
                            <tr class="text-left text-gray-500 border-b border-emerald-200">
                                <th class="py-2 pr-2" style="min-width:140px"><?= at('pack_label_col') ?> *</th>
                                <th class="py-2 pr-2" style="width:90px"><?= at('pack_size_col') ?> *</th>
                                <th class="py-2 pr-2" style="width:110px"><?= at('pack_unit_col') ?></th>
                                <th class="py-2 pr-2" style="width:110px"><?= at('pack_price_col') ?> (฿) *</th>
                                <th class="py-2 pr-2" style="width:110px"><?= at('pack_ws_price_col') ?> (฿)</th>
                                <th class="py-2 pr-2" style="width:80px"><?= at('pack_ws_min_col') ?></th>
                                <th class="py-2 pr-2" style="width:64px; text-align:center">Sort</th>
                                <th class="py-2 pr-2" style="width:70px; text-align:center"><?= at('pack_default_col') ?></th>
                                <th class="py-2 pr-2" style="width:60px; text-align:center">Active</th>
                                <th class="py-2" style="width:40px"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-emerald-100" id="packs-tbody">
                            <?php foreach ($packFormRows as $pIdx => $pp): ?>
                            <tr data-pack-row="<?= $pIdx ?>">
                                <td class="py-2 pr-2"><input type="text" name="pp_row[<?= $pIdx ?>][label]" value="<?= htmlspecialchars((string)($pp['label'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5" placeholder="<?= at('pack_label_placeholder') ?>"></td>
                                <td class="py-2 pr-2"><input type="number" min="1" name="pp_row[<?= $pIdx ?>][pack_size]" value="<?= (int)($pp['pack_size'] ?? 1) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2">
                                    <input type="text" name="pp_row[<?= $pIdx ?>][pack_unit]" value="<?= htmlspecialchars((string)($pp['pack_unit'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5" placeholder="<?= at('pack_unit_placeholder') ?>" list="pack-units">
                                </td>
                                <td class="py-2 pr-2"><input type="number" step="0.01" min="0" name="pp_row[<?= $pIdx ?>][price]" value="<?= htmlspecialchars((string)($pp['price'] ?? '')) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" step="0.01" min="0" name="pp_row[<?= $pIdx ?>][wholesale_price]" value="<?= $pp['wholesale_price'] === null || $pp['wholesale_price'] === '' ? '' : htmlspecialchars((string)$pp['wholesale_price']) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" min="1" name="pp_row[<?= $pIdx ?>][wholesale_min_qty]" value="<?= $pp['wholesale_min_qty'] === null || $pp['wholesale_min_qty'] === '' ? '' : (int)$pp['wholesale_min_qty'] ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2"><input type="number" name="pp_row[<?= $pIdx ?>][sort]" value="<?= (int)($pp['sort_order'] ?? $pIdx) ?>" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                                <td class="py-2 pr-2 text-center"><input type="radio" name="pp_default" value="<?= $pIdx ?>" <?= ((int)($pp['is_default'] ?? 0) === 1 || $packDefaultIdx === $pIdx) ? 'checked' : '' ?> class="text-emerald-600"></td>
                                <td class="py-2 pr-2 text-center"><input type="checkbox" name="pp_row[<?= $pIdx ?>][active]" value="1" <?= !empty($pp['is_active']) ? 'checked' : '' ?> class="rounded text-emerald-600"></td>
                                <td class="py-2 text-center"><button type="button" class="text-red-400 hover:text-red-600 text-xs" data-pack-remove aria-label="Remove"><i class="fas fa-times"></i></button></td>
                            </tr>
                            <tr class="bg-emerald-50/40" data-pack-lang-row="<?= $pIdx ?>">
                                <td colspan="10" class="py-2 pr-2">
                                    <div class="grid grid-cols-1 md:grid-cols-6 gap-2">
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_label_label') ?> (<?= at('lang_th') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][label_th]" value="<?= htmlspecialchars((string) ($pp['label_th'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_label_label') ?> (<?= at('lang_en') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][label_en]" value="<?= htmlspecialchars((string) ($pp['label_en'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_label_label') ?> (<?= at('lang_cn') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][label_cn]" value="<?= htmlspecialchars((string) ($pp['label_cn'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_unit_label') ?> (<?= at('lang_th') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][pack_unit_th]" value="<?= htmlspecialchars((string) ($pp['pack_unit_th'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_unit_label') ?> (<?= at('lang_en') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][pack_unit_en]" value="<?= htmlspecialchars((string) ($pp['pack_unit_en'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                        <div class="md:col-span-1">
                                            <label class="block text-[10px] text-gray-500 mb-0.5"><?= at('pack_unit_label') ?> (<?= at('lang_cn') ?>)</label>
                                            <input type="text" name="pp_row[<?= $pIdx ?>][pack_unit_cn]" value="<?= htmlspecialchars((string) ($pp['pack_unit_cn'] ?? '')) ?>" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <datalist id="pack-units">
                    <option value="ชิ้น"><option value="แผง"><option value="กล่อง"><option value="ลัง"><option value="ขวด"><option value="ซอง"><option value="แพ็ค"><option value="โหล"><option value="หลอด">
                </datalist>
                <div class="mt-3 flex items-center gap-3">
                    <button type="button" id="add-pack-row" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg"><i class="fas fa-plus mr-1"></i> <?= at('pack_add_row') ?></button>
                    <span class="text-xs text-gray-500"><?= at('pack_base_unit_note') ?></span>
                </div>
            </div>
            <?php endif; ?>

            <div class="flex flex-wrap gap-5 pt-2">
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_featured" value="1" <?= ($editProduct['is_featured'] ?? 0) ? 'checked' : '' ?> class="rounded text-brand-600">
                    <span><i class="fas fa-star text-yellow-500 mr-1"></i> Featured</span>
                </label>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_new" value="1" <?= ($editProduct['is_new'] ?? 0) ? 'checked' : '' ?> class="rounded text-brand-600">
                    <span><i class="fas fa-sparkles text-blue-500 mr-1"></i> New Arrival</span>
                </label>
                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" <?= ($editProduct['is_active'] ?? 1) ? 'checked' : '' ?> class="rounded text-brand-600">
                    <span><i class="fas fa-eye text-green-500 mr-1"></i> Active</span>
                </label>
            </div>

            <div class="flex items-center gap-3 pt-4 border-t">
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white px-6 py-2.5 rounded-xl font-medium text-sm transition flex items-center gap-2 shadow">
                    <i class="fas fa-save"></i> <?= $action === 'edit' ? 'Update' : 'Create' ?> Product
                </button>
                <a href="products.php" class="text-gray-500 hover:text-gray-700 px-4 py-2.5 text-sm transition">Cancel</a>
            </div>
        </form>

        <!-- Preview Sidebar -->
        <div class="space-y-4">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 sticky top-20">
                <h4 class="font-bold text-gray-700 text-sm mb-3 flex items-center gap-2"><i class="fas fa-eye text-brand-600"></i> Preview</h4>
                <div class="rounded-lg overflow-hidden border border-gray-200">
                    <div class="aspect-square bg-gray-100 flex items-center justify-center" id="imagePreview">
                        <?php if (!empty($editProduct['image'])): ?>
                        <img src="<?= productImage($editProduct['image']) ?>" class="w-full h-full object-cover" id="previewImg" alt="">
                        <?php else: ?>
                        <div class="text-gray-300 text-center">
                            <i class="fas fa-image text-4xl mb-2 block"></i>
                            <span class="text-xs">Image Preview</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-3 bg-brand-600 text-white">
                        <div class="text-sm font-semibold truncate"><?= htmlspecialchars($editProduct['name'] ?? 'Product Name') ?></div>
                        <div class="text-lg font-black text-yellow-300 mt-1">฿<?= number_format($editProduct['price'] ?? 0) ?></div>
                    </div>
                </div>
                <?php if ($action === 'edit'): ?>
                <div class="mt-3 text-xs text-gray-400 space-y-1">
                    <div><i class="fas fa-eye mr-1"></i> <?= number_format((int) ($editProduct['views'] ?? 0)) ?> views</div>
                    <div><i class="fas fa-calendar mr-1"></i> Created: <?= !empty($editProduct['created_at']) ? date('M j, Y', strtotime($editProduct['created_at'])) : '—' ?></div>
                    <a href="<?= siteUrl() ?>/product-detail.php?slug=<?= htmlspecialchars($editProduct['slug']) ?>" target="_blank" class="text-brand-600 hover:underline block mt-2">
                        <i class="fas fa-external-link-alt mr-1"></i> View on Store
                    </a>
                </div>

                <?php
                $isErpSynced = (int) ($editProduct['is_synced_from_erp'] ?? 0) === 1;
                $hasOverride = ((int) ($editProduct['name_override'] ?? 0) === 1)
                    || ((int) ($editProduct['price_override'] ?? 0) === 1)
                    || ((int) ($editProduct['image_override'] ?? 0) === 1);
                $erpLastSeen = $editProduct['erp_last_seen_at'] ?? null;
                $noImage = trim((string) ($editProduct['image'] ?? '')) === '';
                ?>
                <?php if ($isErpSynced): ?>
                <div class="mt-4 p-3 rounded-xl bg-cyan-50 border border-cyan-100 text-xs space-y-2">
                    <div class="flex items-center gap-2 text-cyan-800 font-bold">
                        <i class="fas fa-cloud-arrow-down"></i> Synced from ERP
                    </div>
                    <div class="text-cyan-700">
                        ERP SKU: <code class="bg-white px-1 rounded font-mono"><?= htmlspecialchars((string) ($editProduct['erp_sku'] ?? '')) ?></code><br>
                        Last seen: <?= $erpLastSeen ? htmlspecialchars((string) $erpLastSeen) : '—' ?>
                    </div>
                    <?php if ($noImage): ?>
                    <div class="text-amber-700"><i class="fas fa-image mr-1"></i> ยังไม่มีรูป — กรุณาอัปโหลดด้านบน</div>
                    <?php endif; ?>
                    <?php if ($hasOverride): ?>
                    <div class="text-amber-700">
                        <i class="fas fa-lock mr-1"></i>
                        Web overrides active —
                        <?= ((int) ($editProduct['name_override'] ?? 0) === 1) ? 'name ' : '' ?>
                        <?= ((int) ($editProduct['price_override'] ?? 0) === 1) ? 'price ' : '' ?>
                        <?= ((int) ($editProduct['image_override'] ?? 0) === 1) ? 'image (ERP price, no markup) ' : '' ?>
                        won't be overwritten by sync.
                    </div>
                    <form method="POST" onsubmit="return confirm('Clear web overrides? The next ERP sync will refill name and recalculate price from ERP + markup.');">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="form_action" value="reset_to_erp">
                        <input type="hidden" name="product_id" value="<?= (int) $editProduct['id'] ?>">
                        <button type="submit" class="w-full px-3 py-2 rounded-lg text-xs font-bold bg-white border border-amber-300 text-amber-700 hover:bg-amber-50 transition">
                            <i class="fas fa-rotate mr-1"></i> Reset name &amp; price to ERP
                        </button>
                    </form>
                    <?php else: ?>
                    <div class="text-cyan-700"><i class="fas fa-check mr-1"></i> Tracking ERP — sync will refresh name and price (markup applied).</div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const fileIn = document.getElementById('imageFileInput');
    const urlIn = document.getElementById('imageInput');
    const prev = document.getElementById('imagePreview');
    const existing = prev && prev.querySelector('#previewImg');
    const initialSrc = existing ? existing.getAttribute('src') : '';

    function showPreviewImg(src) {
        if (!prev || !src) return;
        let img = prev.querySelector('#previewImg');
        if (!img) {
            prev.innerHTML = '<img src="" class="w-full h-full object-cover" id="previewImg" alt="">';
            img = prev.querySelector('#previewImg');
        }
        img.src = src;
    }
    if (fileIn) {
        fileIn.addEventListener('change', () => {
            const f = fileIn.files && fileIn.files[0];
            if (!f) return;
            const r = new FileReader();
            r.onload = () => showPreviewImg(r.result);
            r.readAsDataURL(f);
        });
    }
    if (urlIn) {
        urlIn.addEventListener('input', () => {
            const v = urlIn.value.trim();
            if (!v) {
                if (initialSrc) showPreviewImg(initialSrc);
                return;
            }
            if (v.startsWith('http://') || v.startsWith('https://')) {
                showPreviewImg(v);
            }
        });
    }

    // Packs: add/remove row ------------------------------------------------
    const packsTbody = document.getElementById('packs-tbody');
    const addPackBtn = document.getElementById('add-pack-row');
    if (packsTbody && addPackBtn) {
        let nextIdx = packsTbody.querySelectorAll('tr').length;
        addPackBtn.addEventListener('click', () => {
            const idx = nextIdx++;
            const tr = document.createElement('tr');
            tr.setAttribute('data-pack-row', String(idx));
            tr.innerHTML = `
                <td class="py-2 pr-2"><input type="text" name="pp_row[${idx}][label]" class="w-full border border-gray-200 rounded px-2 py-1.5" placeholder="e.g. Box 60"></td>
                <td class="py-2 pr-2"><input type="number" min="1" name="pp_row[${idx}][pack_size]" value="1" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                <td class="py-2 pr-2"><input type="text" name="pp_row[${idx}][pack_unit]" class="w-full border border-gray-200 rounded px-2 py-1.5" list="pack-units"></td>
                <td class="py-2 pr-2"><input type="number" step="0.01" min="0" name="pp_row[${idx}][price]" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                <td class="py-2 pr-2"><input type="number" step="0.01" min="0" name="pp_row[${idx}][wholesale_price]" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                <td class="py-2 pr-2"><input type="number" min="1" name="pp_row[${idx}][wholesale_min_qty]" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                <td class="py-2 pr-2"><input type="number" name="pp_row[${idx}][sort]" value="${idx}" class="w-full border border-gray-200 rounded px-2 py-1.5"></td>
                <td class="py-2 pr-2 text-center"><input type="radio" name="pp_default" value="${idx}" class="text-emerald-600"></td>
                <td class="py-2 pr-2 text-center"><input type="checkbox" name="pp_row[${idx}][active]" value="1" checked class="rounded text-emerald-600"></td>
                <td class="py-2 text-center"><button type="button" class="text-red-400 hover:text-red-600 text-xs" data-pack-remove><i class="fas fa-times"></i></button></td>`;
            packsTbody.appendChild(tr);

            const langTr = document.createElement('tr');
            langTr.className = 'bg-emerald-50/40';
            langTr.setAttribute('data-pack-lang-row', String(idx));
            langTr.innerHTML = `
                <td colspan="10" class="py-2 pr-2">
                    <div class="grid grid-cols-1 md:grid-cols-6 gap-2">
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Label (TH)</label><input type="text" name="pp_row[${idx}][label_th]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Label (EN)</label><input type="text" name="pp_row[${idx}][label_en]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Label (CN)</label><input type="text" name="pp_row[${idx}][label_cn]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Unit (TH)</label><input type="text" name="pp_row[${idx}][pack_unit_th]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Unit (EN)</label><input type="text" name="pp_row[${idx}][pack_unit_en]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                        <div><label class="block text-[10px] text-gray-500 mb-0.5">Unit (CN)</label><input type="text" name="pp_row[${idx}][pack_unit_cn]" class="w-full border border-emerald-200 rounded px-2 py-1 text-xs"></div>
                    </div>
                </td>`;
            packsTbody.appendChild(langTr);
        });
        packsTbody.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-pack-remove]');
            if (!btn) return;
            const tr = btn.closest('tr');
            if (!tr) return;
            const rowIdx = tr.getAttribute('data-pack-row');
            const langTr = rowIdx !== null ? packsTbody.querySelector(`tr[data-pack-lang-row="${rowIdx}"]`) : null;
            const dataRows = packsTbody.querySelectorAll('tr[data-pack-row]');
            if (dataRows.length > 1) {
                if (langTr) langTr.remove();
                tr.remove();
            } else {
                tr.querySelectorAll('input[type="text"], input[type="number"]').forEach(i => { i.value = ''; });
                if (langTr) langTr.querySelectorAll('input[type="text"]').forEach(i => { i.value = ''; });
            }
        });
    }
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
