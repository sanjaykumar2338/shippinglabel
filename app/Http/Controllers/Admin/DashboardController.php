<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $users = User::query()
            ->with('customer')
            ->where('role', User::ROLE_CUSTOMER)
            ->orderBy('name')
            ->get();

        $shipments = Shipment::query()
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        $metrics = [
            'total_users' => User::query()->count(),
            'approved_customers' => User::query()->where('role', User::ROLE_CUSTOMER)->where('is_approved', true)->count(),
            'total_shipments' => Shipment::query()->count(),
            'labels_purchased' => Shipment::query()->whereNotNull('label_id')->count(),
        ];

        return view('admin.dashboard', compact('users', 'shipments', 'metrics'));
    }
}
