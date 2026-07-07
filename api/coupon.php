<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';

$response = ['success' => false, 'message' => ''];

switch ($action) {
    case 'apply':
        $code = trim($input['code'] ?? $_POST['code'] ?? '');
        if (empty($code)) {
            $response['message'] = 'Please enter a coupon code';
            break;
        }
        $result = applyCouponToSession($code);
        if ($result['valid']) {
            $response = [
                'success' => true,
                'message' => 'Coupon applied! You save ' . $result['label'],
                'discount' => $result['discount'],
                'discount_label' => $result['label'],
                'coupon_code' => $result['coupon']['code'],
                'coupon_desc' => $result['coupon']['description'],
            ];
        } else {
            $msgs = [
                'coupon_invalid'     => 'Invalid coupon code',
                'coupon_not_started' => 'This coupon is not yet active',
                'coupon_expired'     => 'This coupon has expired',
                'coupon_used_up'     => 'This coupon has reached its usage limit',
                'coupon_min_order'   => 'Minimum order ฿' . number_format($result['min_order'] ?? 0) . ' required',
            ];
            $response['message'] = $msgs[$result['error']] ?? 'Invalid coupon';
        }
        break;

    case 'remove':
        removeCouponFromSession();
        $response = ['success' => true, 'message' => 'Coupon removed'];
        break;

    case 'check':
        $couponData = getSessionCoupon();
        if ($couponData) {
            $response = [
                'success' => true,
                'has_coupon' => true,
                'discount' => $couponData['discount'],
                'discount_label' => $couponData['label'],
                'coupon_code' => $couponData['coupon']['code'],
            ];
        } else {
            $response = ['success' => true, 'has_coupon' => false];
        }
        break;

    default:
        $response['message'] = 'Invalid action';
}

echo json_encode($response);
