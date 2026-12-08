@extends('layouts.app')

@section('title', __('ui.notifications').' - KhanLedger')

@section('content')
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col">
                <h3 class="page-title">{{ __('ui.notifications') }}</h3>
            </div>
            <div class="col-auto">
                <form method="POST" action="{{ route('notifications.read-all') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        {{ __('ui.mark_all_read') }}
                    </button>
                </form>
                <form method="POST" action="{{ route('notifications.clear') }}" class="d-inline"
                    onsubmit="return confirm('Delete all notifications?')">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-danger">
                        {{ __('ui.delete_all') }}
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-10 offset-md-1">
            <div class="card">
                <div class="card-body">
                    @forelse ($notifications as $notification)
                        <div class="d-flex align-items-start border-bottom py-3 {{ $notification->read_at ? 'opacity-50' : '' }}">
                            <span
                                class="avatar avatar-sm rounded-circle {{ $notification->read_at ? 'bg-secondary-light' : 'bg-primary-light' }} me-3">
                                <i data-feather="{{ $notification->data['icon'] ?? 'bell' }}"></i>
                            </span>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ $notification->data['title'] ?? __('ui.notification') }}</h6>
                                <p class="mb-1">{{ $notification->data['message'] ?? '' }}</p>
                                <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                            </div>
                            @unless ($notification->read_at)
                                <a href="{{ route('notifications.read', $notification->id) }}"
                                    class="btn btn-sm btn-outline-primary ms-2">
                                    {{ __('ui.mark_read') }}
                                </a>
                            @endunless
                        </div>
                    @empty
                        <p class="text-center text-muted mb-0">{{ __('ui.no_notifications') }}</p>
                    @endforelse
                </div>
            </div>
            <div class="mt-3">
                {{ $notifications->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
@endsection
