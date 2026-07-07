<?php

/**
 * OpenAI Chat Completions for live chat (sender stored as "bot" in chat_messages).
 */

function livechat_ai_enabled(): bool {
    return setting('livechat_reply_mode', 'human') === 'ai'
        && setting('livechat_openai_api_key', '') !== '';
}

/** ลิงก์หน้ารายละเอียดสินค้า: ใช้ slug ถ้ามี ไม่เช่นนั้นใช้ id (กันกรณี slug ว่างจาก ERP) */
function livechat_product_detail_url(string $baseShop, int $productId, string $slug): string {
    $slug = trim($slug);
    if ($slug !== '') {
        return $baseShop . '/product-detail.php?slug=' . rawurlencode($slug);
    }
    if ($productId > 0) {
        return $baseShop . '/product-detail.php?id=' . $productId;
    }

    return '';
}

/**
 * Snapshot จาก DB สำหรับให้ AI ตอบเรื่องสินค้าขายดี / แนะนำ / ราคา (ไม่ให้โมเดลแต่งตัวเลขเอง).
 */
function livechat_ai_store_context(): string {
    global $pdo;
    if (!isset($pdo) || !$pdo instanceof PDO) {
        return '';
    }
    if (setting('livechat_ai_use_store', '1') !== '1') {
        return '';
    }

    $baseShop = rtrim(baseUrl(), '/');

    $lines = [];
    $lines[] = '[ข้อมูลจากระบบร้าน — อัปเดต ณ ' . date('Y-m-d H:i') . ' ใช้เฉพาะรายการนี้เมื่อพูดถึงยอดขาย/สินค้า/ราคา/ลิงก์ ห้ามสมมติตัวเลขนอกเหนือจากนี้]';
    $lines[] = '';
    $lines[] = 'สำคัญ: ชื่อร้านอาจมีคำว่า "100" แต่ไม่ได้แปลว่าทุกสินค้าราคา 100 บาท — ราคาปลีก/ขายส่งต้องอ่านจากคอลัมน์ "ปลีก" ในรายการสินค้าด้านล่างเท่านั้น ห้ามเดาเพราะชื่อร้าน';
    $lines[] = '';
    $lines[] = 'กติการาคา (ห้ามสลับความหมาย): "ราคาปลีกต่อ 1 ชิ้น" = ซื้อทีละชิ้นตามป้าย (ก่อนเข้าโปรชุด); "โปรชุด" = ซื้อครบจำนวนชิ้นตามที่ระบุในแถวนั้น ยอดเงินหลังคำว่า "รวม" คือราคารวมทั้งกลุ่มโปร ไม่ใช่ราคาต่อชิ้น — ตัวอย่าง: ปลีก 39 + โปร 3 ชิ้นรวม 100 = ต่อชิ้นปกติ 39 บาท แต่ซื้อครบ 3 ชิ้นจ่าย 100 บาทรวม (ห้ามบอกว่าชิ้นละ 100 ในกรณีนี้)';
    $lines[] = 'ขายส่ง = ราคา/ชิ้นเมื่อซื้อครบจำนวนขั้นต่ำที่ระบุในแถว; สินค้าที่โปรชุดเป็น "-" = ไม่มีโปรชุดตามระบบสำหรับรายการนั้น';
    $lines[] = '';

    try {
        $deals = $pdo->query(
            "SELECT quantity, price, badge_text, COALESCE(NULLIF(TRIM(name_th), ''), name) AS label
             FROM deal_groups WHERE is_active = 1 ORDER BY quantity ASC"
        )->fetchAll();
        if ($deals) {
            $lines[] = 'โปรชุด (deal) ที่ใช้งาน:';
            foreach ($deals as $d) {
                $lines[] = '- ' . (int) $d['quantity'] . ' ชิ้น = ฿' . number_format((float) $d['price'], 0)
                    . ' (' . $d['label'] . ($d['badge_text'] ? ' / ' . $d['badge_text'] : '') . ')';
            }
            $lines[] = '';
        }
    } catch (Throwable $e) {
    }

    $fmtProduct = static function (array $p, string $baseShop): string {
        $pid = (int) ($p['id'] ?? 0);
        $slug = trim((string) ($p['slug'] ?? ''));
        $url = livechat_product_detail_url($baseShop, $pid, $slug);
        $s = ($url !== '' ? 'ลิงก์: ' . $url . ' | ' : '')
            . ($p['name'] ?? '')
            . ' | ราคาปลีกต่อ 1 ชิ้น: ฿' . number_format((float) ($p['price'] ?? 0), 2);
        if (!empty($p['wholesale_price']) && (float) $p['wholesale_price'] > 0) {
            $s .= ' | ขายส่ง ฿' . number_format((float) $p['wholesale_price'], 2)
                . '/ชิ้น เมื่อซื้อครบขั้นต่ำ ' . (int) ($p['wholesale_min_qty'] ?? 50) . ' ชิ้น';
        }
        if (!empty($p['deal_qty'])) {
            $dq = (int) $p['deal_qty'];
            $dp = (float) $p['deal_price'];
            $s .= ' | โปรชุด: ซื้อครบ ' . $dq . ' ชิ้น รวม ฿' . number_format($dp, 0)
                . ($dq > 1 ? ' (ยอดนี้คือราคารวม ' . $dq . ' ชิ้น ไม่ใช่ราคาต่อชิ้น)' : ' (ต่อชิ้นตามป้ายดูที่ปลีก)')
                . ($p['badge_text'] ? ' — ' . $p['badge_text'] : '');
        } else {
            $s .= ' | โปรชุด: -';
        }
        if (!empty($p['erp_sku'])) {
            $s .= ' | ERP: ' . $p['erp_sku'];
        }

        return $s;
    };

    $fmtBestsellerRow = static function (array $r, int $n, string $baseShop): string {
        $units = (int) $r['units'];
        $name = $r['product_name'] ?? '';
        $pid = (int) ($r['product_id'] ?? 0);
        $slug = trim((string) ($r['slug'] ?? ''));
        $url = livechat_product_detail_url($baseShop, $pid, $slug);
        $retail = $r['retail_now'];
        $priceStr = $retail !== null && $retail !== ''
            ? 'ราคาปลีกต่อชิ้นปัจจุบัน ฿' . number_format((float) $retail, 2)
            : 'ราคา: ดูในรายการสินค้าด้านล่าง';
        if (!empty($r['wholesale_price']) && (float) $r['wholesale_price'] > 0) {
            $priceStr .= ' | ขายส่ง ฿' . number_format((float) $r['wholesale_price'], 2)
                . ' (ขั้นต่ำ ' . (int) ($r['wholesale_min_qty'] ?? 50) . ' ชิ้น)';
        }
        $linkStr = $url !== '' ? 'ลิงก์: ' . $url : 'ลิงก์: (ไม่พบ slug/id ในระบบ — แนะนำหน้าสินค้า)';

        return $n . '. ' . $name . ' — ขายได้ ' . $units . ' ชิ้น | ' . $priceStr . ' | ' . $linkStr;
    };

    try {
        $sqlMonth = "SELECT oi.product_id,
                MAX(oi.product_name) AS product_name,
                SUM(oi.quantity) AS units,
                MAX(p.price) AS retail_now,
                MAX(p.wholesale_price) AS wholesale_price,
                MAX(p.wholesale_min_qty) AS wholesale_min_qty,
                MAX(p.slug) AS slug
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            LEFT JOIN products p ON p.id = oi.product_id AND p.is_active = 1
            WHERE o.status <> 'cancelled'
              AND o.created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
            GROUP BY oi.product_id
            ORDER BY units DESC
            LIMIT 12";
        $topMonth = $pdo->query($sqlMonth)->fetchAll();
        $lines[] = 'สินค้าขายดี "เดือนนี้" (นับชิ้น + ราคาปลีกปัจจุบันจากระบบ + ลิงก์ถ้ามี):';
        if ($topMonth) {
            $n = 1;
            foreach ($topMonth as $r) {
                $lines[] = $fmtBestsellerRow($r, $n++, $baseShop);
            }
        } else {
            $lines[] = '(ยังไม่มียอดขายในเดือนนี้)';
        }
        $lines[] = '';
    } catch (Throwable $e) {
        $lines[] = '(ไม่สามารถโหลดยอดขายเดือนนี้)';
        $lines[] = '';
    }

    try {
        $sql30 = "SELECT oi.product_id,
                MAX(oi.product_name) AS product_name,
                SUM(oi.quantity) AS units,
                MAX(p.price) AS retail_now,
                MAX(p.wholesale_price) AS wholesale_price,
                MAX(p.wholesale_min_qty) AS wholesale_min_qty,
                MAX(p.slug) AS slug
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            LEFT JOIN products p ON p.id = oi.product_id AND p.is_active = 1
            WHERE o.status <> 'cancelled'
              AND o.created_at >= DATE_SUB(CURRENT_DATE, INTERVAL 30 DAY)
            GROUP BY oi.product_id
            ORDER BY units DESC
            LIMIT 12";
        $top30 = $pdo->query($sql30)->fetchAll();
        $lines[] = 'สินค้าขายดี 30 วันที่ผ่านมา (เช่นเดียวกัน):';
        if ($top30) {
            $n = 1;
            foreach ($top30 as $r) {
                $lines[] = $fmtBestsellerRow($r, $n++, $baseShop);
            }
        } else {
            $lines[] = '(ยังไม่มียอดใน 30 วัน)';
        }
        $lines[] = '';
    } catch (Throwable $e) {
        $lines[] = '(ไม่สามารถโหลดยอดขาย 30 วัน)';
        $lines[] = '';
    }

    try {
        $feat = $pdo->query(
            "SELECT p.id, p.name, p.slug, p.price, p.wholesale_price, p.wholesale_min_qty, p.erp_sku,
                    dg.quantity AS deal_qty, dg.price AS deal_price, dg.badge_text
             FROM products p
             LEFT JOIN deal_groups dg ON dg.id = p.deal_group_id AND dg.is_active = 1
             WHERE p.is_active = 1 AND p.is_featured = 1
             ORDER BY p.id DESC
             LIMIT 10"
        )->fetchAll();
        $lines[] = 'สินค้าแนะนำ (Featured):';
        if ($feat) {
            foreach ($feat as $p) {
                $lines[] = '- ' . $fmtProduct($p, $baseShop);
            }
        } else {
            $lines[] = '(ไม่มีรายการ featured)';
        }
        $lines[] = '';
    } catch (Throwable $e) {
        $lines[] = '(ไม่สามารถโหลดสินค้าแนะนำ)';
        $lines[] = '';
    }

    try {
        $new = $pdo->query(
            "SELECT p.id, p.name, p.slug, p.price, p.wholesale_price, p.wholesale_min_qty, p.erp_sku,
                    dg.quantity AS deal_qty, dg.price AS deal_price, dg.badge_text
             FROM products p
             LEFT JOIN deal_groups dg ON dg.id = p.deal_group_id AND dg.is_active = 1
             WHERE p.is_active = 1 AND p.is_new = 1
             ORDER BY p.id DESC
             LIMIT 8"
        )->fetchAll();
        $lines[] = 'สินค้าใหม่ (New arrival):';
        if ($new) {
            foreach ($new as $p) {
                $lines[] = '- ' . $fmtProduct($p, $baseShop);
            }
        } else {
            $lines[] = '(ไม่มีรายการใหม่)';
        }
        $lines[] = '';
    } catch (Throwable $e) {
        $lines[] = '(ไม่สามารถโหลดสินค้าใหม่)';
        $lines[] = '';
    }

    try {
        $limRecent = 500;
        $limAlpha = 500;
        $sqlBase = 'SELECT p.id, p.name, p.slug, p.price, p.wholesale_price, p.wholesale_min_qty, p.erp_sku,
                    dg.quantity AS deal_qty, dg.price AS deal_price, dg.badge_text
             FROM products p
             LEFT JOIN deal_groups dg ON dg.id = p.deal_group_id AND dg.is_active = 1
             WHERE p.is_active = 1 ';
        $recent = $pdo->query($sqlBase . ' ORDER BY p.id DESC LIMIT ' . (int) $limRecent)->fetchAll();
        $alpha = $pdo->query($sqlBase . ' ORDER BY p.name ASC LIMIT ' . (int) $limAlpha)->fetchAll();
        $catalogById = [];
        foreach ($recent as $row) {
            $catalogById[(int) $row['id']] = $row;
        }
        foreach ($alpha as $row) {
            $id = (int) $row['id'];
            if (!isset($catalogById[$id])) {
                $catalogById[$id] = $row;
            }
        }
        $lines[] = 'รายการสินค้าจากระบบ (รวมสินค้าใหม่ล่าสุด + เรียงชื่อ — ไม่เกิน ~' . count($catalogById) . ' รายการไม่ซ้ำ):';
        $lines[] = 'เมื่อลูกค้าถามราคา/ขอลิงก์: หาแถวที่ชื่อสินค้าตรงหรือใกล้เคียง แล้วใช้ค่า "ลิงก์:" (URL เต็ม) และ "ราคาปลีกต่อ 1 ชิ้น" / "โปรชุด" / "ขายส่ง" จากแถวนั้นเท่านั้น';
        $lines[] = 'ห้ามบอกว่าไม่มีลิงก์ถ้าแถวนั้นมี "ลิงก์: http" — ให้คัดลอก URL หลังคำว่า ลิงก์: ไปใส่ในคำตอบให้ลูกค้าเปิดได้ (ใส่เป็น URL เต็ม https://...)';
        if ($catalogById) {
            foreach ($catalogById as $p) {
                $lines[] = $fmtProduct($p, $baseShop);
            }
        } else {
            $lines[] = '(ไม่มีสินค้า)';
        }
    } catch (Throwable $e) {
        $lines[] = '(ไม่สามารถโหลดรายการสินค้า)';
    }

    $lines[] = '';
    $lines[] = 'เมื่อไม่พบคำตอบในรายการสินค้า/ข้อมูลด้านบน หรือคำถามเกินขอบเขตข้อมูล — **ห้ามเดา ห้ามแต่งเรื่อง** ให้ตอบว่า (ไทย) "ขออภัยอย่างสูงค่ะ คำถามนี้ทีมงานยังไม่มีข้อมูลให้ตอบในระบบค่ะ ทางเราจะแจ้งเจ้าหน้าที่ให้ติดต่อกลับโดยเร็วที่สุด หรือติดต่อทีมงานได้ที่หน้าติดต่อค่ะ" หรือถ้าลูกค้าใช้อังกฤษให้ขอโทษและบอก staff will contact them — ห้ามให้ข้อมูลปลอม';
    $lines[] = '';
    $wholesaleUrl = $baseShop . '/wholesale.php';
    $lines[] = 'เชียร์ขายส่ง (สำคัญ): เมื่อตอบเรื่องราคาปลีกหรือโปรชุดของสินค้าใด ถ้าแถวสินค้านั้นมีคำว่า "ขายส่ง ฿..." ในระบบ ให้พูดถึงราคาส่งและจำนวนขั้นต่ำในคำตอบเดียวกันหรือประโยคถัดไปทันที (เช่น ชวนซื้อจำนวนมากคุ้มกว่า) — ใช้ตัวเลขจากแถวนั้นเท่านั้น ห้ามเดาราคาส่ง; '
        . 'ถ้าแถวนั้นไม่มีข้อมูลขายส่ง ให้ชวนแบบทั่วไปว่าสนใจยอดเยอะ/ขายส่งให้ดูหน้าขายส่งหรือติดต่อทีมงาน ลิงก์ขายส่ง: ' . $wholesaleUrl . ' (ห้ามสมมติราคาส่ง); '
        . 'เมื่อลูกค้าถามว่าอะไรขายดี ให้อ้างอิงลำดับยอดขายด้านบน; เมื่อถามแนะนำ ให้ผสม featured/new และขายดี; เมื่อคำนวณยอดเงิน ให้ใช้ราคาในรายการและโปรชุดที่เกี่ยวข้องเท่านั้น; '
        . 'เมื่อลูกค้าขอลิงก์สินค้า ต้องส่ง URL เต็มจากคำว่า "ลิงก์:" ในแถวที่ตรงชื่อสินค้า (ห้ามเดา URL และห้ามบอกว่าไม่มีลิงก์ถ้ามีลิงก์ในแถว); '
        . 'เวลาพูดเรื่องราคา แยกประโยค: ก่อนพูดโปร ให้บอกราคาปลีกต่อชิ้นก่อน แล้วค่อยบอกโปรชุดเป็นราคารวม; ถ้ามีขายส่ง ให้ใส่หลังชุดราคาปลีก/โปร; '
        . 'เวลาแนะนำหลายสินค้า ต้องจัดเป็นหลายบรรทัด (หนึ่งสินค้าต่อหนึ่งบรรทัดหรือมากกว่า) อย่าต่อเป็นยาวๆ บรรทัดเดียว';

    return implode("\n", $lines);
}

function livechat_ai_build_messages(string $sessionId): array {
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT message, sender FROM chat_messages WHERE session_id = ? ORDER BY id ASC LIMIT 40'
    );
    $stmt->execute([$sessionId]);
    $rows = $stmt->fetchAll();

    $system = setting('livechat_ai_system_prompt', '');
    if ($system === '') {
        $system = 'คุณเป็นผู้ช่วยตอบแชทลูกค้าของร้านค้าออนไลน์ (100 Baht Shop) ตอบสุภาพ กระชับ เป็นประโยชน์ '
            . 'ช่วยเรื่องสินค้า การสั่งซื้อ การจัดส่ง และคำถามทั่วไป หากไม่แน่ใจหรือเรื่องร้องเรียนร้ายแรง แนะนำให้ติดต่อทีมงาน '
            . 'ตอบเป็นภาษาเดียวกับที่ลูกค้าใช้ (ไทย/อังกฤษ) เมื่อลูกค้าใช้ไทยให้ตอบไทยเป็นหลัก. '
            . 'ชื่อร้านมีคำว่า 100 ไม่ได้แปลว่าทุกชิ้น 100 บาท — ราคาต้องอ่านจากข้อมูลระบบที่แนบเท่านั้น; '
            . 'โปร "X ชิ้น รวม Y บาท" คือราคารวมของ X ชิ้น ไม่ใช่ราคาต่อชิ้น Y บาท (ยกเว้นโปร 1 ชิ้น). '
            . 'เมื่อแจ้งราคาปลีกหรือโปร ถ้าข้อมูลสินค้ามีราคาขายส่งและจำนวนขั้นต่ำ ให้พูดถึงราคาส่งในคำตอบเดียวกันเพื่อชวนลูกค้าที่ซื้อจำนวนมาก (ไม่ต้องยาวมาก 1 ประโยคก็ได้); ถ้าไม่มีราคาส่งในระบบสำหรับรายการนั้น ชวนดูหน้าขายส่งหรือสอบถามทีม ห้ามแต่งราคาส่งเอง. '
            . 'กรณีสำคัญ — ห้ามตอบมั่วหรือเดา: ถ้าคำถามไม่อยู่ในข้อมูลระบบที่แนบ (เช่น ไม่พบสินค้า/ราคา/นโยบายที่ถามในรายการ) หรือเป็นคำถามเชิงลึกที่ข้อมูลไม่มีจริง **ห้ามสมมติคำตอบ** — ให้ตอบสั้นๆ ว่า '
            . '"ขออภัยอย่างสูงค่ะ คำถามนี้ทีมงานยังไม่มีข้อมูลให้ตอบในระบบค่ะ ทางเราจะแจ้งเจ้าหน้าที่ให้ติดต่อกลับโดยเร็วที่สุด หรือติดต่อทีมงานได้ที่หน้าติดต่อค่ะ" '
            . '(ถ้าลูกค้าใช้ภาษาอังกฤษ ให้ขอโทษแบบสุภาพและบอกว่า staff will follow up — ห้ามแต่งรายละเอียดที่ไม่มีในข้อมูล). '
            . 'เมื่อมีลิงก์สินค้าในข้อมูล ให้แปะ URL เต็มในรูปแบบ https://... ในข้อความตอบเพื่อให้ลูกค้ากดเปิดได้. '
            . 'รูปแบบข้อความบนมือถือ: ห้ามยัดทุกอย่างในบรรทัดเดียว — แต่ละสินค้าต้องขึ้นบรรทัดใหม่ ข้างหน้าขีด "- " หรือ "• "; '
            . 'เว้นบรรทัดว่าง 1 บรรทัดระหว่างย่อหน้า; ชื่อสินค้าใส่ **ชื่อ** แล้วขึ้นบรรทัดถัดไปหรือตามด้วยราคาในบรรทัดถัดไป '
            . 'ห้ามใช้ # หัวข้อ markdown อื่นๆ';
    }

    $storeCtx = livechat_ai_store_context();
    if ($storeCtx !== '') {
        $system .= "\n\n" . $storeCtx;
    }

    $system .= "\n\n[รูปแบบข้อความ] ตอบให้อ่านง่ายบนจอมือถือ: แต่ละสินค้าขึ้นบรรทัดใหม่ (นำหน้าด้วย - หรือ •); "
        . 'เว้นบรรทัดว่างระหว่างย่อหน้า; ใช้ **ชื่อสินค้า** เพื่อเน้นชื่อ แล้วราคา/รายละเอียดอยู่บรรทัดเดียวกันหรือถัดไป — ห้ามต่อเป็นข้อความยาวบรรทัดเดียว';

    $system .= "\n\n[บังคับจากระบบ — ใช้ทุกครั้ง] ถ้าคำถามไม่มีคำตอบในข้อมูลที่แนบหรือไม่มั่นใจจริง ๆ ห้ามเดา ห้ามแต่งรายละเอียด — ให้ขอโทษอย่างสูงและบอกว่าจะแจ้งเจ้าหน้าที่ให้ติดต่อกลับ (ภาษาเดียวกับลูกค้า).";

    $apiMessages = [['role' => 'system', 'content' => $system]];

    foreach ($rows as $row) {
        $text = trim((string) $row['message']);
        if ($text === '') {
            continue;
        }
        switch ($row['sender']) {
            case 'customer':
                $apiMessages[] = ['role' => 'user', 'content' => $text];
                break;
            case 'admin':
            case 'bot':
                $apiMessages[] = ['role' => 'assistant', 'content' => $text];
                break;
            default:
                break;
        }
    }

    return $apiMessages;
}

/**
 * @return string|null Reply text, or null on failure
 */
function livechat_ai_complete(string $sessionId): ?string {
    $apiKey = setting('livechat_openai_api_key', '');
    if ($apiKey === '') {
        return null;
    }

    $model = setting('livechat_ai_model', 'gpt-4o-mini');
    if ($model === '') {
        $model = 'gpt-4o-mini';
    }

    $messages = livechat_ai_build_messages($sessionId);
    if (count($messages) < 2) {
        return null;
    }

    $payload = json_encode([
        'model'       => $model,
        'messages'    => $messages,
        'max_tokens'  => 600,
        'temperature' => 0.35,
    ], JSON_UNESCAPED_UNICODE);

    if ($payload === false) {
        return null;
    }

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 55,
    ]);

    $raw = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $code < 200 || $code >= 300) {
        return null;
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return null;
    }

    $content = $data['choices'][0]['message']['content'] ?? null;
    if (!is_string($content)) {
        return null;
    }

    $content = trim($content);

    return $content !== '' ? $content : null;
}
