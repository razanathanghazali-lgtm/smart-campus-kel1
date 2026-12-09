@extends('layouts.app')
@section('title', 'Surat Akademik')

@section('content')
@php
    $academicStatus = $academic?->status;
    $statusLabels = ['active'=>'Aktif','leave'=>'Cuti','graduated'=>'Lulus'];
@endphp

<div class="alert-box" style="margin-bottom:16px">
    <strong>Status akademik Anda:</strong>
    @if ($academicError)
        Verifikasi manual (API akademik tidak dapat dihubungi).
    @elseif ($academic)
        {{ $statusLabels[$academicStatus] ?? $academicStatus }}
        <span class="muted">— dibaca dari sistem akademik</span>
    @elseif ($academicError === false && auth()->user()->nim_nip)
        Verifikasi manual.
    @else
        <span class="muted">Tidak ada data akademik.</span>
    @endif
</div>

<div class="grid cols-2">
    <div class="card">
        <h2>Ajukan permohonan baru</h2>
        <form method="POST" action="{{ route('surat.store') }}" id="letter-form">
            @csrf
            <div class="field">
                <label for="letter_type_id">Jenis surat</label>
                <select id="letter_type_id" name="letter_type_id" required>
                    @foreach ($letterTypes as $t)
                        <option value="{{ $t->id }}">{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="purpose">Keperluan</label>
                <input type="text" id="purpose" name="purpose" maxlength="255" required placeholder="Contoh: pengurusan beasiswa">
                <div class="counter" id="purpose-counter">0 / 255</div>
                <span class="error">{{ $errors->first('purpose') }}</span>
            </div>
            <button class="btn" type="submit" id="letter-submit">Ajukan surat</button>
        </form>
    </div>

    <div class="card">
        <h2>Riwayat permohonan</h2>
        <div class="filters">
            @foreach ([''=>'Semua','pending'=>'Menunggu','processing'=>'Diproses','approved'=>'Disetujui','rejected'=>'Ditolak'] as $val=>$label)
                <a class="btn secondary {{ $status === ($val ?: null) || ($val==='' && !$status) ? 'active' : '' }}"
                   href="{{ route('surat.index', array_filter(['status'=>$val])) }}">{{ $label }}</a>
            @endforeach
        </div>
        <p class="muted">Filter memperbarui query string.</p>
    </div>
</div>

<h2>Riwayat</h2>
<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Jenis</th><th>Diajukan</th><th>Status</th><th>Berkas</th><th>Keterangan</th></tr></thead>
        <tbody>
        @forelse ($letters as $l)
            <tr>
                <td><a href="{{ route('surat.show', $l) }}">{{ $l->letterType?->name }}</a></td>
                <td>{{ $l->created_at->format('d-m') }}</td>
                <td><span class="badge status-{{ $l->status }}">{{ $l->statusLabel() }}</span>
                    @if ($l->manual_verification)<span class="badge manual">Verifikasi manual</span>@endif
                </td>
                <td>
                    @if ($l->status === 'approved')
                        <a class="btn secondary" href="{{ route('surat.download', $l) }}">PDF</a>
                    @endif
                </td>
                <td class="muted" style="font-size:12px">{{ $l->letter_number ?? '' }}{{ $l->reject_reason ? ' — '.$l->reject_reason : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Belum ada permohonan. Ajukan permohonan pertama Anda.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $letters->links() }}

@push('scripts')
<script>
(function(){
    var input=document.getElementById('purpose'); var c=document.getElementById('purpose-counter');
    function upd(){c.textContent=input.value.length+' / 255';}
    input.addEventListener('input',upd); upd();
})();
</script>
@endpush
@endsection
