<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-super-admin
                            {--from-env : อ่านข้อมูลจาก INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL และ INITIAL_ADMIN_PASSWORD}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'สร้างบัญชี Super Admin คนแรกอย่างปลอดภัย';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('=== สร้างบัญชี Super Admin ===');
        $this->newLine();

        // ตรวจสอบว่ามี Role super_admin หรือไม่
        if (! Role::where('name', 'super_admin')->exists()) {
            $this->error('ไม่พบ Role "super_admin" ในระบบ');
            $this->warn('กรุณารันคำสั่ง: php artisan db:seed --class=RolePermissionSeeder');

            return Command::FAILURE;
        }

        $credentials = $this->resolveCredentials();

        if ($credentials === null) {
            return Command::FAILURE;
        }

        [$name, $email, $password, $passwordConfirmation] = $credentials;

        // แปลงอีเมลเป็นตัวพิมพ์เล็กก่อนตรวจสอบ
        $email = strtolower($email);

        // ตรวจสอบอีเมลซ้ำก่อน
        if (User::where('email', $email)->exists()) {
            $this->error('อีเมลนี้มีอยู่ในระบบแล้ว ห้ามเขียนทับบัญชีเดิม');

            return Command::FAILURE;
        }

        // ตรวจสอบข้อมูล
        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => [
                'required',
                'string',
                'min:12',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]/',
            ],
        ], [
            'password.regex' => 'รหัสผ่านต้องประกอบด้วย: ตัวพิมพ์ใหญ่, ตัวพิมพ์เล็ก, ตัวเลข และอักขระพิเศษ',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return Command::FAILURE;
        }

        try {
            DB::transaction(function () use ($name, $email, $password) {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                ]);

                $user->assignRole('super_admin');

                $this->info('✓ สร้างบัญชี Super Admin สำเร็จ');
                $this->info('  ชื่อ: '.$user->name);
                $this->info('  อีเมล: '.$user->email);
            });

            if ($this->option('from-env')) {
                $this->warn('ลบ INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL และ INITIAL_ADMIN_PASSWORD ออกจาก .env ทันที');
            }

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->error('เกิดข้อผิดพลาดในการสร้างบัญชี');
            $this->error($e->getMessage());

            return Command::FAILURE;
        }
    }

    /**
     * @return array{string, string, string, string}|null
     */
    private function resolveCredentials(): ?array
    {
        if (! $this->option('from-env')) {
            return [
                $this->ask('ชื่อที่แสดง'),
                $this->ask('อีเมล'),
                $this->secret('รหัสผ่าน'),
                $this->secret('ยืนยันรหัสผ่าน'),
            ];
        }

        $variables = [
            'INITIAL_ADMIN_NAME',
            'INITIAL_ADMIN_EMAIL',
            'INITIAL_ADMIN_PASSWORD',
        ];
        $values = [];
        $missing = [];

        foreach ($variables as $variable) {
            $value = Env::get($variable);

            if (! is_string($value) || $value === '') {
                $missing[] = $variable;

                continue;
            }

            $values[$variable] = $value;
        }

        if ($missing !== []) {
            $this->error('ไม่พบตัวแปร environment ที่จำเป็น: '.implode(', ', $missing));

            return null;
        }

        return [
            trim($values['INITIAL_ADMIN_NAME']),
            trim($values['INITIAL_ADMIN_EMAIL']),
            $values['INITIAL_ADMIN_PASSWORD'],
            $values['INITIAL_ADMIN_PASSWORD'],
        ];
    }
}
