{{-- usage: @include('partials.status-badge', ['c' => $certification]) --}}
<span class="badge text-bg-{{ $c->status_color }}">{{ ucfirst($c->display_status) }}</span>
@if ($c->is_expiring_soon)
    <span class="badge text-bg-info">Expiring soon</span>
@endif
