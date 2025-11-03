@extends('layouts.adminlte')

@section('title', 'Carriers')
@section('page-title', 'Carrier Directory')

@section('content')
    @if ($error)
        <div class="alert alert-danger">
            <i class="icon fas fa-exclamation-triangle mr-1"></i> {{ $error }}
        </div>
    @endif

    <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">ShipEngine Carriers</h3>
            <span class="text-sm text-muted">
                {{ count($carriers) }} carrier{{ count($carriers) === 1 ? '' : 's' }} available
            </span>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Name</th>
                        <th>Carrier ID</th>
                        <th>Account Number</th>
                        <th>Services</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($carriers as $carrier)
                        <tr>
                            <td>
                                <strong>{{ $carrier['friendly_name'] ?? $carrier['name'] ?? 'Carrier' }}</strong><br>
                                <small class="text-muted text-uppercase">{{ $carrier['carrier_code'] ?? 'N/A' }}</small>
                            </td>
                            <td class="text-monospace">{{ $carrier['carrier_id'] ?? '—' }}</td>
                            <td>{{ $carrier['account_number'] ?? '—' }}</td>
                            <td>
                                @php
                                    $services = $carrier['services'] ?? [];
                                @endphp
                                @if (! empty($services))
                                    <span class="badge badge-info">{{ count($services) }} services</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if (($carrier['requires_funded_account'] ?? false) === true)
                                    <span class="badge badge-warning">Requires Funding</span>
                                @else
                                    <span class="badge badge-success">Active</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted p-4">
                                No carriers returned. Confirm your ShipEngine credentials.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
