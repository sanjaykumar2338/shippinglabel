@extends('layouts.adminlte')

@section('title', 'Admin Dashboard')
@section('page-title', 'Admin Dashboard')

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ number_format($metrics['total_users']) }}</h3>
                    <p>Total Users</p>
                </div>
                <div class="icon">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ number_format($metrics['approved_customers']) }}</h3>
                    <p>Approved Customers</p>
                </div>
                <div class="icon">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>{{ number_format($metrics['total_shipments']) }}</h3>
                    <p>Total Shipments</p>
                </div>
                <div class="icon">
                    <i class="fas fa-box"></i>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>{{ number_format($metrics['labels_purchased']) }}</h3>
                    <p>Labels Purchased</p>
                </div>
                <div class="icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner">
                    <h3>${{ number_format($metrics['total_profit'], 2) }}</h3>
                    <p>Total Profit</p>
                </div>
                <div class="icon">
                    <i class="fas fa-chart-line"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <div class="card card-outline card-primary">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Recent Shipments &amp; Labels</h3>
                    <span class="text-sm text-muted">Latest 20 shipments</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                        <tr>
                            <th>Created</th>
                            <th>Customer</th>
                            <th>Status</th>
                            <th>Carrier / Service</th>
                            <th class="text-right">Price</th>
                            <th class="text-right">Profit</th>
                            <th>Tracking</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($shipments as $shipment)
                            <tr>
                                <td class="text-nowrap">
                                    {{ $shipment->created_at->format('M d, Y') }}<br>
                                    <small class="text-muted">{{ $shipment->created_at->format('H:i') }}</small>
                                </td>
                                <td>
                                    <strong>{{ $shipment->user->name ?? '—' }}</strong><br>
                                    <small class="text-muted">{{ $shipment->to_city }}, {{ $shipment->to_state }}</small>
                                </td>
                                <td>
                                    @php
                                        $statusMap = [
                                            \App\Models\Shipment::STATUS_DRAFT => 'Draft',
                                            \App\Models\Shipment::STATUS_PENDING_PAYMENT => 'Pending Payment',
                                            \App\Models\Shipment::STATUS_PURCHASING_LABEL => 'Purchasing Label',
                                            \App\Models\Shipment::STATUS_LABEL_PURCHASED => 'Label Purchased',
                                            \App\Models\Shipment::STATUS_FAILED => 'Failed',
                                        ];
                                        $badgeMap = [
                                            \App\Models\Shipment::STATUS_DRAFT => 'secondary',
                                            \App\Models\Shipment::STATUS_PENDING_PAYMENT => 'info',
                                            \App\Models\Shipment::STATUS_PURCHASING_LABEL => 'warning',
                                            \App\Models\Shipment::STATUS_LABEL_PURCHASED => 'success',
                                            \App\Models\Shipment::STATUS_FAILED => 'danger',
                                        ];
                                        $statusLabel = $statusMap[$shipment->status] ?? ucfirst($shipment->status);
                                        $badge = $badgeMap[$shipment->status] ?? 'secondary';
                                    @endphp
                                    <span class="badge badge-{{ $badge }}">{{ $statusLabel }}</span>
                                </td>
                                <td>
                                    {{ $shipment->selected_rate_carrier ?? '—' }}<br>
                                    <small class="text-muted">{{ $shipment->selected_rate_service ?? '—' }}</small>
                                </td>
                                <td class="text-right">
                                    @if ($shipment->selected_rate_amount)
                                        {{ number_format($shipment->selected_rate_amount, 2) }} {{ $shipment->selected_rate_currency }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-right">
                                    @php
                                        $profit = null;
                                        if (! is_null($shipment->selected_rate_amount) && ! is_null($shipment->selected_rate_base_amount)) {
                                            $profit = $shipment->selected_rate_amount - $shipment->selected_rate_base_amount;
                                        }
                                    @endphp
                                    @if (! is_null($profit))
                                        {{ number_format($profit, 2) }} {{ $shipment->selected_rate_currency ?? 'USD' }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    @if ($shipment->tracking_number)
                                        <span class="badge badge-light">{{ $shipment->tracking_number }}</span><br>
                                        <a href="{{ $shipment->label_download_url }}" target="_blank" class="text-sm">Download</a>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted p-4">No shipments yet.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
