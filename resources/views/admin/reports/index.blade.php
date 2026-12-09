@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<form method="GET" class="filters">
    <div class="field"><label for="from">Dari</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="field"><label for="to">Sampai</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <button class="btn secondary" type="submit">Terapkan</button>
</form>

<div class="row between" style="margin-bottom:16px">
    <h2 style="margin:0">Penggunaan fasilitas</h2>
    <a class="btn" href="{{ route('admin.laporan.csv', ['from'=>$from,'to'=>$to]) }}">Ekspor CSV</a>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Ruang</th><th>Kategori</th><th>Dipakai</th><th>Menunggu</th><th>Dibatalkan</th><th>Total</th></tr></thead>
    <tbody>
    @forelse ($rows as $r)
        <tr><td>{{ $r['facility'] }}</td><td>{{ $r['category'] }}</td><td>{{ $r['used'] }}</td><td>{{ $r['pending'] }}</td><td>{{ $r['cancelled'] }}</td><td>{{ $r['total'] }}</td></tr>
    @empty<tr><td colspan="6" class="muted">Tidak ada data.</td></tr>@endforelse
    </tbody>
</table></div>
<p class="muted">Tingkat penggunaan menghitung pemesanan berstatus Disetujui dan Selesai. Pembatalan ditampilkan terpisah; data tidak dihapus.</p>
@endsection
