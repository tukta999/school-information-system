# CLAUDE.md

คำแนะนำสำหรับ Claude Code (claude.ai/code) เมื่อทำงานกับโค้ดในโปรเจกต์นี้

## ภาพรวมโปรเจกต์

ระบบสารสนเทศโรงเรียน (ภาษาไทย) พัฒนาทีละโมดูล ห้ามเริ่มโมดูลใหม่จนกว่าจะได้รับคำสั่งชัดเจน

ลำดับโมดูล:
1. บันทึกรางวัล (โมดูลแรก — เริ่มพัฒนาได้เมื่อได้รับมอบหมาย)
2. การอบรมครู (โมดูลที่สอง)
3. โมดูลอื่น ๆ — **ยังไม่สร้าง** จนกว่าจะได้รับคำสั่ง

สถานะปัจจุบัน: เป็น Laravel skeleton ที่ตั้งค่า Fortify auth ไว้แล้ว (registration, password reset, profile update, password update, 2FA, passkeys) แต่ยังไม่มีโมเดล/คอนโทรลเลอร์/วิวของโดเมนโรงเรียนเลย

## Technology Stack

- PHP: โปรเจกต์กำหนดเป้าหมาย 8.4 — **แต่ `composer.json` ปัจจุบันล็อกไว้ที่ `^8.3`** (ยังไม่ได้แก้ เพราะเป็นการเปลี่ยน source/config — ต้องขออนุมัติก่อนอัปเดต)
- Laravel 13, Laravel Fortify (auth)
- Blade Template เท่านั้นสำหรับ view
- Bootstrap 5 + Vite สำหรับ frontend
- Google Font: Prompt
- **ห้ามเปลี่ยนไปใช้ React, Vue หรือ Tailwind โดยไม่ได้รับอนุญาต** — หมายเหตุ: `package.json` ปัจจุบันมี Tailwind CSS v4 ติดตั้งอยู่แล้ว (เป็นของเดิมจาก skeleton) ห้ามนำมาใช้งานจริงในหน้าใหม่จนกว่าจะได้รับอนุญาตให้ตัดสินใจเรื่อง stack ฝั่ง UI

## Database

- ปัจจุบัน: SQLite (`database/database.sqlite`) — ใช้สำหรับการทดสอบ/พัฒนาช่วงเริ่มต้นเท่านั้น
- เป้าหมาย: MySQL ก่อนสร้างตารางของโมดูลจริง
- **ต้องเสนอแผนและรอการยืนยันจากผู้ใช้ก่อนเปลี่ยนฐานข้อมูล** ห้ามแก้ `.env`, migration, หรือฐานข้อมูลเองโดยไม่ได้รับคำสั่ง
- เก็บวันที่จริงในฐานข้อมูลเป็น ค.ศ. (คริสต์ศักราช) ตามมาตรฐาน — แปลงเป็น พ.ศ. เฉพาะตอนแสดงผลให้ผู้ใช้เห็น (view layer เท่านั้น)

## UI Guidelines

- ภาษาไทยทั้งหมด
- สไตล์ Minimal Clean, โทนสีน้ำเงิน (Blue), ดูเป็นทางการ/professional
- Responsive: PC, Tablet, Mobile
- รองรับ Dark/Light Mode ในอนาคต (ยังไม่ต้องทำตอนนี้)

## Authentication & Authorization

- ใช้ Laravel Fortify
- **ไม่มีการสมัครสมาชิกสาธารณะ** — บัญชีผู้ใช้ถูกสร้างโดย Admin เท่านั้น (ต้องปิด/ปรับ Fortify registration feature ตอนเริ่มพัฒนาโมดูล auth จริง — ปัจจุบัน `config/fortify.php` ยังเปิด `Features::registration()` ไว้แบบ default)
- RBAC แบ่งเป็น: Admin, ครูและบุคลากร, ผู้บริหาร
- บุคคลทั่วไปสามารถเข้าดูข้อมูลสาธารณะที่อนุมัติแล้วได้โดยไม่ต้อง Login

## Security

- ห้ามอ่าน แสดง หรือแก้ไขไฟล์ `.env`
- ห้ามเปิดเผย APP_KEY, Password, Token หรือข้อมูลลับใด ๆ
- ทุกฟอร์มต้องมี CSRF protection
- ใช้ Form Request Validation, Policy และ Authorization gate สำหรับทุก action
- ห้ามใช้ `migrate:fresh`, `db:wipe` หรือคำสั่งลบข้อมูลโดยไม่ได้รับอนุญาตชัดเจน
- ห้ามลบหรือเขียนทับโค้ดเดิมโดยไม่จำเป็น

## Workflow

- ตรวจสอบโครงสร้างและโค้ดเดิมก่อนแก้ไขเสมอ
- ทำเฉพาะขอบเขตที่ได้รับมอบหมาย ไม่ขยายสโคปเอง
- อธิบายแผนและรอการยืนยันก่อนเปลี่ยนโครงสร้างฐานข้อมูล
- หลังแก้ไข backend: รัน `php artisan test`
- หลังแก้ไข frontend: รัน `npm.cmd run build`
- **ใช้ `npm.cmd` แทน `npm` บน PowerShell**
- สรุปไฟล์ที่สร้าง/แก้ไขทุกครั้งหลังทำงาน
- หากพบข้อขัดแย้งหรือ error ให้รายงานก่อนทำการเปลี่ยนแปลงที่มีความเสี่ยง

## Commands

Backend (Composer):
- `composer install`
- `php artisan serve`
- `composer test` หรือ `php artisan test` — รันทุกเทส
- `php artisan test --filter=TestName` — รันเทสเดียว
- `vendor/bin/phpunit tests/Feature/SomeTest.php` — รันไฟล์เทสเดียวตรง ๆ
- `vendor/bin/pint` — format โค้ด PHP

Frontend (npm — ใช้ `npm.cmd` บน PowerShell):
- `npm.cmd install`
- `npm.cmd run dev`
- `npm.cmd run build`

Dev environment รวม (server + queue + log + Vite):
- `composer run dev`

Setup ครั้งแรก (install deps, copy `.env`, generate key, migrate, build assets):
- `composer run setup`

## Architecture (ของเดิมที่ตรวจสอบแล้ว)

- โครงสร้าง Laravel MVC มาตรฐาน: `app/Models`, `app/Http/Controllers`, `routes/web.php`, `routes/console.php`, `resources/views` (Blade)
- **Auth ทำงานผ่าน Fortify** ไม่ใช่ controller เอง — การผูก wiring อยู่ใน `app/Providers/FortifyServiceProvider.php` (ลงทะเบียน action class และ rate limiter สำหรับ `login`, `two-factor`, `passkeys`) ส่วน logic จริงอยู่ใน `app/Actions/Fortify/*` ฟีเจอร์ที่เปิดอยู่ตั้งค่าใน `config/fortify.php`
- `App\Models\User` ใช้ PHP attribute (`#[Fillable]`, `#[Hidden]`) แทน property `$fillable`/`$hidden` แบบเดิม — ให้ทำตามสไตล์นี้กับโมเดลใหม่
- Session, cache, queue ตั้งค่าให้ใช้ driver `database` (ไม่ใช่ file/redis) ตาม `.env.example`
- `bootstrap/app.php` ใช้ Laravel 13 fluent API (`Application::configure()`) ไม่มี `app/Http/Kernel.php` แบบเดิม
- เทสใช้ PHPUnit (`tests/Unit`, `tests/Feature`) กับ SQLite in-memory และ array driver สำหรับ session/cache/queue/mail ระหว่างเทส (ดู `phpunit.xml`)
