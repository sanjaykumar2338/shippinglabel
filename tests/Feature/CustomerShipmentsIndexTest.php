<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerShipmentsIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_paginated_shipments_for_customer(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        Shipment::factory()->count(3)->create(['user_id' => $user->id]);
        Shipment::factory()->count(2)->for(User::factory())->create();

        $response = $this->actingAs($user)->getJson('/api/shipments?per_page=2');

        $response->assertOk();
        $payload = $response->json();

        $this->assertCount(2, $payload['data']);
        $this->assertSame(3, $payload['meta']['total']);
        $this->assertSame(2, $payload['meta']['per_page']);
        $this->assertSame(1, $payload['meta']['current_page']);
    }

    public function test_search_filters_shipments(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        Shipment::factory()->create([
            'user_id' => $user->id,
            'to_name' => 'Alpha Recipient',
            'to_city' => 'Tampa',
        ]);
        Shipment::factory()->create([
            'user_id' => $user->id,
            'to_name' => 'Bravo Recipient',
            'to_city' => 'Orlando',
        ]);

        $response = $this->actingAs($user)->getJson('/api/shipments?search=Alpha');

        $response->assertOk();
        $payload = $response->json();

        $this->assertCount(1, $payload['data']);
        $this->assertSame('Alpha Recipient', $payload['data'][0]['recipient']);
        $this->assertSame(1, $payload['meta']['total']);
    }

    public function test_customer_cannot_see_other_users_shipments(): void
    {
        $user = User::factory()->create(['is_approved' => true]);
        $other = User::factory()->create();

        Shipment::factory()->create([
            'user_id' => $other->id,
            'to_name' => 'Hidden',
        ]);

        $response = $this->actingAs($user)->getJson('/api/shipments');

        $response->assertOk();
        $payload = $response->json();

        $this->assertSame(0, $payload['meta']['total']);
    }
}
