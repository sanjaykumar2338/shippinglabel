<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function index(): View
    {
        $shipments = Shipment::query()
            ->with('user')
            ->latest()
            ->paginate(20);

        $customers = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return view('admin.shipments.index', compact('shipments', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'to_name' => ['nullable', 'string', 'max:255'],
            'to_address1' => ['required', 'string', 'max:255'],
            'to_address2' => ['nullable', 'string', 'max:255'],
            'to_city' => ['required', 'string', 'max:255'],
            'to_state' => ['required', 'string', 'max:10'],
            'to_postal_code' => ['required', 'string', 'max:20'],
            'to_country_code' => ['required', 'string', 'size:2'],
            'weight_oz' => ['required', 'numeric', 'min:0.1'],
            'length_in' => ['nullable', 'numeric', 'min:0'],
            'width_in' => ['nullable', 'numeric', 'min:0'],
            'height_in' => ['nullable', 'numeric', 'min:0'],
            'package_code' => ['nullable', 'string', 'max:50'],
            'ship_date' => ['nullable', 'date'],
            'insurance_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        $user = User::query()->findOrFail($validated['user_id']);

        $shipment = Shipment::query()->create([
            'user_id' => $user->id,
            'to_name' => $validated['to_name'] ?? null,
            'to_address1' => $validated['to_address1'],
            'to_address2' => $validated['to_address2'] ?? null,
            'to_city' => $validated['to_city'],
            'to_state' => strtoupper($validated['to_state']),
            'to_postal_code' => $validated['to_postal_code'],
            'to_country_code' => strtoupper($validated['to_country_code']),
            'weight_oz' => $validated['weight_oz'],
            'length_in' => $validated['length_in'] ?? null,
            'width_in' => $validated['width_in'] ?? null,
            'height_in' => $validated['height_in'] ?? null,
            'package_code' => $validated['package_code'] ?? null,
            'ship_date' => $validated['ship_date'] ?? null,
            'insurance_value' => $validated['insurance_value'] ?? null,
            'raw_rates' => [],
            'status' => Shipment::STATUS_DRAFT,
        ]);

        return redirect()
            ->route('admin.shipments.index')
            ->with('status', "Shipment #{$shipment->id} created for {$user->name}.");
    }
}
