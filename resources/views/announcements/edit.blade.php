@extends('layouts.app')
@section('title', 'Ubah Pengumuman')

@section('content')
<div class="card" style="max-width:560px">
    <form method="POST" action="{{ route('pengumuman.update', $announcement) }}">
        @csrf @method('PUT')
        <div class="field"><label for="title">Judul</label><input type="text" id="title" name="title" value="{{ old('title', $announcement->title) }}" required maxlength="160"></div>
        <div class="field"><label for="body">Isi</label><textarea id="body" name="body" required>{{ old('body', $announcement->body) }}</textarea></div>
        <div class="field"><label for="scope">Sasaran</label>
            <select id="scope" name="scope">
                <option value="all" {{ $announcement->scope==='all'?'selected':'' }}>Seluruh kampus</option>
                <option value="faculty" {{ $announcement->scope==='faculty'?'selected':'' }}>Fakultas</option>
                <option value="program" {{ $announcement->scope==='program'?'selected':'' }}>Program studi</option>
            </select></div>
        <div class="field"><label for="faculty_id">Fakultas</label>
            <select id="faculty_id" name="faculty_id"><option value="">Tidak diperlukan</option>@foreach($faculties as $f)<option value="{{ $f->id }}" {{ $announcement->faculty_id==$f->id?'selected':'' }}>{{ $f->name }}</option>@endforeach</select></div>
        <div class="field"><label for="study_program_id">Program studi</label>
            <select id="study_program_id" name="study_program_id"><option value="">Tidak diperlukan</option>@foreach($studyPrograms as $p)<option value="{{ $p->id }}" {{ $announcement->study_program_id==$p->id?'selected':'' }}>{{ $p->name }}</option>@endforeach</select></div>
        <div class="grid cols-2">
            <div class="field"><label for="published_at">Tanggal tayang</label><input type="datetime-local" id="published_at" name="published_at" value="{{ $announcement->published_at?->format('Y-m-d\TH:i') }}"></div>
            <div class="field"><label for="expires_at">Kedaluwarsa</label><input type="datetime-local" id="expires_at" name="expires_at" value="{{ $announcement->expires_at?->format('Y-m-d\TH:i') }}"></div>
        </div>
        <div class="row"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="{{ route('pengumuman.kelola') }}">Batal</a></div>
    </form>
</div>
@endsection
