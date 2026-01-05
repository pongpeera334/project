# คู่มือการติดตั้งระบบสารสนเทศศูนย์คอมพิวเตอร์

## ขั้นตอนการติดตั้งแบบละเอียด

### 1. ติดตั้ง XAMPP

1. ดาวน์โหลด XAMPP จาก https://www.apachefriends.org/
2. ติดตั้ง XAMPP ลงในเครื่อง (แนะนำติดตั้งที่ `C:\xampp` หรือ `D:\xampp`)
3. เปิด XAMPP Control Panel
4. Start Apache และ MySQL

### 2. วางไฟล์ระบบ

1. คัดลอกโฟลเดอร์ `compt` ทั้งหมด
2. วางไว้ใน `D:\XAMPP\htdocs\` (หรือตามที่คุณติดตั้ง XAMPP)
3. ผลลัพธ์ควรได้ `D:\XAMPP\htdocs\compt\`

### 3. สร้างฐานข้อมูล

#### วิธีที่ 1: ใช้ phpMyAdmin (แนะนำสำหรับผู้เริ่มต้น)

1. เปิดเว็บเบราว์เซอร์ไปที่ `http://localhost/phpmyadmin`
2. คลิก "New" เพื่อสร้างฐานข้อมูลใหม่
3. ตั้งชื่อฐานข้อมูลว่า `compt_system`
4. เลือก Collation เป็น `utf8mb4_unicode_ci`
5. คลิก "Create"
6. คลิกที่ฐานข้อมูล `compt_system` ที่เพิ่งสร้าง
7. คลิกแท็บ "Import"
8. คลิก "Choose File" และเลือกไฟล์ `database.sql` จากโฟลเดอร์ `compt`
9. คลิก "Go" เพื่อ Import

#### วิธีที่ 2: ใช้ Command Line

```bash
# เปิด Command Prompt
cd D:\XAMPP\mysql\bin

# เข้าสู่ MySQL
mysql -u root -p

# สร้างฐานข้อมูล
CREATE DATABASE compt_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# ใช้ฐานข้อมูล
USE compt_system;

# Import ไฟล์
SOURCE D:/XAMPP/htdocs/compt/database.sql;

# ออกจาก MySQL
EXIT;
```

### 4. ตั้งค่าการเชื่อมต่อฐานข้อมูล

1. เปิดไฟล์ `D:\XAMPP\htdocs\compt\config\database.php`
2. แก้ไขค่าต่อไปนี้ตามการตั้งค่าของคุณ:

```php
private $host = "localhost";        // ปกติไม่ต้องแก้
private $db_name = "compt_system";  // ชื่อฐานข้อมูลที่สร้าง
private $username = "root";         // username MySQL (ค่าเริ่มต้นคือ root)
private $password = "";             // password MySQL (ค่าเริ่มต้นคือว่าง)
```

### 5. ตั้งค่า URL ของระบบ

1. เปิดไฟล์ `D:\XAMPP\htdocs\compt\config\config.php`
2. แก้ไขค่า SITE_URL:

```php
// ถ้าติดตั้งที่ localhost
define('SITE_URL', 'http://localhost/compt');

// ถ้าติดตั้งบนเซิร์ฟเวอร์จริง
// define('SITE_URL', 'http://yourdomain.com/compt');
```

### 6. สร้างโฟลเดอร์สำหรับอัปโหลดไฟล์

#### บน Windows:

1. เปิด Command Prompt แบบ Administrator
2. รันคำสั่ง:

```cmd
cd D:\XAMPP\htdocs\compt
mkdir uploads
mkdir uploads\jobs
```

3. คลิกขวาที่โฟลเดอร์ `uploads` > Properties > Security
4. ให้สิทธิ์ Full Control แก่ผู้ใช้ทุกคน (Everyone)

#### บน Linux/Mac:

```bash
cd /path/to/htdocs/compt
mkdir -p uploads/jobs
chmod -R 777 uploads
```

### 7. ตั้งค่า PHP (ถ้าจำเป็น)

1. เปิดไฟล์ `D:\XAMPP\php\php.ini`
2. ค้นหาและแก้ไขค่าต่อไปนี้:

```ini
upload_max_filesize = 5M
post_max_size = 10M
max_execution_time = 300
max_input_time = 300
memory_limit = 128M

# เปิดใช้งาน extensions ที่จำเป็น
extension=pdo_mysql
extension=mysqli
extension=gd
```

3. บันทึกไฟล์และ Restart Apache ใน XAMPP Control Panel

### 8. ทดสอบระบบ

1. เปิดเว็บเบราว์เซอร์
2. ไปที่ `http://localhost/compt`
3. ควรเห็นหน้าเข้าสู่ระบบ

### 9. เข้าสู่ระบบ

ใช้ข้อมูลเริ่มต้น:

**ผู้ดูแลระบบ:**
- Username: `admin`
- Password: `admin123`

**เจ้าหน้าที่:**
- Username: `staff1`
- Password: `admin123`

### 10. เปลี่ยนรหัสผ่าน (สำคัญ!)

1. เข้าสู่ระบบด้วย admin
2. ไปที่เมนู "โปรไฟล์"
3. เปลี่ยนรหัสผ่านทันที

## การแก้ไขปัญหาที่พบบ่อย

### ปัญหา 1: ไม่สามารถเชื่อมต่อฐานข้อมูล

**สาเหตุ:** MySQL ไม่ทำงาน หรือ username/password ไม่ถูกต้อง

**วิธีแก้:**
1. ตรวจสอบว่า MySQL ทำงานใน XAMPP Control Panel (ต้องเป็นสีเขียว)
2. ตรวจสอบ username และ password ใน `config/database.php`
3. ลองเข้า phpMyAdmin ด้วย username/password เดียวกัน

### ปัญหา 2: หน้าเว็บแสดง "404 Not Found"

**สาเหตุ:** วางไฟล์ผิดที่ หรือ URL ไม่ถูกต้อง

**วิธีแก้:**
1. ตรวจสอบว่าไฟล์อยู่ที่ `D:\XAMPP\htdocs\compt\`
2. ตรวจสอบ URL ว่าเป็น `http://localhost/compt` (ไม่มี s หลัง http)
3. ตรวจสอบว่า Apache ทำงานใน XAMPP Control Panel

### ปัญหา 3: ไม่สามารถอัปโหลดไฟล์

**สาเหตุ:** โฟลเดอร์ uploads ไม่มีสิทธิ์เขียน

**วิธีแก้:**
1. ตรวจสอบว่ามีโฟลเดอร์ `uploads/jobs`
2. ให้สิทธิ์ Full Control กับโฟลเดอร์ uploads
3. ตรวจสอบค่า `upload_max_filesize` ใน php.ini

### ปัญหา 4: หน้าเว็บแสดงข้อผิดพลาด PHP

**สาเหตุ:** PHP version ไม่รองรับ หรือ extension ไม่ครบ

**วิธีแก้:**
1. ตรวจสอบ PHP version ต้องเป็น 7.4 ขึ้นไป
2. เปิดใช้งาน extension ที่จำเป็นใน php.ini
3. Restart Apache

### ปัญหา 5: Session หมดอายุเร็วเกินไป

**สาเหตุ:** การตั้งค่า session ใน PHP

**วิธีแก้:**
แก้ไขใน `php.ini`:
```ini
session.gc_maxlifetime = 3600
session.cookie_lifetime = 0
```

## การติดตั้งบนเซิร์ฟเวอร์จริง

### 1. อัปโหลดไฟล์

1. ใช้ FTP Client (เช่น FileZilla) อัปโหลดไฟล์ทั้งหมด
2. วางไว้ใน public_html หรือ www

### 2. สร้างฐานข้อมูล

1. เข้า cPanel > MySQL Databases
2. สร้างฐานข้อมูลใหม่
3. สร้าง MySQL User และกำหนดรหัสผ่าน
4. เพิ่ม User เข้าฐานข้อมูล (ให้สิทธิ์ All Privileges)
5. Import ไฟล์ database.sql ผ่าน phpMyAdmin

### 3. แก้ไขไฟล์ config

แก้ไข `config/database.php`:
```php
private $host = "localhost";
private $db_name = "your_database_name";
private $username = "your_database_user";
private $password = "your_database_password";
```

แก้ไข `config/config.php`:
```php
define('SITE_URL', 'http://yourdomain.com');
```

### 4. ตั้งค่าสิทธิ์โฟลเดอร์

```bash
chmod 755 -R /path/to/compt
chmod 777 -R /path/to/compt/uploads
```

### 5. ตั้งค่า SSL (แนะนำ)

1. ติดตั้ง SSL Certificate (Let's Encrypt ฟรี)
2. แก้ไข SITE_URL เป็น https://
3. เปิดใช้งาน redirect ใน .htaccess

## การสำรองข้อมูล

### สำรองฐานข้อมูล

```bash
# Export ฐานข้อมูล
mysqldump -u root -p compt_system > backup_$(date +%Y%m%d).sql

# Import ฐานข้อมูล
mysql -u root -p compt_system < backup_20250101.sql
```

### สำรองไฟล์

สำรองโฟลเดอร์ต่อไปนี้:
- `uploads/` - ไฟล์อัปโหลด
- `config/` - ไฟล์ตั้งค่า (ระวังอย่าเผยแพร่)

## การอัปเดตระบบ

1. สำรองข้อมูลก่อนทุกครั้ง
2. อัปโหลดไฟล์ใหม่ทับของเดิม
3. ตรวจสอบว่าไฟล์ config ยังคงถูกต้อง
4. รัน migration script (ถ้ามี)
5. ทดสอบระบบ

## การรักษาความปลอดภัย

1. **เปลี่ยนรหัสผ่านเริ่มต้น** - ทันทีหลังติดตั้ง
2. **อัปเดต PHP และ MySQL** - เป็นประจำ
3. **สำรองข้อมูล** - อย่างน้อยสัปดาห์ละครั้ง
4. **ใช้ HTTPS** - บนเซิร์ฟเวอร์จริง
5. **จำกัดสิทธิ์โฟลเดอร์** - ให้เหมาะสม
6. **ตรวจสอบ Log** - เป็นประจำ

## ติดต่อสอบถาม

หากพบปัญหาในการติดตั้ง กรุณาติดต่อผู้ดูแลระบบ

---

**หมายเหตุ:** คู่มือนี้เขียนสำหรับ XAMPP บน Windows แต่สามารถปรับใช้กับ LAMP/MAMP ได้เช่นกัน
