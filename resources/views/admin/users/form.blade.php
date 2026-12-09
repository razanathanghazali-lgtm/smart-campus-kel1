@extends('layouts.app')
@section('title', $user->exists ? 'Ubah Pengguna' : 'Tambah Pengguna')

@section('content')
<div class="card" style="max-width:560px">
    <form method="POST" action="{{ $user->exists ? route('admin.pengguna.update', $user) : route('admin.pengguna.store') }}">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div class="field"><label for="name">Nama</label><input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="150"></div>
        <div class="field"><label for="nim_nip">NIM / NIP</label><input type="text" id="nim_nip" name="nim_nip" value="{{ old('nim_nip', $user->nim_nip) }}" maxlength="40"></div>
        <div class="field"><label for="role_id">Peran</label>
            <select id="role_id" name="role_id" required>@foreach($roles as $r)<option value="{{ $r->id }}" {{ old('role_id', $user->role_id)==$r->id?'selected':'' }}>{{ $r->label() }}</option>@endforeach</select></div>
        <div class="field"><label for="faculty_id">Fakultas</label>
            <select id="faculty_id" name="faculty_id"><option value="">—</option>@foreach($faculties as $f)<option value="{{ $f->id }}" {{ old('faculty_id',$user->faculty_id)==$f->id?'selected':'' }}>{{ $f->name }}</option>@endforeach</select></div>
        <div class="field"><label for="study_program_id">Program studi</label>
            <select id="study_program_id" name="study_program_id"><option value="">—</option>@foreach($studyPrograms as $p)<option value="{{ $p->id }}" {{ old('study_program_id',$user->study_program_id)==$p->id?'selected':'' }}>{{ $p->name }}</option>@endforeach</select></div>
        <div class="field"><label for="academic_status">Status akademik</label>
            <select id="academic_status" name="academic_status"><option value="">—</option><option value="active" {{ $user->academic_status==='active'?'selected':'' }}>Aktif</option><option value="leave" {{ $user->academic_status==='leave'?'selected':'' }}>Cuti</option><option value="graduated" {{ $user->academic_status==='graduated'?'selected':'' }}>Lulus</option></select></div>
        <div class="field"><label for="password">Password {{ $user->exists ? '(kosongkan jika tidak diubah)' : '' }}</label><input type="password" id="password" name="password" minlength="8" autocomplete="new-password"></div>
        @if ($user->exists)
            <label class="row" style="font-weight:400"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" style="width:auto" {{ $user->is_active?'checked':'' }}> Aktif</label>
        @endif
        <div class="row" style="margin-top:16px"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="{{ route('admin.pengguna.index') }}">Batal</a></div>
    </form>
</div>
@endsection
