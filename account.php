<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';

if (isset($_GET['logout'])) { logoutCustomer(); redirect(baseUrl() . '/'); }
if (!isLoggedIn()) redirect(baseUrl() . '/login.php');

$customer = getCustomer();
$orders = getCustomerOrders();
$pageTitle = t('my_profile');
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto px-4 py-6 md:py-8">

    <!-- MOBILE: Profile header card (Stitch red) -->
    <div class="md:hidden -mx-4 mb-5">
        <div class="bg-gradient-to-r from-[#E30613] to-[#b8070f] text-white px-5 pt-5 pb-14 relative">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 bg-white/20 rounded-full flex items-center justify-center ring-2 ring-white/40 flex-shrink-0">
                    <span class="text-white font-extrabold text-2xl"><?= strtoupper(substr($customer['first_name'], 0, 1)) ?></span>
                </div>
                <div class="flex-1 min-w-0">
                    <div class="font-heading font-extrabold text-lg leading-tight truncate"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></div>
                    <div class="text-white/80 text-xs mt-0.5 truncate"><?= e($customer['email']) ?></div>
                    <div class="text-white/60 text-[10px] mt-0.5">Member since <?= date('M Y', strtotime($customer['created_at'])) ?></div>
                </div>
            </div>
            <a href="<?= baseUrl() ?>/account.php#edit-profile"
               class="absolute right-4 bottom-4 bg-white/20 hover:bg-white/30 text-white text-xs font-semibold px-3 py-1.5 rounded-full border border-white/30 transition">
                <i class="fas fa-pen mr-1 text-[10px]"></i>Edit Profile
            </a>
        </div>
        <!-- Order pipeline 4-icon (Stitch) — overlapping the red card -->
        <div class="mx-3 -mt-9 bg-white rounded-2xl shadow-md border border-gray-100 px-2 py-3">
            <div class="grid grid-cols-4 gap-0">
                <?php
                $pipeline = [
                    ['icon' => 'fas fa-wallet', 'label' => 'To Pay', 'status' => 'pending'],
                    ['icon' => 'fas fa-box', 'label' => 'To Ship', 'status' => 'confirmed'],
                    ['icon' => 'fas fa-truck', 'label' => 'Received', 'status' => 'shipped'],
                    ['icon' => 'fas fa-star', 'label' => 'Review', 'status' => 'delivered'],
                ];
                foreach ($pipeline as $step):
                    $cnt = count(array_filter($orders, fn($o) => $o['status'] === $step['status']));
                ?>
                <a href="<?= baseUrl() ?>/account.php?tab=orders&status=<?= $step['status'] ?>"
                   class="flex flex-col items-center gap-1 py-1 px-1 rounded-xl hover:bg-red-50 active:bg-red-100 transition-colors relative">
                    <div class="relative">
                        <i class="<?= $step['icon'] ?> text-[22px] text-brand-600"></i>
                        <?php if ($cnt > 0): ?>
                        <span class="absolute -top-1.5 -right-2 bg-brand-600 text-white text-[9px] font-bold w-4 h-4 rounded-full flex items-center justify-center"><?= $cnt ?></span>
                        <?php endif; ?>
                    </div>
                    <span class="text-[10px] text-gray-600 font-medium leading-tight text-center"><?= $step['label'] ?></span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="grid md:grid-cols-4 gap-6">
        <!-- Sidebar (desktop only) -->
        <div class="hidden md:block md:col-span-1">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <div class="text-center mb-4">
                    <div class="w-16 h-16 bg-brand-100 rounded-full flex items-center justify-center mx-auto mb-2">
                        <span class="text-brand-600 font-bold text-2xl"><?= strtoupper(substr($customer['first_name'], 0, 1)) ?></span>
                    </div>
                    <div class="font-bold text-gray-800"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></div>
                    <div class="text-xs text-gray-400"><?= e($customer['email']) ?></div>
                </div>
                <nav class="space-y-1 text-sm">
                    <a href="account.php" class="flex items-center gap-2 px-3 py-2 rounded-lg bg-brand-50 text-brand-700 font-semibold"><i class="fas fa-user w-5"></i> <?= t('my_profile') ?></a>
                    <a href="account.php#orders" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-50 text-gray-600"><i class="fas fa-shopping-bag w-5"></i> <?= t('my_orders') ?></a>
                    <a href="order-tracking.php" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-gray-50 text-gray-600"><i class="fas fa-truck w-5"></i> <?= t('order_tracking') ?></a>
                    <hr class="my-2">
                    <a href="?logout=1" class="flex items-center gap-2 px-3 py-2 rounded-lg hover:bg-red-50 text-red-500"><i class="fas fa-sign-out-alt w-5"></i> <?= t('logout') ?></a>
                </nav>
            </div>
        </div>

        <!-- Main content -->
        <div class="md:col-span-3 space-y-6">

            <!-- MOBILE: Quick menu list (Stitch) -->
            <div class="md:hidden bg-white rounded-2xl border border-gray-100 shadow-sm divide-y divide-gray-50">
                <a href="<?= baseUrl() ?>/account.php#orders" class="flex items-center gap-3 px-4 py-3.5 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <span class="w-9 h-9 bg-red-50 rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-shopping-bag text-brand-600"></i></span>
                    <span class="flex-1 text-sm font-medium text-gray-800"><?= t('my_orders') ?></span>
                    <i class="fas fa-chevron-right text-gray-300 text-xs"></i>
                </a>
                <a href="<?= baseUrl() ?>/coupons.php" class="flex items-center gap-3 px-4 py-3.5 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <span class="w-9 h-9 bg-amber-50 rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-ticket text-amber-500"></i></span>
                    <span class="flex-1 text-sm font-medium text-gray-800">My Vouchers</span>
                    <i class="fas fa-chevron-right text-gray-300 text-xs"></i>
                </a>
                <a href="<?= baseUrl() ?>/order-tracking.php" class="flex items-center gap-3 px-4 py-3.5 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <span class="w-9 h-9 bg-blue-50 rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-truck text-blue-500"></i></span>
                    <span class="flex-1 text-sm font-medium text-gray-800"><?= t('order_tracking') ?></span>
                    <i class="fas fa-chevron-right text-gray-300 text-xs"></i>
                </a>
                <a href="<?= baseUrl() ?>/contact.php" class="flex items-center gap-3 px-4 py-3.5 hover:bg-gray-50 active:bg-gray-100 transition-colors">
                    <span class="w-9 h-9 bg-green-50 rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-headset text-green-500"></i></span>
                    <span class="flex-1 text-sm font-medium text-gray-800">Help & Support</span>
                    <i class="fas fa-chevron-right text-gray-300 text-xs"></i>
                </a>
                <a href="<?= baseUrl() ?>/account.php?logout=1" class="flex items-center gap-3 px-4 py-3.5 hover:bg-red-50 active:bg-red-100 transition-colors">
                    <span class="w-9 h-9 bg-red-50 rounded-xl flex items-center justify-center flex-shrink-0"><i class="fas fa-sign-out-alt text-red-500"></i></span>
                    <span class="flex-1 text-sm font-medium text-red-500"><?= t('logout') ?></span>
                    <i class="fas fa-chevron-right text-red-300 text-xs"></i>
                </a>
            </div>

            <!-- Profile Card -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="font-bold text-lg text-gray-800 flex items-center gap-2 mb-4"><i class="fas fa-user text-brand-500"></i> <?= t('my_profile') ?></h2>
                <div class="grid sm:grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-400 text-xs block"><?= t('full_name') ?></span><span class="font-semibold"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></span></div>
                    <div><span class="text-gray-400 text-xs block"><?= t('email') ?></span><span class="font-semibold"><?= e($customer['email']) ?></span></div>
                    <div><span class="text-gray-400 text-xs block"><?= t('phone') ?></span><span class="font-semibold"><?= e($customer['phone'] ?: '-') ?></span></div>
                    <div><span class="text-gray-400 text-xs block"><?= t('country') ?></span><span class="font-semibold"><?= e($customer['country'] ?: '-') ?></span></div>
                    <div><span class="text-gray-400 text-xs block">Member Since</span><span class="font-semibold"><?= date('M j, Y', strtotime($customer['created_at'])) ?></span></div>
                    <div><span class="text-gray-400 text-xs block">Type</span><span class="font-semibold capitalize"><?= e($customer['customer_type']) ?></span></div>
                </div>
            </div>

            <!-- Orders -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6" id="orders">
                <h2 class="font-bold text-lg text-gray-800 flex items-center gap-2 mb-4"><i class="fas fa-shopping-bag text-brand-500"></i> <?= t('my_orders') ?></h2>
                <?php if (empty($orders)): ?>
                <div class="text-center py-10 text-gray-400">
                    <i class="fas fa-inbox text-4xl mb-3 block"></i>
                    <p class="font-medium">No orders yet</p>
                    <a href="<?= baseUrl() ?>/products.php" class="text-brand-600 text-sm font-semibold hover:underline mt-2 inline-block"><?= t('shop_now') ?> →</a>
                </div>
                <?php else: ?>
                <div class="space-y-3">
                    <?php foreach ($orders as $order): 
                        $sc = ['pending'=>'bg-yellow-100 text-yellow-700','confirmed'=>'bg-blue-100 text-blue-700','processing'=>'bg-indigo-100 text-indigo-700','shipped'=>'bg-purple-100 text-purple-700','delivered'=>'bg-green-100 text-green-700','cancelled'=>'bg-red-100 text-red-700'];
                    ?>
                    <div class="border border-gray-100 rounded-xl p-4 hover:border-brand-200 transition">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div>
                                <span class="font-bold text-sm text-gray-800">#<?= e($order['order_number']) ?></span>
                                <span class="text-xs text-gray-400 ml-2"><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?= $sc[$order['status']] ?? 'bg-gray-100' ?>"><?= t($order['status']) ?></span>
                                <span class="font-bold text-brand-600">฿<?= number_format($order['total']) ?></span>
                            </div>
                        </div>
                        <div class="flex items-center gap-3">
                            <a href="<?= baseUrl() ?>/order-tracking.php?order=<?= urlencode($order['order_number']) ?>" class="text-brand-600 text-xs font-semibold hover:underline flex items-center gap-1"><i class="fas fa-truck"></i> <?= t('order_tracking') ?></a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
