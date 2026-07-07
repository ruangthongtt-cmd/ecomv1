<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

/**
 * @param array<string, mixed> $response
 */
function cart_api_json(array $response): void {
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
    }
    $json = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = '{"success":false,"message":"Server error"}';
    }
    echo $json;
}

ob_start();

try {
    $input = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($input)) {
        $input = [];
    }
    $action = $input['action'] ?? $_POST['action'] ?? $_GET['action'] ?? '';
    $productId = intval($input['product_id'] ?? $_POST['product_id'] ?? $_GET['product_id'] ?? 0);
    $qty = intval($input['quantity'] ?? $input['qty'] ?? $_POST['qty'] ?? $_GET['qty'] ?? 1);
    $variantRaw = $input['variant_id'] ?? $_POST['variant_id'] ?? null;
    $variantId = (is_numeric($variantRaw) && (int) $variantRaw > 0) ? (int) $variantRaw : 0;
    $packRaw = $input['pack_id'] ?? $_POST['pack_id'] ?? null;
    $packId = (is_numeric($packRaw) && (int) $packRaw > 0) ? (int) $packRaw : 0;
    $cartLineKey = isset($input['cart_line_key']) ? (string) $input['cart_line_key'] : (string) ($_POST['cart_line_key'] ?? '');

    $csrfHdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $csrfBody = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';
    $csrfOk = csrf_verify(is_string($csrfHdr) && $csrfHdr !== '' ? $csrfHdr : (string) $csrfBody);

    $response = ['success' => false, 'message' => ''];

    switch ($action) {
        case 'add':
            if (!$csrfOk) {
                $response['message'] = 'Invalid session';
                break;
            }
            if ($productId <= 0) {
                $response['message'] = 'Invalid product';
                break;
            }
            $product = getProductById($productId);
            if (!$product) {
                $response['message'] = 'Product not found';
                break;
            }
            $add = addToCart($productId, max(1, $qty), $variantId > 0 ? $variantId : null, $packId > 0 ? $packId : null);
            $cartData = calculateCartTotals();
            if (!$add['success']) {
                $response['message'] = $add['error'] === 'out_of_stock' ? 'Out of stock' : 'Product unavailable';
                break;
            }
            $productName = localized_field($product, 'name');
            $msg = e($productName) . ' added to cart!';
            if (!empty($add['capped'])) {
                $msg .= ' (quantity limited by available stock)';
            }
            $response = [
                'success' => true,
                'message' => $msg,
                'cart_count' => getCartCount(),
                'cart_total' => currency($cartData['total']),
                'product_name' => $productName,
            ];
            break;

        case 'update':
            if (!$csrfOk) {
                $response['message'] = 'Invalid session';
                break;
            }
            $key = $cartLineKey !== '' ? $cartLineKey : (string) $productId;
            [$pk] = parseCartLineKey($key);
            if ($pk <= 0) {
                $response['message'] = 'Invalid product';
                break;
            }
            $up = updateCart($key, max(0, $qty));
            $cartData = calculateCartTotals();
            if (!$up['success']) {
                $response['message'] = 'Item removed (out of stock)';
                $response['success'] = true;
                $response['cart_count'] = getCartCount();
                $response['cart_total'] = currency($cartData['total']);
                break;
            }
            $msg = 'Cart updated';
            if (!empty($up['capped'])) {
                $msg .= ' (max available quantity applied)';
            }
            $response = [
                'success' => true,
                'message' => $msg,
                'cart_count' => getCartCount(),
                'cart_total' => currency($cartData['total']),
            ];
            break;

        case 'remove':
            if (!$csrfOk) {
                $response['message'] = 'Invalid session';
                break;
            }
            $key = $cartLineKey !== '' ? $cartLineKey : (string) $productId;
            removeFromCart($key);
            $cartData = calculateCartTotals();
            $response = [
                'success' => true,
                'message' => 'Item removed',
                'cart_count' => getCartCount(),
                'cart_total' => currency($cartData['total']),
            ];
            break;

        case 'get':
            $cartData = calculateCartTotals();
            $response = [
                'success' => true,
                'cart_count' => getCartCount(),
                'cart_total' => currency($cartData['total']),
                'items' => $cartData['items'],
                'subtotal' => $cartData['subtotal'],
                'savings' => $cartData['savings'],
            ];
            break;

        default:
            $response['message'] = 'Invalid action';
    }
} catch (Throwable $e) {
    if (!headers_sent()) {
        http_response_code(500);
    }
    $response = ['success' => false, 'message' => 'Server error'];
}

ob_end_clean();
cart_api_json($response);
