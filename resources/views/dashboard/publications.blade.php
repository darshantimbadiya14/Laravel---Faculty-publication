@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<h1 class="h3 mb-3">Research Dashboard</h1>

@php
    $cards = [
        'total' => ['Publications', 'journal-text', '#4f46e5', '#9333ea'],
        'approved' => ['Approved', 'check-circle', '#059669', '#0d9488'],
        'pending' => ['Pending', 'hourglass-split', '#d97706', '#ea580c'],
        'thisYear' => ['In '.now()->year, 'calendar3', '#0284c7', '#2563eb'],
        'citations' => ['Citations', 'quote', '#db2777', '#e11d48'],
        'faculty' => ['Faculty', 'people', '#7c3aed', '#c026d3'],
    ];
    $titles = [
        'year' => 'Publications per year', 'type' => 'By type',
        'indexing' => 'By indexing', 'department' => 'By department',
    ];
@endphp
<div class="row g-3 mb-3">
    @foreach ($cards as $key => [$label, $icon, $from, $to])
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card card-lift h-100"><div class="card-body">
                <span class="stat-icon" style="--from: {{ $from }}; --to: {{ $to }}"><i class="bi bi-{{ $icon }}"></i></span>
                <div class="fs-2 fw-bold lh-1 mb-1">{{ number_format($stats[$key]) }}</div>
                <div class="small text-muted">{{ $label }}</div>
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-3">
    @foreach ($titles as $key => $title)
        <div class="col-lg-6">
            <div class="card h-100"><div class="card-body">
                <h2 class="h6 fw-semibold mb-3">{{ $title }}</h2>
                @if ($charts[$key]->isEmpty())
                    <p class="text-muted mb-0">No data yet.</p>
                @else
                    <div style="height: 240px"><canvas id="chart-{{ $key }}" role="img" aria-label="{{ $title }}: {{ $charts[$key]->map(fn ($n, $l) => "$l $n")->implode(', ') }}"></canvas></div>
                @endif
            </div></div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Waiting for approval</div>
            <div class="list-group list-group-flush">
                @forelse ($pending as $p)
                    <a class="list-group-item list-group-item-action" href="{{ route('publications.show', $p) }}">
                        {{ $p->title }}<div class="small text-muted">{{ $p->faculty->name }}</div>
                    </a>
                @empty
                    <div class="list-group-item text-muted">Nothing is pending.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Recently added</div>
            <div class="list-group list-group-flush">
                @forelse ($recent as $p)
                    <a class="list-group-item list-group-item-action" href="{{ route('publications.show', $p) }}">
                        {{ $p->title }}<div class="small text-muted">{{ $p->faculty->name }}</div>
                    </a>
                @empty
                    <div class="list-group-item text-muted">No publications yet.</div>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Top faculty (approved publications)</div>
            <div class="list-group list-group-flush">
                @forelse ($topFaculty as $f)
                    <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('faculties.show', $f) }}">
                        <span>{{ $f->name }}<span class="d-block small text-muted">{{ (int) $f->publications_sum_citations }} citations</span></span>
                        <span class="badge text-bg-primary align-self-center">{{ $f->publications_count }}</span>
                    </a>
                @empty
                    <div class="list-group-item text-muted">No faculty members yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    const charts = {{ Js::from($charts->map(fn ($c) => ['labels' => $c->keys(), 'values' => $c->values()])) }};

    const palette = ['#6366f1', '#ec4899', '#0ea5e9', '#f59e0b', '#10b981', '#a855f7', '#ef4444', '#14b8a6'];
    const drawn = [];

    function drawCharts() {
        if (typeof Chart === 'undefined') return;

        drawn.splice(0).forEach((chart) => chart.destroy());
        const style = getComputedStyle(document.documentElement);
        Chart.defaults.color = style.getPropertyValue('--bs-secondary-color').trim();
        Chart.defaults.borderColor = style.getPropertyValue('--glass-line').trim();

        Object.entries(charts).forEach(([key, data]) => {
            const canvas = document.getElementById('chart-' + key);
            if (!canvas) return;

            const isRing = key === 'type' || key === 'indexing';
            const byYear = key === 'year';
            const fill = canvas.getContext('2d').createLinearGradient(0, 0, 0, 240);
            fill.addColorStop(0, '#6366f1');
            fill.addColorStop(1, '#c026d3');

            drawn.push(new Chart(canvas, {
                type: isRing ? 'doughnut' : 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.values,
                        backgroundColor: byYear ? fill : palette,
                        borderWidth: 0,
                        borderRadius: isRing ? 4 : 8,
                        spacing: isRing ? 3 : 0,
                        maxBarThickness: 36,
                    }],
                },
                options: isRing
                    ? { maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'right', labels: { usePointStyle: true } } } }
                    : {
                        indexAxis: byYear ? 'x' : 'y',
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            [byYear ? 'y' : 'x']: { beginAtZero: true, ticks: { precision: 0 } },
                            [byYear ? 'x' : 'y']: { grid: { display: false } },
                        },
                    },
            }));
        });
    }

    drawCharts();
    document.addEventListener('themechange', drawCharts);
</script>
@endpush
