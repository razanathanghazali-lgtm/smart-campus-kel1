@extends('layouts.app')
@section('title', 'Pemesanan Ruang / Riwayat')

@section('content')
<div class="filters">
    <a class="btn secondary {{ $filter==='semua'?'active':'' }}" href="{{ route('pemesanan.riwayat',['filter'=>'semua']) }}">Semua</a>
    <a class="btn secondary {{ $filter==='mendatang'?'active':'' }}" href="{{ route('pemesanan.riwayat',['filter'=>'mendatang']) }}">Mendatang</a>
    <a class="btn secondary {{ $filter==='dibatalkan'?'active':'' }}" href="{{ route('pemesanan.riwayat',['filter'=>'dibatalkan']) }}">Dibatalkan</a>
</div>

<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Ruang</th><th>Tanggal</th><th>Sesi</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($bookings as $b)
            <tr>
                <td><a href="{{ route('pemesanan.show', $b) }}">{{ $b->facility?->name }}</a></td>
                <td>{{ $b->booking_date->format('d-m-Y') }}</td>
                <td>{{ $b->session?->name }}</td>
                <td><span class="badge status-{{ $b->status }}">{{ $b->statusLabel() }}</span></td>
                <td class="muted" style="font-size:12px">
                    @if ($b->status==='cancelled')
                        Dibatalkan {{ $b->cancelled_at?->format('d-m') }} {{ $b->cancelledBy?->name ? 'oleh '.$b->cancelledBy->name : '' }}{{ $b->cancel_reason ? ' — '.$b->cancel_reason : '' }}
                    @elseif ($b->status==='pending') Menunggu pengelola
                    @endif
                </td>
                <td>
                    @if (in_array($b->status,['pending','approved']) && !$b->sessionStarted())
                        <form method="POST" action="{{ route('pemesanan.cancel', $b) }}" data-confirm="Batalkan pemesanan ini? Riwayat tetap tersimpan dengan status Dibatalkan." data-confirm-text="Ya, batalkan">
                            @csrf
                            <button class="btn danger" type="submit">Batalkan</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Belum ada pemesanan. Pemesanan yang Anda buat akan muncul di sini.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $bookings->links() }}
@endsection
