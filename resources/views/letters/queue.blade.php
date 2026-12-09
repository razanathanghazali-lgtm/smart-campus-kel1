@extends('layouts.app')
@section('title', 'Antrean Surat')

@section('content')
<div class="grid cols-4" style="margin-bottom:16px">
    <div class="stat"><div class="num">{{ $counts['pending'] ?? 0 }}</div><div class="label">Menunggu</div></div>
    <div class="stat"><div class="num">{{ $counts['processing'] ?? 0 }}</div><div class="label">Diproses</div></div>
    <div class="stat"><div class="num">{{ $done_this_week }}</div><div class="label">Selesai minggu ini</div></div>
    <div class="stat"><div class="num">{{ $older_than_3_days }}</div><div class="label">Lebih dari 3 hari</div></div>
</div>

<div class="filters">
    @foreach (['pending'=>'Menunggu','processing'=>'Diproses','all'=>'Semua','approved'=>'Disetujui','rejected'=>'Ditolak'] as $val=>$label)
        <a class="btn secondary {{ $status===$val?'active':'' }}" href="{{ route('antrean.surat',['status'=>$val]) }}">{{ $label }}</a>
    @endforeach
    <span class="muted">Urut: terlama dahulu</span>
</div>

<div class="table-wrap">
    <table class="data">
        <thead><tr><th>Pemohon</th><th>Jenis surat</th><th>Diajukan</th><th>Umur</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($letters as $l)
            @php $age = $l->created_at->diffInDays(now()); @endphp
            <tr>
                <td>{{ $l->user?->name }}<br><small class="muted">{{ $l->user?->roleLabel() }}</small></td>
                <td>{{ $l->letterType?->name }}</td>
                <td>{{ $l->created_at->format('d-m H:i') }}</td>
                <td>{{ $age }} hari @if ($age > 3) <span class="badge rejected"> &gt;3 hari</span>@endif
                    @if ($l->manual_verification)<span class="badge manual">Verifikasi manual</span>@endif</td>
                <td><span class="badge status-{{ $l->status }}">{{ $l->statusLabel() }}</span></td>
                <td class="actions">
                    <a class="btn secondary" href="{{ route('surat.show', $l) }}">Lihat</a>
                    @if ($l->status==='pending')
                        <form method="POST" action="{{ route('antrean.surat.process', $l) }}" style="display:inline">@csrf<button class="btn">Proses</button></form>
                    @elseif ($l->status==='processing')
                        <form method="POST" action="{{ route('antrean.surat.approve', $l) }}" style="display:inline">@csrf<button class="btn">Setujui</button></form>
                        <button class="btn danger" type="button" onclick="document.getElementById('rej-{{ $l->id }}').style.display='block'">Tolak</button>
                        <div id="rej-{{ $l->id }}" style="display:none;margin-top:8px">
                            <form method="POST" action="{{ route('antrean.surat.reject', $l) }}">
                                @csrf
                                <input type="text" name="reject_reason" required placeholder="Alasan penolakan (wajib)" style="margin-bottom:4px">
                                <button class="btn danger" type="submit">Tolak</button>
                            </form>
                        </div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Tidak ada permohonan.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
{{ $letters->links() }}
@endsection
