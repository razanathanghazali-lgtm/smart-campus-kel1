@extends('layouts.app')
@section('title', 'Beranda')

@section('content')
@php
    $mine = $summary['mine'] ?? null;
    $letters = $summary['letters'] ?? null;
    $fac = $summary['facility'] ?? null;
@endphp

@if (auth()->user()->isServiceUser())
    <div class="row" style="margin-bottom:16px">
        <a class="btn" href="{{ route('surat.index') }}">Ajukan surat</a>
        <a class="btn" href="{{ route('pemesanan') }}">Pesan ruang</a>
        <a class="btn" href="{{ route('pengaduan.index') }}">Lapor kerusakan</a>
    </div>
@endif

<div class="grid cols-3" style="margin-bottom:24px">
    @if ($mine)
        <div class="stat"><div class="num">{{ $mine['active_letters'] }}</div><div class="label">Permohonan aktif</div></div>
        <div class="stat"><div class="num">{{ $mine['upcoming_bookings'] }}</div><div class="label">Pemesanan mendatang</div></div>
        <div class="stat"><div class="num">{{ $mine['active_reports'] }}</div><div class="label">Laporan berjalan</div></div>
    @endif
    @if ($letters)
        <div class="stat"><div class="num">{{ $letters['per_status']['pending'] }}</div><div class="label">Menunggu</div></div>
        <div class="stat"><div class="num">{{ $letters['per_status']['processing'] }}</div><div class="label">Diproses</div></div>
        <div class="stat"><div class="num">{{ $letters['done_this_week'] }}</div><div class="label">Selesai minggu ini</div></div>
        <div class="stat"><div class="num">{{ $letters['older_than_3_days'] }}</div><div class="label">Lebih dari 3 hari</div></div>
    @endif
    @if ($fac)
        <div class="stat"><div class="num">{{ $fac['bookings_today'] }}</div><div class="label">Pemesanan hari ini</div></div>
        <div class="stat"><div class="num">{{ $fac['usage_rate'] }}%</div><div class="label">Tingkat penggunaan ruang</div></div>
        <div class="stat"><div class="num">{{ $fac['active_complaints'] }}</div><div class="label">Pengaduan aktif</div></div>
        <div class="stat"><div class="num">{{ $fac['pending_bookings'] }}</div><div class="label">Menunggu persetujuan</div></div>
    @endif
    @if (isset($summary['admin']))
        <div class="stat"><div class="num">{{ $summary['admin']['total_users'] }}</div><div class="label">Total pengguna</div></div>
        <div class="stat"><div class="num">{{ $summary['admin']['total_bookings'] }}</div><div class="label">Total pemesanan</div></div>
        <div class="stat"><div class="num">{{ $summary['admin']['total_letters'] }}</div><div class="label">Total surat</div></div>
        <div class="stat"><div class="num">{{ $summary['admin']['total_complaints'] }}</div><div class="label">Total pengaduan</div></div>
    @endif
</div>

@if ($letters && count($letters['queue']))
    <h2>Antrean terlama</h2>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Pemohon</th><th>Jenis surat</th><th>Diajukan</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            @foreach ($letters['queue'] as $l)
                <tr>
                    <td>{{ $l->user?->name }}</td>
                    <td>{{ $l->letterType?->name }}</td>
                    <td>{{ $l->created_at->format('d-m H:i') }}</td>
                    <td><span class="badge status-{{ $l->status }}">{{ $l->statusLabel() }}</span></td>
                    <td><a class="btn secondary" href="{{ route('antrean.surat') }}">Buka</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<h2>Aktivitas terbaru</h2>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Pengguna</th><th>Aksi</th><th>Objek</th><th>Status</th><th>Waktu</th></tr></thead>
        <tbody>
        @forelse ($recent as $a)
            <tr>
                <td>{{ $a->user?->name ?? 'Sistem' }}</td>
                <td>{{ $a->action }}</td>
                <td>{{ $a->reference_table }} #{{ $a->reference_id }}</td>
                <td>{{ $a->old_status ? $a->old_status.' → ' : '' }}{{ $a->new_status }}</td>
                <td>{{ $a->created_at?->format('d-m H:i') }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Belum ada aktivitas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2>Pengumuman untuk Anda</h2>
<div class="stack">
    @forelse ($announcements as $a)
        <div class="card">
            <strong>{{ $a->title }}</strong>
            <div class="muted" style="font-size:12px">{{ $a->published_at?->format('d-m-Y') }} — {{ $a->scopeLabel() }}</div>
            <p style="margin:8px 0 0">{{ \Illuminate\Support\Str::limit($a->body, 160) }}</p>
        </div>
    @empty
        <p class="muted">Tidak ada pengumuman.</p>
    @endforelse
</div>
@endsection
