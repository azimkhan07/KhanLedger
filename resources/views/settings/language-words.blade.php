@extends('layouts.app')

@section('title', 'Words - '.$language->name)

@section('content')
<div class="page-header">
    <div class="row align-items-center">
        <div class="col">
            <h3 class="page-title">{{ $language->name }} Words</h3>
            <p class="text-muted mb-0">English word → {{ $language->name }} meaning. Add or edit the meanings below.</p>
        </div>
        <div class="col-auto"><a class="btn btn-light btn-sm" href="{{ route('settings.languages.index') }}">Back</a></div>
    </div>
</div>

<div class="card mb-3">
    <div class="card-header"><h5 class="card-title mb-0">Add New Word</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('settings.languages.words.save', $language) }}" class="row g-2">
            @csrf
            <div class="col-md-4"><label class="form-label">English Word / Key</label><input name="new_key" class="form-control form-control-sm" placeholder="quick_actions" required></div>
            <div class="col-md-6"><label class="form-label">{{ $language->name }} Meaning</label><input name="new_value" class="form-control form-control-sm" placeholder="Translation" required></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-sm w-100">Add Word</button></div>
        </form>
    </div>
</div>

<form method="POST" action="{{ route('settings.languages.words.save', $language) }}">
    @csrf
    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Word Meanings</h5></div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th style="width:35%">English</th><th>{{ $language->name }}</th></tr></thead>
                    <tbody>
                        @foreach($english as $key => $value)
                            <tr>
                                <td><strong>{{ $value }}</strong><br><small class="text-muted">{{ $key }}</small></td>
                                <td><input type="text" name="words[{{ $key }}]" class="form-control form-control-sm" value="{{ $translations[$key] ?? $value }}" placeholder="{{ $value }}"></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-primary btn-sm">Save Meanings</button></div>
    </div>
</form>
@endsection
