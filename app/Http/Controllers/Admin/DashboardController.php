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
        $shipments = Shipment::query()
            ->with('user')
            ->latest()
            ->take(20)
            ->get();

        $totalProfit = (float) (Shipment::query()
            ->whereNotNull('selected_rate_amount')
            ->whereNotNull('selected_rate_base_amount')
            ->selectRaw('COALESCE(SUM(selected_rate_amount - selected_rate_base_amount), 0) as profit')
            ->value('profit') ?? 0);

        $metrics = [
            'total_users' => User::query()->count(),
            'approved_customers' => User::query()->where('role', User::ROLE_CUSTOMER)->where('is_approved', true)->count(),
            'total_shipments' => Shipment::query()->count(),
            'labels_purchased' => Shipment::query()->whereNotNull('label_id')->count(),
            'total_profit' => $totalProfit,
        ];

        return view('admin.dashboard', compact('shipments', 'metrics'));
    }
}
