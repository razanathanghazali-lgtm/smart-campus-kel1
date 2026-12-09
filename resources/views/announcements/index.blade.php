@extends('layouts.app')
@section('title', 'Pengumuman')

@section('content')
<div class="stack">
    @forelse ($announcements as $a)
        <div class="card">
            <div class="row between"><strong>{{ $a->title }}</strong><span class="badge">{{ $a->scopeLabel() }}</span></div>
            <div class="muted" style="font-size:12px">
                {{ $a->published_at?->format('d-m-Y') }}@if($a->expires_at) — kedaluwarsa {{ $a->expires_at->format('d-m-Y') }}@endif
            </div>
            <p style="margin:8px 0 0">{{ $a->body }}</p>
        </div>
    @empty
        <p class="muted">Tidak ada pengumuman untuk Anda.</p>
    @endforelse
</div>
{{ $announcements->links() }}
@endsection
