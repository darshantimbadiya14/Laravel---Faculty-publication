@extends('layouts.app')

@section('title', 'Activity Logs & Audit Trail')

@section('content')
@php
    $actionColors = ['created' => 'success', 'updated' => 'primary', 'deleted' => 'danger', 'restored' => 'info', 'force_deleted' => 'dark'];
@endphp
<div class="card">
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="user_id" class="form-select">
                    <option value="">All users</option>
                    <option value="system" @selected(request('user_id') === 'system')>System (automatic)</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(request('user_id') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="action" class="form-select">
                    <option value="">All actions</option>
                    @foreach ($actions as $a)
                        <option value="{{ $a }}" @selected(request('action') === $a)>{{ ucfirst(str_replace('_', ' ', $a)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="subject_type" class="form-select">
                    <option value="">All modules</option>
                    @foreach ($subjectTypes as $t)
                        <option value="{{ $t }}" @selected(request('subject_type') === $t)>{{ $t === 'CertificateRenewal' ? 'Renewal' : $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><input type="date" name="date" value="{{ request('date') }}" class="form-control"></div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('logs.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>When</th><th>User</th><th>Action</th><th>Module</th><th>Record</th><th>IP</th><th>Changes</th></tr></thead>
                <tbody>
                @forelse ($logs as $log)
                    @php
                        $old = $log->old_values ?? [];
                        $new = $log->new_values ?? [];
                        $fields = array_values(array_unique(array_merge(array_keys($old), array_keys($new))));
                    @endphp
                    <tr>
                        <td class="text-nowrap">{{ $log->created_at->format('d-m-Y h:i A') }}</td>
                        <td>{{ $log->user?->name ?? 'System' }}</td>
                        <td><span class="badge text-bg-{{ $actionColors[$log->action] ?? 'secondary' }}">{{ ucfirst(str_replace('_', ' ', $log->action)) }}</span></td>
                        <td>{{ $log->subject_type === 'CertificateRenewal' ? 'Renewal' : $log->subject_type }}</td>
                        <td>{{ $log->subject_label }}</td>
                        <td class="text-muted small">{{ $log->ip_address }}</td>
                        <td>
                            @if ($fields)
                                <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#log-{{ $log->id }}">
                                    <i class="bi bi-list-columns-reverse"></i> {{ count($fields) }}
                                </button>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                    @if ($fields)
                        <tr class="collapse" id="log-{{ $log->id }}">
                            <td colspan="7" class="bg-light">
                                <table class="table table-sm table-bordered bg-white mb-0">
                                    <thead><tr><th style="width:25%">Field</th><th>Old value</th><th>New value</th></tr></thead>
                                    <tbody>
                                    @foreach ($fields as $f)
                                        @php
                                            $o = $old[$f] ?? null;
                                            $n = $new[$f] ?? null;
                                            $changed = $log->action === 'updated';
                                        @endphp
                                        <tr>
                                            <td class="fw-semibold">{{ str_replace('_', ' ', $f) }}</td>
                                            <td class="{{ $changed ? 'text-danger' : '' }}">{{ $o === null || $o === '' ? '-' : $o }}</td>
                                            <td class="{{ $changed ? 'text-success' : '' }}">{{ $n === null || $n === '' ? '-' : $n }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5"><i class="bi bi-clock-history fs-1 d-block"></i> No activity recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-3">{{ $logs->links('pagination::bootstrap-5') }}</div>
    </div>
</div>
@endsection
