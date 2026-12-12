@extends('layouts.app')

@section('title', 'Dashboard Analitik Admin')

@section('content')
<div class="space-y-6">
    <!-- Admin Nav Bar -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Dashboard Analitik &amp; KPI (SMART)</h1>
            <p class="text-xs text-slate-500">Pemantauan adopsi pengguna (T2), efisiensi waktu baca (T3), dan keterlibatan (T4).</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
            <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">👥 Pengguna</a>
            <a href="{{ route('admin.categories.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">🏷️ Kategori</a>
            <a href="{{ route('admin.semesters.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">🗓️ Semester</a>
            <a href="{{ route('admin.reports.index') }}" class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-slate-700 hover:bg-slate-50">🚩 Laporan ({{ $kpi['open_reports'] }})</a>
            <a href="{{ route('admin.export', ['from' => $range['from'], 'to' => $range['to']]) }}"
               class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white hover:bg-emerald-700 shadow-xs">
                ⬇ Ekspor CSV
            </a>
        </div>
    </div>

    <!-- Filter Rentang Tanggal -->
    <form action="{{ route('admin.dashboard') }}" method="GET" class="flex flex-wrap items-end gap-3 rounded-xl bg-white border border-slate-200 p-4">
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
            <input type="date" name="from" value="{{ $range['from'] }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
            <input type="date" name="to" value="{{ $range['to'] }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        </div>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-xs font-semibold text-white hover:bg-blue-700">
            Terapkan Filter
        </button>
    </form>

    <!-- 4 KPI Cards (Bab 9.5.6 .docx) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500">Adopsi Mahasiswa (30 Hari — T2)</div>
            <div class="text-3xl font-bold text-blue-600 mt-1">{{ $kpi['adoption_rate'] }}%</div>
            <div class="text-xs text-slate-500 mt-1">{{ $kpi['logged_in_students'] }} / {{ $kpi['total_active_students'] }} mahasiswa aktif (Target ≥ 60%)</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500">Postingan / Minggu (T4)</div>
            <div class="text-3xl font-bold text-emerald-600 mt-1">{{ $kpi['posts_per_week'] }}</div>
            <div class="text-xs text-slate-500 mt-1">Total terbit: {{ $kpi['published_count'] }} pada rentang ini</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500">Median Waktu Baca (T3)</div>
            <div class="text-3xl font-bold text-orange-600 mt-1">
                {{ $kpi['median_read_minutes'] !== null ? $kpi['median_read_minutes'].' mnt' : '—' }}
            </div>
            <div class="text-xs text-slate-500 mt-1">Target SMART: ≤ 60 menit sejak terbit</div>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <div class="text-xs font-semibold text-slate-500">Laporan &amp; Moderasi Terbuka</div>
            <div class="text-3xl font-bold text-rose-600 mt-1">{{ $kpi['open_reports'] }} / {{ $kpi['pending_moderations'] }}</div>
            <div class="text-xs text-slate-500 mt-1">{{ $kpi['open_reports'] }} laporan • {{ $kpi['pending_moderations'] }} antrean moderasi</div>
        </div>
    </div>

    <!-- Charts (Chart.js) -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-800 mb-3">Tren Postingan &amp; Login Mahasiswa (4 Minggu)</h2>
            <canvas id="trendChart" height="200"></canvas>
        </div>

        <div class="rounded-2xl bg-white border border-slate-200 p-5">
            <h2 class="text-sm font-bold text-slate-800 mb-3">Distribusi Konten per Kategori</h2>
            <canvas id="categoryChart" height="200"></canvas>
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
                    label: 'Postingan Terbit',
                    data: trendData.map(d => d.posts),
                    borderColor: '#2563EB',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    tension: 0.3,
                    fill: true
                },
                {
                    label: 'Mahasiswa Login',
                    data: trendData.map(d => d.logins),
                    borderColor: '#059669',
                    backgroundColor: 'rgba(5, 150, 105, 0.1)',
                    tension: 0.3,
                    fill: true
                }
            ]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new window.Chart(document.getElementById('categoryChart'), {
        type: 'bar',
        data: {
            labels: catData.map(c => c.name),
            datasets: [{
                label: 'Jumlah Postingan',
                data: catData.map(c => c.count),
                backgroundColor: catData.map(c => c.color),
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
    });
});
</script>
@endsection
