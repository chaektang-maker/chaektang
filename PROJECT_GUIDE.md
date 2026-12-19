# คู่มือสถาปัตยกรรมระบบ & สรุปฟีเจอร์ทั้งหมดของโปรเจกต์ "แจกตัง" (Chaek Tang)

> **คำแนะนำสำหรับ AI Agent (เมื่อเปิดโปรเจกต์นี้ในไดรฟ์ใหม่ / เครื่องใหม่ / แชทใหม่):**
> ไฟล์นี้รวบรวมโครงสร้างระบบ โมเดลธุรกิจ กฎการทำงาน และฟีเจอร์ทั้งหมดที่ได้พัฒนาไว้แล้ว กรุณาอ่านไฟล์นี้ก่อนเริ่มแก้ไขโค้ดทุกครั้งเพื่อให้เข้าใจบริบทของระบบครบ 100%

---

## 1. ภาพรวมเทคโนโลยี & กฎเหล็กของระบบ (Core Rules)
- **Stack:** Laravel 11/12 + Inertia.js + Vue 3 (Composition API) + Tailwind CSS + MySQL
- **กฎเหล็กด้าน Error Handling (สำคัญมาก):**
  - **ห้ามแสดง Internal Error / Stack Trace / ชื่อไฟล์โค้ด PHP (`app\Http\Controllers\...`) ออกทางหน้าจอให้ผู้ใช้เห็นเด็ดขาด**
  - ใน `.env` ตั้งค่า `APP_DEBUG=false` เสมอ
  - ใน `bootstrap/app.php` มีการดักจับ `\Throwable` ระดับ Global:
    - หากเกิด Error ตอนกดปุ่มส่งฟอร์ม (`POST / PUT / PATCH / DELETE`) จะบันทึก Log ลง `storage/logs/laravel.log` แล้ว `back()->with('error', ...)` แสดงแถบแจ้งเตือนภาษาไทยสุภาพใน `AuthenticatedLayout.vue`
    - หากเกิด Error ตอนเปิดหน้าเว็บ (`GET`) จะแสดงหน้า `resources/js/Pages/Errors/Error.vue` เป็นภาษาไทยดีไซน์สะอาดตาพร้อมปุ่มย้อนกลับและลองใหม่
- **กฎการจัดการวันที่ (`draw_date`):**
  - ในโมเดล `LottoData` คอลัมน์ `draw_date` ถูก cast เป็น `date` (`Carbon`)
  - ในโมเดล `LotteryNumber` และ `LotteryResult` คอลัมน์ `draw_date` เป็น `string` (`YYYY-MM-DD`)
  - ดังนั้นเวลาแปลงวันที่ต้องเช็ก `$d instanceof \DateTimeInterface ? $d->format('Y-m-d') : substr((string) $d, 0, 10)` เสมอ ห้ามเรียก `->format()` ตรงๆ บน `LotteryNumber::$draw_date`
- **ไอคอนและดีไซน์หน้าเว็บ:**
  - แถบเมนูนำทาง (`resources/js/Components/Navigation.vue`) แบ่งเป็น **2 แถว แถวละ 6 เมนู** เพื่อไม่ให้เมนูเบียดกัน
  - ใช้ **SVG Vector Icons** ที่คมชัดแทนอีโมจิการ์ตูน
  - ระบบข้อความแจ้งเตือนและ Validation เป็น **ภาษาไทยทั้งหมด (`lang/th/`)**

---

## 2. ระบบแยกสิทธิ์ผู้ใช้งาน 3 กลุ่ม (Authentication & Guards)

ระบบแยกตารางและ Guard ชัดเจน 2 ตาราง (`customers` และ `users`):

### 2.1 สมาชิกหน้าเว็บ / คอหวย (`guard: customer`, ตาราง `customers`)
- **ทางเข้า:** `/login`, `/register`, `/forgot-password`
- **รองรับการสมัครและล็อกอินด้วย "เบอร์โทรมงคล 10 หลัก หรือ อีเมล":**
  - จัดการใน `CustomerRegisteredUserController.php` และ `CustomerLoginRequest.php` (เก็บรหัสเบอร์โทรมงคล 10 หลักหรืออีเมลลงในคอลัมน์ `email`)
- **ระบบลืมรหัสผ่าน & ตั้งรหัสผ่านใหม่:**
  - ลูกค้าตั้งรหัสใหม่เองได้ทันทีโดยยืนยัน **เบอร์โทรมงคล/อีเมล + ชื่อที่ใช้สมัคร** (`CustomerPasswordResetLinkController.php`)
  - แอดมินสามารถกดปุ่ม **"สร้างลิงก์รีเซ็ตรหัส"** (1-Click Copy ส่งทาง LINE) หรือ **"ตั้งรหัสใหม่"** ให้ลูกค้าได้ในหน้า `/backoffice/customers` (`CustomerAdminController.php`)

### 2.2 เจ้าของสำนักหวย / ร้านค้าพาร์ทเนอร์ (`guard: web`, ตาราง `users` ที่มี `source_id !== null` และ `role = 'staff'`)
- **ทางเข้าเฉพาะเจ้าสำนัก:**
  - ล็อกอิน: `/backportal/login` (`BackportalLogin.vue`)
  - สมัครเปิดสำนักเอง: `/backportal/register` (`BackportalRegister.vue` & `BackportalRegisteredUserController.php`)
  - หน้าจัดการพอร์ทัลเจ้าสำนัก: `/backportal` (`SourceOwnerPortalController.php` & `Backoffice/SourcePortal/Index.vue`)
- **รองรับทั้งเบอร์โทรมงคลศัพท์ 10 หลัก หรือ อีเมล** (`LoginRequest.php`, `UserController.php`, `ProfileUpdateRequest.php`)
- **ความปลอดภัย:** เจ้าสำนักไม่สามารถเข้าหน้า `/backoffice/dashboard` ของแอดมินได้ (ถูกบล็อกและ Redirect ไป `/backportal` เสมอใน `CheckPermission.php` และ `DashboardController.php`)
- **ระบบป้องกันสแปมเมื่อเจ้าสำนักสมัครเอง:**
  - เมื่อเจ้าสำนักกดสมัครที่ `/backportal/register` ระบบจะสร้างสำนักใหม่ในสถานะ **`status = 'suspended'` (ซ่อนไว้ก่อนรอแอดมินกดเปิดแสดงผล)**
  - แต่เจ้าสำนักสามารถล็อกอินเข้า `/backportal` เพื่อลงเลขเด็ดและข้อมูลไว้ล่วงหน้าได้ทันที
  - บนหน้า Dashboard แอดมิน (`/backoffice/dashboard`) และหน้าจัดการสำนัก (`/backoffice/sources`) จะมีแบนเนอร์และป้ายแจ้งเตือน **`เจ้าสำนักสมัครใหม่ (รอเปิดแสดง)`** พร้อมแสดงชื่อและเบอร์โทรมงคล/อีเมลของเจ้าของสำนักในตาราง

### 2.3 แอดมินและพนักงานหลังบ้าน (`guard: web`, ตาราง `users` ที่ `role = 'admin'` หรือ `staff`)
- **ทางเข้า:** `/backoffice/login` -> `/backoffice/dashboard`
- แอดมินสามารถสลับดูหน้าพอร์ทัลของทุกสำนักได้ที่ `/backportal` ผ่าน Dropdown มุมขวาบน

---

## 3. โมเดลการหารายได้ (Monetization & Freemium Funnel)

### ขาที่ 1: รายได้จากสมาชิก VIP หน้าเว็บ (B2C — 99฿ / 179฿ / 450฿)
- **หน้าขายแพ็กเกจ & แจ้งโอนเงิน:** `/request-vip` (`VipRequestController.php` & `VipRequest/Create.vue`)
  - เปิดให้ผู้ชมที่ยังไม่ล็อกอินเข้าดูสิทธิพิเศษและเลือกแพ็กเกจได้ก่อน (`99฿ = 15 วัน`, `179฿ = 30 วัน`, `450฿ = 90 วัน`)
  - **จำแพ็กเกจที่ลูกค้าเลือกไว้ (`sessionStorage` + `?pkg=...` + Server Session)** ข้ามขั้นตอนการสมัครสมาชิกและล็อกอิน
  - สร้าง **PromptPay QR Code (EMVCo CRC16)** คำนวณยอดเงินตามแพ็กเกจอัตโนมัติ
  - **ป้องกันการส่งสลิปซ้ำ (`slip_hash` SHA-256)** และจำกัดให้ลูกค้า 1 คนมีรายการ `pending` ในหลังบ้านได้แค่ 1 แถว
  - **รองรับการแนบสลิปโอนเพิ่มรอบ 2 (`submit_mode = 'append'`)** กรณีโอนไม่ครบยอด โดยระบบจะคำนวณส่วนต่าง บวกยอดเงินรวม และเก็บสลิปใบที่ 2 ไว้ในคอลัมน์ `extra_slips` ของแถวเดิม (แอดมินเห็นสลิปทุกใบเรียงคู่กันในหน้า `/backoffice/vip-requests/{id}`)
  - ส่งแจ้งเตือนพร้อมรูปสลิปเข้า **Telegram ของแอดมิน** (`TelegramNotificationService.php`)
- **สิทธิพิเศษที่ล็อกไว้ให้เฉพาะสมาชิก VIP (`canViewVip`):**
  1. ปลดล็อกเลข 2 ตัว / 3 ตัว ของ **สำนักแม่นยำแนะนำ (เข้าตรง 3 งวดติด)** และ **สำนักความนิยมสูงสุดอันดับ 1 ของงวด** ในหน้า `/lucky-numbers` และหน้าโปรไฟล์สำนัก `/sources/{id}`
  2. ปลดล็อก **เลขเด็ดมาแรง 2 ตัว อันดับ 1** (เลขที่ทุกสำนักให้ชนกันมากที่สุดในงวดนั้น)
  3. ปลดล็อก **ชุดเลขมงคล 3 ตัวตรง** และ **รายชื่อสำนักดังที่ให้เลขตรงกับความฝัน** ในหน้าตำราทำนายฝัน (`/dream-interpretation`)
- **ระบบดึงลูกค้าเก่าต่ออายุ VIP (Retention Banner):**
  - ใน `HandleInertiaRequests.php` และ `PublicLayout.vue` จะตรวจจับลูกค้าที่ **VIP เหลือ 1–3 วันสุดท้าย** หรือ **เคยเป็น VIP แต่หมดอายุแล้ว (`is_vip_expired`)** เพื่อแสดงแถบแจ้งเตือนชวนต่ออายุอัตโนมัติ

### ขาที่ 2: รายได้จากเจ้าสำนัก & ร้านค้าสายมู (B2B — 490฿ / 890฿ / 2,290฿ / 590฿–990฿)
- **หน้าพรีเซนต์ขายงานเจ้าสำนัก:** `/advertise` (`Public/Advertise.vue`)
- **การแบ่งสิทธิ์ "สำนักทั่วไป (ลงฟรี)" vs "สำนักแนะนำที่จ่ายเงิน (`is_promoted = true`)":**
  1. **สำนักทั่วไป (ลงฟรี):**
     - ลงเลขเด็ด 2 ตัว / 3 ตัว / เลขวิ่ง ใน `/backportal` ได้ฟรีทุกงวด
     - มีหน้าโปรไฟล์สำนัก `/sources/{id}` แสดงสถิติผลงานย้อนหลัง 15 งวด
     - **ล็อก:** ไม่แสดงคำโปรย / Line ID / ชื่อเพจ บนการ์ดเลขเด็ดและหน้าโปรไฟล์สำนัก
     - **ล็อก:** ไม่สามารถลงขายสินค้าวัตถุมงคลได้ (ใน `/backportal` จะแสดงการ์ดชวนอัปเกรดเป็นสำนักแนะนำ)
     - หากให้เลขแม่นจนติดอันดับ ระบบจะล็อกเลขเป็นป้าย `🔒 VIP` เพื่อช่วยเว็บขายสมาชิก VIP
  2. **สำนักแนะนำที่จ่ายเงินโปรโมท (`is_promoted = true` และยังไม่หมดอายุ `promoted_until`):**
     - การ์ดกรอบทอง ปักหมุดแถวบนสุดใน `/lucky-numbers` และแสดงในโซนสำนักแนะนำบนหน้าแรก `/` (เฉพาะงวดปัจจุบันที่มีการลงเลข)
     - เปิดโชว์เลข 2 ตัว / 3 ตัว ให้คนเข้าเว็บทุกคนเห็นฟรี 100%
     - เปิดแสดง **คำโปรย / Line ID / ชื่อเพจ Facebook** ทั้งบนการ์ดและในหน้ามินิไซต์โปรไฟล์สำนัก `/sources/{id}`
     - ปลดล็อก **ตู้โชว์ขายวัตถุมงคล & เครื่องรางของสำนัก** โดยแสดงสินค้าใน **4 จุดหลัก**: หน้าโปรไฟล์สำนัก (`/sources/{id}`), หน้าแรก (`/`), หน้าวิเคราะห์เบอร์โทรมงคลมงคล (`/phone-analyzer`), และหน้าทำนายฝัน (`/dream-interpretation`)
     - *หมายเหตุ:* สถานะ `is_active` ของร้านค้าสำนัก (`Platform` ที่ `slug = source-{id}`) จะซิงค์เปิด/ปิดอัตโนมัติตามเงื่อนไข `$source->status === 'active' && $source->isCurrentlyPromoted()`

---

## 4. ฟีเจอร์หลักและหน้าสำคัญทั้งหมดในระบบ

| หมวดหมู่ | URL / Route | Controller & Vue Page | รายละเอียด |
| :--- | :--- | :--- | :--- |
| **หน้าแรก & ตรวจหวย** | `/` | `HomeController.php`<br>`Pages/Welcome.vue` | แสดงผลหวยงวดล่าสุดที่ดึงผลแล้ว (`is_fetched = true`), ฟอร์มตรวจสลาก, โซนสำนักแนะนำงวดปัจจุบัน, สินค้าสายมู และบทความ SEO |
| **รวมเลขเด็ดทุกสำนัก** | `/lucky-numbers` | `LuckyNumbersController.php`<br>`Pages/LuckyNumbers/Index.vue` | ตารางการ์ดเลขเด็ด, เลขมาแรง 2 ตัว 10 อันดับ, ระบบโหวตสำนัก (ส่งสถานะโหวตจาก Backend รอบเดียว ไม่ยิง AJAX ซ้ำ), ปุ่มกดเข้าโปรไฟล์สำนัก |
| **มินิไซต์โปรไฟล์สำนัก** | `/sources/{source}` | `SourceProfileController.php`<br>`Pages/SourceProfile/Show.vue` | แสดงยอดวิว, สถิติเข้าตรง 10 งวด, เลขงวดปัจจุบัน, ตู้โชว์วัตถุมงคลประจำสำนัก (เฉพาะสำนักโปรโมท), และตารางเทียบผลงานย้อนหลัง 15 งวด (ซิงค์ผลรางวัลอัตโนมัติ) |
| **ตำราทำนายฝัน (ก-ฮ)** | `/dream-interpretation`<br>`/backoffice/dream-dictionary` | `DreamInterpretationController.php`<br>`DreamDictionaryAdminController.php` | ระบบตำราทำนายฝันในฐานข้อมูล (`DreamInterpretation.php` ซิงค์จาก `คำทำนาย.txt`), ค้นหาจากประโยคความฝัน, แบ่งหน้า 20 รายการ, ล็อกเลข 3 ตัวและสำนักชนฝันให้ VIP |
| **วิเคราะห์เบอร์โทรมงคลมงคล** | `/phone-analyzer`<br>`/backoffice/phone-pairs` | `PhoneAnalyzerController.php`<br>`PhonePairAdminController.php` | วิเคราะห์คู่เลขมือถือ 7 คู่ (น้ำหนักท้ายเบอร์), กราฟ 4 ด้าน, ถอดรหัสเลขนำโชค, ระบบแก้ไขคำทำนายคู่เลข 00–99 แบบ Hybrid ในหลังบ้าน |
| **รางวัลที่ 1 ที่ยังไม่เคยออก** | `/undrawn-first-prizes` | `UndrawnFirstPrizeController.php` | ค้นหาและตรวจสอบเลข 6 หลัก (`000000`–`999999`) ที่ยังไม่เคยออกรางวัลที่ 1 ตลอดเกือบ 20 ปี |
| **จัดการสำนักหวย (Admin)** | `/backoffice/sources` | `Admin\SourceController.php`<br>`Pages/Admin/Sources/Index.vue` | ตารางสำนักพร้อมคอลัมน์ **"บัญชีเจ้าสำนัก"**, ป้ายแจ้งเตือนสำนักสมัครใหม่, ปุ่ม **ซ่อน/เลิกซ่อนสำนัก** พร้อม Popup ยืนยันกันมือลั่น, และปุ่มลัดเปิดพอร์ทัลสำนัก |
| **กรอกเลขด่วนทั้งงวด** | `/backoffice/numbers/bulk` | `Admin\LotteryNumberController.php`<br>`Pages/Admin/Numbers/Bulk.vue` | ตารางคีย์เลขเด็ด 2 ตัว / 3 ตัว / เลขวิ่ง ของทุกสำนักพร้อมกันในหน้าเดียว |
| **เครื่องมือระบบ Production** | `/backoffice/system` | `SystemMaintenanceController.php`<br>`Pages/Backoffice/System/Index.vue` | หน้ากดปุ่ม 1-Click สำหรับแอดมินบน Production: ล้าง Cache ทั้งระบบ, Clear Config, รัน `php artisan migrate`, รัน `npm run build`, `storage:link` และดู `laravel.log` |

---

## 5. การนำระบบขึ้น Production Server (Hostinger VPS / Cloud Hosting)
1. **ฐานข้อมูล:** Export ฐานข้อมูล `chaektang.sql` จากเครื่องพัฒนาไป Import เข้า MySQL บนเซิร์ฟเวอร์
2. **ไฟล์ `.env` บนเซิร์ฟเวอร์:**
   - ตั้ง `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://โดเมนของคุณ`
   - ตั้งค่า `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - ตั้งค่าบัญชีธนาคารรับเงิน VIP (`VIP_BANK_...`, `VIP_PROMPTPAY_ID`) และไลน์แอดมิน (`CONTACT_LINE_...`)
   - ตั้งค่า `TELEGRAM_BOT_TOKEN` และ `TELEGRAM_CHAT_ID` เพื่อให้สลิปโอนเงิน VIP เด้งเตือนเข้ามือถือทันที
3. **หลังอัปโหลดโค้ดขึ้นเซิร์ฟเวอร์:**
   - เข้าหน้าเว็บหลังบ้านที่ **`/backoffice/system`**
   - กดปุ่ม **`1. 🧹 กดล้าง Cache ทั้งระบบ`** และ **`3. 🗄️ กดรัน php artisan migrate`** (และกด **`4. ⚡ กดรัน npm run build`** หากแก้ไขไฟล์ Vue บนเซิร์ฟเวอร์)
