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
        <div class="col-lg-7">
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
                                <td colspan="6" class="text-center text-muted p-4">No shipments yet.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card card-outline card-success">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Customer Margin Controls</h3>
                    <span class="text-sm text-muted">Adjust profit margin (%)</span>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th class="text-center">Approved</th>
                            <th class="text-right">Margin %</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td>{{ $user->name }}</td>
                                <td><small>{{ $user->email }}</small></td>
                                <td class="text-center">
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="margin_percent" value="{{ optional($user->customer)->margin_percent ?? 0 }}">
                                        <input type="hidden" name="is_approved" value="0">
                                        <div class="custom-control custom-switch">
                                            <input type="checkbox" class="custom-control-input" id="approved-{{ $user->id }}" name="is_approved" value="1" {{ $user->is_approved ? 'checked' : '' }} onchange="this.form.submit()">
                                            <label class="custom-control-label" for="approved-{{ $user->id }}"></label>
                                        </div>
                                    </form>
                                </td>
                                <td class="text-right">
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="form-inline justify-content-end">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_approved" value="{{ $user->is_approved ? 1 : 0 }}">
                                        <div class="input-group input-group-sm" style="width: 110px;">
                                            <input type="number" step="0.01" min="0" max="100" name="margin_percent" value="{{ old('margin_percent', optional($user->customer)->margin_percent ?? 0) }}" class="form-control">
                                            <div class="input-group-append">
                                                <button class="btn btn-success" type="submit"><i class="fas fa-save"></i></button>
                                            </div>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted p-4">No customers found.</td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="alert alert-info">
                <i class="fas fa-info-circle mr-2"></i>
                Margin adjustments apply to future rate quotes for each customer.
            </div>
        </div>
    </div>
@endsection
