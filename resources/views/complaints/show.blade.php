@extends('layouts.app')
@section('title', 'Detail Pengaduan')

@section('content')
@php
    $cats=['electric'=>'Listrik','ac'=>'AC','furniture'=>'Furnitur','network'=>'Jaringan','cleanliness'=>'Kebersihan','other'=>'Lainnya'];
    $statusLabels=['reported'=>'Dilaporkan','in_progress'=>'Diproses','resolved'=>'Selesai','rejected'=>'Ditolak'];
    $canManage=auth()->user()->hasRole('facility_manager','admin');
@endphp
<div class="card" style="max-width:640px">
    <div class="row between"><h2 style="margin:0">{{ $cats[$complaint->category] ?? $complaint->category }}</h2><span class="badge status-{{ $complaint->status }}">{{ $statusLabels[$complaint->status] ?? $complaint->status }}</span></div>
    <p><strong>Pelapor:</strong> {{ $complaint->user?->name }}</p>
    <p><strong>Lokasi:</strong> {{ $complaint->facility?->name }}</p>
    <p><strong>Deskripsi:</strong><br>{{ $complaint->description }}</p>
    @if ($complaint->photo_path)
        <p><a href="{{ route('pengaduan.foto', $complaint) }}">Lihat foto</a></p>
        <img src="{{ route('pengaduan.foto', $complaint) }}" alt="Foto kerusakan" style="max-width:100%;border:1px solid var(--border);border-radius:4px">
    @endif
    @if ($complaint->resolution_note)<p><strong>Catatan penanganan:</strong> {{ $complaint->resolution_note }}</p>@endif
    @if ($complaint->handledBy)<p><strong>Ditangani oleh:</strong> {{ $complaint->handledBy->name }}</p>@endif
    @if ($complaint->resolved_at)<p><strong>Selesai:</strong> {{ $complaint->resolved_at->format('d-m-Y H:i') }}</p>@endif

    @if ($canManage)
        <h3>Ubah status</h3>
        <form method="POST" action="{{ route('pengaduan.status', $complaint) }}">
            @csrf
            @if ($complaint->status==='reported')
                <input type="hidden" name="status" value="in_progress">
                <div class="field"><label for="note1">Catatan</label><textarea name="resolution_note" id="note1"></textarea></div>
                <button class="btn" type="submit">Tandai Diproses</button>
            @elseif ($complaint->status==='in_progress')
                <div class="field"><label>Status</label>
                    <select name="status"><option value="resolved">Selesai</option><option value="rejected">Ditolak</option></select></div>
                <div class="field"><label for="note2">Catatan penanganan</label><textarea name="resolution_note" id="note2"></textarea></div>
                <button class="btn" type="submit">Simpan</button>
            @else
                <p class="muted">Pengaduan sudah final.</p>
            @endif
        </form>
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
