# Deploy บน HostAtom Plesk โดยไม่มี SSH

คู่มือนี้ใช้สำหรับติดตั้งระบบใหม่บน `infotracked.com` ผ่าน Plesk Control Panel โดยฐานข้อมูลเริ่มต้นเป็นฐานข้อมูลว่าง

## 1. Git และ Document Root

ใน `Websites & Domains > Git`:

- Repository: `https://github.com/tukta999/school-information-system.git`
- Branch: `main`
- Deployment path: `/httpdocs`
- Deployment mode: `Manual` ในช่วงติดตั้ง

ใน `Hosting Settings` ตั้ง Document root เป็น `httpdocs/public`

โฟลเดอร์ `public/build` ถูกเก็บใน Git สำหรับโฮสต์ที่ไม่มี Node.js/SSH จึงไม่ต้อง build frontend บนเซิร์ฟเวอร์

## 2. PHP และ Composer

ตั้ง PHP เป็น 8.4 (อย่างน้อย 8.4.1) และเปิด extensions ต่อไปนี้:

`pdo_mysql`, `mbstring`, `fileinfo`, `gd`, `zip`, `dom`, `xml`, `xmlreader`, `xmlwriter`, `openssl`

ค่า PHP ที่แนะนำ:

- `upload_max_filesize=128M`
- `post_max_size=256M`
- `max_file_uploads=25`
- `memory_limit=256M` หรือมากกว่า
- `max_execution_time=300`
- `max_input_time=300`

ใน `PHP Composer` เลือก `/httpdocs/composer.json` แล้วกด `Scan` และ `Install`

## 3. ฐานข้อมูลใหม่และ .env

ใน `Websites & Domains > Databases`:

1. กด `Add Database` และผูกฐานข้อมูลกับ `infotracked.com`
2. สร้างผู้ใช้ฐานข้อมูลใหม่ พร้อมรหัสผ่านที่เดายาก
3. จดชื่อฐานข้อมูล ชื่อผู้ใช้ และชื่อ Database server ตามที่ Plesk แสดง ชื่ออาจมี prefix ของบัญชีโฮสติ้ง

ไม่ต้องสร้างตารางหรือ import ไฟล์ SQL เพราะคำสั่ง `migrate` จะสร้างโครงสร้างทั้งหมด รวมถึงโรงเรียนเริ่มต้นให้เอง

จากนั้นสร้างไฟล์ `/httpdocs/.env` ผ่าน File Manager ห้าม commit ไฟล์นี้เข้า Git:

```dotenv
APP_NAME="ระบบสารสนเทศโรงเรียน"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://infotracked.com

APP_LOCALE=th
APP_FALLBACK_LOCALE=th
APP_FAKER_LOCALE=th_TH
APP_MAINTENANCE_DRIVER=file
BCRYPT_ROUNDS=12

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
# หากหน้า Databases แสดง Database server อื่น ให้ใช้ค่านั้นแทน localhost
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=ชื่อฐานข้อมูลจาก_Plesk
DB_USERNAME=ชื่อผู้ใช้ฐานข้อมูลจาก_Plesk
DB_PASSWORD="รหัสผ่านฐานข้อมูล"

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=true

BROADCAST_CONNECTION=log
FILESYSTEM_DISK=local
QUEUE_CONNECTION=sync
CACHE_STORE=database

MAIL_MAILER=smtp
MAIL_SCHEME=tls
MAIL_HOST=ชื่อเซิร์ฟเวอร์อีเมล
MAIL_PORT=587
MAIL_USERNAME=ชื่อบัญชีอีเมล
MAIL_PASSWORD="รหัสผ่านอีเมล"
MAIL_FROM_ADDRESS="อีเมลผู้ส่ง"
MAIL_FROM_NAME="${APP_NAME}"

SCHOOL_NAME="ชื่อโรงเรียน"
VITE_APP_NAME="${APP_NAME}"

INITIAL_ADMIN_NAME="ชื่อผู้ดูแลระบบ"
INITIAL_ADMIN_EMAIL="อีเมลผู้ดูแลระบบ"
INITIAL_ADMIN_PASSWORD="รหัสผ่านชั่วคราวที่รัดกุม"
```

รหัสผ่าน Super Admin ต้องยาวอย่างน้อย 12 ตัว และมีตัวพิมพ์ใหญ่ ตัวพิมพ์เล็ก ตัวเลข และอักขระ `@ $ ! % * ? &` อย่างน้อยหนึ่งตัว

## 4. ติดตั้งระบบผ่าน Scheduled Tasks

ไปที่ `Websites & Domains > Scheduled Tasks > Add Task` แล้วตั้งค่า:

- Task type: `Run a PHP script`
- Script path: `httpdocs/artisan`
- PHP version: 8.4
- ปิด `Active` เพื่อไม่ให้คำสั่งติดตั้งรันซ้ำ

ใส่ Arguments และกด `Run Now` ทีละรายการตามลำดับ โดยต้องรอให้แต่ละรายการสำเร็จก่อน:

```text
optimize:clear
key:generate --force
migrate --force
db:seed --class=RolePermissionSeeder --force
db:seed --class=AcademicCalendarSeeder --force
user:create-super-admin --from-env --no-interaction
optimize
```

ห้ามรัน `db:seed` โดยไม่ระบุ class เพราะ `DatabaseSeeder` ใช้ข้อมูลสำหรับการพัฒนา

หลังสร้าง Super Admin สำเร็จ:

1. ลบ `INITIAL_ADMIN_NAME`, `INITIAL_ADMIN_EMAIL` และ `INITIAL_ADMIN_PASSWORD` ออกจาก `.env` ทันที
2. รัน `optimize` อีกครั้ง
3. ลบ Scheduled Task ชั่วคราวสำหรับติดตั้ง

## 5. Scheduler

ใน Scheduled Tasks กด `Settings` และตั้ง timezone เป็น `Asia/Bangkok` จากนั้นสร้าง task แบบ Active:

- Task type: `Run a PHP script`
- Script path: `httpdocs/artisan`
- Arguments: `schedule:run --no-interaction`
- Schedule: ทุกนาที (`* * * * *`)

Laravel จะตรวจตารางงานทุกนาที และเรียกงานล้างไฟล์นำเข้าที่หมดอายุเวลา `02:00` ตาม timezone `Asia/Bangkok` เอง

## 6. ตรวจหลังติดตั้ง

ตรวจ URL ต่อไปนี้:

- `https://infotracked.com/up` ต้องตอบ HTTP 200
- `https://infotracked.com/login` ต้องแสดงหน้าเข้าสู่ระบบ
- `https://infotracked.com/build/manifest.json` ต้องตอบ HTTP 200

เข้าสู่ระบบด้วย Super Admin แล้วตรวจหน้า Dashboard การจัดการโรงเรียน และปีการศึกษา จากนั้นทดสอบ Password Reset หลังตั้งค่า SMTP แล้ว
