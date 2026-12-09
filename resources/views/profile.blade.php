@extends('layouts.app')
@section('title', 'Profil')

@section('content')
<div class="grid cols-2">
    <div class="card">
        <h2>Profil</h2>
        <form method="POST" action="{{ route('profil.update') }}">
            @csrf @method('PUT')
            <div class="field"><label for="name">Nama</label><input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120"></div>
            <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="150">
                <span class="error">{{ $errors->first('email') }}</span></div>
            <div class="field"><label for="nim_nip">NIM / NIP</label><input type="text" id="nim_nip" name="nim_nip" value="{{ old('nim_nip', $user->nim_nip) }}" maxlength="40">
                <span class="error">{{ $errors->first('nim_nip') }}</span></div>
            <div class="field"><label for="faculty_id">Fakultas</label>
                <select id="faculty_id" name="faculty_id"><option value="">—</option>@foreach($faculties as $f)<option value="{{ $f->id }}" {{ $user->faculty_id==$f->id?'selected':'' }}>{{ $f->name }}</option>@endforeach</select></div>
            <div class="field"><label for="study_program_id">Program studi</label>
                <select id="study_program_id" name="study_program_id"><option value="">—</option>@foreach($studyPrograms as $p)<option value="{{ $p->id }}" {{ $user->study_program_id==$p->id?'selected':'' }}>{{ $p->name }}</option>@endforeach</select></div>
            <p class="muted">Peran: <strong>{{ $user->roleLabel() }}</strong> · Status akademik: <strong>{{ $user->academic_status ?? '-' }}</strong></p>
            <button class="btn" type="submit">Simpan profil</button>
        </form>
    </div>

    <div class="card">
        <h2>Ubah password</h2>
        <form method="POST" action="{{ route('profil.password') }}">
            @csrf @method('PUT')
            <div class="field"><label for="current_password">Password sekarang</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password"></div>
            <div class="field"><label for="password">Password baru</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">Ulangi password baru</label><input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
            <button class="btn" type="submit">Ubah password</button>
        </form>
    </div>
</div>
@endsection
