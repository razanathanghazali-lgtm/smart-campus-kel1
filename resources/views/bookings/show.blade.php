@extends('layouts.app')
@section('title', 'Detail Pemesanan')

@section('content')
<div class="card" style="max-width:640px">
    <div class="row between"><h2 style="margin:0">{{ $booking->facility?->name }}</h2><span class="badge status-{{ $booking->status }}">{{ $booking->statusLabel() }}</span></div>
    <p><strong>Pemohon:</strong> {{ $booking->user?->name }}</p>
    <p><strong>Tanggal:</strong> {{ $booking->booking_date->format('d-m-Y') }}</p>
    <p><strong>Sesi:</strong> {{ $booking->session?->name }} ({{ $booking->session?->timeRange() }})</p>
    <p><strong>Keperluan:</strong> {{ $booking->purpose }}</p>
    @if ($booking->status==='cancelled')
        <p><strong>Dibatalkan:</strong> {{ $booking->cancelled_at?->format('d-m-Y H:i') }} {{ $booking->cancelledBy?->name }}{{ $booking->cancel_reason ? ' — '.$booking->cancel_reason : '' }}</p>
    @endif
</div>

<h2>Riwayat perubahan status</h2>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Waktu</th><th>Aksi</th><th>Sebelum</th><th>Sesudah</th><th>Oleh</th></tr></thead>
    <tbody>
    @forelse ($history as $a)
        <tr><td>{{ $a->created_at?->format('d-m-Y H:i') }}</td><td>{{ $a->action }}</td><td>{{ $a->old_status ?? '-' }}</td><td>{{ $a->new_status ?? '-' }}</td><td>{{ $a->user?->name ?? 'Sistem' }}</td></tr>
    @empty<tr><td colspan="5" class="muted">Tidak ada riwayat.</td></tr>@endforelse
    </tbody>
</table></div>
@endsection
