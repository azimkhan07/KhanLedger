@extends('layouts.app')

@section('title', 'Shops - KhanLedger')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">Shops</h3>
            <p class="text-muted mb-0">Create shops, branding, SEO details and assign shop owners.</p>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addShopModal"><i data-feather="plus"></i> Add Shop</button>
        </div>
    </div>
</div>

@if ($errors->any())
<div class="alert alert-danger py-2 small"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Logo</th><th>Shop</th><th>Owner</th><th>Contact</th><th>SEO</th><th>Status</th><th style="width:100px;">Action</th></tr></thead>
                <tbody>
                @forelse($shops as $shop)
                    <tr>
                        <td><img src="{{ $shop->logoUrl() ?: asset('assets/img/logo.png') }}" alt="" style="width:32px;height:32px;object-fit:contain;border-radius:4px;"></td>
                        <td><strong>{{ $shop->name }}</strong><br><small class="text-muted">{{ $shop->slug }}</small><br><small class="text-muted">{{ \Illuminate\Support\Str::limit($shop->description, 60) }}</small></td>
                        <td>{{ $shop->owner->name ?? 'Unassigned' }}</td>
                        <td><small>{{ $shop->phone }}<br>{{ $shop->email }}</small></td>
                        <td><small class="text-muted">{!! $shop->meta_keywords ? \Illuminate\Support\Str::limit(e($shop->meta_keywords), 60) : '-' !!}</small></td>
                        <td><span class="badge {{ $shop->status === 'active' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($shop->status) }}</span></td>
                        <td><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editShop{{ $shop->id }}">Edit</button></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-3">No shops yet. Click Add Shop to create one.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addShopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('settings.shops.store') }}" class="modal-content" enctype="multipart/form-data">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Add Shop</h5><button type="button" class="btn btn-sm-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">@include('settings.partials.shop-form', ['shop' => null, 'owners' => $owners])</div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm">Create Shop</button></div>
        </form>
    </div>
</div>

@foreach($shops as $shop)
<div class="modal fade" id="editShop{{ $shop->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('settings.shops.update', $shop) }}" class="modal-content" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Edit Shop - {{ $shop->name }}</h5><button type="button" class="btn btn-sm-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">@include('settings.partials.shop-form', ['shop' => $shop, 'owners' => $owners])</div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
@endforeach
@endsection
