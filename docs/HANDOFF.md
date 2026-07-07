# Handoff — 100 Baht Shop E-commerce (ecomv1)

เอกสารส่งมอบโปรเจกต์สำหรับทีมที่รับงานต่อ ไม่ต้องอ้างอิงประวัติการพัฒนาก่อนหน้า

## URLs

| สภาพแวดล้อม | URL |
|-------------|-----|
| Production | https://100bahtshopthailand.com/ |
| Admin | https://100bahtshopthailand.com/admin/ |
| Local (XAMPP) | http://localhost/rt-ecom/ |

## Requirements

- PHP **8.0+** (extensions: pdo_mysql, mbstring, json, gd)
- MySQL / MariaDB
- Node.js (สำหรับ build Tailwind เท่านั้น)
- Composer (ถ้าต้องติดตั้ง vendor ใหม่)

## First-time setup (local)

1. Clone repo และวางใน `htdocs/rt-ecom`
2. สร้าง DB `bahtshop_ecom` แล้ว import `database.sql` + ไฟล์ `database_*.sql` ตามลำดับ
3. Copy config:
   ```bash
   copy config\database.example.php config\database.local.php
   copy config\app.example.php config\app.local.php
   ```
4. แก้ `database.local.php` (local: user `root`, password ว่าง)
5. แก้ `app.local.php` → `return '/rt-ecom';`
6. เปิด http://localhost/rt-ecom/

รายละเอียดเพิ่ม: [README.md](../README.md)

## Production config (ไม่อยู่ใน Git)

อัปโหลด/สร้างบน server เอง — ดู [docs/CREDENTIALS.template.txt](CREDENTIALS.template.txt)

| ไฟล์บน server | หน้าที่ |
|---------------|---------|
| `config/database.local.php` | MySQL production |
| `config/app.local.php` | URL base path (มักเป็น `''` หรือ `/Phum`) |
| `deploy/deploy.ftp.json` | FTP deploy (เครื่อง dev เท่านั้น) |

## Deploy to production

```powershell
# อัปเฉพาะไฟล์ที่เปลี่ยน (แนะนำ)
powershell -ExecutionPolicy Bypass -File tools\deploy-changed.ps1

# หรือ WinSCP sync
powershell -ExecutionPolicy Bypass -File tools\deploy.ps1
```

**ห้าม** overwrite `assets/uploads/` บน server (รูปสินค้าจริง)

## ERP price markup (กฎธุรกิจ)

ตั้งค่า: **Admin → ERP Status** (global) และ **Admin → Categories** (per category)

| สถานการณ์ | ราคาบนเว็บ |
|-----------|------------|
| สินค้าปกติ (มี `erp_sku` / sync จาก ERP) | ราคา ERP + markup (%, ฿, ปัดเศษ) |
| แก้รูปใน Admin แล้ว (`image_override = 1`) | **ราคา ERP ตรงๆ** ไม่บวก markup |
| แก้ราคาเองใน Admin (`price_override = 1`) | ราคาที่ตั้ง — ไม่ถูกทับ |

**รูปสินค้า:** ไม่ sync จาก ERP — อัปโหลดใน Admin / Media Library เท่านั้น

**Recalculate all prices:** ปรับเฉพาะ `price` / `erp_price` — **ไม่แตะรูป**

ไฟล์หลัก: `includes/erp_price_markup.php`, `includes/erp_sync.php`

Migration DB (ถ้ายังไม่มีคอลัมน์): `database_erp_price_markup.sql`

## Cron (ถ้าเปิด ERP sync)

- `cron/sync_products.php`
- `cron/sync_branches.php`

เปิดใช้ใน Admin → ERP Status → Enable ERP sync

## Checklist หลังรับมอบ

- [ ] Clone + รัน local ได้
- [ ] Login Admin production ได้
- [ ] ERP Status → Recalculate ทดสอบ (toast สีเขียว)
- [ ] เปิดสินค้า 1 ชิ้นที่แก้รูป + 1 ชิ้นปกติ — ตรวจราคา
- [ ] ทดสอบ deploy dry-run (`deploy-changed.ps1 -DryRun`)

## Support files

| Path | คำอธิบาย |
|------|----------|
| `admin/` | Back-office |
| `api/` | JSON endpoints |
| `includes/` | Shared PHP + ERP markup |
| `cron/` | Scheduled jobs |
| `database_*.sql` | Schema patches |
