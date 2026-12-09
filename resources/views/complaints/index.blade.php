@extends('layouts.app')
@section('title', 'Pengaduan Fasilitas')

@section('content')
@php
    $cats = ['electric'=>'Listrik','ac'=>'AC','furniture'=>'Furnitur','network'=>'Jaringan','cleanliness'=>'Kebersihan','other'=>'Lainnya'];
    $statusLabels = ['reported'=>'Dilaporkan','in_progress'=>'Diproses','resolved'=>'Selesai','rejected'=>'Ditolak'];
@endphp

@if (auth()->user()->isServiceUser())
<div class="card" style="max-width:560px;margin-bottom:24px">
    <h2>Lapor kerusakan</h2>
    <form method="POST" action="{{ route('pengaduan.store') }}" enctype="multipart/form-data" id="complaint-form">
        @csrf
        <div class="field">
            <label for="category">Kategori</label>
            <select id="category" name="category" required>
                <option value="">Pilih kategori</option>
                @foreach ($cats as $k=>$v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="facility_id">Lokasi (ruang)</label>
            <select id="facility_id" name="facility_id" required>
                <option value="">Pilih ruang</option>
                @foreach ($facilities as $f)<option value="{{ $f->id }}">{{ $f->name }}</option>@endforeach
            </select>
        </div>
        <div class="field">
            <label for="description">Deskripsi</label>
            <textarea id="description" name="description" maxlength="500" required placeholder="Jelaskan kerusakan yang terjadi"></textarea>
            <div class="counter" id="desc-counter">0 / 500</div>
        </div>
        <div class="field">
            <label for="photo">Foto kerusakan (JPG/PNG, maks. 2 MB)</label>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png">
            <span class="error" id="photo-error"></span>
        </div>
        <button class="btn" type="submit" id="complaint-submit">Kirim laporan</button>
    </form>
</div>
@endif

<h2>{{ $canManage ? 'Semua laporan' : 'Laporan saya' }}</h2>
<div class="filters">
    <a class="btn secondary {{ !$status?'active':'' }}" href="{{ route('pengaduan.index') }}">Semua</a>
    @foreach ($statusLabels as $k=>$v)
        <a class="btn secondary {{ $status===$k?'active':'' }}" href="{{ route('pengaduan.index',['status'=>$k]) }}">{{ $v }}</a>
    @endforeach
</div>
<div class="table-wrap"><table class="data">
    <thead><tr><th>Kategori</th><th>Lokasi</th><th>Deskripsi</th><th>Status</th><th>Terakhir</th><th>Aksi</th></tr></thead>
    <tbody>
    @forelse ($complaints as $c)
        <tr>
            <td>{{ $cats[$c->category] ?? $c->category }}</td>
            <td>{{ $c->facility?->name }}</td>
            <td><a href="{{ route('pengaduan.show', $c) }}">{{ \Illuminate\Support\Str::limit($c->description,60) }}</a> @if($c->photo_path)<span class="badge manual">foto</span>@endif</td>
            <td><span class="badge status-{{ $c->status }}">{{ $statusLabels[$c->status] ?? $c->status }}</span></td>
            <td>{{ $c->updated_at->format('d-m-Y') }}</td>
            <td><a class="btn secondary" href="{{ route('pengaduan.show', $c) }}">Buka</a></td>
        </tr>
    @empty<tr><td colspan="6" class="muted">Belum ada laporan.</td></tr>@endforelse
    </tbody>
</table></div>
{{ $complaints->links() }}

@push('scripts')
<script>
(function(){
    var d=document.getElementById('description'); var c=document.getElementById('desc-counter');
    if(d){d.addEventListener('input',function(){c.textContent=d.value.length+' / 500';});}
    var photo=document.getElementById('photo'); var perr=document.getElementById('photo-error'); var submit=document.getElementById('complaint-submit');
    if(photo){
        photo.addEventListener('change',function(){
            perr.textContent=''; var f=photo.files[0]; if(!f) return;
            var okType=['image/jpeg','image/png'].indexOf(f.type)>=0;
            if(!okType){perr.textContent='Foto harus JPG/PNG.';submit.disabled=true;return;}
            if(f.size>2*1024*1024){perr.textContent='foto-ac.jpg: ukuran berkas melebihi 2 MB.';submit.disabled=true;return;}
            submit.disabled=false;
        });
    }
    var form=document.getElementById('complaint-form');
    if(form){form.addEventListener('submit',function(){submit.disabled=true;submit.textContent='Mengirim';});}
})();
</script>
@endpush
@endsection
