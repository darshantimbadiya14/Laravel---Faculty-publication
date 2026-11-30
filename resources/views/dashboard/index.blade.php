@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $cards = [
            ['Total Certifications', $stats['total'],    'primary',   'bi-collection',        []],
            ['Active',               $stats['active'],   'success',   'bi-check-circle',      ['status' => 'active']],
            ['Expired',              $stats['expired'],  'danger',    'bi-x-circle',          ['status' => 'expired']],
            ['Pending',              $stats['pending'],  'warning',   'bi-hourglass-split',   ['status' => 'pending']],
            ['Rejected',             $stats['rejected'], 'secondary', 'bi-slash-circle',      ['status' => 'rejected']],
            ['Expiring Soon',        $stats['expiring'], 'info',      'bi-bell',              ['status' => 'expiring']],
        ];
    @endphp

    {{-- ============ Cards ============ --}}
    <div class="row g-3 mb-4">
        @foreach ($cards as [$label, $count, $color, $icon, $query])
            <div class="col-6 col-md-4 col-xl-2">
                <a href="{{ route('certifications.index', $query) }}" class="text-decoration-none">
                    <div class="card stat-card border-{{ $color }}">
                        <div class="card-body py-3">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small">{{ $label }}</div>
                                    <div class="fs-2 fw-semibold text-dark lh-1 mt-1">{{ $count }}</div>
                                </div>
                                <i class="bi {{ $icon }} fs-4 text-{{ $color }}"></i>
                            </div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        {{-- ============ Expiry alerts ============ --}}
        <div class="col-lg-7">
            <div class="card mb-4">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <strong><i class="bi bi-bell text-warning"></i> Expiry Alerts (next 30 days)</strong>
                    @if (auth()->user()->isAdmin())
                        <form action="{{ route('reminders.run') }}" method="POST">
                            @csrf
                            <button class="btn btn-sm btn-outline-primary" type="submit" title="Send 30/15/7-day reminder e-mails now">
                                <i class="bi bi-envelope"></i> Send reminders now
                            </button>
                        </form>
                    @endif
                </div>
                <div class="list-group list-group-flush">
                    @forelse ($expiringSoon as $c)
                        @php
                            $d = $c->days_left;
                            $badge = $d <= 7 ? 'danger' : ($d <= 15 ? 'warning' : 'info');
                        @endphp
                        <a href="{{ route('certifications.show', $c) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">{{ $c->certificate_name }}</div>
                                <div class="small text-muted">{{ $c->employee->name }} &middot; {{ $c->certificate_number }} &middot; expires {{ $c->expiry_date->format('d-m-Y') }}</div>
                            </div>
                            <span class="badge text-bg-{{ $badge }}">{{ $d === 0 ? 'Today' : $d . ' day(s) left' }}</span>
                        </a>
                    @empty
                        <div class="list-group-item text-muted text-center py-4">
                            <i class="bi bi-emoji-smile fs-3 d-block"></i> No certificates are expiring in the next 30 days.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- ============ Recent ============ --}}
            <div class="card">
                <div class="card-header bg-white d-flex justify-content-between">
                    <strong><i class="bi bi-clock"></i> Recent Certifications</strong>
                    <a href="{{ route('certifications.index') }}" class="small">View all</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Certificate</th><th>Holder</th><th>Expiry</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($recent as $c)
                            <tr>
                                <td><a href="{{ route('certifications.show', $c) }}" class="text-decoration-none fw-semibold">{{ $c->certificate_name }}</a>
                                    <div class="small text-muted">{{ $c->certificate_number }}</div></td>
                                <td>{{ $c->employee->name }}</td>
                                <td>{{ $c->expiry_date?->format('d-m-Y') ?? 'No expiry' }}</td>
                                <td>@include('partials.status-badge', ['c' => $c])</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No certifications yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- ============ Right column ============ --}}
        <div class="col-lg-5">
            @if (auth()->user()->isAdmin())
                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <a href="{{ route('employees.index') }}" class="text-decoration-none">
                            <div class="card"><div class="card-body py-3">
                                <div class="text-muted small">Employees</div>
                                <div class="fs-3 fw-semibold text-dark">{{ $extra['employees'] }}</div>
                            </div></div>
                        </a>
                    </div>
                    <div class="col-6">
                        <a href="{{ route('renewals.index', ['status' => 'pending']) }}" class="text-decoration-none">
                            <div class="card"><div class="card-body py-3">
                                <div class="text-muted small">Pending Renewals</div>
                                <div class="fs-3 fw-semibold text-dark">{{ $extra['pendingRenewals'] }}</div>
                            </div></div>
                        </a>
                    </div>
                </div>
            @endif

            <div class="card mb-4">
                <div class="card-header bg-white"><strong><i class="bi bi-tags"></i> Certifications by Category</strong></div>
                <div class="card-body">
                    @php $max = max(1, $categoryStats->max('certifications_count') ?? 1); @endphp
                    @forelse ($categoryStats as $cat)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small">
                                <span>{{ $cat->name }}</span><strong>{{ $cat->certifications_count }}</strong>
                            </div>
                            <div class="progress" style="height:8px">
                                <div class="progress-bar" style="width: {{ ($cat->certifications_count / $max) * 100 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <div class="text-muted text-center">No data yet.</div>
                    @endforelse
                </div>
            </div>

            @if (auth()->user()->isAdmin())
                <div class="card">
                    <div class="card-header bg-white d-flex justify-content-between">
                        <strong><i class="bi bi-clock-history"></i> Recent Activity</strong>
                        <a href="{{ route('logs.index') }}" class="small">View all</a>
                    </div>
                    <ul class="list-group list-group-flush">
                        @forelse ($extra['recentActivities'] as $log)
                            <li class="list-group-item small">
                                <strong>{{ $log->user?->name ?? 'System' }}</strong>
                                {{ str_replace('_', ' ', $log->action) }}
                                {{ $log->subject_type === 'CertificateRenewal' ? 'renewal' : strtolower($log->subject_type) }}
                                <em>{{ $log->subject_label }}</em>
                                <div class="text-muted">{{ $log->created_at->diffForHumans() }}</div>
                            </li>
                        @empty
                            <li class="list-group-item text-muted text-center">No activity yet.</li>
                        @endforelse
                    </ul>
                </div>
            @endif
        </div>
    </div>
@endsection
