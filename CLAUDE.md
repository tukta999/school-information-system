# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## ภาพรวมโปรเจกต์

ระบบสารสนเทศโรงเรียน (ภาษาไทย) พัฒนาทีละโมดูล ห้ามเริ่มโมดูลใหม่จนกว่าจะได้รับคำสั่งชัดเจน

ลำดับโมดูล:
1. บันทึกรางวัล (โมดูลแรก — เริ่มพัฒนาได้เมื่อได้รับมอบหมาย)
2. การอบรมครู (โมดูลที่สอง)
3. โมดูลอื่น ๆ — **ยังไม่สร้าง** จนกว่าจะได้รับคำสั่ง

สถานะปัจจุบัน: เป็น Laravel skeleton ที่ตั้งค่า Fortify auth ไว้แล้ว (registration, password reset, profile update, password update, 2FA, passkeys) บวกกับโมดูล Awards และ Students ที่พัฒนาแล้ว แต่ยังไม่มีโมดูลอื่นของโดเมนโรงเรียน

## Technology Stack

- PHP: โปรเจกต์กำหนดเป้าหมาย 8.4 — **แต่ `composer.json` ปัจจุบันล็อกไว้ที่ `^8.3`** (ยังไม่ได้แก้ เพราะเป็นการเปลี่ยน source/config — ต้องขออนุมัติก่อนอัปเดต)
- Laravel 13, Laravel Fortify (auth), spatie/laravel-permission (RBAC)
- Blade Template เท่านั้นสำหรับ view
- Bootstrap 5 + Vite สำหรับ frontend
- Google Font: Prompt
- **ห้ามเปลี่ยนไปใช้ React, Vue หรือ Tailwind โดยไม่ได้รับอนุญาต** — หมายเหตุ: `package.json` ปัจจุบันมี Tailwind CSS v4 ติดตั้งอยู่แล้ว (เป็นของเดิมจาก skeleton) ห้ามนำมาใช้งานจริงในหน้าใหม่จนกว่าจะได้รับอนุญาตให้ตัดสินใจเรื่อง stack ฝั่ง UI

## Database

- ปัจจุบัน: SQLite (`database/database.sqlite`) — ใช้สำหรับการทดสอบ/พัฒนาช่วงเริ่มต้นเท่านั้น
- เป้าหมาย: MySQL ก่อนสร้างตารางของโมดูลจริง
- **ต้องเสนอแผนและรอการยืนยันจากผู้ใช้ก่อนเปลี่ยนฐานข้อมูล** ห้ามแก้ `.env`, migration, หรือฐานข้อมูลเองโดยไม่ได้รับคำสั่ง
- เก็บวันที่จริงในฐานข้อมูลเป็น ค.ศ. (คริสต์ศักราช) ตามมาตรฐาน — แปลงเป็น พ.ศ. เฉพาะตอนแสดงผลให้ผู้ใช้เห็น (view layer เท่านั้น)
- `AcademicYear` มีทั้ง `year_be` (พ.ศ.) และ `year_ce` (ค.ศ.) — model booted hook คำนวณ `year_ce = year_be - 543` ให้อัตโนมัติ

## UI Guidelines

- ภาษาไทยทั้งหมด
- สไตล์ Minimal Clean, โทนสีน้ำเงิน (Blue), ดูเป็นทางการ/professional
- Responsive: PC, Tablet, Mobile
- รองรับ Dark/Light Mode ในอนาคต (ยังไม่ต้องทำตอนนี้)

## Authentication & Authorization

- ใช้ Laravel Fortify
- **ไม่มีการสมัครสมาชิกสาธารณะ** — บัญชีผู้ใช้ถูกสร้างโดย Admin เท่านั้น (ต้องปิด/ปรับ Fortify registration feature ตอนเริ่มพัฒนาโมดูล auth จริง — ปัจจุบัน `config/fortify.php` ยังเปิด `Features::registration()` ไว้แบบ default)
- RBAC ใช้ **spatie/laravel-permission** แบ่งเป็น roles: `super_admin`, ครูและบุคลากร, ผู้บริหาร
- `Gate::before` ใน `AppServiceProvider` ให้ `super_admin` ผ่านทุก gate/policy โดยอัตโนมัติ — ไม่ต้อง authorize แยกสำหรับ super_admin
- Permissions เป็น string เช่น `awards.students.view`, `awards.school.approve`, `students.manage` ฯลฯ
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

Backend:
- `php artisan serve`
- `php artisan test` หรือ `composer test` — รันทุกเทส
- `php artisan test --filter=TestName` — รันเทสเดียว
- `vendor/bin/phpunit tests/Feature/SomeTest.php` — รันไฟล์เทสเดียวตรง ๆ
- `vendor/bin/pint` — format โค้ด PHP
- `php artisan db:seed --class=RolePermissionSeeder` — seed roles/permissions (ต้องรันก่อนสร้าง user แรก)
- `php artisan user:create-super-admin` — สร้างบัญชี Super Admin คนแรก (interactive)

Frontend (ใช้ `npm.cmd` บน PowerShell):
- `npm.cmd run dev`
- `npm.cmd run build`

Dev environment รวม (server + queue + log + Vite):
- `composer run dev`

Setup ครั้งแรก (install deps, copy `.env`, generate key, migrate, build assets):
- `composer run setup`

## Architecture

### โครงสร้าง Laravel MVC มาตรฐาน
- `app/Models`, `app/Http/Controllers`, `app/Http/Requests` (Form Request Validation), `routes/web.php`, `resources/views` (Blade)
- `bootstrap/app.php` ใช้ Laravel 13 fluent API (`Application::configure()`) — ไม่มี `app/Http/Kernel.php`
- Auth ทำงานผ่าน Fortify ใน `app/Providers/FortifyServiceProvider.php` และ `app/Actions/Fortify/*`
- เทสใช้ PHPUnit (`tests/Unit`, `tests/Feature`) กับ SQLite in-memory และ array driver สำหรับ session/cache/queue/mail ระหว่างเทส (ดู `phpunit.xml`)

### Model Style
- ใช้ PHP attribute (`#[Fillable]`, `#[Hidden]`) แทน property `$fillable`/`$hidden` แบบเดิม — ทำตามสไตล์นี้กับโมเดลใหม่ทุกตัว
- ข้อยกเว้น: `Attachment` ยังใช้ `$fillable`/`$casts` แบบเดิม (ยังไม่ได้ migrate)

### Service Layer
Business logic อยู่ใน `app/Services/` ไม่ใช่ใน Controller:
- `AwardService` — CRUD + workflow สำหรับรางวัลนักเรียนและรางวัลสถานศึกษา
- `AcademicCalendarService` — คำนวณปีการศึกษาปัจจุบัน และตรวจสอบสิทธิ์กรอกข้อมูล/review ปีที่ปิดแล้ว
- `HistoricalEntryWindowService` — เปิด/ปิด/ตรวจสอบ "รอบกรอกข้อมูลย้อนหลัง"
- `FileUploadService` — อัปโหลดไฟล์ ตรวจสอบ extension/MIME/size ตาม config `uploads.*` สร้าง thumbnail สำหรับรูปภาพ
- `StudentImportService` — import นักเรียนจาก CSV/XLSX

### AcademicYearScope (Global Scope)
`Project`, `Activity`, `OfficialOrder`, `TeachingLoad` ติด global scope `App\Models\Scopes\AcademicYearScope` ที่กรองเฉพาะ `academic_year_id` ของปีปัจจุบันโดยอัตโนมัติ เมื่อต้องการ query ข้ามปี (เช่น ใน Award เพื่อ dropdown) ต้องเรียก:
```php
Project::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($id)
```

### HistoricalEntryWindow (รอบกรอกข้อมูลย้อนหลัง)
เมื่อปีการศึกษา `closed` แล้ว ผู้ใช้ปกติกรอกข้อมูลไม่ได้ Admin ต้องเปิด "รอบกรอกข้อมูลย้อนหลัง" ก่อน:
- มี `opens_at`, `entry_closes_at` (หมดเขตกรอกข้อมูล), `review_closes_at` (หมดเขต review/approve)
- `scope_type`: `all` / `units` / `personnel` — จำกัดว่าใครกรอกข้อมูลได้บ้าง
- `modules`: รายชื่อโมดูลที่อนุญาต (เช่น `student_awards`, `school_awards`)
- `AcademicCalendarService::canEnterHistoricalData()` และ `canReviewHistoricalData()` เป็น entry point หลักที่ service อื่น ๆ เรียกก่อน write ทุกครั้ง

### Award Workflow
รางวัลนักเรียน (`award_type = student`): สถานะเดียวคือ `published` — บันทึกแล้วเผยแพร่เลย
รางวัลสถานศึกษา (`award_type = school`): ผ่าน workflow `draft → pending → approved / rejected`
- `draft`/`rejected` เจ้าของแก้ไขได้ / `pending`/`approved` เจ้าของแก้ไขไม่ได้ (ยกเว้นมี `manage-all`)
- การ approve/reject ต้องมี permission `awards.school.approve`
- `Award::scopeVisibleTo(User $user)` — กรอง approved/published + own records

### File / Attachment System
ไฟล์แนบใช้สองโมเดล:
- `File` — ข้อมูลกายภาพ (uuid, disk, path, original_name, mime_type, checksum_sha256, thumbnail_path)
- `Attachment` — polymorphic pivot ที่ link `File` กับ attachable (Award, Project, Activity, OfficialOrder) พร้อม category (`image`/`document`/`certificate`/`video`), title, is_public, is_cover

ทุก operation ผ่าน `FileUploadService` เสมอ (ตรวจสอบ extension, MIME, size limit จาก `config/uploads.php`, ตรวจสอบ closed year permission โดยอัตโนมัติ)

### Personnel & Sensitive Data
`Personnel.citizen_id` ไม่มี column ตรง ๆ ในฐานข้อมูล — getter/setter ของ model จัดการ:
- เขียน: encrypt ด้วย `Crypt::encryptString()` → `citizen_id_encrypted` + hash HMAC-SHA256 → `citizen_id_hash` (ใช้ค้นหา)
- อ่าน: decrypt จาก `citizen_id_encrypted` อัตโนมัติ
- ทั้งสอง column ถูก `#[Hidden]` ซ่อนจาก serialization
