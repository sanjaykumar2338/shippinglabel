<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipFromAddressRequest;
use App\Http\Requests\UpdateShipFromAddressRequest;
use App\Models\ShipFromAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShipFromAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $addresses = $user->shipFromAddresses()
            ->orderByDesc('is_default')
            ->orderBy('nickname')
            ->orderBy('created_at')
            ->get()
            ->map(fn (ShipFromAddress $address) => $this->presentAddress($address));

        return response()->json([
            'data' => $addresses,
            'default_address_id' => $addresses->firstWhere('is_default', true)['id'] ?? null,
            'fallback' => $this->presentFallback(),
        ]);
    }

    public function store(StoreShipFromAddressRequest $request): JsonResponse
    {
        $user = $request->user();

        $attributes = $request->validated();
        $makeDefault = (bool) ($attributes['make_default'] ?? false);

        unset($attributes['make_default']);

        $address = DB::transaction(function () use ($user, $attributes, $makeDefault) {
            $shouldBeDefault = $makeDefault || ! $user->shipFromAddresses()->exists();

            if ($shouldBeDefault) {
                $user->shipFromAddresses()->update(['is_default' => false]);
                $attributes['is_default'] = true;
            }

            $attributes['user_id'] = $user->id;

            return $user->shipFromAddresses()->create($attributes);
        });

        return response()->json([
            'data' => $this->presentAddress($address->fresh()),
        ], 201);
    }

    public function update(UpdateShipFromAddressRequest $request, ShipFromAddress $address): JsonResponse
    {
        $user = $request->user();

        $attributes = $request->validated();
        $makeDefault = (bool) ($attributes['make_default'] ?? false);

        unset($attributes['make_default']);

        DB::transaction(function () use ($user, $address, $attributes, $makeDefault) {
            if ($makeDefault) {
                $user->shipFromAddresses()
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
                $attributes['is_default'] = true;
            }

            $address->fill($attributes);
            $address->save();
        });

        return response()->json([
            'data' => $this->presentAddress($address->fresh()),
        ]);
    }

    private function presentAddress(ShipFromAddress $address): array
    {
        return [
            'id' => $address->id,
            'nickname' => $address->nickname,
            'name' => $address->name,
            'company' => $address->company,
            'phone' => $address->phone,
            'address_line1' => $address->address_line1,
            'address_line2' => $address->address_line2,
            'city' => $address->city,
            'state' => $address->state,
            'postal_code' => $address->postal_code,
            'country_code' => strtoupper($address->country_code),
            'is_residential' => (bool) $address->is_residential,
            'is_default' => (bool) $address->is_default,
        ];
    }

    private function presentFallback(): array
    {
        $fallback = config('shipengine.ship_from') ?? [];

        return [
            'name' => $fallback['name'] ?? null,
            'company' => $fallback['company_name'] ?? null,
            'phone' => $fallback['phone'] ?? null,
            'address_line1' => $fallback['address_line1'] ?? null,
            'address_line2' => $fallback['address_line2'] ?? null,
            'city' => $fallback['city_locality'] ?? null,
            'state' => $fallback['state_province'] ?? null,
            'postal_code' => $fallback['postal_code'] ?? null,
            'country_code' => strtoupper($fallback['country_code'] ?? 'US'),
            'is_residential' => ($fallback['address_residential_indicator'] ?? 'no') !== 'no',
        ];
    }
}
