@extends('layouts.app')
@section('title', 'Persetujuan Ruang')

@section('content')
<p class="muted">Pemesanan kategori yang memerlukan persetujuan, urut terlama dahulu.</p>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Pemohon</th><th>Ruang</th><th>Tanggal</th><th>Sesi</th><th>Keperluan</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($bookings as $b)
        <tr>
            <td>{{ $b->user?->name }}</td>
            <td>{{ $b->facility?->name }}</td>
            <td>{{ $b->booking_date->format('d-m-Y') }}</td>
            <td>{{ $b->session?->name }}</td>
            <td>{{ $b->purpose }}</td>
            <td class="actions">
                <form method="POST" action="{{ route('antrean.pemesanan.approve', $b) }}" style="display:inline">@csrf<button class="btn">Setujui</button></form>
                <form method="POST" action="{{ route('antrean.pemesanan.reject', $b) }}" data-confirm="Tolak pemesanan ini?" data-confirm-text="Ya, tolak" style="display:inline">@csrf<button class="btn danger">Tolak</button></form>
            </td>
        </tr>
    @empty<tr><td colspan="6" class="muted">Tidak ada pemesanan menunggu.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $bookings->links() }}
@endsection
