@extends('layouts.app')
@section('title', 'Detail Surat')

@section('content')
<div class="card" style="max-width:640px">
    <div class="row between">
        <h2 style="margin:0">{{ $letter->letterType?->name }}</h2>
        <span class="badge status-{{ $letter->status }}">{{ $letter->statusLabel() }}</span>
    </div>
    <p><strong>Pemohon:</strong> {{ $letter->user?->name }} ({{ $letter->user?->nim_nip }})</p>
    <p><strong>Keperluan:</strong> {{ $letter->purpose }}</p>
    <p><strong>Diajukan:</strong> {{ $letter->created_at->format('d-m-Y H:i') }}</p>
    @if ($letter->manual_verification)<p><span class="badge manual">Verifikasi manual</span></p>@endif
    @if ($letter->letter_number)<p><strong>Nomor surat:</strong> {{ $letter->letter_number }}</p>@endif
    @if ($letter->reject_reason)<p><strong>Alasan penolakan:</strong> {{ $letter->reject_reason }}</p>@endif
    @if ($letter->approvedBy)<p><strong>Diproses oleh:</strong> {{ $letter->approvedBy->name }}</p>@endif
    @if ($letter->processed_at)<p><strong>Diproses:</strong> {{ $letter->processed_at->format('d-m-Y H:i') }}</p>@endif

    @if ($letter->status === 'approved')
        <a class="btn" href="{{ route('surat.download', $letter) }}">Unduh PDF</a>
    @endif
</div>

<h2>Riwayat perubahan status</h2>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Waktu</th><th>Aksi</th><th>Sebelum</th><th>Sesudah</th><th>Oleh</th></tr></thead>
        <tbody>
        @forelse ($history as $a)
            <tr><td>{{ $a->created_at?->format('d-m-Y H:i') }}</td><td>{{ $a->action }}</td><td>{{ $a->old_status ?? '-' }}</td><td>{{ $a->new_status ?? '-' }}</td><td>{{ $a->user?->name ?? 'Sistem' }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">Tidak ada riwayat.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
