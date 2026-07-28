<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutShellTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_layout_uses_a_stable_school_brand_and_one_desktop_sidebar_control(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('class="sidebar-brand"', false);
        $response->assertSee('class="sidebar-logo-frame"', false);
        $response->assertSee('id="sidebarCollapseDesktop"', false);
        $response->assertSee('aria-controls="appSidebar"', false);
        $response->assertDontSee('id="sidebarCollapseBtn"', false);
    }

    public function test_layout_assets_define_both_themes_and_do_not_bind_the_removed_sidebar_control(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $javascript = file_get_contents(resource_path('js/app.js'));

        $this->assertStringContainsString('color-scheme: light', $css);
        $this->assertStringContainsString('color-scheme: dark', $css);
        $this->assertStringContainsString('--clr-topbar-control-hover', $css);
        $this->assertStringContainsString("getElementById('sidebarCollapseDesktop')", $javascript);
        $this->assertStringNotContainsString("getElementById('sidebarCollapseBtn')", $javascript);
    }
}
