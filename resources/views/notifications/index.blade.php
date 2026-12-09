@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<div class="row between" style="margin-bottom:16px">
    <div class="filters" style="margin:0">
        <a class="btn secondary {{ $filter==='semua'?'active':'' }}" href="{{ route('notifikasi',['filter'=>'semua']) }}">Semua</a>
        <a class="btn secondary {{ $filter==='belum-dibaca'?'active':'' }}" href="{{ route('notifikasi',['filter'=>'belum-dibaca']) }}">Belum dibaca ({{ $unreadCount }})</a>
    </div>
    <form method="POST" action="{{ route('notifikasi.read-all') }}">@csrf<button class="btn secondary">Tandai semua dibaca</button></form>
</div>

<ul class="notif-list">
    @forelse ($notifications as $n)
        <li class="{{ $n->is_read ? '' : 'unread' }}">
            <div class="row between">
                <div>
                    @if (!$n->is_read)<span class="new">Baru</span>@endif
                    <strong>{{ $n->title }}</strong>
                    <div class="muted" style="font-size:12px">{{ $n->type }}</div>
                </div>
                <span class="muted" style="font-size:12px">{{ $n->created_at->diffForHumans() }}</span>
            </div>
            <p style="margin:8px 0">{{ $n->message }}</p>
            @if (!$n->is_read)
                <form method="POST" action="{{ route('notifikasi.read', $n) }}" style="display:inline">@csrf<button class="btn secondary">Tandai dibaca</button></form>
            @endif
        </li>
    @empty
        <li class="muted">Tidak ada notifikasi.</li>
    @endforelse
</ul>
{{ $notifications->links() }}
@endsection
