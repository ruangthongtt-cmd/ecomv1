<?php
$pageTitle = 'New Order';
require_once __DIR__ . '/includes/header.php';

$errors = [];
$old = [];

// Edit mode: ?edit=ID (GET) or hidden edit_order_id (POST).
$editId = (int) ($_GET['edit'] ?? $_POST['edit_order_id'] ?? 0);
$isEdit = $editId > 0;
$editItems = []; // for JS prefill

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_order'])) {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Security check failed. Please refresh and try again.';
    } else {
        $old = $_POST;

        // Collect items from parallel arrays.
        $pIds    = $_POST['item_product_id']   ?? [];
        $pNames  = $_POST['item_product_name'] ?? [];
        $pQty    = $_POST['item_qty']          ?? [];
        $pPrice  = $_POST['item_price']        ?? [];
        $pOrig   = $_POST['item_price_original'] ?? [];
        $pReason = $_POST['item_reason']       ?? [];
        $pSku    = $_POST['item_sku']          ?? [];

        $items = [];
        foreach ($pIds as $i => $pid) {
            $pid = (int) $pid;
            $qty = (int) ($pQty[$i] ?? 0);
            if ($pid < 1 || $qty < 1) {
                continue;
            }
            $items[] = [
                'product_id'          => $pid,
                'product_name'        => trim((string) ($pNames[$i] ?? '')),
                'quantity'            => $qty,
                'unit_price'          => (float) ($pPrice[$i] ?? 0),
                'unit_price_original' => ($pOrig[$i] ?? '') === '' ? null : (float) $pOrig[$i],
                'price_override_reason' => trim((string) ($pReason[$i] ?? '')),
                'sku'                 => trim((string) ($pSku[$i] ?? '')),
            ];
        }

        $data = [
            'source_channel'        => $_POST['source_channel'] ?? 'other',
            'source_reference'      => trim((string) ($_POST['source_reference'] ?? '')),
            'branch_code'           => $_POST['branch_code'] ?? 'main',
            'customer_id'           => (int) ($_POST['customer_id'] ?? 0),
            'customer_name'         => trim((string) ($_POST['customer_name'] ?? '')),
            'customer_email'        => trim((string) ($_POST['customer_email'] ?? '')),
            'customer_phone'        => trim((string) ($_POST['customer_phone'] ?? '')),
            'shipping_country'      => trim((string) ($_POST['shipping_country'] ?? '')),
            'shipping_address'      => trim((string) ($_POST['shipping_address'] ?? '')),
            'shipping_method'       => trim((string) ($_POST['shipping_method'] ?? 'standard')),
            'shipping_cost'         => (float) ($_POST['shipping_cost'] ?? 0),
            'discount'              => (float) ($_POST['discount'] ?? 0),
            'manual_discount_reason' => trim((string) ($_POST['manual_discount_reason'] ?? '')),
            'payment_method'        => trim((string) ($_POST['payment_method'] ?? 'cash')),
            'payment_status'        => $_POST['payment_status'] ?? 'pending',
            'status'                => $_POST['status'] ?? 'confirmed',
            'tracking_number'       => trim((string) ($_POST['tracking_number'] ?? '')),
            'notes'                 => trim((string) ($_POST['notes'] ?? '')),
            'save_as_customer'      => !empty($_POST['save_as_customer']),
        ];

        if ($data['customer_name'] === '') {
            $errors[] = $adLang === 'th' ? 'กรุณากรอกชื่อลูกค้า' : 'Customer name is required.';
        }
        if (empty($items)) {
            $errors[] = $adLang === 'th' ? 'กรุณาเพิ่มสินค้าอย่างน้อย 1 รายการ' : 'Add at least one product.';
        }

        if (empty($errors)) {
            if ($isEdit) {
                $res = updateManualOrder($editId, $data, $items, (int) $_SESSION['admin_id']);
                if (!empty($res['ok'])) {
                    header('Location: orders.php?view=' . (int) $res['order_id'] . '&updated=1');
                    exit;
                }
                $errors = array_merge($errors, $res['errors'] ?? ['Failed to update order.']);
            } else {
                $res = createManualOrder($data, $items, (int) $_SESSION['admin_id']);
                if (!empty($res['ok'])) {
                    header('Location: orders.php?view=' . (int) $res['order_id'] . '&created=1');
                    exit;
                }
                $errors = array_merge($errors, $res['errors'] ?? ['Failed to create order.']);
            }
        }
    }
}

// Load existing order for the edit form (only when not re-rendering a failed POST).
if ($isEdit && empty($old)) {
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?');
    $st->execute([$editId]);
    $eo = $st->fetch(PDO::FETCH_ASSOC);
    if (!$eo) {
        header('Location: orders.php');
        exit;
    }
    $old = [
        'source_channel'         => $eo['source_channel'] ?? 'other',
        'source_reference'       => $eo['source_reference'] ?? '',
        'branch_code'            => $eo['branch_code'] ?? 'main',
        'customer_id'            => (int) ($eo['customer_id'] ?? 0),
        'customer_name'          => $eo['customer_name'] ?? '',
        'customer_email'         => $eo['customer_email'] ?? '',
        'customer_phone'         => $eo['customer_phone'] ?? '',
        'shipping_country'       => $eo['shipping_country'] ?? '',
        'shipping_address'       => $eo['shipping_address'] ?? '',
        'shipping_cost'          => $eo['shipping_cost'] ?? 0,
        'discount'               => $eo['discount'] ?? 0,
        'manual_discount_reason' => $eo['manual_discount_reason'] ?? '',
        'payment_method'         => $eo['payment_method'] ?? 'cash',
        'payment_status'         => $eo['payment_status'] ?? 'pending',
        'status'                 => $eo['status'] ?? 'confirmed',
        'tracking_number'        => $eo['tracking_number'] ?? '',
        'notes'                  => $eo['notes'] ?? '',
    ];
    $editOrderNumber = (string) $eo['order_number'];

    $its = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
    $its->execute([$editId]);
    foreach ($its->fetchAll(PDO::FETCH_ASSOC) as $oi) {
        $orig = $oi['unit_price_original'] ?? null;
        $editItems[] = [
            'id'       => (int) $oi['product_id'],
            'name'     => (string) $oi['product_name'],
            'sku'      => (string) ($oi['sku'] ?? ''),
            'price'    => (float) (($orig === null || $orig === '') ? $oi['unit_price'] : $orig),
            'used'     => (float) $oi['unit_price'],
            'qty'      => (int) $oi['quantity'],
            'reason'   => (string) ($oi['price_override_reason'] ?? ''),
        ];
    }
}

$channels = [
    'line'      => ['label' => 'LINE',      'icon' => 'fa-brands fa-line',                 'color' => 'text-green-600'],
    'whatsapp'  => ['label' => 'WhatsApp',  'icon' => 'fa-brands fa-whatsapp',             'color' => 'text-green-700'],
    'facebook'  => ['label' => 'Facebook',  'icon' => 'fa-brands fa-facebook-messenger',   'color' => 'text-blue-600'],
    'instagram' => ['label' => 'Instagram', 'icon' => 'fa-brands fa-instagram',            'color' => 'text-pink-600'],
    'tiktok'    => ['label' => 'TikTok',    'icon' => 'fa-brands fa-tiktok',               'color' => 'text-gray-800'],
    'shopee'    => ['label' => 'Shopee',    'icon' => 'fa-solid fa-bag-shopping',          'color' => 'text-orange-600'],
    'lazada'    => ['label' => 'Lazada',    'icon' => 'fa-solid fa-bag-shopping',          'color' => 'text-purple-600'],
    'phone'     => ['label' => 'Phone',     'icon' => 'fa-solid fa-phone',                 'color' => 'text-sky-600'],
    'walkin'    => ['label' => 'Walk-in',   'icon' => 'fa-solid fa-shoe-prints',           'color' => 'text-amber-600'],
    'online'    => ['label' => 'Online',    'icon' => 'fa-solid fa-globe',                 'color' => 'text-gray-500'],
    'other'     => ['label' => 'Other',     'icon' => 'fa-solid fa-tag',                   'color' => 'text-gray-500'],
];
$th = $adLang === 'th';
$inputCls = 'w-full border border-gray-200 rounded-lg px-3 py-2 text-sm focus:border-brand-600 focus:ring-1 focus:ring-brand-600';
$labelCls = 'text-xs font-medium text-gray-500 mb-1 block';
?>

<div class="max-w-6xl mx-auto">
    <div class="flex items-center gap-3 mb-5">
        <a href="orders.php" class="text-gray-400 hover:text-brand-600 transition"><i class="fas fa-arrow-left text-lg"></i></a>
        <div>
            <?php if ($isEdit): ?>
            <h2 class="font-bold text-gray-800 text-lg"><i class="fas fa-pen-to-square text-brand-600 mr-1"></i> <?= $th ? 'แก้ไขคำสั่งซื้อ' : 'Edit Order' ?> <span class="text-gray-400 font-normal">#<?= htmlspecialchars($editOrderNumber ?? '') ?></span></h2>
            <p class="text-xs text-gray-400"><?= $th ? 'แก้ไขสินค้า ราคา และข้อมูลออเดอร์ — ไม่ตัดสต็อกเว็บ' : 'Edit items, prices and order details — does not deduct website stock' ?></p>
            <?php else: ?>
            <h2 class="font-bold text-gray-800 text-lg"><i class="fas fa-cart-plus text-brand-600 mr-1"></i> <?= $th ? 'สร้างคำสั่งซื้อด้วยมือ' : 'New Manual Order' ?></h2>
            <p class="text-xs text-gray-400"><?= $th ? 'สำหรับออเดอร์จากช่องทางอื่น (LINE / WhatsApp / Facebook / ฯลฯ) — ไม่ตัดสต็อกเว็บ' : 'For orders from other channels (LINE / WhatsApp / Facebook / etc.) — does not deduct website stock' ?></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
    <div class="mb-4 bg-red-50 border border-red-200 text-red-700 rounded-xl px-4 py-3 text-sm">
        <i class="fas fa-exclamation-circle mr-1"></i>
        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.swalError) swalError(<?= json_encode(implode('<br>', array_map('htmlspecialchars', $errors)), JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($th ? 'บันทึกไม่สำเร็จ' : 'Could not save', JSON_UNESCAPED_UNICODE) ?>);
    });
    </script>
    <?php endif; ?>

    <form method="POST" id="order-form" class="space-y-5">
        <?php csrf_field(); ?>
        <input type="hidden" name="create_order" value="1">
        <?php if ($isEdit): ?><input type="hidden" name="edit_order_id" value="<?= (int) $editId ?>"><?php endif; ?>
        <input type="hidden" name="customer_id" id="customer_id" value="<?= (int) ($old['customer_id'] ?? 0) ?>">

        <!-- Source -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                <div class="w-8 h-8 bg-indigo-100 rounded-lg flex items-center justify-center"><i class="fas fa-satellite-dish text-indigo-600 text-xs"></i></div>
                <?= $th ? 'แหล่งที่มา' : 'Source' ?>
            </h3>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'ช่องทาง' : 'Channel' ?></label>
                    <select name="source_channel" class="<?= $inputCls ?>">
                        <?php foreach ($channels as $key => $c): if ($key === 'online') continue; ?>
                        <option value="<?= $key ?>" <?= ($old['source_channel'] ?? 'line') === $key ? 'selected' : '' ?>><?= $c['label'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'อ้างอิง (ลิงก์แชต / สกรีนช็อต)' : 'Reference (chat link / screenshot)' ?></label>
                    <input type="text" name="source_reference" value="<?= htmlspecialchars($old['source_reference'] ?? '') ?>" class="<?= $inputCls ?>" placeholder="https://...">
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'สาขา' : 'Branch' ?></label>
                    <select name="branch_code" class="<?= $inputCls ?>">
                        <option value="main" <?= ($old['branch_code'] ?? 'main') === 'main' ? 'selected' : '' ?>>Main site</option>
                        <option value="ptn" <?= ($old['branch_code'] ?? '') === 'ptn' ? 'selected' : '' ?>>PTN (Pratunam)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Customer -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-user text-blue-600 text-xs"></i></div>
                <?= $th ? 'ลูกค้า' : 'Customer' ?>
            </h3>
            <div class="relative mb-4">
                <label class="<?= $labelCls ?>"><?= $th ? 'ค้นหาลูกค้าที่มีอยู่' : 'Search existing customer' ?></label>
                <i class="fas fa-search absolute left-3 top-[34px] text-gray-400 text-sm"></i>
                <input type="text" id="customer-search" autocomplete="off" class="<?= $inputCls ?> pl-9" placeholder="<?= $th ? 'พิมพ์ชื่อ / เบอร์ / อีเมล...' : 'Type name / phone / email...' ?>">
                <div id="customer-results" class="hidden absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-64 overflow-y-auto"></div>
                <div id="customer-selected" class="hidden mt-2 text-xs bg-blue-50 text-blue-700 rounded-lg px-3 py-2 flex items-center justify-between">
                    <span id="customer-selected-label"></span>
                    <button type="button" id="customer-clear" class="text-blue-500 hover:text-blue-800"><i class="fas fa-times"></i> <?= $th ? 'ล้าง' : 'Clear' ?></button>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'ชื่อ' : 'Name' ?> <span class="text-red-500">*</span></label>
                    <input type="text" name="customer_name" id="customer_name" value="<?= htmlspecialchars($old['customer_name'] ?? '') ?>" class="<?= $inputCls ?>" required>
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'เบอร์โทร' : 'Phone' ?></label>
                    <input type="text" name="customer_phone" id="customer_phone" value="<?= htmlspecialchars($old['customer_phone'] ?? '') ?>" class="<?= $inputCls ?>">
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'อีเมล' : 'Email' ?></label>
                    <input type="email" name="customer_email" id="customer_email" value="<?= htmlspecialchars($old['customer_email'] ?? '') ?>" class="<?= $inputCls ?>">
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'ประเทศ' : 'Country' ?></label>
                    <input type="text" name="shipping_country" id="shipping_country" value="<?= htmlspecialchars($old['shipping_country'] ?? '') ?>" class="<?= $inputCls ?>" placeholder="Thailand">
                </div>
                <div class="lg:col-span-2">
                    <label class="<?= $labelCls ?>"><?= $th ? 'ที่อยู่จัดส่ง' : 'Shipping address' ?></label>
                    <input type="text" name="shipping_address" id="shipping_address" value="<?= htmlspecialchars($old['shipping_address'] ?? '') ?>" class="<?= $inputCls ?>">
                </div>
            </div>
            <label class="inline-flex items-center gap-2 mt-3 text-sm text-gray-600 cursor-pointer">
                <input type="checkbox" name="save_as_customer" value="1" class="rounded border-gray-300 text-brand-600 focus:ring-brand-600" <?= !empty($old['save_as_customer']) ? 'checked' : '' ?>>
                <?= $th ? 'บันทึกเป็นลูกค้าใหม่ (ต้องมีอีเมล)' : 'Save as new customer (email required)' ?>
            </label>
        </div>

        <!-- Items -->
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm">
                    <div class="w-8 h-8 bg-brand-100 rounded-lg flex items-center justify-center"><i class="fas fa-box text-brand-600 text-xs"></i></div>
                    <?= $th ? 'สินค้า' : 'Items' ?>
                </h3>
            </div>
            <div class="relative mb-4">
                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
                <input type="text" id="product-search" autocomplete="off" class="<?= $inputCls ?> pl-9" placeholder="<?= $th ? 'ค้นหาสินค้าเพื่อเพิ่ม...' : 'Search product to add...' ?>">
                <div id="product-results" class="hidden absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-y-auto"></div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-500">
                        <tr>
                            <th class="text-left px-3 py-2 font-medium"><?= $th ? 'สินค้า' : 'Product' ?></th>
                            <th class="text-center px-3 py-2 font-medium w-20"><?= $th ? 'จำนวน' : 'Qty' ?></th>
                            <th class="text-right px-3 py-2 font-medium w-24"><?= $th ? 'ราคาเดิม' : 'Orig.' ?></th>
                            <th class="text-right px-3 py-2 font-medium w-28"><?= $th ? 'ราคาใช้' : 'Price' ?></th>
                            <th class="text-right px-3 py-2 font-medium w-28"><?= $th ? 'รวม' : 'Subtotal' ?></th>
                            <th class="w-10"></th>
                        </tr>
                    </thead>
                    <tbody id="items-body" class="divide-y divide-gray-100">
                        <tr id="items-empty"><td colspan="6" class="px-3 py-8 text-center text-gray-400"><i class="fas fa-box-open text-2xl block mb-2 text-gray-300"></i><?= $th ? 'ยังไม่มีสินค้า — ค้นหาด้านบนเพื่อเพิ่ม' : 'No items yet — search above to add' ?></td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Totals + Status -->
        <div class="grid lg:grid-cols-2 gap-5">
            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-calculator text-green-600 text-xs"></i></div>
                    <?= $th ? 'ยอดรวม' : 'Totals' ?>
                </h3>
                <div class="space-y-3">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500"><?= $th ? 'ยอดสินค้า' : 'Subtotal' ?></span>
                        <span class="font-semibold text-gray-800">฿<span id="subtotal-display">0</span></span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="<?= $labelCls ?>"><?= $th ? 'ค่าส่ง (฿)' : 'Shipping (฿)' ?></label>
                            <input type="number" step="0.01" min="0" name="shipping_cost" id="shipping_cost" value="<?= htmlspecialchars($old['shipping_cost'] ?? '0') ?>" class="<?= $inputCls ?> text-right">
                        </div>
                        <div>
                            <label class="<?= $labelCls ?>"><?= $th ? 'ส่วนลด (฿)' : 'Discount (฿)' ?></label>
                            <input type="number" step="0.01" min="0" name="discount" id="discount" value="<?= htmlspecialchars($old['discount'] ?? '0') ?>" class="<?= $inputCls ?> text-right">
                        </div>
                    </div>
                    <div>
                        <label class="<?= $labelCls ?>"><?= $th ? 'เหตุผลส่วนลด' : 'Discount reason' ?></label>
                        <input type="text" name="manual_discount_reason" value="<?= htmlspecialchars($old['manual_discount_reason'] ?? '') ?>" class="<?= $inputCls ?>" placeholder="<?= $th ? 'เช่น โปรหน้าร้าน' : 'e.g. in-store promo' ?>">
                    </div>
                    <div class="flex items-center justify-between pt-3 border-t border-gray-100">
                        <span class="font-black text-gray-800 text-lg"><?= $th ? 'รวมทั้งสิ้น' : 'TOTAL' ?></span>
                        <span class="font-black text-brand-700 text-xl">฿<span id="total-display">0</span></span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2 text-sm">
                    <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center"><i class="fas fa-clipboard-check text-orange-600 text-xs"></i></div>
                    <?= $th ? 'สถานะ & หมายเหตุ' : 'Status & Notes' ?>
                </h3>
                <div class="grid grid-cols-2 gap-3 mb-3">
                    <div>
                        <label class="<?= $labelCls ?>"><?= $th ? 'สถานะออเดอร์' : 'Order status' ?></label>
                        <select name="status" class="<?= $inputCls ?>">
                            <?php foreach (['pending','confirmed','processing','shipped','delivered','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($old['status'] ?? 'confirmed') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $labelCls ?>"><?= $th ? 'สถานะชำระเงิน' : 'Payment status' ?></label>
                        <select name="payment_status" class="<?= $inputCls ?>">
                            <?php foreach (['pending','paid','failed','refunded'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($old['payment_status'] ?? 'pending') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $labelCls ?>"><?= $th ? 'วิธีชำระเงิน' : 'Payment method' ?></label>
                        <?php
                        $payMethods = [
                            'cash'        => $th ? 'เงินสด (Cash)' : 'Cash',
                            'transfer'    => $th ? 'โอนเงิน (Transfer)' : 'Bank Transfer',
                            'credit_card' => $th ? 'บัตรเครดิต (Credit Card)' : 'Credit Card',
                            'promptpay'   => $th ? 'พร้อมเพย์ (PromptPay)' : 'PromptPay',
                            'qr'          => 'QR Code',
                        ];
                        $curPay = $old['payment_method'] ?? 'cash';
                        ?>
                        <select name="payment_method" class="<?= $inputCls ?>">
                            <?php foreach ($payMethods as $pmKey => $pmLabel): ?>
                            <option value="<?= $pmKey ?>" <?= $curPay === $pmKey ? 'selected' : '' ?>><?= htmlspecialchars($pmLabel) ?></option>
                            <?php endforeach; ?>
                            <?php if ($curPay !== '' && !isset($payMethods[$curPay])): ?>
                            <option value="<?= htmlspecialchars($curPay) ?>" selected><?= htmlspecialchars($curPay) ?></option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div>
                        <label class="<?= $labelCls ?>"><?= $th ? 'เลขพัสดุ' : 'Tracking' ?></label>
                        <input type="text" name="tracking_number" value="<?= htmlspecialchars($old['tracking_number'] ?? '') ?>" class="<?= $inputCls ?>">
                    </div>
                </div>
                <div>
                    <label class="<?= $labelCls ?>"><?= $th ? 'หมายเหตุ / ข้อความอ้างอิง' : 'Notes / reference' ?></label>
                    <textarea name="notes" rows="3" class="<?= $inputCls ?>"><?= htmlspecialchars($old['notes'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pb-8">
            <a href="orders.php" class="px-5 py-2.5 rounded-xl text-sm font-medium text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 transition"><?= $th ? 'ยกเลิก' : 'Cancel' ?></a>
            <button type="submit" class="px-6 py-2.5 rounded-xl text-sm font-bold bg-brand-600 hover:bg-brand-700 text-white shadow transition">
                <i class="fas fa-save mr-1"></i> <?= $isEdit ? ($th ? 'บันทึกการแก้ไข' : 'Save Changes') : ($th ? 'บันทึก Order' : 'Save Order') ?>
            </button>
        </div>
    </form>
</div>

<script>
(function () {
    const fmt = (n) => Number(n || 0).toLocaleString('en-US', { maximumFractionDigits: 2 });
    const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    const itemsBody = document.getElementById('items-body');
    const itemsEmpty = document.getElementById('items-empty');
    let rowSeq = 0;

    function recalc() {
        let subtotal = 0;
        itemsBody.querySelectorAll('tr[data-row]').forEach((tr) => {
            const qty = parseFloat(tr.querySelector('.it-qty').value) || 0;
            const price = parseFloat(tr.querySelector('.it-price').value) || 0;
            const line = qty * price;
            tr.querySelector('.it-sub').textContent = fmt(line);
            subtotal += line;
        });
        const shipping = parseFloat(document.getElementById('shipping_cost').value) || 0;
        const discount = parseFloat(document.getElementById('discount').value) || 0;
        document.getElementById('subtotal-display').textContent = fmt(subtotal);
        document.getElementById('total-display').textContent = fmt(Math.max(0, subtotal + shipping - discount));
        itemsEmpty.style.display = itemsBody.querySelectorAll('tr[data-row]').length ? 'none' : '';
    }

    function addItem(p, opts) {
        opts = opts || {};
        // Avoid duplicate product rows — bump qty instead.
        const existing = itemsBody.querySelector('tr[data-pid="' + p.id + '"]');
        if (existing) {
            const q = existing.querySelector('.it-qty');
            q.value = (parseInt(q.value) || 0) + (opts.qty ? parseInt(opts.qty) : 1);
            recalc();
            return;
        }
        const usedPrice = (opts.used !== undefined && opts.used !== null) ? opts.used : p.price;
        const qtyVal = opts.qty ? parseInt(opts.qty) : 1;
        const i = rowSeq++;
        const tr = document.createElement('tr');
        tr.setAttribute('data-row', i);
        tr.setAttribute('data-pid', p.id);
        tr.className = 'align-top';
        tr.innerHTML = `
            <td class="px-3 py-2">
                <div class="font-medium text-gray-800">${escapeHtml(p.name)}</div>
                ${p.sku ? '<div class="text-[11px] text-gray-400">' + escapeHtml(p.sku) + '</div>' : ''}
                <input type="hidden" name="item_product_id[]" value="${p.id}">
                <input type="hidden" name="item_product_name[]" value="${escapeAttr(p.name)}">
                <input type="hidden" name="item_sku[]" value="${escapeAttr(p.sku || '')}">
                <input type="hidden" name="item_price_original[]" value="${p.price}">
                <div class="it-reason-wrap hidden mt-1">
                    <input type="text" name="item_reason[]" class="w-full border border-amber-300 bg-amber-50 rounded px-2 py-1 text-[11px]">
                </div>
            </td>
            <td class="px-3 py-2 text-center">
                <input type="number" name="item_qty[]" min="1" value="${qtyVal}" class="it-qty w-16 border border-gray-200 rounded px-2 py-1 text-sm text-center">
            </td>
            <td class="px-3 py-2 text-right text-gray-400 it-orig">฿${fmt(p.price)}</td>
            <td class="px-3 py-2 text-right">
                <input type="number" step="0.01" min="0" name="item_price[]" value="${usedPrice}" class="it-price w-24 border border-gray-200 rounded px-2 py-1 text-sm text-right">
            </td>
            <td class="px-3 py-2 text-right font-semibold text-gray-800">฿<span class="it-sub">0</span></td>
            <td class="px-3 py-2 text-center">
                <button type="button" class="it-remove text-gray-300 hover:text-red-500"><i class="fas fa-trash-alt"></i></button>
            </td>`;
        tr.querySelector('.it-reason-wrap input').placeholder = window.__reasonPh || 'reason for price change';
        itemsBody.appendChild(tr);

        const reasonWrap = tr.querySelector('.it-reason-wrap');
        const reasonInput = reasonWrap.querySelector('input');
        const origField = tr.querySelector('input[name="item_price_original[]"]');
        const priceInput = tr.querySelector('.it-price');

        function syncReason() {
            const changed = parseFloat(priceInput.value) !== parseFloat(origField.value);
            reasonWrap.classList.toggle('hidden', !changed);
            priceInput.classList.toggle('bg-amber-50', changed);
            priceInput.classList.toggle('border-amber-400', changed);
            if (!changed) { reasonInput.value = ''; }
        }
        priceInput.addEventListener('input', () => { syncReason(); recalc(); });
        tr.querySelector('.it-qty').addEventListener('input', recalc);
        tr.querySelector('.it-remove').addEventListener('click', () => { tr.remove(); recalc(); });

        // Prefill the override reason (edit mode) then sync visibility.
        if (opts.reason) { reasonInput.value = opts.reason; }
        syncReason();
        if (opts.reason) { reasonWrap.classList.remove('hidden'); reasonInput.value = opts.reason; }
        recalc();
    }

    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }
    function escapeAttr(s) { return String(s).replace(/"/g, '&quot;'); }

    window.__reasonPh = <?= json_encode($th ? 'เหตุผลที่ปรับราคา' : 'reason for price change', JSON_UNESCAPED_UNICODE) ?>;

    // ---- Product search ----
    const pSearch = document.getElementById('product-search');
    const pResults = document.getElementById('product-results');
    const runProductSearch = debounce(function () {
        const q = pSearch.value.trim();
        if (q.length < 1) { pResults.classList.add('hidden'); return; }
        fetch('order-product-search.php?q=' + encodeURIComponent(q))
            .then((r) => r.json())
            .then((j) => {
                if (!j.ok) return;
                if (!j.data.length) { pResults.innerHTML = '<div class="px-3 py-3 text-sm text-gray-400"><?= $th ? 'ไม่พบสินค้า' : 'No products found' ?></div>'; pResults.classList.remove('hidden'); return; }
                pResults.innerHTML = j.data.map((p) =>
                    '<button type="button" class="w-full text-left px-3 py-2 hover:bg-brand-50 flex items-center justify-between gap-2 border-b border-gray-50" ' +
                    'data-p="' + escapeAttr(JSON.stringify(p)) + '">' +
                    '<span class="text-sm text-gray-700">' + escapeHtml(p.name) + (p.sku ? ' <span class="text-[11px] text-gray-400">' + escapeHtml(p.sku) + '</span>' : '') + '</span>' +
                    '<span class="text-xs font-semibold text-brand-700 whitespace-nowrap">฿' + fmt(p.price) + '</span></button>'
                ).join('');
                pResults.classList.remove('hidden');
            });
    }, 250);
    pSearch.addEventListener('input', runProductSearch);
    pResults.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-p]');
        if (!btn) return;
        addItem(JSON.parse(btn.getAttribute('data-p')));
        pSearch.value = '';
        pResults.classList.add('hidden');
        pSearch.focus();
    });

    // ---- Customer search ----
    const cSearch = document.getElementById('customer-search');
    const cResults = document.getElementById('customer-results');
    const cSelected = document.getElementById('customer-selected');
    const cSelectedLabel = document.getElementById('customer-selected-label');
    const runCustomerSearch = debounce(function () {
        const q = cSearch.value.trim();
        if (q.length < 1) { cResults.classList.add('hidden'); return; }
        fetch('customer-search.php?q=' + encodeURIComponent(q))
            .then((r) => r.json())
            .then((j) => {
                if (!j.ok) return;
                if (!j.data.length) { cResults.innerHTML = '<div class="px-3 py-3 text-sm text-gray-400"><?= $th ? 'ไม่พบลูกค้า' : 'No customers found' ?></div>'; cResults.classList.remove('hidden'); return; }
                cResults.innerHTML = j.data.map((c) =>
                    '<button type="button" class="w-full text-left px-3 py-2 hover:bg-blue-50 border-b border-gray-50" data-c="' + escapeAttr(JSON.stringify(c)) + '">' +
                    '<div class="text-sm text-gray-700">' + escapeHtml(c.name || '-') + '</div>' +
                    '<div class="text-[11px] text-gray-400">' + escapeHtml([c.phone, c.email].filter(Boolean).join(' · ')) + '</div></button>'
                ).join('');
                cResults.classList.remove('hidden');
            });
    }, 250);
    cSearch.addEventListener('input', runCustomerSearch);
    cResults.addEventListener('click', function (e) {
        const btn = e.target.closest('button[data-c]');
        if (!btn) return;
        const c = JSON.parse(btn.getAttribute('data-c'));
        document.getElementById('customer_id').value = c.id;
        document.getElementById('customer_name').value = c.name || '';
        document.getElementById('customer_phone').value = c.phone || '';
        document.getElementById('customer_email').value = c.email || '';
        document.getElementById('shipping_country').value = c.country || '';
        document.getElementById('shipping_address').value = c.address || '';
        cSelectedLabel.textContent = (window.__custLabel || 'Linked: ') + (c.name || '');
        cSelected.classList.remove('hidden');
        cSearch.value = '';
        cResults.classList.add('hidden');
    });
    window.__custLabel = <?= json_encode($th ? 'ผูกกับลูกค้า: ' : 'Linked customer: ', JSON_UNESCAPED_UNICODE) ?>;
    document.getElementById('customer-clear').addEventListener('click', function () {
        document.getElementById('customer_id').value = 0;
        cSelected.classList.add('hidden');
    });

    document.addEventListener('click', function (e) {
        if (!pSearch.contains(e.target) && !pResults.contains(e.target)) pResults.classList.add('hidden');
        if (!cSearch.contains(e.target) && !cResults.contains(e.target)) cResults.classList.add('hidden');
    });

    document.getElementById('shipping_cost').addEventListener('input', recalc);
    document.getElementById('discount').addEventListener('input', recalc);

    let __submitting = false;
    document.getElementById('order-form').addEventListener('submit', function (e) {
        if (!itemsBody.querySelectorAll('tr[data-row]').length) {
            e.preventDefault();
            if (window.swalError) {
                swalError(<?= json_encode($th ? 'กรุณาเพิ่มสินค้าอย่างน้อย 1 รายการ' : 'Please add at least one product.', JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($th ? 'ยังไม่มีสินค้า' : 'No items', JSON_UNESCAPED_UNICODE) ?>);
            } else {
                alert(<?= json_encode($th ? 'กรุณาเพิ่มสินค้าอย่างน้อย 1 รายการ' : 'Please add at least one product.', JSON_UNESCAPED_UNICODE) ?>);
            }
            return;
        }
        const name = document.getElementById('customer_name');
        if (name && name.value.trim() === '') {
            e.preventDefault();
            if (window.swalError) {
                swalError(<?= json_encode($th ? 'กรุณากรอกชื่อลูกค้า' : 'Customer name is required.', JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($th ? 'ข้อมูลไม่ครบ' : 'Missing info', JSON_UNESCAPED_UNICODE) ?>);
            }
            name.focus();
            return;
        }
        if (__submitting) { e.preventDefault(); return; }
        __submitting = true;
    });

    // Prefill items when editing an existing order.
    const editItems = <?= json_encode($editItems, JSON_UNESCAPED_UNICODE) ?>;
    if (Array.isArray(editItems) && editItems.length) {
        editItems.forEach(function (it) {
            addItem({ id: it.id, name: it.name, sku: it.sku, price: it.price }, { qty: it.qty, used: it.used, reason: it.reason });
        });
    }

    recalc();
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
