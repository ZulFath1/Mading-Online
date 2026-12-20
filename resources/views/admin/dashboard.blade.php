@extends('layouts.app')

@section('title', 'Dashboard Analitik')

@section('content')
<div class="space-y-6">
    <!-- Top Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">Dashboard Analitik</h1>
            <p class="text-xs text-slate-600 mt-0.5">Filter tanggal terbit (WITA) berlaku untuk publikasi, waktu baca, kategori, dan CSV.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-slate-700 hover:bg-slate-50 transition">Pengguna</a>
            <a href="{{ route('admin.categories.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-slate-700 hover:bg-slate-50 transition">Kategori</a>
            <a href="{{ route('admin.semesters.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-slate-700 hover:bg-slate-50 transition">Semester</a>
            <a href="{{ route('admin.reports.index') }}" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-slate-700 hover:bg-slate-50 transition">
                Laporan
                @if($kpi['open_reports'] > 0)
                    <span class="ml-1 rounded-full bg-rose-100 text-rose-700 px-1.5 py-0.5 text-[10px]">{{ $kpi['open_reports'] }}</span>
                @endif
            </a>
            <a href="{{ route('admin.export', ['from' => $range['from'], 'to' => $range['to']]) }}"
               class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-4 py-2 text-white hover:bg-blue-600 transition">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Ekspor publikasi (CSV)
            </a>
        </div>
    </div>

    <!-- Compact Date Filter -->
    <form action="{{ route('admin.dashboard') }}" method="GET" class="inline-flex flex-wrap items-center gap-2 rounded-2xl bg-white border border-slate-200/80 p-2">
        <input type="date" aria-label="Tanggal awal (WITA)" name="from" value="{{ $range['from'] }}" class="rounded-xl border-0 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 focus:ring-2 focus:ring-blue-500">
        <span class="text-xs text-slate-600">–</span>
        <input type="date" aria-label="Tanggal akhir (WITA)" name="to" value="{{ $range['to'] }}" class="rounded-xl border-0 bg-slate-50 px-3 py-1.5 text-xs font-medium text-slate-700 focus:ring-2 focus:ring-blue-500">
        <button type="submit" class="rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-blue-600 transition">
            Terapkan
        </button>
    </form>

    <!-- 4 Executive KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs font-medium text-slate-600">Adopsi Mahasiswa</div>
            <div class="text-3xl font-bold tracking-tight text-slate-900 mt-1.5 tabular-nums">{{ $kpi['adoption_rate'] }}%</div>
            <div class="text-xs text-slate-500 mt-1.5">{{ $kpi['logged_in_students'] }}/{{ $kpi['total_active_students'] }} aktif 30 hari</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs font-medium text-slate-600">Postingan / Minggu</div>
            <div class="text-3xl font-bold tracking-tight text-slate-900 mt-1.5 tabular-nums">{{ $kpi['posts_per_week'] }}</div>
            <div class="text-xs text-slate-500 mt-1.5">{{ $kpi['published_count'] }} terbit pada periode ini</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs font-medium text-slate-600">Median Waktu Baca</div>
            <div class="text-3xl font-bold tracking-tight text-slate-900 mt-1.5 tabular-nums">
                {{ $kpi['median_read_minutes'] !== null ? $kpi['median_read_minutes'].'m' : '—' }}
            </div>
            <div class="text-xs text-slate-500 mt-1.5">Target ≤ 60 menit</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-5">
            <div class="text-xs font-medium text-slate-600">Antrean &amp; Laporan</div>
            <div class="text-3xl font-bold tracking-tight text-slate-900 mt-1.5 tabular-nums">{{ $kpi['pending_moderations'] + $kpi['open_reports'] }}</div>
            <div class="text-xs text-slate-500 mt-1.5">{{ $kpi['pending_moderations'] }} moderasi • {{ $kpi['open_reports'] }} laporan</div>
        </div>
    </div>

    <!-- Clean Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="rounded-2xl bg-white border border-slate-200/80 p-6">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Tren 4 Minggu Terakhir</h2>
            <canvas id="trendChart" height="190" aria-label="Grafik mingguan, rincian tersedia di bawah"></canvas>
            <details class="mt-2 text-xs text-slate-600">
                <summary class="cursor-pointer">Lihat angka mingguan</summary>
                <p class="mt-2">Mulai Senin, WITA. Setiap mahasiswa dihitung sekali per minggu berdasarkan catatan login yang tersedia.</p>
                @foreach ($weekly_trend as $week)
                    <p class="mt-2">{{ $week['label'] }} · {{ $week['posts'] }} publikasi · {{ $week['logins'] }} mahasiswa masuk</p>
                @endforeach
            </details>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200/80 p-6">
            <h2 class="text-sm font-bold text-slate-900 mb-4">Distribusi per Kategori</h2>
            <canvas id="categoryChart" height="190"></canvas>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;

    const trendData = @json($weekly_trend);
    const catData = @json($category_stats);

    new window.Chart(document.getElementById('trendChart'), {
        type: 'line',
        data: {
            labels: trendData.map(d => d.label),
            datasets: [
                {
                    label: 'Postingan',
                    data: trendData.map(d => d.posts),
                    borderColor: '#0F172A',
                    backgroundColor: 'rgba(15, 23, 42, 0.06)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true
                },
                {
                    label: 'Mahasiswa unik yang masuk',
                    data: trendData.map(d => d.logins),
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.08)',
                    borderWidth: 2,
                    tension: 0.35,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, usePointStyle: true } } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1F5F9' } }
            }
        }
    });

    new window.Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: catData.map(c => c.name),
            datasets: [{
                data: catData.map(c => c.count),
                backgroundColor: catData.map(c => c.color),
                borderRadius: 8,
                maxBarThickness: 36
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#F1F5F9' } }
            }
        }
    });
});
</script>
@endsection
