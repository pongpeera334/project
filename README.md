# ระบบสารสนเทศศูนย์คอมพิวเตอร์ (Computer Center Intranet System)

ระบบสารสนเทศภายในสำหรับเจ้าหน้าที่ศูนย์คอมพิวเตอร์ เพื่อใช้ในการติดตามงาน รับมอบหมายงาน รายงานความคืบหน้า และสรุปผลการปฏิบัติงาน

## 🚀 คุณสมบัติหลัก

### 1. ระบบจัดการผู้ใช้งาน (User Management)
- บัญชีผู้ใช้ 2 ระดับ: ผู้ดูแลระบบ (Admin) และเจ้าหน้าที่ (Staff)
- ระบบเข้าสู่ระบบ / ออกจากระบบ
- ระบบเปลี่ยนรหัสผ่าน / กู้รหัสผ่าน
- จัดการข้อมูลโปรไฟล์ส่วนตัว

### 2. ระบบรับมอบหมายงาน (Job Assignment)
- สร้างและมอบหมายงานได้
- เพิ่ม/แก้ไข/ลบ รายการงาน
- กำหนดชื่อเรื่องงาน รายละเอียด วันที่เริ่ม-สิ้นสุด
- มอบหมายเจ้าหน้าที่รับผิดชอบหลายคนได้
- กำหนดระดับความสำคัญ (ด่วน / ปกติ / รอคิว)
- แจ้งเตือนเมื่อมีงานใหม่

### 3. ระบบติดตามสถานะงาน (Work Tracking)
- เปลี่ยนสถานะงาน (รอดำเนินการ → กำลังดำเนินการ → เสร็จสิ้น)
- เพิ่มโน้ตความคืบหน้าเป็นช่วงๆ
- แนบไฟล์เอกสาร / รูปภาพ / ผลงาน
- Dashboard สรุปสถานะภาพรวมของทุกงาน

### 4. ระบบรายงานผลการปฏิบัติงาน (Performance Report)
- สรุปงานที่ทำในแต่ละวัน / สัปดาห์ / เดือน
- แสดงจำนวนงานที่เสร็จแล้ว รอดำเนินการ หรือเกินกำหนด
- กรองดูตามชื่อเจ้าหน้าที่หรือประเภทงาน
- แสดงกราฟสรุปผล (Pie Chart / Bar Chart)

### 5. ระบบปฏิทินงาน (Work Calendar)
- แสดงงานทั้งหมดในรูปแบบปฏิทิน
- มีสีแสดงสถานะงาน (เขียว = เสร็จ, เหลือง = กำลังทำ, แดง = เกินเวลา)
- คลิกวันที่เพื่อดูรายละเอียดงาน

### 6. ระบบแจ้งเตือน (Notification System)
- แจ้งเตือนเมื่อมีงานใหม่
- แจ้งเตือนเมื่อใกล้ครบกำหนด
- แจ้งเตือนหัวหน้าหากงานล่าช้า

### 7. ระบบบันทึกประวัติการดำเนินงาน (Activity Log)
- บันทึกว่าใครทำอะไร เมื่อไหร่
- ตรวจสอบย้อนหลังได้

### 8. ระบบจัดการประเภทงาน / แผนก
- เพิ่มหมวดหมู่ของงาน (ซ่อมคอม, ติดตั้งระบบ, เครือข่าย, ดูแลเว็บไซต์)
- รายงานผลแยกตามประเภทได้

### 9. คุณสมบัติเพิ่มเติม
- Dashboard แบบกราฟสรุปผล
- Responsive Design ใช้ได้ทั้งคอมและมือถือ
- Dark/Light Mode

## 💻 เทคโนโลยีที่ใช้

- **Frontend**: HTML5, CSS3, JavaScript, Bootstrap 5
- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+ / MariaDB 10.3+
- **Database Connection**: PDO (PHP Data Objects)
- **Charts**: Chart.js
- **Calendar**: FullCalendar
- **Icons**: Bootstrap Icons

## 📋 ความต้องการของระบบ

- PHP 7.4 หรือสูงกว่า
- MySQL 5.7+ หรือ MariaDB 10.3+
- Apache/Nginx Web Server
- XAMPP/WAMP/LAMP (สำหรับการพัฒนา)

## 🔧 การติดตั้ง

### 1. ติดตั้งฐานข้อมูล

```bash
# เข้าสู่ MySQL
mysql -u root -p

# Import ไฟล์ฐานข้อมูล
source /path/to/database.sql
```

หรือใช้ phpMyAdmin:
1. เปิด phpMyAdmin
2. สร้างฐานข้อมูลใหม่ชื่อ `compt_system`
3. Import ไฟล์ `database.sql`

### 2. ตั้งค่าการเชื่อมต่อฐานข้อมูล

แก้ไขไฟล์ `config/database.php`:

```php
private $host = "localhost";
private $db_name = "compt_system";
private $username = "root";
private $password = "";
```

### 3. ตั้งค่า URL ของระบบ

แก้ไขไฟล์ `config/config.php`:

```php
define('SITE_URL', 'http://localhost/compt');
```

### 4. สร้างโฟลเดอร์สำหรับอัปโหลดไฟล์

```bash
mkdir uploads
mkdir uploads/jobs
chmod 777 uploads
chmod 777 uploads/jobs
```

## 👤 ข้อมูลเข้าสู่ระบบเริ่มต้น

### ผู้ดูแลระบบ (Admin)
- **Username**: admin
- **Password**: admin123

### เจ้าหน้าที่ (Staff)
- **Username**: staff1
- **Password**: admin123

**⚠️ สำคัญ**: กรุณาเปลี่ยนรหัสผ่านทันทีหลังจากเข้าสู่ระบบครั้งแรก

## 📁 โครงสร้างโฟลเดอร์

```
compt/
├── admin/              # ส่วนจัดการสำหรับ Admin
│   ├── users.php
│   ├── categories.php
│   └── ...
├── api/                # API endpoints
│   ├── get_calendar_events.php
│   └── get_job_details.php
├── assets/             # ไฟล์ CSS, JS, รูปภาพ
│   └── css/
│       └── style.css
├── auth/               # ระบบ Authentication
│   ├── login_process.php
│   ├── logout.php
│   └── ...
├── config/             # ไฟล์ตั้งค่า
│   ├── config.php
│   └── database.php
├── includes/           # ไฟล์ส่วนกลาง
│   ├── header.php
│   └── footer.php
├── jobs/               # ระบบจัดการงาน
│   ├── index.php
│   ├── create.php
│   ├── view.php
│   └── ...
├── reports/            # ระบบรายงาน
│   └── index.php
├── uploads/            # โฟลเดอร์เก็บไฟล์อัปโหลด
│   └── jobs/
├── calendar.php        # หน้าปฏิทินงาน
├── dashboard.php       # หน้า Dashboard
├── database.sql        # ไฟล์ฐานข้อมูล
├── index.php           # หน้าเข้าสู่ระบบ
├── notifications.php   # หน้าการแจ้งเตือน
├── profile.php         # หน้าโปรไฟล์
└── README.md          # ไฟล์นี้
```

## 🔒 ความปลอดภัย

- ใช้ PDO Prepared Statements ป้องกัน SQL Injection
- Password Hashing ด้วย PHP password_hash()
- CSRF Token Protection
- XSS Protection ด้วยฟังก์ชัน htmlspecialchars()
- Session Management
- Input Validation

## 📱 Responsive Design

ระบบรองรับการแสดงผลบนอุปกรณ์ต่างๆ:
- Desktop (1920px+)
- Laptop (1366px - 1919px)
- Tablet (768px - 1365px)
- Mobile (< 768px)

## 🎨 Theme

ระบบรองรับ 2 ธีม:
- **Light Mode** (ธีมสว่าง)
- **Dark Mode** (ธีมมืด)

สามารถสลับธีมได้ที่ปุ่มมุมล่างขวาของหน้าจอ

## 📊 ฐานข้อมูล

ระบบใช้ฐานข้อมูล MySQL/MariaDB ประกอบด้วยตารางหลัก:

- `users` - ข้อมูลผู้ใช้งาน
- `jobs` - ข้อมูลงาน
- `job_assignments` - การมอบหมายงาน
- `job_categories` - ประเภทงาน
- `departments` - แผนก
- `job_progress` - ความคืบหน้างาน
- `attachments` - ไฟล์แนบ
- `notifications` - การแจ้งเตือน
- `activity_logs` - บันทึกกิจกรรม
- `system_settings` - การตั้งค่าระบบ

## 🐛 การแก้ไขปัญหา

### ปัญหา: ไม่สามารถเชื่อมต่อฐานข้อมูล
- ตรวจสอบการตั้งค่าใน `config/database.php`
- ตรวจสอบว่า MySQL/MariaDB ทำงานอยู่
- ตรวจสอบ username และ password

### ปัญหา: ไม่สามารถอัปโหลดไฟล์
- ตรวจสอบว่าโฟลเดอร์ `uploads` มี permission 777
- ตรวจสอบ `MAX_FILE_SIZE` ใน `config/config.php`
- ตรวจสอบ `upload_max_filesize` ใน php.ini

### ปัญหา: Session หมดอายุเร็วเกินไป
- แก้ไข `session.gc_maxlifetime` ใน php.ini
- เพิ่ม session timeout ใน `config/config.php`

## 📝 License

ระบบนี้พัฒนาขึ้นเพื่อใช้งานภายในองค์กร (Internal Use)

## 👨‍💻 ผู้พัฒนา

ระบบสารสนเทศศูนย์คอมพิวเตอร์
พัฒนาโดย: AI Assistant (Cascade)
ปี: 2025

## 📞 การสนับสนุน

หากพบปัญหาหรือต้องการความช่วยเหลือ กรุณาติดต่อผู้ดูแลระบบ

---

**หมายเหตุ**: กรุณาเปลี่ยนรหัสผ่านเริ่มต้นและอัปเดตข้อมูลการติดต่อก่อนนำระบบไปใช้งานจริง
