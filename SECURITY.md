# Security Policy

## Supported Versions

ระบบสารสนเทศศูนย์คอมพิวเตอร์รองรับการอัปเดตความปลอดภัยสำหรับเวอร์ชันต่อไปนี้:

| Version | Supported          |
| ------- | ------------------ |
| 1.0.x   | :white_check_mark: |
| < 1.0   | :x:                |

## Security Features

### 1. Authentication & Authorization

- **Password Hashing**: ใช้ `password_hash()` ของ PHP (bcrypt algorithm)
- **Session Management**: Session timeout และ regeneration
- **Role-Based Access Control**: แยกสิทธิ์ Admin และ Staff
- **Password Reset**: ระบบรีเซ็ตรหัสผ่านด้วย Token

### 2. Input Validation & Sanitization

- **XSS Protection**: ใช้ `htmlspecialchars()` สำหรับ output
- **SQL Injection Protection**: ใช้ PDO Prepared Statements
- **CSRF Protection**: Token-based CSRF protection
- **File Upload Validation**: ตรวจสอบประเภทและขนาดไฟล์

### 3. Database Security

- **PDO with Prepared Statements**: ป้องกัน SQL Injection
- **Least Privilege Principle**: ให้สิทธิ์ตามความจำเป็น
- **Encrypted Connections**: รองรับ SSL/TLS สำหรับการเชื่อมต่อฐานข้อมูล

### 4. Session Security

- **Secure Session Configuration**:
  - `session.cookie_httponly = 1`
  - `session.cookie_secure = 1` (เมื่อใช้ HTTPS)
  - `session.use_strict_mode = 1`
- **Session Regeneration**: Regenerate session ID หลังเข้าสู่ระบบ
- **Session Timeout**: หมดอายุอัตโนมัติ

### 5. File Upload Security

- **File Type Validation**: ตรวจสอบ MIME type
- **File Size Limitation**: จำกัดขนาด 5MB
- **Secure File Storage**: เก็บไฟล์นอก web root (แนะนำ)
- **Unique Filename**: สร้างชื่อไฟล์ที่ไม่ซ้ำกัน

### 6. HTTP Security Headers

```apache
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Referrer-Policy: strict-origin-when-cross-origin
```

## Reporting a Vulnerability

### การรายงานช่องโหว่ด้านความปลอดภัย

หากคุณพบช่องโหว่ด้านความปลอดภัย กรุณาปฏิบัติดังนี้:

1. **อย่าเปิดเผยต่อสาธารณะ** - อย่า create public issue
2. **ติดต่อทีมพัฒนาโดยตรง**:
   - อีเมล: security@compt.local
   - หัวข้อ: [SECURITY] รายละเอียดช่องโหว่
3. **รอการตอบกลับ**: ทีมจะตอบกลับภายใน 48 ชั่วโมง
4. **ให้ข้อมูลที่ละเอียด**:
   - ประเภทของช่องโหว่
   - ขั้นตอนการทำซ้ำ (Reproduction steps)
   - ผลกระทบที่อาจเกิดขึ้น
   - แนวทางแก้ไข (ถ้ามี)

### Timeline

- **48 ชั่วโมง**: การตอบกลับเบื้องต้น
- **7 วัน**: การประเมินและวางแผนแก้ไข
- **30 วัน**: การแก้ไขและทดสอบ
- **45 วัน**: การเผยแพร่ patch และประกาศ

## Security Best Practices

### สำหรับผู้ดูแลระบบ

1. **เปลี่ยนรหัสผ่านเริ่มต้น**
   - เปลี่ยนรหัสผ่าน admin ทันทีหลังติดตั้ง
   - ใช้รหัสผ่านที่แข็งแรง (อย่างน้อย 12 ตัวอักษร)

2. **อัปเดตเป็นประจำ**
   - อัปเดต PHP, MySQL, และ dependencies
   - ติดตามประกาศความปลอดภัย

3. **สำรองข้อมูล**
   - สำรองฐานข้อมูลเป็นประจำ
   - เก็บ backup ในที่ปลอดภัย

4. **ตรวจสอบ Logs**
   - ตรวจสอบ activity logs เป็นประจำ
   - ตั้งค่า alert สำหรับกิจกรรมผิดปกติ

5. **ใช้ HTTPS**
   - ติดตั้ง SSL Certificate
   - บังคับใช้ HTTPS เท่านั้น

6. **จำกัดการเข้าถึง**
   - ใช้ Firewall
   - จำกัด IP ที่สามารถเข้าถึง admin panel
   - ปิดการเข้าถึงไฟล์ที่ไม่จำเป็น

### สำหรับผู้ใช้งาน

1. **ใช้รหัสผ่านที่แข็งแรง**
   - อย่างน้อย 8 ตัวอักษร
   - ผสมตัวพิมพ์ใหญ่-เล็ก ตัวเลข และสัญลักษณ์
   - อย่าใช้รหัสผ่านเดียวกันกับระบบอื่น

2. **ออกจากระบบเมื่อใช้งานเสร็จ**
   - โดยเฉพาะบนคอมพิวเตอร์สาธารณะ

3. **ระวังการโจมตีแบบ Phishing**
   - ตรวจสอบ URL ก่อนเข้าสู่ระบบ
   - อย่าคลิกลิงก์ที่น่าสงสัย

4. **รายงานกิจกรรมผิดปกติ**
   - แจ้งผู้ดูแลระบบทันทีหากพบสิ่งผิดปกติ

## Configuration Checklist

### Production Environment

- [ ] เปลี่ยนรหัสผ่าน admin เริ่มต้น
- [ ] ตั้งค่า `display_errors = Off` ใน php.ini
- [ ] เปิดใช้งาน HTTPS
- [ ] ตั้งค่า session.cookie_secure = 1
- [ ] จำกัดสิทธิ์โฟลเดอร์ uploads
- [ ] ตั้งค่า database user ให้มีสิทธิ์เฉพาะที่จำเป็น
- [ ] เปิดใช้งาน firewall
- [ ] ตั้งค่า backup อัตโนมัติ
- [ ] ตรวจสอบ file permissions
- [ ] ลบไฟล์ทดสอบและตัวอย่าง
- [ ] เปลี่ยน SITE_URL ให้ถูกต้อง
- [ ] ตั้งค่า error logging
- [ ] ตรวจสอบ .htaccess security rules

## Known Security Considerations

### 1. File Upload
- ระบบอนุญาตให้อัปโหลดไฟล์ทุกประเภท (ภายใต้ขนาด 5MB)
- **แนะนำ**: จำกัดประเภทไฟล์ที่อนุญาต (เช่น เฉพาะ PDF, DOC, JPG, PNG)

### 2. Password Reset
- ในเวอร์ชันปัจจุบัน reset token แสดงโดยตรง (สำหรับการทดสอบ)
- **Production**: ควรส่ง token ทางอีเมลแทน

### 3. Rate Limiting
- ยังไม่มีการจำกัดจำนวนครั้งในการ login
- **แนะนำ**: เพิ่ม rate limiting และ account lockout

### 4. Two-Factor Authentication
- ยังไม่รองรับ 2FA
- **แนะนำ**: เพิ่ม 2FA สำหรับ admin accounts

## Compliance

ระบบออกแบบให้สอดคล้องกับ:
- OWASP Top 10 Security Risks
- PHP Security Best Practices
- MySQL Security Guidelines

## Security Updates

ติดตามการอัปเดตความปลอดภัยได้ที่:
- CHANGELOG.md
- Security Announcements (จะแจ้งทางอีเมล)

## Contact

สำหรับคำถามด้านความปลอดภัย:
- Email: security@compt.local
- Emergency: admin@compt.local

---

**หมายเหตุ**: เอกสารนี้จะได้รับการอัปเดตเมื่อมีการเปลี่ยนแปลงด้านความปลอดภัย

**Last Updated**: 2025-10-06
