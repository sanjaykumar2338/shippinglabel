<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShipmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_shipment(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'is_approved' => true,
        ]);

        $customer = User::factory()->create([
            'role' => User::ROLE_CUSTOMER,
            'is_approved' => true,
        ]);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($admin)->post('/admin/shipments', [
            'user_id' => $customer->id,
            'to_name' => 'Test Recipient',
            'to_address1' => '123 Main St',
            'to_city' => 'Tampa',
            'to_state' => 'FL',
            'to_postal_code' => '33614',
            'to_country_code' => 'US',
            'weight_oz' => 16,
            'length_in' => 10,
            'width_in' => 5,
            'height_in' => 3,
        ]);

        $response->assertRedirect(route('admin.shipments.index'));

        $this->assertDatabaseHas('shipments', [
            'user_id' => $customer->id,
            'to_city' => 'Tampa',
            'status' => Shipment::STATUS_DRAFT,
        ]);
    }
}
