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
        <div class="col-lg-4">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title">Create Shipment</h3>
                </div>
                <form action="{{ route('admin.shipments.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="form-group">
                            <label for="user_id">Customer</label>
                            <select name="user_id" id="user_id" class="form-control" required>
                                <option value="" disabled selected>Select customer</option>
                                @foreach ($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ old('user_id') == $customer->id ? 'selected' : '' }}>
                                        {{ $customer->name }} ({{ $customer->email }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="to_name">Recipient Name</label>
                            <input type="text" name="to_name" id="to_name" class="form-control" value="{{ old('to_name') }}" placeholder="Optional">
                        </div>
                        <div class="form-group">
                            <label for="to_address1">Address Line 1</label>
                            <input type="text" name="to_address1" id="to_address1" class="form-control" value="{{ old('to_address1') }}" required>
                        </div>
                        <div class="form-group">
                            <label for="to_address2">Address Line 2</label>
                            <input type="text" name="to_address2" id="to_address2" class="form-control" value="{{ old('to_address2') }}" placeholder="Apartment, suite, etc.">
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="to_city">City</label>
                                <input type="text" name="to_city" id="to_city" class="form-control" value="{{ old('to_city') }}" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="to_state">State</label>
                                <input type="text" name="to_state" id="to_state" class="form-control text-uppercase" value="{{ old('to_state', 'FL') }}" maxlength="10" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="to_postal_code">Postal Code</label>
                                <input type="text" name="to_postal_code" id="to_postal_code" class="form-control" value="{{ old('to_postal_code') }}" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="to_country_code">Country Code</label>
                            <input type="text" name="to_country_code" id="to_country_code" class="form-control text-uppercase" value="{{ old('to_country_code', 'US') }}" maxlength="2" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="weight_oz">Weight (oz)</label>
                                <input type="number" step="0.01" min="0.1" name="weight_oz" id="weight_oz" class="form-control" value="{{ old('weight_oz') }}" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="package_code">Package Code</label>
                                <input type="text" name="package_code" id="package_code" class="form-control" value="{{ old('package_code') }}" placeholder="Optional">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label for="length_in">Length (in)</label>
                                <input type="number" step="0.01" min="0" name="length_in" id="length_in" class="form-control" value="{{ old('length_in') }}">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="width_in">Width (in)</label>
                                <input type="number" step="0.01" min="0" name="width_in" id="width_in" class="form-control" value="{{ old('width_in') }}">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="height_in">Height (in)</label>
                                <input type="number" step="0.01" min="0" name="height_in" id="height_in" class="form-control" value="{{ old('height_in') }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="ship_date">Ship Date</label>
                            <input type="date" name="ship_date" id="ship_date" class="form-control" value="{{ old('ship_date') }}">
                        </div>
                        <div class="form-group">
                            <label for="insurance_value">Insurance Value ($)</label>
                            <input type="number" step="0.01" min="0" name="insurance_value" id="insurance_value" class="form-control" value="{{ old('insurance_value') }}">
                        </div>
                    </div>
                    <div class="card-footer text-right">
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-plus-circle mr-1"></i> Create Shipment
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title">Recent Shipments</h3>
                    <span class="text-sm text-muted">Latest {{ $shipments->count() }} records</span>
                </div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Destination</th>
                                <th>Status</th>
                                <th class="text-right">Amount</th>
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
                                    <td colspan="7" class="text-center text-muted p-4">No shipments yet.</td>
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
