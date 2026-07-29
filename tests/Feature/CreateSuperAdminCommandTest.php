<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CreateSuperAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    private const INITIAL_ADMIN_ENVIRONMENT_KEYS = [
        'INITIAL_ADMIN_NAME',
        'INITIAL_ADMIN_EMAIL',
        'INITIAL_ADMIN_PASSWORD',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // สร้าง Role super_admin สำหรับการทดสอบ
        Role::create(['name' => 'super_admin']);
    }

    protected function tearDown(): void
    {
        $repository = Env::getRepository();

        foreach (self::INITIAL_ADMIN_ENVIRONMENT_KEYS as $key) {
            $repository->clear($key);
        }

        parent::tearDown();
    }

    public function test_can_create_super_admin_successfully(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Admin User')
            ->expectsQuestion('อีเมล', 'admin@example.com')
            ->expectsQuestion('รหัสผ่าน', 'SecureP@ssw0rd123')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'SecureP@ssw0rd123')
            ->expectsOutput('✓ สร้างบัญชี Super Admin สำเร็จ')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        $user = User::where('email', 'admin@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('super_admin'));
    }

    public function test_password_is_hashed(): void
    {
        $password = 'SecureP@ssw0rd123';

        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Test Admin')
            ->expectsQuestion('อีเมล', 'test@example.com')
            ->expectsQuestion('รหัสผ่าน', $password)
            ->expectsQuestion('ยืนยันรหัสผ่าน', $password)
            ->assertExitCode(0);

        $user = User::where('email', 'test@example.com')->first();
        $this->assertNotNull($user);

        // ตรวจสอบว่ารหัสผ่านถูก hash และไม่ใช่ plain text
        $this->assertNotEquals($password, $user->password);
        $this->assertTrue(Hash::check($password, $user->password));
    }

    public function test_can_create_super_admin_from_environment_without_exposing_password(): void
    {
        $password = 'EnvironmentP@ss123';
        $this->setInitialAdminEnvironment([
            'INITIAL_ADMIN_NAME' => 'Plesk Admin',
            'INITIAL_ADMIN_EMAIL' => 'PLESK.ADMIN@example.com',
            'INITIAL_ADMIN_PASSWORD' => $password,
        ]);

        $this->artisan('user:create-super-admin', ['--from-env' => true])
            ->expectsOutput('✓ สร้างบัญชี Super Admin สำเร็จ')
            ->expectsOutput('ลบ INITIAL_ADMIN_NAME, INITIAL_ADMIN_EMAIL และ INITIAL_ADMIN_PASSWORD ออกจาก .env ทันที')
            ->doesntExpectOutput($password)
            ->assertExitCode(0);

        $user = User::where('email', 'plesk.admin@example.com')->first();

        $this->assertNotNull($user);
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertTrue($user->hasRole('super_admin'));
    }

    public function test_environment_mode_fails_when_required_values_are_missing(): void
    {
        $this->setInitialAdminEnvironment([
            'INITIAL_ADMIN_NAME' => 'Plesk Admin',
        ]);

        $this->artisan('user:create-super-admin', ['--from-env' => true])
            ->expectsOutput('ไม่พบตัวแปร environment ที่จำเป็น: INITIAL_ADMIN_EMAIL, INITIAL_ADMIN_PASSWORD')
            ->assertExitCode(1);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_receives_super_admin_role(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Role Test Admin')
            ->expectsQuestion('อีเมล', 'roletest@example.com')
            ->expectsQuestion('รหัสผ่าน', 'ValidP@ssw0rd999')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'ValidP@ssw0rd999')
            ->assertExitCode(0);

        $user = User::where('email', 'roletest@example.com')->first();
        $this->assertTrue($user->hasRole('super_admin'));
        $this->assertEquals(['super_admin'], $user->getRoleNames()->toArray());
    }

    public function test_prevents_duplicate_email(): void
    {
        User::create([
            'name' => 'Existing User',
            'email' => 'existing@example.com',
            'password' => Hash::make('password'),
        ]);

        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'New User')
            ->expectsQuestion('อีเมล', 'existing@example.com')
            ->expectsQuestion('รหัสผ่าน', 'NewP@ssw0rd123')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'NewP@ssw0rd123')
            ->expectsOutput('อีเมลนี้มีอยู่ในระบบแล้ว ห้ามเขียนทับบัญชีเดิม')
            ->assertExitCode(1);

        // ตรวจสอบว่าข้อมูลเดิมไม่ถูกแก้ไข
        $user = User::where('email', 'existing@example.com')->first();
        $this->assertEquals('Existing User', $user->name);
    }

    public function test_email_is_converted_to_lowercase(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Case Test')
            ->expectsQuestion('อีเมล', 'UPPERCASE@EXAMPLE.COM')
            ->expectsQuestion('รหัสผ่าน', 'ValidP@ssw0rd123')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'ValidP@ssw0rd123')
            ->assertExitCode(0);

        $this->assertDatabaseHas('users', [
            'email' => 'uppercase@example.com',
        ]);
    }

    public function test_fails_when_super_admin_role_does_not_exist(): void
    {
        // ลบ Role super_admin
        Role::where('name', 'super_admin')->delete();

        $this->artisan('user:create-super-admin')
            ->expectsOutput('ไม่พบ Role "super_admin" ในระบบ')
            ->expectsOutput('กรุณารันคำสั่ง: php artisan db:seed --class=RolePermissionSeeder')
            ->assertExitCode(1);
    }

    public function test_fails_with_invalid_email(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Invalid Email User')
            ->expectsQuestion('อีเมล', 'invalid-email')
            ->expectsQuestion('รหัสผ่าน', 'ValidP@ssw0rd123')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'ValidP@ssw0rd123')
            ->assertExitCode(1);
    }

    public function test_fails_with_short_password(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Short Pass User')
            ->expectsQuestion('อีเมล', 'shortpass@example.com')
            ->expectsQuestion('รหัสผ่าน', 'Short1!')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'Short1!')
            ->assertExitCode(1);
    }

    public function test_fails_without_uppercase_letter(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'No Upper User')
            ->expectsQuestion('อีเมล', 'noupper@example.com')
            ->expectsQuestion('รหัสผ่าน', 'nouppercase1!')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'nouppercase1!')
            ->expectsOutput('รหัสผ่านต้องประกอบด้วย: ตัวพิมพ์ใหญ่, ตัวพิมพ์เล็ก, ตัวเลข และอักขระพิเศษ')
            ->assertExitCode(1);
    }

    public function test_fails_without_lowercase_letter(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'No Lower User')
            ->expectsQuestion('อีเมล', 'nolower@example.com')
            ->expectsQuestion('รหัสผ่าน', 'NOLOWERCASE1!')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'NOLOWERCASE1!')
            ->expectsOutput('รหัสผ่านต้องประกอบด้วย: ตัวพิมพ์ใหญ่, ตัวพิมพ์เล็ก, ตัวเลข และอักขระพิเศษ')
            ->assertExitCode(1);
    }

    public function test_fails_without_number(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'No Number User')
            ->expectsQuestion('อีเมล', 'nonumber@example.com')
            ->expectsQuestion('รหัสผ่าน', 'NoNumberPass!')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'NoNumberPass!')
            ->expectsOutput('รหัสผ่านต้องประกอบด้วย: ตัวพิมพ์ใหญ่, ตัวพิมพ์เล็ก, ตัวเลข และอักขระพิเศษ')
            ->assertExitCode(1);
    }

    public function test_fails_without_special_character(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'No Special User')
            ->expectsQuestion('อีเมล', 'nospecial@example.com')
            ->expectsQuestion('รหัสผ่าน', 'NoSpecialChar1')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'NoSpecialChar1')
            ->expectsOutput('รหัสผ่านต้องประกอบด้วย: ตัวพิมพ์ใหญ่, ตัวพิมพ์เล็ก, ตัวเลข และอักขระพิเศษ')
            ->assertExitCode(1);
    }

    public function test_fails_when_passwords_do_not_match(): void
    {
        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Mismatch User')
            ->expectsQuestion('อีเมล', 'mismatch@example.com')
            ->expectsQuestion('รหัสผ่าน', 'ValidP@ssw0rd123')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'DifferentP@ssw0rd123')
            ->assertExitCode(1);
    }

    public function test_does_not_create_user_on_validation_failure(): void
    {
        $initialCount = User::count();

        $this->artisan('user:create-super-admin')
            ->expectsQuestion('ชื่อที่แสดง', 'Failed User')
            ->expectsQuestion('อีเมล', 'invalid-email')
            ->expectsQuestion('รหัสผ่าน', 'short')
            ->expectsQuestion('ยืนยันรหัสผ่าน', 'different')
            ->assertExitCode(1);

        $this->assertEquals($initialCount, User::count());
    }

    /** @param array<string, string> $values */
    private function setInitialAdminEnvironment(array $values): void
    {
        $repository = Env::getRepository();

        foreach (self::INITIAL_ADMIN_ENVIRONMENT_KEYS as $key) {
            $repository->clear($key);
        }

        foreach ($values as $key => $value) {
            $repository->set($key, $value);
        }
    }
}
