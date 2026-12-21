@extends('layouts.app')
@section('title', 'Settings')
@section('page-title', 'Store Settings & Staff Access')

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="ps-card">
            <div class="ps-card-header"><h6 class="mb-0 fw-bold"><i class="bi bi-shop text-pink me-2"></i>Store &amp; Billing Settings</h6></div>
            <form action="{{ route('settings.update') }}" method="POST" class="p-4">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Store Name *</label>
                        <input type="text" name="store_name" value="{{ old('store_name', $settings['store_name'] ?? 'PINK STORE') }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tagline</label>
                        <input type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Store Address</label>
                        <input type="text" name="store_address" value="{{ old('store_address', $settings['store_address'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Phone</label>
                        <input type="text" name="store_phone" value="{{ old('store_phone', $settings['store_phone'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="store_email" value="{{ old('store_email', $settings['store_email'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">GSTIN</label>
                        <input type="text" name="store_gst" value="{{ old('store_gst', $settings['store_gst'] ?? '') }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Invoice Prefix *</label>
                        <input type="text" name="invoice_prefix" value="{{ old('invoice_prefix', $settings['invoice_prefix'] ?? 'PS') }}" class="form-control" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Currency</label>
                        <input type="text" name="currency_symbol" value="{{ old('currency_symbol', $settings['currency_symbol'] ?? '₹') }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Default Tax %</label>
                        <input type="number" step="0.01" name="default_tax_rate" value="{{ old('default_tax_rate', $settings['default_tax_rate'] ?? 5) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Thermal Width</label>
                        <select name="thermal_width" class="form-select">
                            <option value="80mm" {{ ($settings['thermal_width'] ?? '80mm') === '80mm' ? 'selected' : '' }}>80mm</option>
                            <option value="58mm" {{ ($settings['thermal_width'] ?? '') === '58mm' ? 'selected' : '' }}>58mm</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Barcode Label Width</label>
                        <input type="text" name="barcode_label_width" value="{{ old('barcode_label_width', $settings['barcode_label_width'] ?? '50mm') }}" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Barcode Label Height</label>
                        <input type="text" name="barcode_label_height" value="{{ old('barcode_label_height', $settings['barcode_label_height'] ?? '30mm') }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Receipt Footer Message</label>
                        <textarea name="receipt_footer" class="form-control" rows="2">{{ old('receipt_footer', $settings['receipt_footer'] ?? '') }}</textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-pink mt-3 px-4"><i class="bi bi-check-lg me-1"></i> Save Settings</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="ps-card mb-3">
            <div class="ps-card-header"><h6 class="mb-0 fw-bold"><i class="bi bi-people-fill text-pink me-2"></i>Staff Users</h6></div>
            <div class="table-responsive">
                <table class="table table-ps mb-0">
                    <thead><tr><th>User</th><th>Role</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @foreach($users as $u)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $u->name }}</div>
                                    <div class="small text-muted">{{ $u->email }}</div>
                                </td>
                                <td><span class="badge bg-{{ $u->role === 'admin' ? 'dark' : 'info text-dark' }}">{{ strtoupper($u->role) }}</span></td>
                                <td><span class="badge bg-{{ $u->is_active ? 'success' : 'secondary' }}">{{ $u->is_active ? 'Active' : 'Disabled' }}</span></td>
                                <td class="text-end">
                                    @if($u->id !== auth()->id())
                                    <form action="{{ route('settings.users.toggle', $u) }}" method="POST">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-{{ $u->is_active ? 'danger' : 'success' }}">{{ $u->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="ps-card p-3">
            <h6 class="fw-bold mb-3">Add New Staff Account</h6>
            <form action="{{ route('settings.users.store') }}" method="POST" class="row g-2">
                @csrf
                <div class="col-12"><input type="text" name="name" class="form-control form-control-sm" placeholder="Full Name *" required></div>
                <div class="col-12"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email Address *" required></div>
                <div class="col-6"><input type="text" name="phone" class="form-control form-control-sm" placeholder="Phone"></div>
                <div class="col-6">
                    <select name="role" class="form-select form-select-sm" required>
                        <option value="cashier">Cashier</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-12"><input type="password" name="password" class="form-control form-control-sm" placeholder="Password (min 6 chars) *" required></div>
                <div class="col-12"><button type="submit" class="btn btn-sm btn-pink w-100 mt-1">Create Account</button></div>
            </form>
        </div>
    </div>
</div>
@endsection
