<?php
/**
 * UAT E2E CRUD Test Suite
 * 100 Baht Shop Thailand - Admin Backend
 * Tests all modules: CRUD operations directly against the database
 */
if (session_status() === PHP_SESSION_NONE) session_start();
$_SESSION['admin_id'] = 1;
$_SESSION['admin_name'] = 'UAT Tester';
$_SESSION['admin_role'] = 'admin';

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/includes/admin_lang.php';

$startTime = microtime(true);
$results = [];
$totalPass = 0;
$totalFail = 0;
$totalSkip = 0;

function test($module, $operation, $description, $callback) {
    global $results, $totalPass, $totalFail, $totalSkip, $pdo;
    $entry = [
        'module'      => $module,
        'operation'   => $operation,
        'description' => $description,
        'status'      => 'FAIL',
        'message'     => '',
        'time_ms'     => 0,
    ];
    $t = microtime(true);
    try {
        $result = $callback($pdo);
        if ($result === 'SKIP') {
            $entry['status'] = 'SKIP';
            $entry['message'] = 'Skipped';
            $totalSkip++;
        } else {
            $entry['status'] = 'PASS';
            $entry['message'] = is_string($result) ? $result : 'OK';
            $totalPass++;
        }
    } catch (Throwable $e) {
        $entry['status'] = 'FAIL';
        $entry['message'] = $e->getMessage();
        $totalFail++;
    }
    $entry['time_ms'] = round((microtime(true) - $t) * 1000, 2);
    $results[] = $entry;
}

function assertThat($condition, $msg = 'Assertion failed') {
    if (!$condition) throw new Exception($msg);
}

// =====================================================
// MODULE 1: DATABASE & TABLES
// =====================================================
test('Database', 'Connect', 'PDO connection to 100baht_shop', function($pdo) {
    $r = $pdo->query("SELECT 1")->fetchColumn();
    assertThat($r == 1, 'Cannot query database');
    return 'Connected OK';
});

$requiredTables = ['categories','deal_groups','products','customers','orders','order_items','shipping_zones','wholesale_inquiries','settings','admin_users','banners','seo_pages','chat_messages','coupons'];
foreach ($requiredTables as $tbl) {
    test('Database', 'Schema', "Table '{$tbl}' exists", function($pdo) use ($tbl) {
        $r = $pdo->query("SHOW TABLES LIKE '{$tbl}'")->fetchColumn();
        assertThat($r, "Table {$tbl} does not exist");
        return "Exists";
    });
}

// =====================================================
// MODULE 2: CATEGORIES CRUD
// =====================================================
$catId = null;
test('Categories', 'CREATE', 'Insert new category via SQL', function($pdo) use (&$catId) {
    $stmt = $pdo->prepare("INSERT INTO categories (name, name_th, slug, icon, description, sort_order, is_active) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute(['UAT Test Cat', 'ทดสอบหมวดหมู่', 'uat-test-cat-' . time(), 'fa-star', 'UAT test category', 99, 1]);
    $catId = $pdo->lastInsertId();
    assertThat($catId > 0, 'Insert returned no ID');
    return "Created ID: {$catId}";
});

test('Categories', 'READ', 'Fetch the created category', function($pdo) use (&$catId) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    $cat = $stmt->fetch();
    assertThat($cat, 'Category not found');
    assertThat($cat['name'] === 'UAT Test Cat', 'Name mismatch');
    assertThat($cat['name_th'] === 'ทดสอบหมวดหมู่', 'Thai name mismatch');
    assertThat($cat['is_active'] == 1, 'Should be active');
    return "Name: {$cat['name']} | Slug: {$cat['slug']}";
});

test('Categories', 'UPDATE', 'Update category name', function($pdo) use (&$catId) {
    $stmt = $pdo->prepare("UPDATE categories SET name = ?, description = ? WHERE id = ?");
    $stmt->execute(['UAT Updated Cat', 'Updated description', $catId]);
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    $cat = $stmt->fetch();
    assertThat($cat['name'] === 'UAT Updated Cat', 'Update failed');
    return "Updated to: {$cat['name']}";
});

test('Categories', 'DELETE', 'Soft-delete (deactivate) category', function($pdo) use (&$catId) {
    $pdo->prepare("UPDATE categories SET is_active = 0 WHERE id = ?")->execute([$catId]);
    $stmt = $pdo->prepare("SELECT is_active FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    $row = $stmt->fetch();
    assertThat($row['is_active'] == 0, 'Soft-delete failed');
    return "Deactivated";
});

test('Categories', 'RESTORE', 'Restore (reactivate) category', function($pdo) use (&$catId) {
    $pdo->prepare("UPDATE categories SET is_active = 1 WHERE id = ?")->execute([$catId]);
    $stmt = $pdo->prepare("SELECT is_active FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    assertThat($stmt->fetch()['is_active'] == 1, 'Restore failed');
    return "Restored OK";
});

test('Categories', 'CLEANUP', 'Hard-delete test category', function($pdo) use (&$catId) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    assertThat(!$stmt->fetch(), 'Cleanup failed');
    return "Cleaned up ID: {$catId}";
});

// =====================================================
// MODULE 3: DEAL GROUPS CRUD
// =====================================================
$dealId = null;
test('Deal Groups', 'CREATE', 'Insert new deal group', function($pdo) use (&$dealId) {
    $stmt = $pdo->prepare("INSERT INTO deal_groups (name, name_th, quantity, price, badge_text, badge_color, is_active) VALUES (?,?,?,?,?,?,?)");
    $stmt->execute(['UAT 10 for 200', 'ทดสอบ 10 ชิ้น 200', 10, 200.00, '10 for ฿200', 'bg-green-600', 1]);
    $dealId = $pdo->lastInsertId();
    assertThat($dealId > 0);
    return "Created ID: {$dealId}";
});

test('Deal Groups', 'READ', 'Fetch deal group details', function($pdo) use (&$dealId) {
    $stmt = $pdo->prepare("SELECT * FROM deal_groups WHERE id = ?");
    $stmt->execute([$dealId]);
    $d = $stmt->fetch();
    assertThat($d && $d['quantity'] == 10 && $d['price'] == 200.00);
    return "Qty: {$d['quantity']} | Price: ฿{$d['price']}";
});

test('Deal Groups', 'UPDATE', 'Update deal price', function($pdo) use (&$dealId) {
    $pdo->prepare("UPDATE deal_groups SET price = ?, badge_text = ? WHERE id = ?")->execute([250.00, '10 for ฿250', $dealId]);
    $d = $pdo->prepare("SELECT price, badge_text FROM deal_groups WHERE id = ?");
    $d->execute([$dealId]);
    $r = $d->fetch();
    assertThat($r['price'] == 250.00);
    return "New price: ฿{$r['price']}";
});

test('Deal Groups', 'DELETE', 'Soft-delete deal group', function($pdo) use (&$dealId) {
    $pdo->prepare("UPDATE deal_groups SET is_active = 0 WHERE id = ?")->execute([$dealId]);
    $d = $pdo->prepare("SELECT is_active FROM deal_groups WHERE id = ?");
    $d->execute([$dealId]);
    assertThat($d->fetch()['is_active'] == 0);
    return "Deactivated";
});

test('Deal Groups', 'CLEANUP', 'Hard-delete test deal', function($pdo) use (&$dealId) {
    $pdo->prepare("DELETE FROM deal_groups WHERE id = ?")->execute([$dealId]);
    return "Cleaned up ID: {$dealId}";
});

// =====================================================
// MODULE 4: PRODUCTS CRUD
// =====================================================
$prodId = null;
test('Products', 'CREATE', 'Insert new product', function($pdo) use (&$prodId) {
    $slug = 'uat-test-product-' . time();
    $stmt = $pdo->prepare("INSERT INTO products (category_id, deal_group_id, name, slug, description, price, wholesale_price, wholesale_min_qty, stock, image, weight_grams, is_featured, is_new, is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute([1, 1, 'UAT Test Product', $slug, 'A product created by UAT', 39.00, 20.00, 50, 100, 'test-img.jpg', 80, 1, 1, 1]);
    $prodId = $pdo->lastInsertId();
    assertThat($prodId > 0);
    return "Created ID: {$prodId} | Slug: {$slug}";
});

test('Products', 'READ', 'Fetch product with category join', function($pdo) use (&$prodId) {
    $stmt = $pdo->prepare("SELECT p.*, c.name as cat_name, dg.name as deal_name FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN deal_groups dg ON p.deal_group_id = dg.id WHERE p.id = ?");
    $stmt->execute([$prodId]);
    $p = $stmt->fetch();
    assertThat($p && $p['name'] === 'UAT Test Product');
    assertThat($p['price'] == 39.00);
    assertThat($p['is_featured'] == 1);
    return "Name: {$p['name']} | Cat: {$p['cat_name']} | Deal: {$p['deal_name']}";
});

test('Products', 'UPDATE', 'Update product price & stock', function($pdo) use (&$prodId) {
    $pdo->prepare("UPDATE products SET price = ?, stock = ?, is_featured = 0 WHERE id = ?")->execute([59.00, 200, $prodId]);
    $p = $pdo->prepare("SELECT price, stock, is_featured FROM products WHERE id = ?");
    $p->execute([$prodId]);
    $r = $p->fetch();
    assertThat($r['price'] == 59.00 && $r['stock'] == 200 && $r['is_featured'] == 0);
    return "Price: ฿{$r['price']} | Stock: {$r['stock']}";
});

test('Products', 'SEARCH', 'Search product by name', function($pdo) use (&$prodId) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE name LIKE ? AND id = ?");
    $stmt->execute(['%UAT Test%', $prodId]);
    $r = $stmt->fetch();
    assertThat($r, 'Search returned no results');
    return "Found: {$r['name']}";
});

test('Products', 'DELETE', 'Soft-delete product', function($pdo) use (&$prodId) {
    $pdo->prepare("UPDATE products SET is_active = 0 WHERE id = ?")->execute([$prodId]);
    $p = $pdo->prepare("SELECT is_active FROM products WHERE id = ?");
    $p->execute([$prodId]);
    assertThat($p->fetch()['is_active'] == 0);
    return "Deactivated";
});

test('Products', 'CLEANUP', 'Hard-delete test product', function($pdo) use (&$prodId) {
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$prodId]);
    return "Cleaned up ID: {$prodId}";
});

// =====================================================
// MODULE 5: CUSTOMERS CRUD
// =====================================================
$custId = null;
test('Customers', 'CREATE', 'Register new customer', function($pdo) use (&$custId) {
    $email = 'uat_test_' . time() . '@test.com';
    $hash = password_hash('test123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO customers (first_name, last_name, email, password, phone, country, customer_type, is_active) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute(['UAT', 'Tester', $email, $hash, '+66999999999', 'Thailand', 'retail', 1]);
    $custId = $pdo->lastInsertId();
    assertThat($custId > 0);
    return "Created ID: {$custId} | Email: {$email}";
});

test('Customers', 'READ', 'Fetch customer with order stats', function($pdo) use (&$custId) {
    $stmt = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) as order_count FROM customers c WHERE c.id = ?");
    $stmt->execute([$custId]);
    $c = $stmt->fetch();
    assertThat($c && $c['first_name'] === 'UAT');
    assertThat($c['customer_type'] === 'retail');
    return "Name: {$c['first_name']} {$c['last_name']} | Type: {$c['customer_type']} | Orders: {$c['order_count']}";
});

test('Customers', 'UPDATE', 'Change customer type to wholesale', function($pdo) use (&$custId) {
    $pdo->prepare("UPDATE customers SET customer_type = 'wholesale' WHERE id = ?")->execute([$custId]);
    $c = $pdo->prepare("SELECT customer_type FROM customers WHERE id = ?");
    $c->execute([$custId]);
    assertThat($c->fetch()['customer_type'] === 'wholesale');
    return "Changed to: wholesale";
});

test('Customers', 'AUTH', 'Verify password hash', function($pdo) use (&$custId) {
    $c = $pdo->prepare("SELECT password FROM customers WHERE id = ?");
    $c->execute([$custId]);
    $hash = $c->fetch()['password'];
    assertThat(password_verify('test123', $hash), 'Password verification failed');
    return "Password hash verified OK (bcrypt)";
});

test('Customers', 'DELETE', 'Deactivate customer', function($pdo) use (&$custId) {
    $pdo->prepare("UPDATE customers SET is_active = 0 WHERE id = ?")->execute([$custId]);
    $c = $pdo->prepare("SELECT is_active FROM customers WHERE id = ?");
    $c->execute([$custId]);
    assertThat($c->fetch()['is_active'] == 0);
    return "Deactivated";
});

test('Customers', 'CLEANUP', 'Hard-delete test customer', function($pdo) use (&$custId) {
    $pdo->prepare("DELETE FROM customers WHERE id = ?")->execute([$custId]);
    return "Cleaned up ID: {$custId}";
});

// =====================================================
// MODULE 6: ORDERS CRUD (E2E flow)
// =====================================================
$orderId = null;
$orderNum = 'UAT' . time();
test('Orders', 'CREATE', 'Place a new order with items', function($pdo) use (&$orderId, $orderNum) {
    $pdo->prepare("INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, shipping_address, shipping_country, shipping_method, shipping_cost, subtotal, discount, total, status, payment_method, payment_status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
        ->execute([$orderNum, 'UAT Buyer', 'buyer@uat.com', '+66111', '123 Test St', 'Thailand', 'standard', 50.00, 200.00, 0, 250.00, 'pending', 'qr_code', 'pending']);
    $orderId = $pdo->lastInsertId();
    assertThat($orderId > 0);
    $firstProduct = $pdo->query("SELECT id, name, price FROM products LIMIT 1")->fetch();
    if ($firstProduct) {
        $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, subtotal) VALUES (?,?,?,?,?,?)")
            ->execute([$orderId, $firstProduct['id'], $firstProduct['name'], 2, $firstProduct['price'], $firstProduct['price'] * 2]);
    }
    return "Order #{$orderNum} | ID: {$orderId} | Total: ฿250";
});

test('Orders', 'READ', 'Fetch order with items', function($pdo) use (&$orderId) {
    $o = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $o->execute([$orderId]);
    $order = $o->fetch();
    assertThat($order && $order['status'] === 'pending');
    $items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $items->execute([$orderId]);
    $itemCount = count($items->fetchAll());
    return "Status: {$order['status']} | Payment: {$order['payment_status']} | Items: {$itemCount}";
});

test('Orders', 'UPDATE', 'Update order status flow (pending → confirmed → shipped)', function($pdo) use (&$orderId) {
    $pdo->prepare("UPDATE orders SET status = 'confirmed', payment_status = 'paid' WHERE id = ?")->execute([$orderId]);
    $o = $pdo->prepare("SELECT status, payment_status FROM orders WHERE id = ?");
    $o->execute([$orderId]);
    $r = $o->fetch();
    assertThat($r['status'] === 'confirmed' && $r['payment_status'] === 'paid');

    $pdo->prepare("UPDATE orders SET status = 'shipped' WHERE id = ?")->execute([$orderId]);
    $o->execute([$orderId]);
    $r = $o->fetch();
    assertThat($r['status'] === 'shipped');
    return "pending → confirmed (paid) → shipped";
});

test('Orders', 'NOTES', 'Add admin notes to order', function($pdo) use (&$orderId) {
    $pdo->prepare("UPDATE orders SET notes = ? WHERE id = ?")->execute(['UAT: Test note added by admin', $orderId]);
    $o = $pdo->prepare("SELECT notes FROM orders WHERE id = ?");
    $o->execute([$orderId]);
    assertThat(str_contains($o->fetch()['notes'], 'UAT'));
    return "Note added OK";
});

test('Orders', 'DELETE', 'Cancel order and cleanup', function($pdo) use (&$orderId) {
    $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$orderId]);
    $o = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
    $o->execute([$orderId]);
    assertThat($o->fetch()['status'] === 'cancelled');
    $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
    $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
    return "Cancelled & cleaned up";
});

// =====================================================
// MODULE 7: COUPONS CRUD
// =====================================================
$couponId = null;
test('Coupons', 'CREATE', 'Create a percentage coupon', function($pdo) use (&$couponId) {
    $code = 'UATTEST' . time();
    $stmt = $pdo->prepare("INSERT INTO coupons (code, description, discount_type, discount_value, min_order, max_uses, start_date, end_date, is_active) VALUES (?,?,?,?,?,?,?,?,?)");
    $stmt->execute([$code, 'UAT test coupon', 'percentage', 15.00, 100.00, 50, '2024-01-01', '2026-12-31', 1]);
    $couponId = $pdo->lastInsertId();
    assertThat($couponId > 0);
    return "Code: {$code} | 15% OFF";
});

test('Coupons', 'READ', 'Fetch coupon and validate fields', function($pdo) use (&$couponId) {
    $c = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $c->execute([$couponId]);
    $r = $c->fetch();
    assertThat($r && $r['discount_type'] === 'percentage');
    assertThat($r['discount_value'] == 15.00);
    assertThat($r['min_order'] == 100.00);
    return "Type: {$r['discount_type']} | Value: {$r['discount_value']}% | Min: ฿{$r['min_order']}";
});

test('Coupons', 'UPDATE', 'Change to fixed discount', function($pdo) use (&$couponId) {
    $pdo->prepare("UPDATE coupons SET discount_type = 'fixed', discount_value = 50.00 WHERE id = ?")->execute([$couponId]);
    $c = $pdo->prepare("SELECT discount_type, discount_value FROM coupons WHERE id = ?");
    $c->execute([$couponId]);
    $r = $c->fetch();
    assertThat($r['discount_type'] === 'fixed' && $r['discount_value'] == 50.00);
    return "Changed to: fixed ฿50 OFF";
});

test('Coupons', 'USE_COUNT', 'Simulate coupon usage increment', function($pdo) use (&$couponId) {
    $pdo->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE id = ?")->execute([$couponId]);
    $c = $pdo->prepare("SELECT used_count, max_uses FROM coupons WHERE id = ?");
    $c->execute([$couponId]);
    $r = $c->fetch();
    assertThat($r['used_count'] == 1);
    return "Used: {$r['used_count']}/{$r['max_uses']}";
});

test('Coupons', 'DELETE', 'Hard-delete test coupon', function($pdo) use (&$couponId) {
    $pdo->prepare("DELETE FROM coupons WHERE id = ?")->execute([$couponId]);
    $c = $pdo->prepare("SELECT * FROM coupons WHERE id = ?");
    $c->execute([$couponId]);
    assertThat(!$c->fetch());
    return "Deleted";
});

// =====================================================
// MODULE 8: BANNERS CRUD
// =====================================================
$bannerId = null;
test('Banners', 'CREATE', 'Create new banner', function($pdo) use (&$bannerId) {
    $stmt = $pdo->prepare("INSERT INTO banners (title, subtitle, image_url, link_url, button_text, bg_color, text_color, position, sort_order, is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->execute(['UAT Banner', 'Test subtitle', 'https://example.com/img.jpg', '/test', 'CLICK', '#ff0000', '#ffffff', 'hero', 99, 1]);
    $bannerId = $pdo->lastInsertId();
    assertThat($bannerId > 0);
    return "Created ID: {$bannerId}";
});

test('Banners', 'READ', 'Fetch banner details', function($pdo) use (&$bannerId) {
    $b = $pdo->prepare("SELECT * FROM banners WHERE id = ?");
    $b->execute([$bannerId]);
    $r = $b->fetch();
    assertThat($r && $r['title'] === 'UAT Banner');
    assertThat($r['position'] === 'hero');
    return "Title: {$r['title']} | Position: {$r['position']}";
});

test('Banners', 'UPDATE', 'Update banner title and toggle', function($pdo) use (&$bannerId) {
    $pdo->prepare("UPDATE banners SET title = ?, is_active = 0 WHERE id = ?")->execute(['UAT Updated', $bannerId]);
    $b = $pdo->prepare("SELECT title, is_active FROM banners WHERE id = ?");
    $b->execute([$bannerId]);
    $r = $b->fetch();
    assertThat($r['title'] === 'UAT Updated' && $r['is_active'] == 0);
    return "Updated & deactivated";
});

test('Banners', 'DELETE', 'Hard-delete test banner', function($pdo) use (&$bannerId) {
    $pdo->prepare("DELETE FROM banners WHERE id = ?")->execute([$bannerId]);
    return "Deleted ID: {$bannerId}";
});

// =====================================================
// MODULE 9: SEO PAGES CRUD
// =====================================================
$seoId = null;
test('SEO', 'CREATE', 'Create SEO entry for test page', function($pdo) use (&$seoId) {
    $pageName = 'uat_test_' . time();
    $stmt = $pdo->prepare("INSERT INTO seo_pages (page_name, meta_title, meta_description, meta_keywords, robots) VALUES (?,?,?,?,?)");
    $stmt->execute([$pageName, 'UAT Test Page', 'UAT meta description', 'uat, test', 'index, follow']);
    $seoId = $pdo->lastInsertId();
    assertThat($seoId > 0);
    return "Created page: {$pageName}";
});

test('SEO', 'READ', 'Fetch SEO data', function($pdo) use (&$seoId) {
    $s = $pdo->prepare("SELECT * FROM seo_pages WHERE id = ?");
    $s->execute([$seoId]);
    $r = $s->fetch();
    assertThat($r && $r['meta_title'] === 'UAT Test Page');
    return "Title: {$r['meta_title']} | Robots: {$r['robots']}";
});

test('SEO', 'UPDATE', 'Update meta tags', function($pdo) use (&$seoId) {
    $pdo->prepare("UPDATE seo_pages SET meta_title = ?, og_title = ? WHERE id = ?")->execute(['Updated Title', 'OG Title', $seoId]);
    $s = $pdo->prepare("SELECT meta_title, og_title FROM seo_pages WHERE id = ?");
    $s->execute([$seoId]);
    $r = $s->fetch();
    assertThat($r['meta_title'] === 'Updated Title');
    return "Meta: {$r['meta_title']} | OG: {$r['og_title']}";
});

test('SEO', 'DELETE', 'Hard-delete test SEO page', function($pdo) use (&$seoId) {
    $pdo->prepare("DELETE FROM seo_pages WHERE id = ?")->execute([$seoId]);
    return "Deleted";
});

// =====================================================
// MODULE 10: CHAT MESSAGES CRUD
// =====================================================
$chatSessionId = 'uat_session_' . time();
test('Live Chat', 'CREATE', 'Customer sends a message', function($pdo) use ($chatSessionId) {
    $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, customer_name, customer_email, message, sender, is_read) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$chatSessionId, 'UAT User', 'uat@test.com', 'Hello, I need help', 'customer', 0]);
    assertThat($pdo->lastInsertId() > 0);
    return "Customer message sent";
});

test('Live Chat', 'CREATE', 'Admin replies to message', function($pdo) use ($chatSessionId) {
    $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, message, sender, is_read) VALUES (?,?,?,?)");
    $stmt->execute([$chatSessionId, 'Hi! How can I help you?', 'admin', 1]);
    assertThat($pdo->lastInsertId() > 0);
    return "Admin reply sent";
});

test('Live Chat', 'READ', 'Fetch conversation by session', function($pdo) use ($chatSessionId) {
    $msgs = $pdo->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at");
    $msgs->execute([$chatSessionId]);
    $all = $msgs->fetchAll();
    assertThat(count($all) === 2, 'Expected 2 messages');
    assertThat($all[0]['sender'] === 'customer');
    assertThat($all[1]['sender'] === 'admin');
    return "Messages: " . count($all) . " (customer + admin)";
});

test('Live Chat', 'UPDATE', 'Mark messages as read', function($pdo) use ($chatSessionId) {
    $pdo->prepare("UPDATE chat_messages SET is_read = 1 WHERE session_id = ? AND sender = 'customer'")->execute([$chatSessionId]);
    $unread = $pdo->prepare("SELECT COUNT(*) FROM chat_messages WHERE session_id = ? AND is_read = 0");
    $unread->execute([$chatSessionId]);
    assertThat($unread->fetchColumn() == 0);
    return "All marked as read";
});

test('Live Chat', 'DELETE', 'Delete chat session', function($pdo) use ($chatSessionId) {
    $pdo->prepare("DELETE FROM chat_messages WHERE session_id = ?")->execute([$chatSessionId]);
    $cnt = $pdo->prepare("SELECT COUNT(*) FROM chat_messages WHERE session_id = ?");
    $cnt->execute([$chatSessionId]);
    assertThat($cnt->fetchColumn() == 0);
    return "Session deleted";
});

// =====================================================
// MODULE 11: SETTINGS CRUD
// =====================================================
test('Settings', 'CREATE', 'Insert a new setting', function($pdo) {
    $pdo->prepare("INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)")->execute(['uat_test_key', 'uat_value_123']);
    $s = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $s->execute(['uat_test_key']);
    assertThat($s->fetch()['setting_value'] === 'uat_value_123');
    return "Key: uat_test_key = uat_value_123";
});

test('Settings', 'READ', 'Read setting by key', function($pdo) {
    $s = $pdo->prepare("SELECT * FROM settings WHERE setting_key = ?");
    $s->execute(['site_name']);
    $r = $s->fetch();
    assertThat($r, 'site_name setting not found');
    return "site_name = {$r['setting_value']}";
});

test('Settings', 'UPDATE', 'Update a setting value', function($pdo) {
    $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?")->execute(['uat_updated_value', 'uat_test_key']);
    $s = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $s->execute(['uat_test_key']);
    assertThat($s->fetch()['setting_value'] === 'uat_updated_value');
    return "Updated to: uat_updated_value";
});

test('Settings', 'DELETE', 'Remove test setting', function($pdo) {
    $pdo->prepare("DELETE FROM settings WHERE setting_key = ?")->execute(['uat_test_key']);
    return "Deleted uat_test_key";
});

// =====================================================
// MODULE 12: ADMIN USERS CRUD
// =====================================================
$testAdminId = null;
test('Admin Users', 'CREATE', 'Create new admin user', function($pdo) use (&$testAdminId) {
    $hash = password_hash('staff123', PASSWORD_DEFAULT);
    $uname = 'uat_admin_' . time();
    $stmt = $pdo->prepare("INSERT INTO admin_users (username, password, name, email, role, is_active) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$uname, $hash, 'UAT Staff', 'uat_staff@test.com', 'staff', 1]);
    $testAdminId = $pdo->lastInsertId();
    assertThat($testAdminId > 0);
    return "Created: {$uname} (staff) ID: {$testAdminId}";
});

test('Admin Users', 'READ', 'Fetch admin user', function($pdo) use (&$testAdminId) {
    $a = $pdo->prepare("SELECT * FROM admin_users WHERE id = ?");
    $a->execute([$testAdminId]);
    $r = $a->fetch();
    assertThat($r && $r['role'] === 'staff');
    return "Name: {$r['name']} | Role: {$r['role']}";
});

test('Admin Users', 'AUTH', 'Verify admin password', function($pdo) use (&$testAdminId) {
    $a = $pdo->prepare("SELECT password FROM admin_users WHERE id = ?");
    $a->execute([$testAdminId]);
    assertThat(password_verify('staff123', $a->fetch()['password']));
    return "Auth OK (bcrypt)";
});

test('Admin Users', 'UPDATE', 'Promote to manager', function($pdo) use (&$testAdminId) {
    $pdo->prepare("UPDATE admin_users SET role = 'manager' WHERE id = ?")->execute([$testAdminId]);
    $a = $pdo->prepare("SELECT role FROM admin_users WHERE id = ?");
    $a->execute([$testAdminId]);
    assertThat($a->fetch()['role'] === 'manager');
    return "Promoted to manager";
});

test('Admin Users', 'DELETE', 'Deactivate and cleanup', function($pdo) use (&$testAdminId) {
    $pdo->prepare("DELETE FROM admin_users WHERE id = ?")->execute([$testAdminId]);
    return "Deleted ID: {$testAdminId}";
});

// =====================================================
// MODULE 13: SHIPPING ZONES (READ-ONLY)
// =====================================================
test('Shipping', 'READ', 'List all shipping zones', function($pdo) {
    $zones = $pdo->query("SELECT * FROM shipping_zones WHERE is_active = 1 ORDER BY base_rate")->fetchAll();
    assertThat(count($zones) > 0, 'No shipping zones found');
    return count($zones) . " active zones (cheapest: ฿" . number_format($zones[0]['base_rate']) . " " . $zones[0]['zone_name'] . ")";
});

test('Shipping', 'CALC', 'Calculate shipping cost (1.5kg to Europe)', function($pdo) {
    $zone = $pdo->prepare("SELECT * FROM shipping_zones WHERE zone_name = 'Europe'");
    $zone->execute();
    $z = $zone->fetch();
    assertThat($z, 'Europe zone not found');
    $cost = $z['base_rate'] + (1.5 * $z['per_kg_rate']);
    assertThat($cost > 0);
    return "Base: ฿{$z['base_rate']} + 1.5kg × ฿{$z['per_kg_rate']} = ฿" . number_format($cost);
});

// =====================================================
// MODULE 14: WHOLESALE INQUIRIES CRUD
// =====================================================
$wInqId = null;
test('Wholesale', 'CREATE', 'Submit inquiry', function($pdo) use (&$wInqId) {
    $stmt = $pdo->prepare("INSERT INTO wholesale_inquiries (company_name, contact_name, email, phone, country, message, estimated_quantity, status) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute(['UAT Corp', 'John UAT', 'john@uat.com', '+1555', 'USA', 'Need 10000 items', '10000+', 'new']);
    $wInqId = $pdo->lastInsertId();
    assertThat($wInqId > 0);
    return "Inquiry ID: {$wInqId}";
});

test('Wholesale', 'READ', 'Fetch inquiry', function($pdo) use (&$wInqId) {
    $w = $pdo->prepare("SELECT * FROM wholesale_inquiries WHERE id = ?");
    $w->execute([$wInqId]);
    $r = $w->fetch();
    assertThat($r && $r['status'] === 'new');
    return "Company: {$r['company_name']} | Status: {$r['status']}";
});

test('Wholesale', 'UPDATE', 'Change status to contacted', function($pdo) use (&$wInqId) {
    $pdo->prepare("UPDATE wholesale_inquiries SET status = 'contacted' WHERE id = ?")->execute([$wInqId]);
    $w = $pdo->prepare("SELECT status FROM wholesale_inquiries WHERE id = ?");
    $w->execute([$wInqId]);
    assertThat($w->fetch()['status'] === 'contacted');
    return "Status: contacted";
});

test('Wholesale', 'DELETE', 'Delete inquiry', function($pdo) use (&$wInqId) {
    $pdo->prepare("DELETE FROM wholesale_inquiries WHERE id = ?")->execute([$wInqId]);
    return "Deleted";
});

// =====================================================
// MODULE 15: DATA INTEGRITY CHECKS
// =====================================================
test('Integrity', 'FK', 'Products → Categories FK valid', function($pdo) {
    $orphans = $pdo->query("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE c.id IS NULL")->fetchColumn();
    assertThat($orphans == 0, "Found {$orphans} orphan products");
    return "0 orphan products";
});

test('Integrity', 'FK', 'Order Items → Products FK valid', function($pdo) {
    $orphans = $pdo->query("SELECT COUNT(*) FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE p.id IS NULL")->fetchColumn();
    assertThat($orphans == 0, "Found {$orphans} orphan order items");
    return "0 orphan order items";
});

test('Integrity', 'DATA', 'All products have positive prices', function($pdo) {
    $bad = $pdo->query("SELECT COUNT(*) FROM products WHERE price < 0")->fetchColumn();
    assertThat($bad == 0, "{$bad} products with negative price");
    return "All prices >= 0";
});

test('Integrity', 'DATA', 'No duplicate product slugs', function($pdo) {
    $dupes = $pdo->query("SELECT slug, COUNT(*) as c FROM products GROUP BY slug HAVING c > 1")->fetchAll();
    assertThat(count($dupes) == 0, count($dupes) . " duplicate slugs found");
    return "0 duplicate slugs";
});

test('Integrity', 'DATA', 'Admin password hashes are bcrypt', function($pdo) {
    $admins = $pdo->query("SELECT password FROM admin_users")->fetchAll();
    foreach ($admins as $a) {
        assertThat(str_starts_with($a['password'], '$2y$'), 'Non-bcrypt hash found');
    }
    return count($admins) . " admins with valid bcrypt hashes";
});

// =====================================================
// MODULE 16: MULTI-LANGUAGE SYSTEM
// =====================================================
test('Language', 'LOAD', 'Admin language file loads without errors', function($pdo) {
    assertThat(function_exists('at'), 'at() function not defined');
    assertThat(function_exists('adminLangUrl'), 'adminLangUrl() function not defined');
    global $at;
    assertThat(is_array($at) && count($at) > 10, '$at array not loaded');
    return "Functions: at(), adminLangUrl() OK | " . count($at) . " keys";
});

test('Language', 'TH', 'Thai translations available', function($pdo) {
    global $at;
    assertThat(is_array($at), '$at is not loaded');
    assertThat(isset($at['dashboard']['th']), 'Missing TH for dashboard');
    assertThat($at['dashboard']['th'] === 'แดชบอร์ด', 'dashboard TH mismatch');
    assertThat($at['customers']['th'] === 'ลูกค้า', 'customers TH mismatch');
    return "TH: dashboard=แดชบอร์ด | customers=ลูกค้า";
});

test('Language', 'EN', 'English translations available', function($pdo) {
    global $at;
    assertThat(is_array($at), '$at is not loaded');
    assertThat(isset($at['dashboard']['en']), 'Missing EN for dashboard');
    assertThat($at['dashboard']['en'] === 'Dashboard', 'dashboard EN mismatch');
    assertThat($at['customers']['en'] === 'Customers', 'customers EN mismatch');
    return "EN: dashboard=Dashboard | customers=Customers";
});

test('Language', 'SWITCH', 'Language switching via session', function($pdo) {
    global $adLang;
    $adLang = 'en';
    assertThat(at('dashboard') === 'Dashboard', 'EN switch failed');
    $adLang = 'th';
    assertThat(at('dashboard') === 'แดชบอร์ด', 'TH switch failed');
    return "Switch EN→TH OK";
});

// =====================================================
// MODULE 17: PAGE LOAD TESTS (file exists)
// =====================================================
$adminPages = [
    'index.php'      => 'Dashboard',
    'orders.php'     => 'Orders',
    'products.php'   => 'Products',
    'categories.php' => 'Categories',
    'deals.php'      => 'Deal Groups',
    'banners.php'    => 'Banners',
    'coupons.php'    => 'Coupons',
    'customers.php'  => 'Customers',
    'reports.php'    => 'Reports',
    'admins.php'     => 'Admin Users',
    'seo.php'        => 'SEO',
    'settings.php'   => 'Settings',
    'livechat.php'   => 'Live Chat',
    'wholesale.php'  => 'Wholesale',
    'login.php'      => 'Login',
];
foreach ($adminPages as $file => $label) {
    test('Page Files', 'EXISTS', "admin/{$file} ({$label})", function($pdo) use ($file) {
        $path = __DIR__ . '/' . $file;
        assertThat(file_exists($path), "File not found: {$path}");
        $size = filesize($path);
        assertThat($size > 100, 'File too small (< 100 bytes)');
        return "Exists (" . number_format($size / 1024, 1) . " KB)";
    });
}

// =====================================================
// FINAL SUMMARY
// =====================================================
$totalTime = round((microtime(true) - $startTime) * 1000, 2);
$totalTests = count($results);
$passRate = $totalTests > 0 ? round(($totalPass / $totalTests) * 100, 1) : 0;

$modules = [];
foreach ($results as $r) {
    if (!isset($modules[$r['module']])) {
        $modules[$r['module']] = ['pass' => 0, 'fail' => 0, 'skip' => 0, 'tests' => []];
    }
    $modules[$r['module']]['tests'][] = $r;
    $modules[$r['module']][strtolower($r['status'])]++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UAT E2E CRUD Report | 100 Baht Shop Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>body{font-family:'Inter',sans-serif;}</style>
</head>
<body class="bg-gray-100 min-h-screen p-4 lg:p-8">

<div class="max-w-7xl mx-auto">
    <!-- Header -->
    <div class="bg-gradient-to-r from-gray-900 to-gray-800 text-white rounded-2xl p-6 lg:p-8 mb-6 shadow-2xl">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center"><i class="fas fa-flask text-xl text-green-400"></i></div>
                    <h1 class="text-2xl lg:text-3xl font-black">UAT E2E CRUD Test Report</h1>
                </div>
                <p class="text-gray-400 text-sm">100 Baht Shop Thailand — Admin Backend System</p>
                <p class="text-gray-500 text-xs mt-1"><i class="fas fa-clock mr-1"></i> <?= date('Y-m-d H:i:s') ?> | Runtime: <?= $totalTime ?>ms</p>
            </div>
            <div class="flex gap-3">
                <div class="bg-green-500/20 border border-green-500/30 rounded-xl px-5 py-3 text-center">
                    <div class="text-2xl font-black text-green-400"><?= $totalPass ?></div>
                    <div class="text-[10px] text-green-300 font-bold uppercase">Passed</div>
                </div>
                <div class="bg-red-500/20 border border-red-500/30 rounded-xl px-5 py-3 text-center">
                    <div class="text-2xl font-black text-red-400"><?= $totalFail ?></div>
                    <div class="text-[10px] text-red-300 font-bold uppercase">Failed</div>
                </div>
                <div class="bg-yellow-500/20 border border-yellow-500/30 rounded-xl px-5 py-3 text-center">
                    <div class="text-2xl font-black text-yellow-400"><?= $totalSkip ?></div>
                    <div class="text-[10px] text-yellow-300 font-bold uppercase">Skipped</div>
                </div>
                <div class="bg-white/10 border border-white/20 rounded-xl px-5 py-3 text-center">
                    <div class="text-2xl font-black"><?= $totalTests ?></div>
                    <div class="text-[10px] text-gray-400 font-bold uppercase">Total</div>
                </div>
            </div>
        </div>

        <!-- Progress Bar -->
        <div class="mt-5 bg-white/10 rounded-full h-4 overflow-hidden flex">
            <div class="bg-green-500 h-full transition-all" style="width:<?= $passRate ?>%"></div>
            <?php if ($totalFail > 0): ?><div class="bg-red-500 h-full" style="width:<?= round(($totalFail/$totalTests)*100,1) ?>%"></div><?php endif; ?>
        </div>
        <div class="text-right mt-1 text-sm font-bold <?= $passRate == 100 ? 'text-green-400' : 'text-yellow-400' ?>">
            <?= $passRate ?>% Pass Rate
            <?php if ($passRate == 100): ?> <i class="fas fa-check-circle ml-1"></i> ALL PASSED <?php endif; ?>
        </div>
    </div>

    <!-- Module Summary Cards -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3 mb-6">
        <?php foreach ($modules as $modName => $mod): ?>
        <?php $modStatus = $mod['fail'] === 0 ? 'green' : 'red'; ?>
        <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 text-center hover:shadow-md transition">
            <div class="w-8 h-8 rounded-lg mx-auto mb-2 flex items-center justify-center bg-<?= $modStatus ?>-100">
                <i class="fas <?= $mod['fail'] === 0 ? 'fa-check text-green-600' : 'fa-times text-red-600' ?> text-sm"></i>
            </div>
            <div class="font-bold text-xs text-gray-800 truncate"><?= $modName ?></div>
            <div class="text-[10px] text-gray-400 mt-0.5">
                <span class="text-green-600 font-bold"><?= $mod['pass'] ?></span>/<span class="font-bold"><?= $mod['pass'] + $mod['fail'] + $mod['skip'] ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Detailed Results by Module -->
    <?php foreach ($modules as $modName => $mod): ?>
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm mb-4 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100 flex items-center justify-between bg-gray-50">
            <h3 class="font-bold text-gray-800 text-sm flex items-center gap-2">
                <?php if ($mod['fail'] === 0): ?>
                    <span class="w-6 h-6 rounded-full bg-green-100 flex items-center justify-center"><i class="fas fa-check text-green-600 text-[10px]"></i></span>
                <?php else: ?>
                    <span class="w-6 h-6 rounded-full bg-red-100 flex items-center justify-center"><i class="fas fa-times text-red-600 text-[10px]"></i></span>
                <?php endif; ?>
                <?= $modName ?>
            </h3>
            <span class="text-xs text-gray-400">
                <span class="text-green-600 font-bold"><?= $mod['pass'] ?> pass</span>
                <?php if ($mod['fail'] > 0): ?> / <span class="text-red-600 font-bold"><?= $mod['fail'] ?> fail</span><?php endif; ?>
            </span>
        </div>
        <table class="w-full text-sm">
            <thead class="text-[11px] text-gray-400 uppercase"><tr>
                <th class="text-left px-5 py-2 w-8">#</th>
                <th class="text-left px-2 py-2 w-24">Op</th>
                <th class="text-left px-2 py-2">Description</th>
                <th class="text-left px-2 py-2">Result</th>
                <th class="text-right px-5 py-2 w-20">Time</th>
                <th class="text-center px-2 py-2 w-16">Status</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-50">
            <?php foreach ($mod['tests'] as $i => $t): ?>
                <tr class="hover:bg-gray-50/50 <?= $t['status'] === 'FAIL' ? 'bg-red-50/50' : '' ?>">
                    <td class="px-5 py-2 text-gray-300 text-xs"><?= $i + 1 ?></td>
                    <td class="px-2 py-2"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full
                        <?php
                        $opColors = ['CREATE'=>'bg-green-100 text-green-700','READ'=>'bg-blue-100 text-blue-700','UPDATE'=>'bg-yellow-100 text-yellow-700','DELETE'=>'bg-red-100 text-red-700','SEARCH'=>'bg-purple-100 text-purple-700','AUTH'=>'bg-orange-100 text-orange-700','CLEANUP'=>'bg-gray-100 text-gray-700','RESTORE'=>'bg-teal-100 text-teal-700','EXISTS'=>'bg-indigo-100 text-indigo-700'];
                        echo $opColors[$t['operation']] ?? 'bg-gray-100 text-gray-600';
                        ?>"><?= $t['operation'] ?></span></td>
                    <td class="px-2 py-2 text-gray-700 text-xs"><?= htmlspecialchars($t['description']) ?></td>
                    <td class="px-2 py-2 text-xs text-gray-500 truncate max-w-[300px]" title="<?= htmlspecialchars($t['message']) ?>"><?= htmlspecialchars($t['message']) ?></td>
                    <td class="px-5 py-2 text-right text-xs text-gray-400 font-mono"><?= $t['time_ms'] ?>ms</td>
                    <td class="px-2 py-2 text-center">
                        <?php if ($t['status'] === 'PASS'): ?>
                            <span class="inline-flex items-center gap-1 text-green-600 text-xs font-bold"><i class="fas fa-check-circle"></i></span>
                        <?php elseif ($t['status'] === 'FAIL'): ?>
                            <span class="inline-flex items-center gap-1 text-red-600 text-xs font-bold"><i class="fas fa-times-circle"></i></span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 text-yellow-500 text-xs font-bold"><i class="fas fa-minus-circle"></i></span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

    <!-- Test Coverage Matrix -->
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-6 mb-4">
        <h3 class="font-bold text-gray-800 mb-4 flex items-center gap-2"><i class="fas fa-table text-blue-500"></i> CRUD Coverage Matrix</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs border border-gray-200 rounded-lg overflow-hidden">
                <thead class="bg-gray-800 text-white"><tr>
                    <th class="px-4 py-2 text-left">Module</th>
                    <th class="px-3 py-2 text-center">CREATE</th>
                    <th class="px-3 py-2 text-center">READ</th>
                    <th class="px-3 py-2 text-center">UPDATE</th>
                    <th class="px-3 py-2 text-center">DELETE</th>
                    <th class="px-3 py-2 text-center">OTHER</th>
                    <th class="px-3 py-2 text-center">RESULT</th>
                </tr></thead>
                <tbody class="divide-y divide-gray-100">
                <?php
                $crudModules = ['Categories','Deal Groups','Products','Customers','Orders','Coupons','Banners','SEO','Live Chat','Settings','Admin Users','Wholesale'];
                foreach ($crudModules as $cm):
                    $modData = $modules[$cm] ?? null;
                    if (!$modData) continue;
                    $ops = array_column($modData['tests'], 'operation');
                    $statuses = array_combine(array_column($modData['tests'], 'operation'), array_column($modData['tests'], 'status'));
                    $hasC = in_array('CREATE', $ops);
                    $hasR = in_array('READ', $ops);
                    $hasU = in_array('UPDATE', $ops);
                    $hasD = in_array('DELETE', $ops);
                    $otherOps = array_filter($ops, fn($o) => !in_array($o, ['CREATE','READ','UPDATE','DELETE','CLEANUP']));
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 font-bold text-gray-700"><?= $cm ?></td>
                    <td class="px-3 py-2 text-center"><?= $hasC ? '<i class="fas fa-check-circle text-green-500"></i>' : '<i class="fas fa-minus text-gray-300"></i>' ?></td>
                    <td class="px-3 py-2 text-center"><?= $hasR ? '<i class="fas fa-check-circle text-green-500"></i>' : '<i class="fas fa-minus text-gray-300"></i>' ?></td>
                    <td class="px-3 py-2 text-center"><?= $hasU ? '<i class="fas fa-check-circle text-green-500"></i>' : '<i class="fas fa-minus text-gray-300"></i>' ?></td>
                    <td class="px-3 py-2 text-center"><?= $hasD ? '<i class="fas fa-check-circle text-green-500"></i>' : '<i class="fas fa-minus text-gray-300"></i>' ?></td>
                    <td class="px-3 py-2 text-center text-gray-500"><?= !empty($otherOps) ? implode(', ', array_unique($otherOps)) : '-' ?></td>
                    <td class="px-3 py-2 text-center font-bold <?= $modData['fail'] === 0 ? 'text-green-600' : 'text-red-600' ?>"><?= $modData['fail'] === 0 ? 'PASS' : 'FAIL' ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Footer -->
    <div class="text-center text-xs text-gray-400 py-4">
        <i class="fas fa-shield-halved text-gray-300 mr-1"></i>
        UAT E2E Test Suite v1.0 | Generated <?= date('Y-m-d H:i:s') ?> | All test data is automatically cleaned up
    </div>
</div>

</body>
</html>
