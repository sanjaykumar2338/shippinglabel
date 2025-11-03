@extends('layouts.adminlte')

@section('title', 'Customers')
@section('page-title', 'Customer Management')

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

    <div class="card card-outline card-primary">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Customer Accounts</h3>
            <span class="text-sm text-muted">Manage approvals and margins</span>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-striped table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th class="text-center">Approved</th>
                        <th class="text-right">Margin %</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>
                                <strong>{{ $user->name }}</strong><br>
                                <small class="text-muted">{{ $user->created_at->format('M d, Y') }}</small>
                            </td>
                            <td><span class="text-monospace">{{ $user->email }}</span></td>
                            <td class="text-capitalize">
                                <span class="badge badge-{{ $user->role === \App\Models\User::ROLE_ADMIN ? 'primary' : 'info' }}">
                                    {{ $user->role }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($user->role === \App\Models\User::ROLE_CUSTOMER)
                                    <span class="badge badge-{{ $user->is_approved ? 'success' : 'warning' }}">
                                        {{ $user->is_approved ? 'Approved' : 'Pending' }}
                                    </span>
                                @else
                                    <span class="badge badge-secondary">Admin</span>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($user->role === \App\Models\User::ROLE_CUSTOMER)
                                    {{ number_format(optional($user->customer)->margin_percent ?? (float) $defaultMargin, 2) }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($user->role === \App\Models\User::ROLE_CUSTOMER)
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST" class="form-inline justify-content-end">
                                        @csrf
                                        @method('PATCH')
                                        <div class="form-row w-100 align-items-center">
                                            <div class="col-md-4 col-12 mb-2 mb-md-0">
                                                <div class="custom-control custom-switch">
                                                    <input type="checkbox" class="custom-control-input" id="approve-{{ $user->id }}" name="is_approved" value="1" {{ $user->is_approved ? 'checked' : '' }}>
                                                    <label class="custom-control-label" for="approve-{{ $user->id }}">Approved</label>
                                                </div>
                                            </div>
                                            <div class="col-md-4 col-6 mb-2 mb-md-0">
                                                <input
                                                    type="number"
                                                    class="form-control form-control-sm text-right"
                                                    name="margin_percent"
                                                    value="{{ old('margin_percent', optional($user->customer)->margin_percent ?? $defaultMargin) }}"
                                                    min="0"
                                                    max="100"
                                                    step="0.01"
                                                    placeholder="Margin %">
                                            </div>
                                            <div class="col-md-4 col-6 text-right">
                                                <button type="submit" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-save mr-1"></i> Save
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                @else
                                    <span class="text-muted text-sm">Managed internally</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted p-4">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer clearfix">
            {{ $users->links('vendor.pagination.bootstrap-4') }}
        </div>
    </div>
@endsection
