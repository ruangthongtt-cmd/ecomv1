<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
require_once __DIR__ . '/includes/payments/PaymentGatewayManager.php';
$pageTitle = t('checkout');

syncCartWithStock();
$cartItems = getCartItems();
$cartTotals = calculateCartTotals();
if (empty($cartItems)) {
    redirect(baseUrl() . '/cart.php');
}

if (!isLoggedIn()) {
    redirect(baseUrl() . '/login.php?redirect=' . urlencode('checkout.php'));
}

customers_ensure_contact_columns();
orders_ensure_delivery_columns();
$customer = getCustomer();
$contactOptions = order_preferred_contact_options();

$shippingZones = getShippingZones();
$errors = [];
$couponData = getSessionCoupon();
$couponDiscount = $couponData ? $couponData['discount'] : 0;
$checkoutCountry = trim($_POST['country'] ?? ($customer['country'] ?? 'Thailand'));
$deliveryType = order_normalize_delivery_type($_POST['delivery_type'] ?? order_default_delivery_type($checkoutCountry));
$isInternationalCheckout = order_uses_international_flow($checkoutCountry, $deliveryType);
$isHotelCheckout = $deliveryType === 'hotel';
$preferredContact = order_normalize_preferred_contact($_POST['preferred_contact'] ?? ($customer['preferred_contact'] ?? 'email'));
$deliveryTypeOptions = order_delivery_type_options();
$filteredShippingZones = order_shipping_zones_for_delivery($deliveryType, $shippingZones);
$hotelName = trim($_POST['hotel_name'] ?? '');
$hotelCheckIn = trim($_POST['hotel_check_in'] ?? '');
$hotelRoom = trim($_POST['hotel_room'] ?? '');
$basePaymentOptions = [
    'qr_code' => [
        'enabled' => setting('payment_qr_enabled', '1') === '1',
        'label' => t('qr_code'),
        'subtitle' => 'PromptPay / Mobile Banking',
        'icon' => 'fas fa-qrcode',
        'box' => 'bg-brand-100',
        'color' => 'text-brand-600',
    ],
    'bank_transfer' => [
        'enabled' => setting('payment_bank_enabled', '1') === '1',
        'label' => t('bank_transfer'),
        'subtitle' => trim(setting('payment_bank_name', '')) !== '' ? setting('payment_bank_name') : 'Direct bank transfer',
        'icon' => 'fas fa-university',
        'box' => 'bg-blue-100',
        'color' => 'text-blue-600',
    ],
    'credit_card' => [
        'enabled' => setting('payment_credit_enabled', '1') === '1',
        'label' => t('credit_card'),
        'subtitle' => 'Visa / Mastercard / JCB',
        'icon' => 'fab fa-cc-visa',
        'box' => 'bg-purple-100',
        'color' => 'text-purple-600',
    ],
    'cod' => [
        'enabled' => setting('payment_cod_enabled', '1') === '1',
        'label' => t('cod'),
        'subtitle' => 'Thailand only',
        'icon' => 'fas fa-money-bill-wave',
        'box' => 'bg-green-100',
        'color' => 'text-green-600',
    ],
    'payment_gateway' => [
        'enabled' => payment_gateway_enabled(),
        'label' => 'Payment Gateway',
        'subtitle' => strtoupper(payment_gateway_provider()) . ' / ' . ucfirst(payment_gateway_mode()),
        'icon' => 'fas fa-shield-halved',
        'box' => 'bg-slate-100',
        'color' => 'text-slate-600',
    ],
];
$paymentOptions = order_payment_options_for_checkout($checkoutCountry, $deliveryType, $basePaymentOptions);
$enabledPaymentOptions = array_filter($paymentOptions, static fn ($opt) => !empty($opt['enabled']));
$enabledPaymentMethods = array_keys($enabledPaymentOptions);
$displayPaymentOptions = array_filter($basePaymentOptions, static fn ($opt) => !empty($opt['enabled']));
$intlPaymentSample = order_payment_options_for_checkout('UAE', 'international', $basePaymentOptions);
if (isset($intlPaymentSample['pending_contact'])) {
    $displayPaymentOptions['pending_contact'] = $intlPaymentSample['pending_contact'];
}
$displayPaymentMethods = array_keys($displayPaymentOptions);
$selectedPaymentMethod = $_POST['payment_method'] ?? '';
if ($selectedPaymentMethod === '' || !in_array($selectedPaymentMethod, $enabledPaymentMethods, true)) {
    $selectedPaymentMethod = $isInternationalCheckout
        ? (in_array('pending_contact', $enabledPaymentMethods, true) ? 'pending_contact' : ($enabledPaymentMethods[0] ?? ''))
        : ($enabledPaymentMethods[0] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'postal' => trim($_POST['postal'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'delivery_type' => order_normalize_delivery_type($_POST['delivery_type'] ?? 'home'),
        'hotel_name' => trim($_POST['hotel_name'] ?? ''),
        'hotel_check_in' => trim($_POST['hotel_check_in'] ?? ''),
        'hotel_room' => trim($_POST['hotel_room'] ?? ''),
        'shipping_zone_id' => intval($_POST['shipping_zone_id'] ?? 0),
        'payment_method' => $_POST['payment_method'] ?? '',
        'notes' => trim($_POST['notes'] ?? ''),
        'preferred_contact' => order_normalize_preferred_contact($_POST['preferred_contact'] ?? 'email'),
    ];
    $checkoutCountry = $data['country'] !== '' ? $data['country'] : 'Thailand';
    $deliveryType = order_normalize_delivery_type($data['delivery_type'] ?? order_default_delivery_type($checkoutCountry));
    $data['delivery_type'] = $deliveryType;
    $isInternationalCheckout = order_uses_international_flow($checkoutCountry, $deliveryType);
    $isHotelCheckout = $deliveryType === 'hotel';
    $filteredShippingZones = order_shipping_zones_for_delivery($deliveryType, $shippingZones);
    $paymentOptions = order_payment_options_for_checkout($checkoutCountry, $deliveryType, $basePaymentOptions);
    $enabledPaymentOptions = array_filter($paymentOptions, static fn ($opt) => !empty($opt['enabled']));
    $enabledPaymentMethods = array_keys($enabledPaymentOptions);
    if (empty($data['name'])) $errors[] = 'Name required';
    if (empty($data['email'])) $errors[] = 'Email required';
    if (empty($data['phone'])) $errors[] = 'Phone number is required';
    if (empty($data['address'])) $errors[] = 'Address required';
    if ($deliveryType === 'hotel' && empty($data['hotel_name'])) {
        $errors[] = 'Hotel name is required for hotel delivery';
    }
    if ($deliveryType === 'international' && !order_is_international($checkoutCountry)) {
        $errors[] = 'Please enter your destination country for international shipping';
    }
    if ($deliveryType !== 'international' && order_is_international($checkoutCountry)) {
        $errors[] = 'For addresses outside Thailand, please select "Ship internationally"';
    }
    if (empty($enabledPaymentMethods)) {
        $errors[] = 'No payment methods are currently enabled.';
    } elseif (!in_array($data['payment_method'], $enabledPaymentMethods, true)) {
        $errors[] = 'Selected payment method is not available.';
    }

    if (empty($errors) && !csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid session. Please refresh the page and try again.';
    }

    if (empty($errors)) {
        syncCartWithStock();
        $cartItems = getCartItems();
        $cartTotals = calculateCartTotals();
        if (empty($cartItems)) {
            redirect(baseUrl() . '/cart.php');
        }

        $couponData = getSessionCoupon();
        $couponDiscount = $couponData ? $couponData['discount'] : 0;
        $shippingCost = calculateShipping($data['shipping_zone_id'], $cartTotals['total']);
        $orderNumber = generateOrderNumber();
        $cartTotals['coupon_discount'] = $couponDiscount;
        $cartTotals['coupon_code'] = $couponData ? $couponData['coupon']['code'] : null;
        $total = $cartTotals['total'] - $couponDiscount + $shippingCost;
        $customerId = (int) $_SESSION['customer_id'];

        $orderResult = createOrder($orderNumber, $customerId, $data, $cartItems, $cartTotals, $shippingCost);
        if (!empty($orderResult['ok'])) {
            $gatewayRedirect = null;
            if (($data['payment_method'] ?? '') === 'payment_gateway') {
                $orderForGateway = [
                    'id' => (int) ($orderResult['order_id'] ?? 0),
                    'order_number' => $orderResult['order_number'] ?? $orderNumber,
                    'total' => $total,
                    'customer_name' => $data['name'],
                    'customer_email' => $data['email'],
                ];
                try {
                    $provider = payment_gateway_provider();
                    $tx = create_payment_transaction($orderForGateway, $provider, 'gateway');
                    if ($tx) {
                        $gateway = PaymentGatewayManager::provider($provider);
                        $session = $gateway->createPaymentSession($orderForGateway, $tx);
                        update_payment_transaction_status((int) $tx['id'], $session['status'] ?? 'pending', [
                            'response_payload' => $session['response_payload'] ?? $session,
                        ]);
                        $gatewayRedirect = !empty($session['redirect_url'])
                            ? (string) $session['redirect_url']
                            : baseUrl() . '/payment-return.php?order=' . urlencode((string) $orderForGateway['order_number']) . '&transaction=' . (int) $tx['id'] . '&pending=1';
                    }
                } catch (Throwable $e) {
                    $gatewayRedirect = baseUrl() . '/payment-return.php?order=' . urlencode((string) $orderForGateway['order_number']) . '&pending=1&error=setup';
                }
            }
            if ($couponData) {
                incrementCouponUsage($couponData['coupon']['code']);
            }
            clearCart();
            removeCouponFromSession();
            if ($gatewayRedirect !== null) {
                redirect($gatewayRedirect);
            }
            redirect(baseUrl() . '/order-confirm.php?order=' . urlencode($orderResult['order_number']));
        }
        $errors = array_merge($errors, $orderResult['errors'] ?? ['Order creation failed. Please try again.']);
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-6xl mx-auto px-4 py-6 md:py-8">
    <h1 class="font-heading font-bold text-xl md:text-2xl text-gray-800 flex items-center gap-2 mb-6">
        <i class="fas fa-credit-card text-brand-500"></i> <?= t('checkout') ?>
    </h1>

    <?php if (!empty($errors)): ?>
    <div class="bg-red-50 border border-red-200 text-red-600 rounded-xl p-3 mb-4 text-sm">
        <?php foreach ($errors as $err): ?><div class="flex items-center gap-2"><i class="fas fa-exclamation-circle"></i> <?= e($err) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div id="intl-checkout-banner" class="<?= $isInternationalCheckout ? '' : 'hidden' ?> bg-amber-50 border border-amber-200 text-amber-900 rounded-xl p-4 mb-4 text-sm flex items-start gap-3">
        <i class="fas fa-globe-americas text-amber-600 mt-0.5"></i>
        <div>
            <p class="font-bold mb-1">International shipping</p>
            <p>Our team will contact you within 24–48 hours with shipping cost and payment options. You do not need to pay via PromptPay or COD.</p>
        </div>
    </div>

    <div id="hotel-checkout-banner" class="<?= $isHotelCheckout ? '' : 'hidden' ?> bg-blue-50 border border-blue-200 text-blue-900 rounded-xl p-4 mb-4 text-sm flex items-start gap-3">
        <i class="fas fa-hotel text-blue-600 mt-0.5"></i>
        <div>
            <p class="font-bold mb-1">Hotel delivery in Thailand</p>
            <p>Pay via PromptPay or bank transfer before we deliver to your hotel. Cash on delivery (COD) is not available for hotel addresses.</p>
        </div>
    </div>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="grid md:grid-cols-3 gap-6">
            <!-- Left: Shipping & Payment -->
            <div class="md:col-span-2 space-y-5">

                <!-- Shipping Info -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-map-marker-alt text-brand-500"></i> <?= t('shipping_info_title') ?></h3>

                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-500 mb-2">Delivery type *</label>
                        <div class="grid sm:grid-cols-3 gap-2" id="delivery-type-options">
                            <?php foreach ($deliveryTypeOptions as $dtKey => $dtOpt):
                                $dtSelected = $deliveryType === $dtKey;
                            ?>
                            <label class="delivery-type-option border-2 <?= $dtSelected ? 'border-brand-600 bg-brand-50' : 'border-gray-200 hover:border-brand-300' ?> rounded-xl p-3 cursor-pointer transition block">
                                <input type="radio" name="delivery_type" value="<?= e($dtKey) ?>" <?= $dtSelected ? 'checked' : '' ?> class="hidden delivery-type-radio">
                                <div class="flex items-start gap-2">
                                    <div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center border border-gray-100 flex-shrink-0"><i class="<?= e($dtOpt['icon']) ?> text-brand-600 text-sm"></i></div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs text-gray-800 leading-tight"><?= e($dtOpt['label']) ?></div>
                                        <div class="text-[10px] text-gray-400 mt-0.5 leading-snug"><?= e($dtOpt['subtitle']) ?></div>
                                    </div>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div id="hotel-fields" class="<?= $isHotelCheckout ? '' : 'hidden' ?> grid sm:grid-cols-2 gap-3 mb-3 p-3 bg-blue-50/50 border border-blue-100 rounded-xl">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Hotel name *</label>
                            <input type="text" name="hotel_name" id="hotel-name" value="<?= e($hotelName) ?>" placeholder="e.g. Novotel Bangkok Sukhumvit"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Check-in date</label>
                            <input type="date" name="hotel_check_in" id="hotel-check-in" value="<?= e($hotelCheckIn) ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Room number (optional)</label>
                            <input type="text" name="hotel_room" id="hotel-room" value="<?= e($hotelRoom) ?>" placeholder="e.g. 1204"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('full_name') ?> *</label>
                            <input type="text" name="name" required value="<?= e($customer ? $customer['first_name'] . ' ' . $customer['last_name'] : '') ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('email') ?> *</label>
                            <input type="email" name="email" required value="<?= e($customer['email'] ?? '') ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('phone') ?> *</label>
                            <input type="tel" name="phone" required value="<?= e($_POST['phone'] ?? ($customer['phone'] ?? '')) ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Preferred contact</label>
                            <select name="preferred_contact" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                                <?php foreach ($contactOptions as $val => $label): ?>
                                <option value="<?= e($val) ?>" <?= $preferredContact === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-500 mb-1" id="address-label"><?= $isHotelCheckout ? 'Hotel address / area *' : t('address') . ' *' ?></label>
                            <textarea name="address" required rows="2" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100" placeholder="<?= $isHotelCheckout ? 'Street address or area of the hotel' : '' ?>"><?= e($_POST['address'] ?? ($customer['address'] ?? '')) ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">City</label>
                            <input type="text" name="city" value="<?= e($customer['city'] ?? '') ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Postal Code</label>
                            <input type="text" name="postal" value="<?= e($customer['postal_code'] ?? '') ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div id="country-field-wrap">
                            <label class="block text-xs font-semibold text-gray-500 mb-1"><?= t('country') ?></label>
                            <input type="text" name="country" id="checkout-country" value="<?= e($_POST['country'] ?? ($customer['country'] ?? 'Thailand')) ?>"
                                class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 mb-1">Shipping Zone</label>
                            <select name="shipping_zone_id" id="shipping-zone-select" class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                                <?php foreach ($filteredShippingZones as $sz): ?>
                                <option value="<?= $sz['id'] ?>" data-zone-name="<?= e($sz['zone_name']) ?>"><?= e($sz['zone_name']) ?> (฿<?= number_format($sz['base_rate']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-wallet text-brand-500"></i> <?= t('payment_method') ?></h3>
                    <?php if (empty($displayPaymentOptions)): ?>
                    <div class="rounded-xl border border-red-100 bg-red-50 text-red-600 text-sm p-4">
                        No payment methods are currently enabled. Please contact the store.
                    </div>
                    <?php else: ?>
                    <div class="grid sm:grid-cols-2 gap-3" id="payment-options-grid">
                        <?php foreach ($displayPaymentOptions as $methodValue => $method):
                            $isSelected = $methodValue === $selectedPaymentMethod;
                            $initiallyHidden = !in_array($methodValue, $enabledPaymentMethods, true);
                        ?>
                        <label class="payment-option border-2 <?= $isSelected ? 'border-brand-600 bg-brand-50' : 'border-gray-200 hover:border-brand-300' ?> rounded-xl p-4 cursor-pointer transition block <?= $initiallyHidden ? 'hidden' : '' ?>" data-payment-method="<?= e($methodValue) ?>">
                            <input type="radio" name="payment_method" value="<?= e($methodValue) ?>" <?= $isSelected ? 'checked' : '' ?> class="hidden payment-radio">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 <?= e($method['box']) ?> rounded-lg flex items-center justify-center"><i class="<?= e($method['icon']) ?> <?= e($method['color']) ?> text-lg"></i></div>
                                <div>
                                    <div class="font-bold text-sm text-gray-800"><?= e($method['label']) ?></div>
                                    <div class="text-xs text-gray-400"><?= e($method['subtitle']) ?></div>
                                </div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Credit Card Form (shown when credit_card selected) -->
                    <div id="cc-form" class="<?= $selectedPaymentMethod === 'credit_card' ? '' : 'hidden' ?> mt-4 border-t border-gray-100 pt-4">
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Card Number</label>
                                <div class="relative">
                                    <i class="fab fa-cc-visa absolute left-3 top-2.5 text-gray-300 text-lg"></i>
                                    <input type="text" placeholder="1234 5678 9012 3456" maxlength="19"
                                        class="w-full border border-gray-200 rounded-lg pl-10 pr-4 py-2.5 text-sm font-mono" autocomplete="off">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">Expiry Date</label>
                                <input type="text" placeholder="MM/YY" maxlength="5"
                                    class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm font-mono" autocomplete="off">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-500 mb-1">CVV</label>
                                <input type="text" placeholder="123" maxlength="4"
                                    class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm font-mono" autocomplete="off">
                            </div>
                        </div>
                        <p class="text-xs text-gray-300 mt-2 flex items-center gap-1"><i class="fas fa-lock"></i> Secure payment. Your data is encrypted.</p>
                    </div>
                </div>

                <!-- Coupon Code -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <h3 class="font-bold text-gray-800 mb-3 flex items-center gap-2"><i class="fas fa-ticket text-brand-500"></i> <?= t('coupon_code') ?></h3>
                    <div id="coupon-section">
                        <?php if ($couponData): ?>
                        <div id="coupon-applied" class="flex items-center gap-3 bg-green-50 border-2 border-green-200 rounded-xl p-3">
                            <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center flex-shrink-0">
                                <i class="fas fa-check text-white text-lg"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-sm text-green-700"><?= e($couponData['coupon']['code']) ?></div>
                                <div class="text-xs text-green-600"><?= t('discount') ?> <?= $couponData['label'] ?> (-฿<?= number_format($couponData['discount']) ?>)</div>
                            </div>
                            <button type="button" onclick="removeCoupon()" class="text-red-400 hover:text-red-600 text-sm"><i class="fas fa-times-circle text-lg"></i></button>
                        </div>
                        <div id="coupon-input-area" class="hidden">
                        <?php else: ?>
                        <div id="coupon-applied" class="hidden"></div>
                        <div id="coupon-input-area">
                        <?php endif; ?>
                            <div class="flex gap-2">
                                <div class="relative flex-1">
                                    <i class="fas fa-tag absolute left-3 top-3 text-gray-300"></i>
                                    <input type="text" id="coupon-code-input" placeholder="<?= t('enter_coupon') ?>" maxlength="20"
                                        class="w-full border border-gray-200 rounded-lg pl-9 pr-4 py-2.5 text-sm uppercase tracking-wider font-mono focus:border-brand-500 focus:ring-1 focus:ring-brand-100">
                                </div>
                                <button type="button" onclick="applyCoupon()" id="apply-coupon-btn"
                                    class="bg-brand-600 hover:bg-brand-700 text-white px-5 py-2.5 rounded-lg font-semibold text-sm transition flex items-center gap-1.5 whitespace-nowrap">
                                    <i class="fas fa-check"></i> <?= t('apply') ?>
                                </button>
                            </div>
                            <div id="coupon-error" class="hidden text-red-500 text-xs mt-2 flex items-center gap-1"><i class="fas fa-exclamation-circle"></i> <span></span></div>
                            <a href="<?= baseUrl() ?>/coupons.php" class="inline-flex items-center gap-1.5 text-brand-600 text-xs mt-2 hover:underline font-medium">
                                <i class="fas fa-ticket"></i> <?= t('view_available_coupons') ?>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Notes -->
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                    <label class="block text-xs font-semibold text-gray-500 mb-1">Order Notes (optional)</label>
                    <textarea name="notes" rows="2" placeholder="Special delivery instructions..." class="w-full border border-gray-200 rounded-lg px-3.5 py-2.5 text-sm focus:border-brand-500 focus:ring-1 focus:ring-brand-100"></textarea>
                </div>
            </div>

            <!-- Right: Order Summary -->
            <div>
                <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 sticky top-20">
                    <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-receipt text-brand-500"></i> <?= t('order_summary') ?></h3>
                    
                    <div class="space-y-2 mb-4 max-h-60 overflow-y-auto">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="flex gap-3 py-2 border-b border-gray-50">
                            <img src="<?= productImage($item['image']) ?>" class="w-12 h-12 rounded-lg object-cover flex-shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-medium text-gray-700 truncate"><?= e($item['name']) ?></div>
                                <div class="text-xs text-gray-400">× <?= $item['cart_qty'] ?? $item['quantity'] ?? 1 ?></div>
                            </div>
                            <div class="text-sm font-semibold text-gray-800">฿<?= number_format(($item['cart_qty'] ?? $item['quantity'] ?? 1) * $item['price']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="space-y-2 text-sm border-t border-gray-100 pt-3">
                        <div class="flex justify-between text-gray-500">
                            <span><?= t('subtotal') ?></span>
                            <span>฿<?= number_format($cartTotals['subtotal']) ?></span>
                        </div>
                        <?php if ($cartTotals['savings'] > 0): ?>
                        <div class="flex justify-between text-green-600">
                            <span><?= t('savings') ?></span>
                            <span>-฿<?= number_format($cartTotals['savings']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div id="coupon-discount-row" class="<?= $couponDiscount > 0 ? '' : 'hidden' ?> flex justify-between text-green-600 bg-green-50 px-2 py-1 rounded-lg">
                            <span class="flex items-center gap-1"><i class="fas fa-ticket"></i> <?= t('coupon_code') ?></span>
                            <span class="font-bold" id="coupon-discount-amount">-฿<?= number_format($couponDiscount) ?></span>
                        </div>
                        <div class="flex justify-between text-gray-500">
                            <span><?= t('shipping_info') ?></span>
                            <span class="text-xs text-gray-400">Calculated at next step</span>
                        </div>
                        <hr class="my-1">
                        <div class="flex justify-between font-bold text-lg text-gray-800">
                            <span><?= t('total') ?></span>
                            <span class="text-brand-600" id="order-total">฿<?= number_format($cartTotals['total'] - $couponDiscount) ?></span>
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-3 rounded-xl font-bold mt-4 transition shadow-md flex items-center justify-center gap-2">
                        <i class="fas fa-lock"></i> <?= t('place_order') ?>
                    </button>
                    <p class="text-center text-[10px] text-gray-300 mt-2"><i class="fas fa-shield-check mr-0.5"></i> Secure 256-bit SSL encryption</p>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
const intlCountries = ['thailand', 'th', 'ไทย', 'ประเทศไทย'];
const allShippingZones = <?= json_encode(array_map(static fn ($z) => [
    'id' => (int) $z['id'],
    'zone_name' => $z['zone_name'],
    'base_rate' => (float) $z['base_rate'],
    'countries' => $z['countries'] ?? '',
], $shippingZones), JSON_UNESCAPED_UNICODE) ?>;
const paymentHideRules = {
    home: [],
    hotel: ['cod'],
    international: ['cod', 'qr_code', 'credit_card']
};

function isIntlCountry(val) {
    const c = (val || '').trim().toLowerCase();
    return c !== '' && !intlCountries.includes(c);
}

function getDeliveryType() {
    const checked = document.querySelector('.delivery-type-radio:checked');
    return checked ? checked.value : 'home';
}

function filterZonesForDelivery(type) {
    if (type === 'international') {
        const f = allShippingZones.filter(z => {
            const n = (z.zone_name || '').toLowerCase();
            const c = (z.countries || '').toLowerCase();
            return !n.includes('thailand') && !c.includes('thailand');
        });
        return f.length ? f : allShippingZones;
    }
    const f = allShippingZones.filter(z => {
        const n = (z.zone_name || '').toLowerCase();
        const c = (z.countries || '').toLowerCase();
        return n.includes('thailand') || c.includes('thailand');
    });
    return f.length ? f : allShippingZones;
}

function rebuildZoneSelect(type) {
    const sel = document.getElementById('shipping-zone-select');
    if (!sel) return;
    const zones = filterZonesForDelivery(type);
    const prev = sel.value;
    sel.innerHTML = zones.map(z => `<option value="${z.id}">${z.zone_name} (฿${Number(z.base_rate).toLocaleString()})</option>`).join('');
    if (zones.some(z => String(z.id) === prev)) sel.value = prev;
}

function syncPaymentVisibility() {
    const type = getDeliveryType();
    const countryEl = document.getElementById('checkout-country');
    const isIntl = type === 'international' || isIntlCountry(countryEl?.value || '');
    const hide = isIntl ? paymentHideRules.international : (type === 'hotel' ? paymentHideRules.hotel : paymentHideRules.home);

    document.querySelectorAll('.payment-option[data-payment-method]').forEach(opt => {
        const method = opt.getAttribute('data-payment-method');
        let hidden = hide.includes(method);
        if (method === 'pending_contact') {
            hidden = !isIntl;
        }
        opt.classList.toggle('hidden', hidden);
        const input = opt.querySelector('input');
        if (input) {
            input.disabled = hidden;
            if (hidden && input.checked) input.checked = false;
        }
    });

    const visible = [...document.querySelectorAll('.payment-option[data-payment-method]:not(.hidden) input:not([disabled])')];
    if (visible.length && !visible.some(r => r.checked)) {
        const prefer = isIntl ? visible.find(r => r.value === 'pending_contact') : visible[0];
        (prefer || visible[0]).checked = true;
        (prefer || visible[0]).dispatchEvent(new Event('change'));
    }
}

function syncDeliveryUI() {
    const type = getDeliveryType();
    const countryEl = document.getElementById('checkout-country');
    const intlBanner = document.getElementById('intl-checkout-banner');
    const hotelBanner = document.getElementById('hotel-checkout-banner');
    const hotelFields = document.getElementById('hotel-fields');
    const hotelName = document.getElementById('hotel-name');
    const addressLabel = document.getElementById('address-label');

    if (type === 'international') {
        if (countryEl && isIntlCountry(countryEl.value) === false && countryEl.value.trim().toLowerCase() === 'thailand') {
            countryEl.value = '';
            countryEl.placeholder = 'e.g. UAE, United States';
        }
    } else if (countryEl && (countryEl.value.trim() === '' || isIntlCountry(countryEl.value))) {
        countryEl.value = 'Thailand';
        countryEl.placeholder = '';
    }

    const showIntl = type === 'international' || isIntlCountry(countryEl?.value || '');
    intlBanner?.classList.toggle('hidden', !showIntl);
    hotelBanner?.classList.toggle('hidden', type !== 'hotel');
    hotelFields?.classList.toggle('hidden', type !== 'hotel');
    if (hotelName) hotelName.required = type === 'hotel';
    if (addressLabel) addressLabel.textContent = type === 'hotel' ? 'Hotel address / area *' : '<?= e(t('address')) ?> *';

    document.querySelectorAll('.delivery-type-option').forEach(opt => {
        const radio = opt.querySelector('.delivery-type-radio');
        const on = radio?.checked;
        opt.classList.toggle('border-brand-600', on);
        opt.classList.toggle('bg-brand-50', on);
        opt.classList.toggle('border-gray-200', !on);
    });

    rebuildZoneSelect(type);
    syncPaymentVisibility();
}

document.querySelectorAll('.delivery-type-radio').forEach(radio => {
    radio.addEventListener('change', syncDeliveryUI);
});
document.getElementById('checkout-country')?.addEventListener('input', syncDeliveryUI);
syncDeliveryUI();

document.querySelectorAll('.payment-radio').forEach(radio => {
    radio.addEventListener('change', () => {
        document.querySelectorAll('.payment-option').forEach(opt => { opt.classList.remove('border-brand-600', 'bg-brand-50'); opt.classList.add('border-gray-200'); });
        radio.closest('.payment-option').classList.add('border-brand-600', 'bg-brand-50');
        radio.closest('.payment-option').classList.remove('border-gray-200');
        document.getElementById('cc-form').classList.toggle('hidden', radio.value !== 'credit_card');
    });
});

const baseTotal = <?= $cartTotals['total'] ?>;

async function applyCoupon() {
    const code = document.getElementById('coupon-code-input').value.trim();
    if (!code) return;
    const btn = document.getElementById('apply-coupon-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    const errEl = document.getElementById('coupon-error');
    errEl.classList.add('hidden');

    try {
        const res = await fetch('<?= baseUrl() ?>/api/coupon.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'apply', code: code})
        });
        const data = await res.json();
        if (data.success) {
            document.getElementById('coupon-applied').innerHTML = `
                <div class="flex items-center gap-3 bg-green-50 border-2 border-green-200 rounded-xl p-3">
                    <div class="w-10 h-10 bg-green-500 rounded-lg flex items-center justify-center flex-shrink-0">
                        <i class="fas fa-check text-white text-lg"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="font-bold text-sm text-green-700">${data.coupon_code}</div>
                        <div class="text-xs text-green-600">${data.message}</div>
                    </div>
                    <button type="button" onclick="removeCoupon()" class="text-red-400 hover:text-red-600 text-sm"><i class="fas fa-times-circle text-lg"></i></button>
                </div>`;
            document.getElementById('coupon-applied').classList.remove('hidden');
            document.getElementById('coupon-input-area').classList.add('hidden');
            document.getElementById('coupon-discount-row').classList.remove('hidden');
            document.getElementById('coupon-discount-amount').textContent = '-฿' + Number(data.discount).toLocaleString();
            document.getElementById('order-total').textContent = '฿' + Number(baseTotal - data.discount).toLocaleString();
        } else {
            errEl.querySelector('span').textContent = data.message;
            errEl.classList.remove('hidden');
        }
    } catch(e) {
        errEl.querySelector('span').textContent = 'Network error, please try again';
        errEl.classList.remove('hidden');
    }
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-check"></i> <?= t('apply') ?>';
}

async function removeCoupon() {
    await fetch('<?= baseUrl() ?>/api/coupon.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({action: 'remove'})
    });
    document.getElementById('coupon-applied').classList.add('hidden');
    document.getElementById('coupon-applied').innerHTML = '';
    document.getElementById('coupon-input-area').classList.remove('hidden');
    document.getElementById('coupon-code-input').value = '';
    document.getElementById('coupon-discount-row').classList.add('hidden');
    document.getElementById('order-total').textContent = '฿' + Number(baseTotal).toLocaleString();
}

document.getElementById('coupon-code-input')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); applyCoupon(); } });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
