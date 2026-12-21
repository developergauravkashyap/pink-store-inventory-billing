@extends('layouts.app')
@section('title', 'Customers')
@section('page-title', 'Customer Management')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex gap-2" method="GET">
        <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Name, mobile or email...">
        <button class="btn btn-charcoal"><i class="bi bi-search"></i></button>
    </form>
    <button class="btn btn-pink" data-bs-toggle="modal" data-bs-target="#addCustomerModal"><i class="bi bi-plus-lg me-1"></i> Add Customer</button>
</div>

<div class="ps-card">
    <div class="table-responsive">
        <table class="table table-ps mb-0">
            <thead>
                <tr>
                    <th>Customer Name</th>
                    <th>Mobile</th>
                    <th>Email</th>
                    <th>Address</th>
                    <th class="text-center">Orders</th>
                    <th class="text-end">Total Spent</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $c)
                    <tr>
                        <td><a href="{{ route('customers.show', $c) }}" class="fw-semibold text-dark text-decoration-none">{{ $c->name }}</a></td>
                        <td>{{ $c->mobile ?? '—' }}</td>
                        <td class="small text-muted">{{ $c->email ?? '—' }}</td>
                        <td class="small text-muted">{{ $c->address ?? '—' }}</td>
                        <td class="text-center"><span class="badge badge-pink">{{ $c->sales_count }}</span></td>
                        <td class="text-end fw-semibold">₹{{ number_format($c->sales_sum_grand_total ?? 0, 2) }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('customers.show', $c) }}" class="btn btn-sm btn-outline-pink"><i class="bi bi-eye"></i></a>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCust{{ $c->id }}"><i class="bi bi-pencil"></i></button>
                        </td>
                    </tr>
                    <div class="modal fade" id="editCust{{ $c->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('customers.update', $c) }}" method="POST" class="modal-content">
                                @csrf @method('PUT')
                                <div class="modal-header"><h6 class="modal-title fw-bold">Edit Customer</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body row g-3">
                                    <div class="col-12"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" value="{{ $c->name }}" class="form-control" required></div>
                                    <div class="col-6"><label class="form-label small fw-semibold">Mobile</label><input type="text" name="mobile" value="{{ $c->mobile }}" class="form-control"></div>
                                    <div class="col-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" value="{{ $c->email }}" class="form-control"></div>
                                    <div class="col-12"><label class="form-label small fw-semibold">Address</label><textarea name="address" class="form-control" rows="2">{{ $c->address }}</textarea></div>
                                    <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" {{ $c->is_active ? 'checked' : '' }}><label class="form-check-label small">Active</label></div></div>
                                </div>
                                <div class="modal-footer"><button type="submit" class="btn btn-pink">Save</button></div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No customers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customers->hasPages())
        <div class="p-3 border-top">{{ $customers->links() }}</div>
    @endif
</div>

<div class="modal fade" id="addCustomerModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('customers.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Add Customer</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label small fw-semibold">Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="col-6"><label class="form-label small fw-semibold">Mobile</label><input type="text" name="mobile" class="form-control"></div>
                <div class="col-6"><label class="form-label small fw-semibold">Email</label><input type="email" name="email" class="form-control"></div>
                <div class="col-12"><label class="form-label small fw-semibold">Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-pink">Create Customer</button></div>
        </form>
    </div>
</div>
@endsection
