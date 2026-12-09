@extends('layouts.app')
@section('title', 'Kelola Pengumuman')

@section('content')
<div class="card" style="margin-bottom:24px;max-width:560px">
    <h2>Pengumuman baru</h2>
    <form method="POST" action="{{ route('pengumuman.store') }}" id="ann-form">
        @csrf
        <div class="field"><label for="title">Judul</label><input type="text" id="title" name="title" required maxlength="160"></div>
        <div class="field"><label for="body">Isi</label><textarea id="body" name="body" required></textarea></div>
        <div class="field"><label for="scope">Sasaran</label>
            <select id="scope" name="scope">
                <option value="all">Seluruh kampus</option>
                <option value="faculty">Fakultas</option>
                <option value="program">Program studi</option>
            </select></div>
        <div class="field" id="faculty-wrap" style="display:none"><label for="faculty_id">Fakultas</label>
            <select id="faculty_id" name="faculty_id"><option value="">Tidak diperlukan</option>@foreach($faculties as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach</select></div>
        <div class="field" id="program-wrap" style="display:none"><label for="study_program_id">Program studi</label>
            <select id="study_program_id" name="study_program_id"><option value="">Tidak diperlukan</option>@foreach($studyPrograms as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
        <div class="grid cols-2">
            <div class="field"><label for="published_at">Tanggal tayang</label><input type="datetime-local" id="published_at" name="published_at"></div>
            <div class="field"><label for="expires_at">Kedaluwarsa</label><input type="datetime-local" id="expires_at" name="expires_at"></div>
        </div>
        <button class="btn" type="submit">Simpan</button>
    </form>
</div>

<h2>Daftar pengumuman</h2>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Judul</th><th>Sasaran</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($announcements as $a)
        <tr>
            <td>{{ $a->title }}<br><small class="muted">{{ $a->published_at?->format('d-m-Y') }}</small></td>
            <td>{{ $a->scopeLabel() }}{{ $a->faculty?->name ? ' — '.$a->faculty->name : '' }}{{ $a->studyProgram?->name ? ' — '.$a->studyProgram->name : '' }}</td>
            <td class="actions">
                <a class="btn secondary" href="{{ route('pengumuman.kelola.edit', $a) }}">Ubah</a>
                <form method="POST" action="{{ route('pengumuman.destroy', $a) }}" data-confirm="Hapus pengumuman ini? (soft delete)" data-confirm-text="Ya, hapus">@csrf @method('DELETE')<button class="btn danger">Hapus</button></form>
            </td>
        </tr>
    @empty<tr><td colspan="3" class="muted">Belum ada pengumuman.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $announcements->links() }}

@push('scripts')
<script>
(function(){
    var scope=document.getElementById('scope'); var fw=document.getElementById('faculty-wrap'); var pw=document.getElementById('program-wrap');
    function upd(){fw.style.display=scope.value==='faculty'?'flex':'none';pw.style.display=scope.value==='program'?'flex':'none';}
    scope.addEventListener('change',upd);upd();
})();
</script>
@endpush
@endsection
