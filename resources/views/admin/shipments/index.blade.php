@extends('layouts.adminlte')

@section('title', 'Shipments')
@section('page-title', 'Shipments')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <h5><i class="icon fas fa-exclamation-triangle"></i> Please fix the following:</h5>
            <ul class="mb-0 pl-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">
            <i class="icon fas fa-check-circle mr-1"></i> {{ session('status') }}
        </div>
    @endif

    <div class="row">
        <div class="col-lg-12">
            <div class="card card-outline card-primary">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Shipments</h3>
                    <span class="text-sm text-muted">Latest 20 per page</span>
                </div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Destination</th>
                                <th>Status</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Profit</th>
                                <th>Tracking</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($shipments as $shipment)
                                <tr>
                                    <td>#{{ $shipment->id }}</td>
                                    <td>
                                        <strong>{{ $shipment->user->name ?? '—' }}</strong><br>
                                        <small class="text-muted">{{ $shipment->user->email ?? '' }}</small>
                                    </td>
                                    <td>
                                        {{ $shipment->to_city }}, {{ $shipment->to_state }}<br>
                                        <small class="text-muted">{{ $shipment->to_postal_code }} · {{ $shipment->to_country_code }}</small>
                                    </td>
                                    <td>
                                        @php
                                            $statusMap = [
                                                \App\Models\Shipment::STATUS_DRAFT => 'secondary',
                                                \App\Models\Shipment::STATUS_PENDING_PAYMENT => 'info',
                                                \App\Models\Shipment::STATUS_PURCHASING_LABEL => 'warning',
                                                \App\Models\Shipment::STATUS_LABEL_PURCHASED => 'success',
                                                \App\Models\Shipment::STATUS_FAILED => 'danger',
                                            ];
                                            $badge = $statusMap[$shipment->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge badge-{{ $badge }}">{{ ucfirst(str_replace('_', ' ', $shipment->status)) }}</span>
                                    </td>
                                    <td class="text-right">
                                        @if ($shipment->selected_rate_amount)
                                            {{ number_format($shipment->selected_rate_amount, 2) }} {{ $shipment->selected_rate_currency ?? 'USD' }}
                                        @else
                                            <span class="text-muted">—</span>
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
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($shipment->tracking_number)
                                            <span class="text-monospace">{{ $shipment->tracking_number }}</span>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $shipment->created_at->format('M d, Y') }}<br>
                                        <small class="text-muted">{{ $shipment->created_at->format('H:i') }}</small>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted p-4">No shipments yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="card-footer clearfix">
                    {{ $shipments->links('vendor.pagination.bootstrap-4') }}
                </div>
            </div>
        </div>
    </div>
@endsection
