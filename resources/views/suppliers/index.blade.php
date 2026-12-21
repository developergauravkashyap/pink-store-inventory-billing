@extends('layouts.app')
@section('title', 'Suppliers')
@section('page-title', 'Supplier Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search name, mobile or GST...">
        <button class="btn btn-charcoal"><i class="bi bi-search"></i></button>
    </form>
    <button class="btn btn-pink" data-bs-toggle="modal" data-bs-target="#addSupplierModal">
        <i class="bi bi-plus-lg me-1"></i> Add Supplier
    </button>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Supplier</th>
                    <th>Mobile / Email</th>
                    <th>GST Number</th>
                    <th class="text-center">Orders</th>
                    <th class="text-end">Purchased</th>
                    <th class="text-end">Outstanding</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $s)
                    @php
                        $purchased = (float) ($s->purchases_sum_total_amount ?? 0);
                        $paid = (float) ($s->purchases_sum_paid_amount ?? 0);
                        $due = round((float) $s->opening_balance + $purchased - $paid, 2);
                    @endphp
                    <tr>
                        <td>
                            <a href="{{ route('suppliers.show', $s) }}" class="fw-semibold text-dark text-decoration-none">{{ $s->name }}</a>
                            <div class="small text-muted">{{ $s->contact_person ?? '' }}</div>
                        </td>
                        <td class="small">{{ $s->mobile ?? '—' }}<div class="text-muted">{{ $s->email ?? '' }}</div></td>
                        <td class="font-monospace small">{{ $s->gst_number ?? '—' }}</td>
                        <td class="text-center"><span class="badge badge-pink">{{ $s->purchases_count }}</span></td>
                        <td class="text-end">₹{{ number_format($purchased, 2) }}</td>
                        <td class="text-end fw-bold {{ $due > 0 ? 'text-danger' : 'text-success' }}">₹{{ number_format($due, 2) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('suppliers.show', $s) }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-eye"></i></a>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSup{{ $s->id }}"><i class="bi bi-pencil"></i></button>
                            <form action="{{ route('suppliers.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this supplier?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editSup{{ $s->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('suppliers.update', $s) }}" method="POST" class="modal-content">
                                @csrf @method('PUT')
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Edit Supplier</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-3">
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Supplier Name *</label>
                                        <input type="text" name="name" value="{{ $s->name }}" class="form-control" required>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Contact Person</label>
                                        <input type="text" name="contact_person" value="{{ $s->contact_person }}" class="form-control">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Mobile</label>
                                        <input type="text" name="mobile" value="{{ $s->mobile }}" class="form-control">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Email</label>
                                        <input type="email" name="email" value="{{ $s->email }}" class="form-control">
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">GST Number</label>
                                        <input type="text" name="gst_number" value="{{ $s->gst_number }}" class="form-control">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Address</label>
                                        <textarea name="address" class="form-control" rows="2">{{ $s->address }}</textarea>
                                    </div>
                                    <div class="col-6">
                                        <label class="form-label small fw-semibold">Opening Balance (₹)</label>
                                        <input type="number" step="0.01" min="0" name="opening_balance" value="{{ $s->opening_balance }}" class="form-control">
                                    </div>
                                    <div class="col-6 d-flex align-items-end">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $s->is_active ? 'checked' : '' }}>
                                            <label class="form-check-label small">Active</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-pink">Save Changes</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No suppliers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($suppliers->hasPages())
        <div class="p-3 border-top">{{ $suppliers->links() }}</div>
    @endif
</div>

<div class="modal fade" id="addSupplierModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('suppliers.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Add Supplier</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label small fw-semibold">Supplier Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Contact Person</label>
                    <input type="text" name="contact_person" class="form-control">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Mobile</label>
                    <input type="text" name="mobile" class="form-control">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">GST Number</label>
                    <input type="text" name="gst_number" class="form-control">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Address</label>
                    <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
                <div class="col-6">
                    <label class="form-label small fw-semibold">Opening Balance (₹)</label>
                    <input type="number" step="0.01" min="0" name="opening_balance" value="0" class="form-control">
                </div>
                <div class="col-6 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" checked>
                        <label class="form-check-label small">Active</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-pink">Add Supplier</button>
            </div>
        </form>
    </div>
</div>
@endsection
