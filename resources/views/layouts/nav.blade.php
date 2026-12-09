@php
    $r = $role;
    $service = in_array($r, ['student', 'lecturer', 'staff'], true);
    $adminOffice = in_array($r, ['admin_office', 'admin'], true);
    $facility = in_array($r, ['facility_manager', 'admin'], true);
    $admin = $r === 'admin';
    $current = request()->route()?->getName() ?? '';
@endphp

<li><a href="{{ route('dashboard') }}" class="{{ $current === 'dashboard' ? 'active' : '' }}">Beranda</a></li>

@if ($service)
    <li><a href="{{ route('surat.index') }}" class="{{ str_starts_with($current, 'surat') ? 'active' : '' }}">Surat Akademik</a></li>
    <li><a href="{{ route('pemesanan') }}" class="{{ str_starts_with($current, 'pemesanan') ? 'active' : '' }}">Pemesanan Ruang</a></li>
    <li><a href="{{ route('pengaduan.index') }}" class="{{ str_starts_with($current, 'pengaduan') ? 'active' : '' }}">Pengaduan</a></li>
@endif

@if ($adminOffice)
    <li><a href="{{ route('antrean.surat') }}" class="{{ str_starts_with($current, 'antrean.surat') ? 'active' : '' }}">Antrean Surat</a></li>
@endif

@if ($facility)
    <li><a href="{{ route('antrean.pemesanan') }}" class="{{ str_starts_with($current, 'antrean.pemesanan') ? 'active' : '' }}">Persetujuan Ruang</a></li>
    <li><a href="{{ route('admin.ruang') }}" class="{{ str_starts_with($current, 'admin.ruang') || str_starts_with($current, 'admin.kategori') || str_starts_with($current, 'admin.sesi') ? 'active' : '' }}">Ruang dan Sesi</a></li>
    <li><a href="{{ route('pengaduan.index') }}" class="{{ str_starts_with($current, 'pengaduan') ? 'active' : '' }}">Pengaduan</a></li>
@endif

<li><a href="{{ route('pengumuman') }}" class="{{ str_starts_with($current, 'pengumuman') ? 'active' : '' }}">Pengumuman</a></li>

@if ($adminOffice || $facility)
    <li><a href="{{ route('admin.laporan') }}" class="{{ str_starts_with($current, 'admin.laporan') ? 'active' : '' }}">Laporan</a></li>
@endif

@if ($adminOffice)
    <li><a href="{{ route('pengumuman.kelola') }}" class="{{ $current === 'pengumuman.kelola' ? 'active' : '' }}">Kelola Pengumuman</a></li>
@endif

@if ($admin)
    <li><a href="{{ route('admin.pengguna.index') }}" class="{{ str_starts_with($current, 'admin.pengguna') ? 'active' : '' }}">Pengguna dan Peran</a></li>
    <li><a href="{{ route('admin.impor') }}" class="{{ str_starts_with($current, 'admin.impor') ? 'active' : '' }}">Impor Data</a></li>
@endif

<li><a href="{{ route('notifikasi') }}" class="{{ $current === 'notifikasi' ? 'active' : '' }}">Notifikasi</a></li>
<li><a href="{{ route('profil') }}" class="{{ $current === 'profil' ? 'active' : '' }}">Profil</a></li>
