<?php
// Multi-language support: TH / EN / CN

if (isset($_GET['lang']) && in_array($_GET['lang'], ['th', 'en', 'cn'])) {
    $_SESSION['lang'] = $_GET['lang'];
}
$lang = $_SESSION['lang'] ?? 'en';

$languages = [
    'en' => ['flag' => '<svg class="w-5 h-4 inline-block rounded-sm shadow-sm" viewBox="0 0 60 30"><rect fill="#012169" width="60" height="30"/><path d="M0,0 L60,30 M60,0 L0,30" stroke="#fff" stroke-width="6"/><path d="M0,0 L60,30" stroke="#C8102E" stroke-width="2"/><path d="M60,0 L0,30" stroke="#C8102E" stroke-width="2"/><path d="M30,0 v30 M0,15 h60" stroke="#fff" stroke-width="10"/><path d="M30,0 v30 M0,15 h60" stroke="#C8102E" stroke-width="6"/></svg>', 'name' => 'English', 'short' => 'EN'],
    'th' => ['flag' => '<svg class="w-5 h-4 inline-block rounded-sm shadow-sm" viewBox="0 0 900 600"><rect fill="#ED1C24" width="900" height="600"/><rect fill="#FFFFFF" y="100" width="900" height="400"/><rect fill="#241D4F" y="200" width="900" height="200"/></svg>', 'name' => 'ไทย', 'short' => 'TH'],
    'cn' => ['flag' => '<svg class="w-5 h-4 inline-block rounded-sm shadow-sm" viewBox="0 0 900 600"><rect fill="#DE2910" width="900" height="600"/><g fill="#FFDE00" transform="translate(150,120)"><polygon points="0,-80 18.5,-24.7 78.2,-24.7 29.8,9.4 48.3,64.7 0,30.6 -48.3,64.7 -29.8,9.4 -78.2,-24.7 -18.5,-24.7"/></g><g fill="#FFDE00" transform="translate(300,60)"><polygon points="0,-26.7 6.2,-8.2 26.1,-8.2 9.9,3.1 16.1,21.6 0,10.2 -16.1,21.6 -9.9,3.1 -26.1,-8.2 -6.2,-8.2"/></g><g fill="#FFDE00" transform="translate(360,120)"><polygon points="0,-26.7 6.2,-8.2 26.1,-8.2 9.9,3.1 16.1,21.6 0,10.2 -16.1,21.6 -9.9,3.1 -26.1,-8.2 -6.2,-8.2"/></g><g fill="#FFDE00" transform="translate(360,210)"><polygon points="0,-26.7 6.2,-8.2 26.1,-8.2 9.9,3.1 16.1,21.6 0,10.2 -16.1,21.6 -9.9,3.1 -26.1,-8.2 -6.2,-8.2"/></g><g fill="#FFDE00" transform="translate(300,270)"><polygon points="0,-26.7 6.2,-8.2 26.1,-8.2 9.9,3.1 16.1,21.6 0,10.2 -16.1,21.6 -9.9,3.1 -26.1,-8.2 -6.2,-8.2"/></g></svg>', 'name' => '中文', 'short' => 'CN'],
];

$translations = [
    // Navigation
    'home' => ['en' => 'Home', 'th' => 'หน้าแรก', 'cn' => '首页'],
    'all_products' => ['en' => 'All Products', 'th' => 'สินค้าทั้งหมด', 'cn' => '所有商品'],
    'mix_match' => ['en' => 'Mix & Match', 'th' => 'คละได้', 'cn' => '混搭优惠'],
    'premium' => ['en' => 'Premium', 'th' => 'พรีเมียม', 'cn' => '精选'],
    'wholesale' => ['en' => 'Wholesale', 'th' => 'ขายส่ง', 'cn' => '批发'],
    'news_nav' => ['en' => 'News & Articles', 'th' => 'ข่าวและบทความ', 'cn' => '资讯与文章'],
    'news_page_title' => ['en' => 'News & Articles', 'th' => 'ข่าวและบทความ', 'cn' => '资讯与文章'],
    'news_page_subtitle' => ['en' => 'Updates, promotions, and stories from 100 Baht Shop.', 'th' => 'ข่าวสาร โปรโมชัน และเรื่องราวจาก 100 Baht Shop', 'cn' => '百铢店的动态、活动与文章'],
    'news_filter_all' => ['en' => 'All', 'th' => 'ทั้งหมด', 'cn' => '全部'],
    'news_type_news' => ['en' => 'News', 'th' => 'ข่าว', 'cn' => '新闻'],
    'news_type_pr' => ['en' => 'Press / PR', 'th' => 'ประชาสัมพันธ์', 'cn' => '公关'],
    'news_type_seo' => ['en' => 'Articles (SEO)', 'th' => 'บทความ (SEO)', 'cn' => '文章 SEO'],
    'news_read_more' => ['en' => 'Read more', 'th' => 'อ่านต่อ', 'cn' => '阅读全文'],
    'news_empty' => ['en' => 'No articles yet.', 'th' => 'ยังไม่มีบทความ', 'cn' => '暂无文章'],
    'news_not_found' => ['en' => 'Article not found', 'th' => 'ไม่พบบทความ', 'cn' => '未找到文章'],
    'news_back_list' => ['en' => 'Back to list', 'th' => 'กลับไปรายการ', 'cn' => '返回列表'],
    'post_nearby_stores' => ['en' => 'Nearby stores', 'th' => 'สาขาใกล้เคียง', 'cn' => '附近门店'],
    'post_nearby_stores_admin_hint' => ['en' => 'Optional. Shown at the bottom of this article with links to branch pages. Order follows your store list (Admin → Store locations).', 'th' => 'ไม่บังคับ แสดงท้ายบทความพร้อมลิงก์ไปหน้าสาขา — ลำดับเรียงตามการตั้งค่าสาขาในแอดมิน', 'cn' => '可选。显示在文章底部并链接门店页；顺序与后台门店排序一致。'],
    'news_no_content' => ['en' => 'No content for this language.', 'th' => 'ยังไม่มีเนื้อหาภาษานี้', 'cn' => '此语言暂无正文'],
    'news_db_missing' => ['en' => 'The posts database table is not installed yet. Ask your developer to run database_posts.sql.', 'th' => 'ยังไม่ได้ติดตั้งตารางบทความในระบบ — ให้ผู้ดูแลรัน database_posts.sql', 'cn' => '尚未创建文章数据表，请运行 database_posts.sql'],
    'home_news_title' => ['en' => 'News & Announcements', 'th' => 'ข่าวและประกาศ', 'cn' => '资讯与公告'],
    'home_news_view_all' => ['en' => 'View all news', 'th' => 'ดูข่าวทั้งหมด', 'cn' => '查看全部资讯'],
    'locations_nav' => ['en' => 'Our Stores', 'th' => 'สาขาของเรา', 'cn' => '门店'],
    'locations_page_title' => ['en' => 'Find our stores', 'th' => 'ค้นหาสาขาใกล้คุณ', 'cn' => '查找门店'],
    'locations_page_subtitle' => ['en' => 'Branches across Thailand — tap a marker or card for details.', 'th' => 'สาขาทั่วประเทศ — แตะหมุดหรือการ์ดเพื่อดูรายละเอียด', 'cn' => '泰国各地门店 — 点击标记或卡片查看详情'],
    'locations_filter_region' => ['en' => 'Location', 'th' => 'พื้นที่', 'cn' => '地区'],
    'loc_province_all' => ['en' => 'All branches', 'th' => 'ทุกสาขา', 'cn' => '全部门店'],
    'loc_province_bangkok' => ['en' => 'Bangkok', 'th' => 'กรุงเทพฯ', 'cn' => '曼谷'],
    'loc_province_chiang_mai' => ['en' => 'Chiang Mai', 'th' => 'เชียงใหม่', 'cn' => '清迈'],
    'loc_province_phuket' => ['en' => 'Phuket', 'th' => 'ภูเก็ต', 'cn' => '普吉'],
    'loc_province_pattaya' => ['en' => 'Pattaya', 'th' => 'พัทยา', 'cn' => '芭提雅'],
    'loc_province_hua_hin' => ['en' => 'Hua Hin', 'th' => 'หัวหิน', 'cn' => '华欣'],
    'loc_province_krabi' => ['en' => 'Krabi', 'th' => 'กระบี่', 'cn' => '甲米'],
    'loc_province_nong_khai' => ['en' => 'Nong Khai', 'th' => 'หนองคาย', 'cn' => '廊开'],
    'loc_province_trang' => ['en' => 'Trang', 'th' => 'ตรัง', 'cn' => '董里'],
    'loc_province_other' => ['en' => 'Other', 'th' => 'อื่นๆ', 'cn' => '其他'],
    'locations_empty' => ['en' => 'No branches in this area yet.', 'th' => 'ยังไม่มีสาขาในพื้นที่นี้', 'cn' => '该地区暂无门店'],
    'locations_db_missing' => ['en' => 'Store locations are not set up yet. Ask your admin to run database_store_locations.sql.', 'th' => 'ยังไม่ได้ติดตั้งตารางสาขา — ให้รัน database_store_locations.sql', 'cn' => '尚未创建门店数据表，请运行 database_store_locations.sql'],
    'locations_map_need_key' => ['en' => 'Map: add your Google Maps API key in Admin → SEO → Global / Tracking. (Branch detail pages can use an embedded map without this key — set it per store in Admin → Store locations.)', 'th' => 'แผนที่รวม: ใส่ Google Maps API key ที่แอดมิน → SEO → Global — ถ้า key มีปัญหา ให้ใส่ “Embed map” ในแต่ละสาขา (แอดมิน → สาขาร้าน) แทนได้ ไม่ต้องใช้ key บนหน้ารายละเอียดสาขา', 'cn' => '列表地图：请在后台 SEO 填写 API 密钥。分店详情页可单独嵌入地图（门店管理），无需此密钥。'],
    'locations_map_need_coords' => ['en' => 'To show one map with every branch: add latitude & longitude for each store in Admin → Store locations (paste “Embed map” and save — coordinates may fill automatically — or type them manually). This list page no longer shows separate embeds; branch detail pages can still use an embed.', 'th' => 'เพื่อแสดงแผนที่เดียวมีหมุดทุกสาขา: ใส่ละติจูด/ลองจิจูดทุกสาขาในแอดมิน → สาขาร้าน (วาง Embed แล้วบันทึก ระบบจะลองดึงพิกัดให้ — หรือใส่มือ) หน้ารวมไม่แสดงแผนที่ฝังทีละสาขาแล้ว หน้ารายละเอียดสาขายังใส่ Embed ได้', 'cn' => '要在本页显示一张包含全部门店的地图：请在后台为每个门店填写经纬度（可粘贴嵌入地图链接保存后尝试自动填充）。列表页不再逐个嵌入地图；门店详情页仍可嵌入地图。'],
    'locations_map_combined_heading' => ['en' => 'All branches on one map', 'th' => 'แผนที่รวมทุกสาขา', 'cn' => '全部门店地图'],
    'locations_near_me' => ['en' => 'Stores near me', 'th' => 'สาขาใกล้ฉัน', 'cn' => '附近门店'],
    'locations_near_me_hint' => ['en' => 'Uses your browser location to sort branches and zoom the map. Requires HTTPS on your site.', 'th' => 'ใช้ตำแหน่งจากเบราว์เซอร์เพื่อเรียงสาขาและซูมแผนที่ (เว็บไซต์ควรเป็น HTTPS)', 'cn' => '使用浏览器定位排序门店并缩放地图（建议网站使用 HTTPS）'],
    'locations_near_me_sorted' => ['en' => 'Sorted by distance from you', 'th' => 'เรียงตามระยะจากตำแหน่งคุณ', 'cn' => '已按与您距离排序'],
    'locations_near_me_denied' => ['en' => 'Location permission denied — branch order unchanged.', 'th' => 'ไม่ได้รับอนุญาตให้เข้าถึงตำแหน่ง — ลำดับสาขาไม่เปลี่ยน', 'cn' => '未授予定位权限，排序未改变'],
    'locations_near_me_error' => ['en' => 'Could not detect your location.', 'th' => 'ตรวจจับตำแหน่งไม่ได้', 'cn' => '无法获取您的位置'],
    'locations_map_js_failed' => ['en' => "Google Maps could not load (this is not a latitude/longitude issue).\n\nCheck in Google Cloud Console:\n1) Maps JavaScript API is enabled for this key\n2) Billing is enabled on the project\n3) Key restrictions → if using “HTTP referrers”, add your exact site URLs, e.g. http://localhost/* and http://127.0.0.1/* for XAMPP, plus https://yourdomain.com/*\n4) Open the browser DevTools (F12) → Console and look for errors like ApiNotActivatedMapError or RefererNotAllowedMapError\n\nBranch pages can still use an embedded map without this key.", 'th' => "แผนที่ Google โหลดไม่สำเร็จ (ไม่เกี่ยวกับการใส่ lat/lng ในแอดมิน)\n\nตรวจใน Google Cloud Console:\n1) เปิดใช้ Maps JavaScript API สำหรับคีย์นี้\n2) เปิด Billing ของโปรเจกต์\n3) จำกัดคีย์ → ถ้าเลือก HTTP referrers ให้ใส่ URL ให้ตรง เช่น http://localhost/* และ http://127.0.0.1/* สำหรับ XAMPP และ https://โดเมนจริง/*\n4) กด F12 → Console ดูข้อความ error เช่น ApiNotActivatedMapError หรือ RefererNotAllowedMapError\n\nหน้ารายละเอียดสาขายังใช้แผนที่แบบ Embed ได้โดยไม่ต้องใช้คีย์นี้", 'cn' => "Google 地图无法加载（与后台经纬度无关）。\n请在 Google Cloud 检查：1) 已启用 Maps JavaScript API 2) 已开通结算 3) 密钥限制为 HTTP 引荐来源时，添加与本站一致的 URL（含 localhost）4) F12 控制台查看具体错误。\n门店详情页仍可使用嵌入地图。"],
    'location_map_section' => ['en' => 'Map', 'th' => 'แผนที่', 'cn' => '地图'],
    'location_map_geocode_fail' => ['en' => 'Could not place this address on the map. Try the link below.', 'th' => 'หาตำแหน่งจากที่อยู่ไม่ได้ ลองเปิดลิงก์ด้านล่าง', 'cn' => '无法在地图上定位此地址，请使用下方链接'],
    'location_map_no_api_hint' => ['en' => 'Open the location in Google Maps (no API key needed).', 'th' => 'เปิดตำแหน่งใน Google Maps ได้โดยไม่ต้องมี API key', 'cn' => '无需 API 密钥即可在 Google 地图中打开位置'],
    'location_map_embed_note' => ['en' => 'Embedded map from Google (no JavaScript API key required on this page).', 'th' => 'แผนที่แบบฝังจาก Google (หน้านี้ไม่ต้องใช้ JavaScript API key)', 'cn' => '嵌入的谷歌地图（此页无需 JavaScript API 密钥）'],
    'location_not_found' => ['en' => 'Store not found', 'th' => 'ไม่พบสาขา', 'cn' => '未找到门店'],
    'location_back_list' => ['en' => 'Back to all stores', 'th' => 'กลับไปรายการสาขา', 'cn' => '返回门店列表'],
    'location_directions' => ['en' => 'How to get there', 'th' => 'วิธีเดินทาง', 'cn' => '交通指引'],
    'location_opening_hours' => ['en' => 'Opening hours', 'th' => 'เวลาเปิด-ปิด', 'cn' => '营业时间'],
    'location_phone' => ['en' => 'Phone', 'th' => 'โทรศัพท์', 'cn' => '电话'],
    'location_line' => ['en' => 'LINE', 'th' => 'LINE', 'cn' => 'LINE'],
    'location_open_maps' => ['en' => 'Open in Google Maps', 'th' => 'เปิดใน Google Maps', 'cn' => '在 Google 地图中打开'],
    'loc_card_details' => ['en' => 'Store details', 'th' => 'รายละเอียดสาขา', 'cn' => '门店详情'],
    'loc_gallery' => ['en' => 'Gallery', 'th' => 'แกลเลอรี', 'cn' => '相册'],
    'contact' => ['en' => 'Contact', 'th' => 'ติดต่อ', 'cn' => '联系我们'],
    'contact_follow_us' => ['en' => 'Follow us', 'th' => 'ติดตามเรา', 'cn' => '关注我们'],
    'contact_info_address' => ['en' => 'Address', 'th' => 'ที่อยู่', 'cn' => '地址'],
    'contact_info_hours' => ['en' => 'Business hours', 'th' => 'เวลาทำการ', 'cn' => '营业时间'],
    'contact_send_message' => ['en' => 'Send a message', 'th' => 'ส่งข้อความ', 'cn' => '留言'],
    'contact_form_thanks' => ['en' => "Thank you for your message! We'll reply within 24 hours.", 'th' => 'ขอบคุณสำหรับข้อความ! ทีมงานจะติดต่อกลับภายใน 24 ชั่วโมง', 'cn' => '感谢您的留言！我们将在 24 小时内回复。'],
    'contact_social_line_oa' => ['en' => 'LINE Official', 'th' => 'LINE Official', 'cn' => 'LINE 官方账号'],
    'contact_social_wechat' => ['en' => 'WeChat', 'th' => 'WeChat', 'cn' => '微信'],
    'contact_social_whatsapp' => ['en' => 'WhatsApp', 'th' => 'WhatsApp', 'cn' => 'WhatsApp'],
    'contact_social_tiktok' => ['en' => 'TikTok', 'th' => 'TikTok', 'cn' => 'TikTok'],
    'contact_social_facebook' => ['en' => 'Facebook', 'th' => 'Facebook', 'cn' => 'Facebook'],
    'contact_social_instagram' => ['en' => 'Instagram', 'th' => 'Instagram', 'cn' => 'Instagram'],
    'contact_social_youtube' => ['en' => 'YouTube', 'th' => 'YouTube', 'cn' => 'YouTube'],
    'contact_social_lemon8' => ['en' => 'Lemon8', 'th' => 'Lemon8', 'cn' => 'Lemon8'],
    'contact_social_rednote' => ['en' => 'Rednote (Xiaohongshu)', 'th' => 'Rednote (เซี่ยวหงซู่)', 'cn' => '小红书'],
    'contact_linktree_subtitle' => ['en' => 'All our channels in one place — tap a link below', 'th' => 'รวมช่องทางไว้ที่นี่ — กดลิงก์ด้านล่าง', 'cn' => '所有联系方式如下，点击即可'],
    'contact_linktree_call' => ['en' => 'Call us', 'th' => 'โทรหาเรา', 'cn' => '致电我们'],
    'contact_linktree_write_email' => ['en' => 'Email us', 'th' => 'ส่งอีเมล', 'cn' => '发邮件'],
    'contact_form_subject' => ['en' => 'Subject', 'th' => 'หัวข้อ', 'cn' => '主题'],
    'contact_form_message' => ['en' => 'Message', 'th' => 'ข้อความ', 'cn' => '留言内容'],
    'contact_form_note' => ['en' => 'Optional — we will reply by email', 'th' => 'ไม่บังคับ — ทีมงานจะตอบกลับทางอีเมล', 'cn' => '选填 — 我们将通过邮件回复'],
    'contact_linktree_empty_hint' => ['en' => 'Add phone, email, or social links in Admin → Settings → Contact.', 'th' => 'กรุณาเพิ่มเบอร์ อีเมล หรือโซเชียลที่ แอดมิน → ตั้งค่า → Contact', 'cn' => '请在后台 设置 → Contact 中填写电话、邮箱或社媒链接。'],
    'contact_visit_us' => ['en' => 'Visit us at our stores', 'th' => 'แวะเยี่ยมสาขาของเรา', 'cn' => '到店访问我们'],
    'contact_visit_us_hint' => ['en' => 'Allow location to sort by distance from you.', 'th' => 'อนุญาตตำแหน่งเพื่อเรียงตามระยะใกล้คุณ', 'cn' => '允许定位以按距离排序'],
    'contact_view_all_stores' => ['en' => 'View all branches', 'th' => 'ดูสาขาทั้งหมด', 'cn' => '查看全部门店'],
    'contact_distance_km' => ['en' => 'km away', 'th' => 'กม. จากคุณ', 'cn' => '公里'],
    'contact_directions' => ['en' => 'Directions', 'th' => 'เส้นทาง', 'cn' => '路线'],
    'cart' => ['en' => 'Cart', 'th' => 'ตะกร้า', 'cn' => '购物车'],
    'account' => ['en' => 'Account', 'th' => 'บัญชี', 'cn' => '账户'],
    'login' => ['en' => 'Login', 'th' => 'เข้าสู่ระบบ', 'cn' => '登录'],
    'register' => ['en' => 'Register', 'th' => 'สมัครสมาชิก', 'cn' => '注册'],
    'logout' => ['en' => 'Logout', 'th' => 'ออกจากระบบ', 'cn' => '退出'],
    'search' => ['en' => 'Search products...', 'th' => 'ค้นหาสินค้า...', 'cn' => '搜索商品...'],
    'header_free_ship_full' => ['en' => 'Free shipping on orders ฿500+', 'th' => 'ส่งฟรี! เมื่อสั่งซื้อ 500 บาทขึ้นไป', 'cn' => '满 500 泰铢免运费'],
    'header_track_order' => ['en' => 'Track order', 'th' => 'ติดตามคำสั่งซื้อ', 'cn' => '查询订单'],
    'header_claim_return' => ['en' => 'Claims / Returns', 'th' => 'เคลม / คืนสินค้า', 'cn' => '退换货'],
    'header_language' => ['en' => 'Language:', 'th' => 'ภาษา:', 'cn' => '语言：'],
    'header_shop_subtitle' => ['en' => 'Online convenience store', 'th' => 'ร้านสะดวกซื้อออนไลน์', 'cn' => '线上便利店'],
    /** Fallback เมื่อยังไม่ได้ตั้ง site_name_cn / site_tagline_cn ใน Settings */
    'header_site_name_cn_fallback' => ['en' => '100 Baht Shop Thailand', 'th' => '100 Baht Shop Thailand', 'cn' => '百铢泰国优选店'],
    'header_tagline_cn_fallback' => ['en' => 'Mix & Match quality products from Thailand', 'th' => 'คละสินค้าคุณภาพจากไทย', 'cn' => '泰国优质商品 · 混搭超值购'],
    'categories' => ['en' => 'Categories', 'th' => 'หมวดหมู่', 'cn' => '分类'],
    'home_categories_heading' => ['en' => 'Shop Categories', 'th' => 'หมวดหมู่สินค้า', 'cn' => '商品分类'],
    'filter_all_categories' => ['en' => 'All', 'th' => 'ทั้งหมด', 'cn' => '全部'],
    'deals_nav' => ['en' => 'Deals', 'th' => 'ดีล', 'cn' => '优惠套装'],
    'chat' => ['en' => 'Chat', 'th' => 'แชท', 'cn' => '聊天'],

    // Hero / Home
    'hero_title' => ['en' => 'Everything from', 'th' => 'ทุกอย่างเริ่มต้น', 'cn' => '所有商品仅需'],
    'hero_subtitle' => ['en' => 'Mix & Match quality Thai products at unbeatable prices!', 'th' => 'คละสินค้าคุณภาพจากไทย ราคาสุดคุ้ม!', 'cn' => '混搭泰国优质商品，价格无敌！'],
    'shop_now' => ['en' => 'Shop Now', 'th' => 'ช้อปเลย', 'cn' => '立即购买'],
    'view_all' => ['en' => 'View All', 'th' => 'ดูทั้งหมด', 'cn' => '查看全部'],
    'recommend' => ['en' => 'Recommend', 'th' => 'แนะนำ', 'cn' => '推荐'],
    'home_promo_title' => ['en' => 'Promotions', 'th' => 'โปรโมชัน', 'cn' => '优惠活动'],
    'home_banner_top_title' => ['en' => 'Featured', 'th' => 'แบนเนอร์ด้านบน', 'cn' => '顶部横幅'],
    'home_banner_middle_title' => ['en' => 'Spotlight', 'th' => 'แบนเนอร์กลางหน้า', 'cn' => '中部横幅'],
    'home_banner_bottom_title' => ['en' => 'More from us', 'th' => 'แบนเนอร์ล่าง', 'cn' => '底部横幅'],
    'brochure_cta_title' => ['en' => 'E-Brochure', 'th' => 'แคตตาล็อกออนไลน์', 'cn' => '电子宣传册'],
    'brochure_cta_subtitle' => ['en' => 'Full-screen catalogue — browse deals & categories', 'th' => 'เปิดแคตตาล็อกเต็มจอ ดูโปรและหมวดสินค้า', 'cn' => '全屏宣传册 — 浏览优惠与分类'],
    'brochure_cta_open' => ['en' => 'Open', 'th' => 'เปิด', 'cn' => '打开'],
    'new_arrival' => ['en' => 'New Arrival', 'th' => 'สินค้าใหม่', 'cn' => '新品上市'],
    'best_seller' => ['en' => 'Best Sellers', 'th' => 'สินค้าขายดี', 'cn' => '畅销商品'],
    'why_choose' => ['en' => 'Why Choose Us?', 'th' => 'ทำไมต้องเลือกเรา?', 'cn' => '为什么选择我们？'],
    'best_value' => ['en' => 'Best Value', 'th' => 'คุ้มค่าที่สุด', 'cn' => '超值优惠'],
    'worldwide_ship' => ['en' => 'Worldwide Shipping', 'th' => 'จัดส่งทั่วโลก', 'cn' => '全球配送'],
    'quality' => ['en' => 'Quality Assured', 'th' => 'คุณภาพดี', 'cn' => '品质保证'],

    // Product
    'add_to_cart' => ['en' => 'Add to Cart', 'th' => 'เพิ่มลงตะกร้า', 'cn' => '加入购物车'],
    'buy_now' => ['en' => 'Buy Now', 'th' => 'ซื้อเลย', 'cn' => '立即购买'],
    'description' => ['en' => 'Description', 'th' => 'รายละเอียด', 'cn' => '商品描述'],
    'specifications' => ['en' => 'Specifications', 'th' => 'ข้อมูลจำเพาะ', 'cn' => '规格'],
    'reviews' => ['en' => 'Reviews', 'th' => 'รีวิว', 'cn' => '评价'],
    'you_may_like' => ['en' => 'You May Also Like', 'th' => 'สินค้าที่คุณอาจชอบ', 'cn' => '猜你喜欢'],
    'in_stock' => ['en' => 'In Stock', 'th' => 'มีสินค้า', 'cn' => '有货'],
    'out_of_stock' => ['en' => 'Out of Stock', 'th' => 'สินค้าหมด', 'cn' => '缺货'],
    'only_left' => ['en' => 'Only', 'th' => 'เหลือ', 'cn' => '仅剩'],
    'stock_qty_adjusted' => ['en' => 'Some quantities were adjusted to match available stock.', 'th' => 'ปรับจำนวนในตะกร้าให้ตรงกับสต็อกที่มี', 'cn' => '已根据库存调整购物车数量。'],
    'tracking_number' => ['en' => 'Tracking number', 'th' => 'เลขพัสดุ', 'cn' => '物流单号'],
    'quantity' => ['en' => 'Quantity', 'th' => 'จำนวน', 'cn' => '数量'],
    'free_shipping' => ['en' => 'Free Shipping', 'th' => 'ส่งฟรี', 'cn' => '免运费'],
    'shipping_info' => ['en' => 'Shipping Info', 'th' => 'ข้อมูลจัดส่ง', 'cn' => '配送信息'],
    'return_policy' => ['en' => '7-Day Returns', 'th' => 'คืนสินค้า 7 วัน', 'cn' => '7天退货'],
    'authentic' => ['en' => '100% Authentic', 'th' => 'ของแท้ 100%', 'cn' => '正品保证'],
    'piece' => ['en' => 'pc', 'th' => 'ชิ้น', 'cn' => '件'],
    'pieces' => ['en' => 'pcs', 'th' => 'ชิ้น', 'cn' => '件'],
    'unit' => ['en' => 'unit', 'th' => 'หน่วย', 'cn' => '单位'],
    'save' => ['en' => 'Save', 'th' => 'ประหยัด', 'cn' => '节省'],
    'product_code' => ['en' => 'Product code', 'th' => 'รหัสสินค้า', 'cn' => '商品编号'],

    // Product packs (selling units: single / strip / box / case)
    'pack_select' => ['en' => 'Select pack', 'th' => 'เลือกหน่วยบรรจุ', 'cn' => '选择规格'],
    'pack_size' => ['en' => 'Pack size', 'th' => 'ขนาดบรรจุ', 'cn' => '装量'],
    'pack_single_label' => ['en' => '1 pc', 'th' => 'ชิ้น', 'cn' => '1 件'],
    'pack_single_unit' => ['en' => 'piece', 'th' => 'ชิ้น', 'cn' => '件'],
    'per_piece' => ['en' => '/pc', 'th' => '/ชิ้น', 'cn' => '/件'],

    // Cart
    'shopping_cart' => ['en' => 'Shopping Cart', 'th' => 'ตะกร้าสินค้า', 'cn' => '购物车'],
    'empty_cart' => ['en' => 'Your cart is empty', 'th' => 'ตะกร้าว่างเปล่า', 'cn' => '购物车是空的'],
    'continue_shopping' => ['en' => 'Continue Shopping', 'th' => 'ช้อปต่อ', 'cn' => '继续购物'],
    'order_summary' => ['en' => 'Order Summary', 'th' => 'สรุปคำสั่งซื้อ', 'cn' => '订单摘要'],
    'subtotal' => ['en' => 'Subtotal', 'th' => 'ยอดรวม', 'cn' => '小计'],
    'total' => ['en' => 'Total', 'th' => 'รวมทั้งสิ้น', 'cn' => '合计'],
    'checkout' => ['en' => 'Checkout', 'th' => 'ชำระเงิน', 'cn' => '结算'],
    'savings' => ['en' => 'Savings', 'th' => 'ประหยัด', 'cn' => '优惠'],

    // Checkout
    'shipping_info_title' => ['en' => 'Shipping Information', 'th' => 'ข้อมูลจัดส่ง', 'cn' => '配送信息'],
    'full_name' => ['en' => 'Full Name', 'th' => 'ชื่อ-นามสกุล', 'cn' => '姓名'],
    'email' => ['en' => 'Email', 'th' => 'อีเมล', 'cn' => '电子邮件'],
    'phone' => ['en' => 'Phone', 'th' => 'โทรศัพท์', 'cn' => '电话'],
    'address' => ['en' => 'Address', 'th' => 'ที่อยู่', 'cn' => '地址'],
    'country' => ['en' => 'Country', 'th' => 'ประเทศ', 'cn' => '国家'],
    'payment_method' => ['en' => 'Payment Method', 'th' => 'วิธีชำระเงิน', 'cn' => '支付方式'],
    'bank_transfer' => ['en' => 'Bank Transfer', 'th' => 'โอนเงิน', 'cn' => '银行转账'],
    'qr_code' => ['en' => 'QR Code Payment', 'th' => 'ชำระผ่าน QR Code', 'cn' => '二维码支付'],
    'credit_card' => ['en' => 'Credit/Debit Card', 'th' => 'บัตรเครดิต/เดบิต', 'cn' => '信用卡/借记卡'],
    'cod' => ['en' => 'Cash on Delivery', 'th' => 'เก็บเงินปลายทาง', 'cn' => '货到付款'],
    'place_order' => ['en' => 'Place Order', 'th' => 'สั่งซื้อ', 'cn' => '下单'],

    // Orders
    'my_orders' => ['en' => 'My Orders', 'th' => 'คำสั่งซื้อของฉัน', 'cn' => '我的订单'],
    'order_tracking' => ['en' => 'Order Tracking', 'th' => 'ติดตามพัสดุ', 'cn' => '物流追踪'],
    'order_confirmed' => ['en' => 'Order Confirmed!', 'th' => 'ยืนยันคำสั่งซื้อ!', 'cn' => '订单已确认！'],
    'order_number' => ['en' => 'Order Number', 'th' => 'หมายเลขคำสั่งซื้อ', 'cn' => '订单编号'],
    'pending' => ['en' => 'Pending', 'th' => 'รอดำเนินการ', 'cn' => '待处理'],
    'confirmed' => ['en' => 'Confirmed', 'th' => 'ยืนยันแล้ว', 'cn' => '已确认'],
    'processing' => ['en' => 'Processing', 'th' => 'กำลังจัดเตรียม', 'cn' => '处理中'],
    'shipped' => ['en' => 'Shipped', 'th' => 'จัดส่งแล้ว', 'cn' => '已发货'],
    'delivered' => ['en' => 'Delivered', 'th' => 'ส่งถึงแล้ว', 'cn' => '已送达'],

    // Auth
    'welcome_back' => ['en' => 'Welcome Back', 'th' => 'ยินดีต้อนรับ', 'cn' => '欢迎回来'],
    'create_account' => ['en' => 'Create Account', 'th' => 'สร้างบัญชี', 'cn' => '创建账户'],
    'password' => ['en' => 'Password', 'th' => 'รหัสผ่าน', 'cn' => '密码'],
    'confirm_password' => ['en' => 'Confirm Password', 'th' => 'ยืนยันรหัสผ่าน', 'cn' => '确认密码'],
    'first_name' => ['en' => 'First Name', 'th' => 'ชื่อจริง', 'cn' => '名'],
    'last_name' => ['en' => 'Last Name', 'th' => 'นามสกุล', 'cn' => '姓'],
    'already_have_account' => ['en' => 'Already have an account?', 'th' => 'มีบัญชีอยู่แล้ว?', 'cn' => '已有账户？'],
    'no_account' => ['en' => "Don't have an account?", 'th' => 'ยังไม่มีบัญชี?', 'cn' => '还没有账户？'],
    'my_profile' => ['en' => 'My Profile', 'th' => 'โปรไฟล์', 'cn' => '我的资料'],

    // Coupons
    'coupon_code' => ['en' => 'Coupon Code', 'th' => 'รหัสคูปอง', 'cn' => '优惠券代码'],
    'enter_coupon' => ['en' => 'Enter coupon code...', 'th' => 'ใส่รหัสคูปอง...', 'cn' => '输入优惠券代码...'],
    'apply' => ['en' => 'Apply', 'th' => 'ใช้งาน', 'cn' => '使用'],
    'discount' => ['en' => 'Discount', 'th' => 'ส่วนลด', 'cn' => '折扣'],
    'view_available_coupons' => ['en' => 'View available coupons', 'th' => 'ดูคูปองที่ใช้ได้', 'cn' => '查看可用优惠券'],
    'coupons_title' => ['en' => 'Coupons & Promotions', 'th' => 'คูปองและโปรโมชั่น', 'cn' => '优惠券和促销'],
    'coupons_subtitle' => ['en' => 'Collect coupons and save more on your next order!', 'th' => 'เก็บคูปองเพื่อรับส่วนลดในการสั่งซื้อครั้งถัดไป!', 'cn' => '领取优惠券，下次订单更省钱！'],
    'no_coupons' => ['en' => 'No coupons available at the moment', 'th' => 'ไม่มีคูปองในขณะนี้', 'cn' => '暂无可用优惠券'],
    'min_order' => ['en' => 'Min. order', 'th' => 'สั่งขั้นต่ำ', 'cn' => '最低消费'],
    'days_left' => ['en' => 'days left', 'th' => 'วันที่เหลือ', 'cn' => '天剩余'],
    'last_day' => ['en' => 'Last day!', 'th' => 'วันสุดท้าย!', 'cn' => '最后一天！'],
    'remaining' => ['en' => 'left', 'th' => 'ใบเหลือ', 'cn' => '张剩余'],
    'use_now' => ['en' => 'Use Now', 'th' => 'ใช้เลย', 'cn' => '立即使用'],
    'copy' => ['en' => 'Copy', 'th' => 'คัดลอก', 'cn' => '复制'],
    'applied' => ['en' => 'Applied', 'th' => 'ใช้แล้ว', 'cn' => '已使用'],
    'remove' => ['en' => 'Remove', 'th' => 'ยกเลิก', 'cn' => '取消'],
    'coupon_copied' => ['en' => 'Coupon code copied:', 'th' => 'คัดลอกรหัสคูปองแล้ว:', 'cn' => '优惠券代码已复制:'],
    'coupon_removed' => ['en' => 'Coupon removed', 'th' => 'ยกเลิกคูปองแล้ว', 'cn' => '优惠券已取消'],
    'how_to_use_coupon' => ['en' => 'How to use coupons', 'th' => 'วิธีใช้คูปอง', 'cn' => '如何使用优惠券'],
    'coupon_step_1' => ['en' => 'Click "Use Now" on the coupon you want, or copy the code', 'th' => 'คลิก "ใช้เลย" ที่คูปองที่ต้องการ หรือ คัดลอกโค้ด', 'cn' => '点击 "立即使用" 或复制代码'],
    'coupon_step_2' => ['en' => 'Add products to your cart and go to Checkout', 'th' => 'เพิ่มสินค้าลงตะกร้าแล้วไปหน้าชำระเงิน', 'cn' => '将商品加入购物车并前往结算'],
    'coupon_step_3' => ['en' => 'Enter the coupon code in the "Coupon Code" section to get your discount!', 'th' => 'ใส่โค้ดคูปองที่ช่อง "รหัสคูปอง" เพื่อรับส่วนลด!', 'cn' => '在 "优惠券代码" 中输入代码即可享受折扣！'],

    // Chat
    'live_chat' => ['en' => 'Live Chat', 'th' => 'แชทสด', 'cn' => '在线客服'],
    'chat_greeting' => ['en' => 'Hi! How can we help you?', 'th' => 'สวัสดีค่ะ! มีอะไรให้ช่วยไหม?', 'cn' => '您好！有什么可以帮您的吗？'],
    'type_message' => ['en' => 'Type a message...', 'th' => 'พิมพ์ข้อความ...', 'cn' => '输入消息...'],
    'chat_clear' => ['en' => 'Clear chat', 'th' => 'ล้างแชท', 'cn' => '清空对话'],
    'chat_contact_staff' => ['en' => 'Contact staff', 'th' => 'ติดต่อเจ้าหน้าที่', 'cn' => '联系客服'],
    'chat_contact_title' => ['en' => 'Reach our team', 'th' => 'ช่องทางติดต่อทีมงาน', 'cn' => '联系我们'],
    'chat_contact_page' => ['en' => 'Contact page', 'th' => 'หน้าติดต่อเรา', 'cn' => '联系页面'],
    'chat_cleared' => ['en' => 'Chat cleared. You can start fresh.', 'th' => 'ล้างแชทแล้ว เริ่มสนทนาใหม่ได้เลยค่ะ', 'cn' => '已清空，可以重新开始。'],
    'send' => ['en' => 'Send', 'th' => 'ส่ง', 'cn' => '发送'],

    // PTN branch (Pratunam QR) storefront
    'ptn_page_title' => ['en' => 'Pratunam · PTN Sale', 'th' => 'ประตูน้ำ · PTN Sale', 'cn' => '水门 · PTN 特惠'],
    'ptn_cart_page_title' => ['en' => 'PTN Cart', 'th' => 'ตะกร้า PTN', 'cn' => 'PTN 购物车'],
    'ptn_checkout_page_title' => ['en' => 'Confirm PTN order', 'th' => 'ยืนยันคำสั่งซื้อ PTN', 'cn' => '确认 PTN 订单'],
    'ptn_back_shop' => ['en' => 'Back to shop', 'th' => 'กลับร้าน', 'cn' => '返回店铺'],
    'ptn_nav_label' => ['en' => 'Pratunam · QR Order', 'th' => 'ประตูน้ำ · สั่ง QR', 'cn' => '水门 · 扫码下单'],
    'ptn_hero_title_default' => ['en' => 'Pratunam branch · order in full, delivered to your stay', 'th' => 'สาขาประตูน้ำ · สั่งครบ ส่งถึงที่พัก', 'cn' => '水门分店 · 满额配送至酒店'],
    'ptn_hero_subtitle_default' => ['en' => 'Pratunam zone — pick items below, fast delivery to your hotel', 'th' => 'โซนประตูน้ำ — เลือกสินค้าด้านล่าง ส่งด่วนถึงโรงแรมของคุณ', 'cn' => '水门区 — 在下方选品，快速送至您的酒店'],
    'ptn_hero_badge_default' => ['en' => 'PTN Sale', 'th' => 'PTN Sale', 'cn' => 'PTN 特惠'],
    'ptn_hero_cta_products' => ['en' => 'Browse products', 'th' => 'เลือกสินค้าเลย', 'cn' => '去选商品'],
    'ptn_hero_cta_checkout' => ['en' => 'Checkout', 'th' => 'ไปชำระเงิน', 'cn' => '去结算'],
    'ptn_stat_delivery' => ['en' => 'To your hotel', 'th' => 'ส่งถึงที่พัก', 'cn' => '送至住宿'],
    'ptn_stat_delivery_sub' => ['en' => 'Pratunam zone', 'th' => 'โซนประตูน้ำ', 'cn' => '水门区'],
    'ptn_stat_shipping_free' => ['en' => 'Free', 'th' => 'ฟรี', 'cn' => '免费'],
    'ptn_shipping_label' => ['en' => 'Delivery', 'th' => 'ค่าส่ง', 'cn' => '运费'],
    'ptn_stat_shipping_sub' => ['en' => 'In-store promo', 'th' => 'โปรโมชันหน้าร้าน', 'cn' => '门店活动'],
    'ptn_stat_order' => ['en' => 'Order via shop', 'th' => 'สั่งผ่านร้าน', 'cn' => '官方下单'],
    'ptn_stat_order_sub' => ['en' => 'Genuine · standard', 'th' => 'ของแท้ มาตรฐาน', 'cn' => '正品 · 标准'],
    'ptn_section_title' => ['en' => 'Campaign products', 'th' => 'สินค้าในแคมเปญ', 'cn' => '活动商品'],
    'ptn_section_count' => ['en' => '%d items · tap for details', 'th' => '%d รายการ · แตะการ์ดเพื่อดูรายละเอียด', 'cn' => '%d 款 · 点击查看详情'],
    'ptn_empty_menu' => ['en' => 'No products in the PTN menu yet — go to PTN Menu (QR) in admin to add items.', 'th' => 'ยังไม่มีสินค้าในเมนู PTN — แอดมินไปที่ PTN Menu (QR) เพื่อเพิ่มสินค้า', 'cn' => 'PTN 菜单尚无商品 — 请在后台「PTN Menu (QR)」添加。'],
    'ptn_price_per_unit' => ['en' => 'Per unit', 'th' => 'ราคาต่อชิ้น', 'cn' => '单价'],
    'ptn_price_promo' => ['en' => 'Deal', 'th' => 'โปร', 'cn' => '优惠'],
    'ptn_price_wholesale_row' => ['en' => 'Wholesale / bulk', 'th' => 'ราคาส่ง / ยกลัง', 'cn' => '批发 / 整箱'],
    'ptn_add_to_cart' => ['en' => 'Add to cart', 'th' => 'ใส่ตะกร้า', 'cn' => '加入购物车'],
    'ptn_out_of_stock' => ['en' => 'Out of stock', 'th' => 'หมด', 'cn' => '缺货'],
    'ptn_back_menu' => ['en' => 'PTN menu', 'th' => 'เมนู PTN', 'cn' => 'PTN 菜单'],
    'ptn_cart_heading' => ['en' => 'Cart', 'th' => 'ตะกร้า', 'cn' => '购物车'],
    'ptn_cart_empty' => ['en' => 'Your cart is empty', 'th' => 'ตะกร้าว่าง', 'cn' => '购物车是空的'],
    'ptn_go_shopping' => ['en' => 'Continue shopping', 'th' => 'ไปเลือกสินค้า', 'cn' => '去选购'],
    'ptn_line_subtotal' => ['en' => 'Subtotal', 'th' => 'ยอดสินค้า', 'cn' => '商品小计'],
    'ptn_update_qty' => ['en' => 'Update quantities', 'th' => 'อัปเดตจำนวน', 'cn' => '更新数量'],
    'ptn_proceed_checkout' => ['en' => 'Proceed to checkout', 'th' => 'ดำเนินการสั่งซื้อ', 'cn' => '去结算'],
    'ptn_checkout_nav' => ['en' => 'PTN order', 'th' => 'สั่งซื้อ PTN', 'cn' => 'PTN 下单'],
    'ptn_summary_title' => ['en' => 'Order summary', 'th' => 'สรุปยอด', 'cn' => '金额汇总'],
    'ptn_summary_products' => ['en' => 'Items', 'th' => 'สินค้า', 'cn' => '商品'],
    'ptn_summary_shipping' => ['en' => 'Delivery (Pratunam)', 'th' => 'ค่าส่ง (โซนประตูน้ำ)', 'cn' => '配送费（水门区）'],
    'ptn_summary_grand' => ['en' => 'Total', 'th' => 'รวม', 'cn' => '合计'],
    'ptn_label_name' => ['en' => 'Name', 'th' => 'ชื่อ', 'cn' => '姓名'],
    'ptn_label_phone' => ['en' => 'Phone', 'th' => 'เบอร์โทร', 'cn' => '电话'],
    'ptn_label_email' => ['en' => 'Email (optional)', 'th' => 'อีเมล (ถ้ามี)', 'cn' => '邮箱（选填）'],
    'ptn_label_hotel' => ['en' => 'Hotel / accommodation', 'th' => 'ชื่อโรงแรม / ที่พัก', 'cn' => '酒店 / 住宿'],
    'ptn_label_room' => ['en' => 'Room', 'th' => 'ห้อง', 'cn' => '房号'],
    'ptn_label_notes' => ['en' => 'Notes', 'th' => 'หมายเหตุ', 'cn' => '备注'],
    'ptn_payment_title' => ['en' => 'Payment', 'th' => 'การชำระเงิน', 'cn' => '支付方式'],
    'ptn_payment_cod' => ['en' => 'Cash on delivery (to your room)', 'th' => 'เก็บเงินปลายทาง (ส่งถึงที่พัก)', 'cn' => '货到付款（送至房间）'],
    'ptn_payment_bank' => ['en' => 'Bank transfer', 'th' => 'โอนเงิน', 'cn' => '银行转账'],
    'ptn_confirm_order' => ['en' => 'Place order', 'th' => 'ยืนยันคำสั่งซื้อ', 'cn' => '确认下单'],
    'ptn_err_name' => ['en' => 'Please enter your name', 'th' => 'กรุณากรอกชื่อ', 'cn' => '请填写姓名'],
    'ptn_err_phone' => ['en' => 'Please enter your phone number', 'th' => 'กรุณากรอกเบอร์โทร', 'cn' => '请填写电话'],
    'ptn_err_session' => ['en' => 'Session expired — please refresh', 'th' => 'เซสชันหมดอายุ กรุณารีเฟรช', 'cn' => '会话已过期，请刷新'],
    'ptn_err_order_failed' => ['en' => 'Order could not be placed', 'th' => 'สั่งซื้อไม่สำเร็จ', 'cn' => '下单失败'],
    'ptn_session_expired' => ['en' => 'Session expired.', 'th' => 'เซสชันหมดอายุ', 'cn' => '会话已过期。'],
    'ptn_wholesale_suffix' => ['en' => 'Wholesale', 'th' => 'ราคาส่ง', 'cn' => '批发价'],
    'ptn_wholesale_min' => ['en' => 'Min. %d %s', 'th' => 'ขั้นต่ำ %d %s', 'cn' => '最低 %d %s'],
    'ptn_lang_switch' => ['en' => 'Language', 'th' => 'ภาษา', 'cn' => '语言'],
    'ptn_flash_default_title' => ['en' => 'Flash Sale — Pratunam zone', 'th' => 'แฟลชเซลล์ โซนประตูน้ำ', 'cn' => '水门限时抢购'],
    'ptn_flash_ends_in' => ['en' => 'Ends in', 'th' => 'สิ้นสุดใน', 'cn' => '距结束'],
    'ptn_flash_d' => ['en' => 'd', 'th' => 'วัน', 'cn' => '天'],
    'ptn_flash_unit_days' => ['en' => 'Days', 'th' => 'วัน', 'cn' => '天'],
    'ptn_flash_unit_hrs' => ['en' => 'Hrs', 'th' => 'ชม.', 'cn' => '时'],
    'ptn_flash_unit_mins' => ['en' => 'Mins', 'th' => 'นาที', 'cn' => '分'],
    'ptn_flash_unit_secs' => ['en' => 'Secs', 'th' => 'วินาที', 'cn' => '秒'],
    'ptn_flash_badge_promo' => ['en' => 'Up to 70% off', 'th' => 'ลดสูงสุด 70%', 'cn' => '低至3折'],
    'ptn_flash_badge_upto' => ['en' => 'UP TO', 'th' => 'สูงสุด', 'cn' => '最高'],
    'ptn_flash_badge_pct' => ['en' => '70%', 'th' => '70%', 'cn' => '70%'],
    'ptn_flash_badge_off' => ['en' => 'OFF', 'th' => 'OFF', 'cn' => 'OFF'],
    'ptn_flash_cta' => ['en' => 'Shop flash sale', 'th' => 'ช้อปแฟลชเซลล์', 'cn' => '抢购闪购'],
    'ptn_flash_ended' => ['en' => 'Ended', 'th' => 'สิ้นสุดแล้ว', 'cn' => '已结束'],
    'ptn_flash_card_sale' => ['en' => 'Sale', 'th' => 'ลดพิเศษ', 'cn' => '特价'],
    'ptn_flash_spotlight_label' => ['en' => 'Flash pick', 'th' => 'สินค้าแฟลชแนะนำ', 'cn' => '闪购主推'],
    'ptn_flash_view_product' => ['en' => 'View product', 'th' => 'ดูรายละเอียด', 'cn' => '查看商品'],
    'ptn_address_prefix' => ['en' => 'Pratunam zone — Hotel/stay: %s', 'th' => 'โซนประตูน้ำ — โรงแรม/ที่พัก: %s', 'cn' => '水门区 — 酒店/住宿：%s'],
    'ptn_room_abbr' => ['en' => 'Rm.%s', 'th' => 'ห้.%s', 'cn' => '%s号'],
];

function t($key) {
    global $translations, $lang;
    return $translations[$key][$lang] ?? $translations[$key]['en'] ?? $key;
}

/**
 * Message for Google Maps JS load/auth failure (store locator). If an old deploy is missing
 * the translation row, t() would show the raw key — this always returns human-readable text.
 */
function t_locations_map_js_failed_message(): string {
    $msg = t('locations_map_js_failed');
    if ($msg !== 'locations_map_js_failed') {
        return $msg;
    }
    global $translations;
    if (isset($translations['locations_map_js_failed']['en'])) {
        return $translations['locations_map_js_failed']['en'];
    }
    return "Google Maps could not load (this is not a latitude/longitude issue).\n\nCheck in Google Cloud Console:\n1) Maps JavaScript API is enabled for this key\n2) Billing is enabled on the project\n3) Key restrictions → if using \"HTTP referrers\", add your exact site URLs, e.g. http://localhost/* and http://127.0.0.1/* for XAMPP, plus https://yourdomain.com/*\n4) Open the browser DevTools (F12) → Console and look for errors like ApiNotActivatedMapError or RefererNotAllowedMapError\n\nBranch pages can still use an embedded map without this key.";
}

function currentLang() {
    global $lang;
    return $lang;
}

function langUrl($langCode) {
    $params = $_GET;
    $params['lang'] = $langCode;
    $baseFile = basename($_SERVER['PHP_SELF']);
    return $baseFile . '?' . http_build_query($params);
}

/**
 * ชื่อหมวดภาษาจีนตาม slug — ใช้เมื่อ DB ยังไม่มีคอลัมน์ name_cn หรือยังไม่ได้กรอก
 * (slug ตรงกับ database.sql / database_categories_name_cn.sql)
 */
function normalize_category_slug(string $slug): string {
    $s = trim($slug);

    return $s === '' ? '' : strtolower(str_replace('_', '-', $s));
}

/** Fallback เมื่อ slug ไม่ตรงกับแผนที่ (เช่น นำเข้าจาก ERP) */
function category_cn_by_english_name(string $name): string {
    static $map = [
        'Kitchen & Dining' => '厨房餐饮',
        'Beauty & Skincare' => '美妆护肤',
        'Phone Accessories' => '手机配件',
        'Stationery' => '文具',
        'Toys & Games' => '玩具游戏',
        'Snacks & Food' => '零食食品',
        'Health & Wellness' => '健康养生',
        'Bathroom Accessories' => '浴室用品',
        'Home Decor' => '家居装饰',
        'Bags & Pouches' => '箱包收纳',
        'Socks & Apparel' => '袜子服饰',
        'Hair Accessories' => '发饰用品',
        'Cleaning Supplies' => '清洁用品',
        'Tools & Hardware' => '工具五金',
        'Pet Supplies' => '宠物用品',
        'Car Accessories' => '汽车用品',
        'Garden & Plant' => '园艺绿植',
        'Sports & Fitness' => '运动健身',
        'Storage & Organization' => '收纳整理',
        'Jewelry & Watches' => '珠宝饰品',
        'Sunglasses & Eyewear' => '眼镜太阳镜',
        'Travel Accessories' => '旅行用品',
        'Party Supplies' => '派对用品',
        'Craft & DIY' => '手工DIY',
        'Electronics Accessories' => '电子配件',
        'Baby & Kids' => '婴童用品',
        'Seasonal Items' => '季节性商品',
        'Thai Souvenirs' => '泰国纪念品',
        'Underwear & Basics' => '内衣基础款',
        'Office Supplies' => '办公用品',
    ];
    $k = trim($name);

    return $map[$k] ?? '';
}

function category_cn_by_slug(string $slug): string {
    static $map = [
        'kitchen-dining'       => '厨房餐饮',
        'beauty-skincare'      => '美妆护肤',
        'phone-accessories'    => '手机配件',
        'stationery'           => '文具',
        'toys-games'           => '玩具游戏',
        'snacks-food'          => '零食食品',
        'health-wellness'      => '健康养生',
        'bathroom'             => '浴室用品',
        'home-decor'           => '家居装饰',
        'bags-pouches'         => '箱包收纳',
        'socks-apparel'        => '袜子服饰',
        'hair-accessories'     => '发饰用品',
        'cleaning-supplies'    => '清洁用品',
        'tools-hardware'       => '工具五金',
        'pet-supplies'         => '宠物用品',
        'car-accessories'      => '汽车用品',
        'garden-plant'         => '园艺绿植',
        'sports-fitness'       => '运动健身',
        'storage-organization' => '收纳整理',
        'jewelry-watches'      => '珠宝饰品',
        'sunglasses-eyewear'   => '眼镜太阳镜',
        'travel-accessories'   => '旅行用品',
        'party-supplies'       => '派对用品',
        'craft-diy'            => '手工DIY',
        'electronics-accessories' => '电子配件',
        'baby-kids'            => '婴童用品',
        'seasonal-items'       => '季节性商品',
        'thai-souvenirs'       => '泰国纪念品',
        'underwear-basics'     => '内衣基础款',
        'office-supplies'      => '办公用品',
    ];
    $slug = normalize_category_slug($slug);

    return $map[$slug] ?? '';
}

// ── Google Review Campaign strings (storefront nav link) ──────────────────
// Individual wizard strings are defined inline in review/index.php for clarity.
// Only the nav-facing key is needed here.
// (No nav link currently — campaign is accessed via QR only.)

