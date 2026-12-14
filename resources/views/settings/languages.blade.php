@extends('layouts.app')

@section('title', 'Languages - KhanLedger')

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col"><h3 class="page-title">Language Management</h3></div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="card-title mb-0">Add New Language</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('settings.languages.store') }}" class="row g-2">
            @csrf
            <div class="col-md-2"><label class="form-label">Code</label><input name="code" class="form-control form-control-sm" placeholder="hi" maxlength="10" required></div>
            <div class="col-md-3"><label class="form-label">Name</label><input name="name" class="form-control form-control-sm" placeholder="Hindi" required></div>
            <div class="col-md-3"><label class="form-label">Native Name</label><input name="native_name" class="form-control form-control-sm" placeholder="हिन्दी"></div>
            <div class="col-md-2"><label class="form-label">Direction</label><select name="direction" class="form-control form-control-sm"><option value="ltr">LTR</option><option value="rtl">RTL</option></select></div>
            <div class="col-12"><label class="form-label">Countries where this language is available</label>
                <div class="d-flex flex-wrap" style="gap:6px 14px;">
                    @foreach($countries as $country)
                        <label class="mb-0 small"><input type="checkbox" name="countries[]" value="{{ $country->id }}"> {{ $country->name }} ({{ $country->code }})</label>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><button class="btn btn-primary btn-sm">Create Language</button></div>
        </form>
    </div>
</div>

<div class="card mt-3">
    <div class="card-header"><h5 class="card-title mb-0">Languages</h5></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead><tr><th>Code</th><th>Name</th><th>Direction</th><th>Countries</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($languages as $language)
                    <tr>
                        <td>{{ strtoupper($language->code) }}</td>
                        <td>{{ $language->name }} <small class="text-muted">{{ $language->native_name }}</small></td>
                        <td>{{ strtoupper($language->direction) }}</td>
                        <td>
                            <div class="d-flex flex-wrap" style="gap:4px;">
                                @forelse($language->countries as $country)
                                    <span class="badge bg-light text-dark">{{ $country->code }}</span>
                                @empty
                                    <span class="text-muted small">All</span>
                                @endforelse
                            </div>
                        </td>
                        <td>{!! $language->active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-secondary">Hidden</span>' !!}</td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('settings.languages.words', $language) }}">Manage Words</a>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editLang{{ $language->id }}">Edit</button>
                            @if($language->code !== 'en')
                                <form method="POST" action="{{ route('settings.languages.destroy', $language) }}" class="d-inline" onsubmit="return confirm('Remove this language?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No languages yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($languages as $language)
<div class="modal fade" id="editLang{{ $language->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('settings.languages.update', $language) }}" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Edit {{ $language->name }}</h5><button type="button" class="btn btn-sm-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">Name</label><input name="name" class="form-control form-control-sm" value="{{ $language->name }}" required></div>
                <div class="mb-2"><label class="form-label">Native Name</label><input name="native_name" class="form-control form-control-sm" value="{{ $language->native_name }}"></div>
                <div class="mb-2"><label class="form-label">Direction</label><select name="direction" class="form-control form-control-sm">
                    <option value="ltr" {{ $language->direction === 'ltr' ? 'selected' : '' }}>LTR</option>
                    <option value="rtl" {{ $language->direction === 'rtl' ? 'selected' : '' }}>RTL</option>
                </select></div>
                <div class="mb-2"><label class="form-label">Status</label><select name="active" class="form-control form-control-sm">
                    <option value="1" {{ $language->active ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ ! $language->active ? 'selected' : '' }}>Hidden</option>
                </select></div>
                <label class="form-label">Countries</label>
                <div class="d-flex flex-wrap" style="gap:6px 14px;">
                    @foreach($countries as $country)
                        <label class="mb-0 small"><input type="checkbox" name="countries[]" value="{{ $country->id }}" {{ $language->countries->contains($country) ? 'checked' : '' }}> {{ $country->code }} - {{ $country->name }}</label>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary btn-sm">Save</button></div>
        </form>
    </div>
</div>
@endforeach
@endsection
