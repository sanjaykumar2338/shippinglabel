<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_default_margin(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        Setting::set('default_margin_percent', 5);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($admin)->put('/admin/settings', [
            'default_margin_percent' => 17.5,
        ]);

        $response->assertRedirect();
        $this->assertEquals(17.5, (float) Setting::get('default_margin_percent'));
    }
}
