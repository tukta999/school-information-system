<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_the_public_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('dashboard-page', false);
        $response->assertDontSee('ภาพรวมข้อมูลโรงเรียน');
        $response->assertSee('เข้าสู่ระบบ');
    }
}
