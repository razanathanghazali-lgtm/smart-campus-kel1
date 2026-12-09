@extends('layouts.app')
@section('title', 'Pengguna dan Peran')

@section('content')
<div class="row between" style="margin-bottom:16px">
    <form method="GET" class="filters" style="margin:0">
        <div class="field"><label for="q">Cari</label><input type="search" id="q" name="q" value="{{ $search }}" placeholder="nama/email/NIM"></div>
        <div class="field"><label for="role">Peran</label><select id="role" name="role"><option value="">Semua</option>@foreach($roles as $r)<option value="{{ $r->code }}" {{ $role===$r->code?'selected':'' }}>{{ $r->label() }}</option>@endforeach</select></div>
        <button class="btn secondary" type="submit">Cari</button>
    </form>
    <a class="btn" href="{{ route('admin.pengguna.create') }}">Tambah pengguna</a>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Nama</th><th>Email</th><th>NIM/NIP</th><th>Fakultas</th><th>Peran</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($users as $u)
        <tr>
            <td>{{ $u->name }}</td>
            <td>{{ $u->email }}</td>
            <td>{{ $u->nim_nip ?? '-' }}@if($u->nim_legacy)<br><small class="muted">asal: {{ $u->nim_legacy }}</small>@endif</td>
            <td>{{ $u->faculty?->name ?? '-' }}</td>
            <td>{{ $u->roleLabel() }}</td>
            <td><span class="badge {{ $u->is_active ? 'approved' : 'cancelled' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
            <td class="actions">
                <a class="btn secondary" href="{{ route('admin.pengguna.edit', $u) }}">Ubah</a>
                <form method="POST" action="{{ route('admin.pengguna.active', $u) }}" style="display:inline">@csrf @method('PATCH')<input type="hidden" name="is_active" value="{{ $u->is_active?0:1 }}"><button class="btn secondary">{{ $u->is_active?'Nonaktifkan':'Aktifkan' }}</button></form>
            </td>
        </tr>
    @empty<tr><td colspan="7" class="muted">Tidak ada pengguna.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $users->links() }}
@endsection
