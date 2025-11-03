@extends('layouts.adminlte')

@section('title', 'Settings')
@section('page-title', 'Admin Settings')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="icon fas fa-exclamation-triangle mr-1"></i> Please review the highlighted fields.
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">
            <i class="icon fas fa-check-circle mr-1"></i> {{ session('status') }}
        </div>
    @endif

    <div class="card card-outline card-primary">
        <form action="{{ route('admin.settings.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-header">
                <h3 class="card-title">Pricing &amp; Margins</h3>
            </div>
            <div class="card-body">
                <div class="form-group col-md-4 col-sm-6">
                    <label for="default_margin_percent">Default Margin (%)</label>
                    <input
                        type="number"
                        class="form-control @error('default_margin_percent') is-invalid @enderror"
                        id="default_margin_percent"
                        name="default_margin_percent"
                        value="{{ old('default_margin_percent', $defaultMargin) }}"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                    >
                    <span class="form-text text-muted">
                        Applied when a customer does not have an explicit margin configured.
                    </span>
                    @error('default_margin_percent')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="card-footer text-right">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save mr-1"></i> Save Settings
                </button>
            </div>
        </form>
    </div>
@endsection
