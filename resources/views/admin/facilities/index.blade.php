@extends('layouts.app')
@section('title', 'Ruang dan Sesi')

@section('content')
<h2>Kategori</h2>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Nama</th><th>Maks sesi/hari</th><th>Perlu persetujuan</th><th>Aktif</th></tr></thead>
    <tbody>
    @foreach ($categories as $c)
        <tr><td>{{ $c->name }}</td><td>{{ $c->max_sessions_per_day }}</td><td>{{ $c->requires_approval?'Ya':'Tidak' }}</td><td>{{ $c->is_active?'Ya':'Tidak' }}</td></tr>
    @endforeach
    </tbody>
</table></div>
<div class="card" style="margin-top:12px;max-width:480px">
    <h3>Tambah kategori</h3>
    <form method="POST" action="{{ route('admin.kategori.store') }}">@csrf
        <div class="field"><label>Nama</label><input type="text" name="name" required></div>
        <div class="field"><label>Maks sesi/hari</label><input type="number" name="max_sessions_per_day" value="1" min="1" required></div>
        <label class="row" style="font-weight:400"><input type="checkbox" name="requires_approval" value="1" style="width:auto"> Perlu persetujuan</label>
        <div style="margin-top:8px"><button class="btn" type="submit">Simpan</button></div>
    </form>
</div>

<h2>Ruang</h2>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Nama</th><th>Kategori</th><th>Lokasi</th><th>Kapasitas</th><th>Aktif</th></tr></thead>
    <tbody>
    @foreach ($facilities as $f)
        <tr><td>{{ $f->name }}</td><td>{{ $f->category?->name }}</td><td>{{ $f->location }}</td><td>{{ $f->capacity }}</td><td>{{ $f->is_active?'Ya':'Tidak' }}</td></tr>
    @endforeach
    </tbody>
</table></div>
<div class="card" style="margin-top:12px;max-width:480px">
    <h3>Tambah ruang</h3>
    <form method="POST" action="{{ route('admin.ruang.store') }}">@csrf
        <div class="field"><label>Nama</label><input type="text" name="name" required></div>
        <div class="field"><label>Kategori</label><select name="facility_category_id" required>@foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
        <div class="field"><label>Lokasi</label><input type="text" name="location"></div>
        <div class="field"><label>Kapasitas</label><input type="number" name="capacity" value="0" min="0" required></div>
        <button class="btn" type="submit">Simpan</button>
    </form>
</div>

<h2>Sesi waktu</h2>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Nama</th><th>Mulai</th><th>Selesai</th><th>Aktif</th></tr></thead>
    <tbody>@foreach ($sessions as $s)<tr><td>{{ $s->name }}</td><td>{{ substr($s->start_time,0,5) }}</td><td>{{ substr($s->end_time,0,5) }}</td><td>{{ $s->is_active?'Ya':'Tidak' }}</td></tr>@endforeach</tbody>
</table></div>
<div class="card" style="margin-top:12px;max-width:480px">
    <h3>Tambah sesi</h3>
    <form method="POST" action="{{ route('admin.sesi.store') }}">@csrf
        <div class="field"><label>Nama</label><input type="text" name="name" required></div>
        <div class="grid cols-2"><div class="field"><label>Mulai</label><input type="time" name="start_time" required></div><div class="field"><label>Selesai</label><input type="time" name="end_time" required></div></div>
        <button class="btn" type="submit">Simpan</button>
    </form>
</div>
@endsection
