@extends('layouts.app')
@section('title', 'Pemesanan Ruang')

@section('content')
<div class="filters" id="booking-filters">
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category">
            <option value="">Semua</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" {{ (string)$category === (string)$c->id ? 'selected' : '' }}>{{ $c->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="date">Tanggal</label>
        <input type="date" id="date" name="date" value="{{ $date }}" min="{{ \Carbon\Carbon::today()->toDateString() }}"
               max="{{ \Carbon\Carbon::today()->addDays((int) config('campus.booking.max_days_ahead',30))->toDateString() }}">
    </div>
    <div class="field">
        <label for="capacity">Kapasitas min.</label>
        <input type="number" id="capacity" name="capacity" value="{{ $capacity }}" min="0" placeholder="0">
    </div>
    <button class="btn secondary" type="button" id="apply-filters">Terapkan</button>
    <a class="btn secondary" href="{{ route('pemesanan.riwayat') }}">Riwayat</a>
</div>
<p class="muted" id="availability-status" aria-live="polite"></p>

<div class="table-wrap">
    <table class="data" id="availability-table">
        <caption>Ruang (kapasitas) dan ketersediaan per sesi. Sel <strong>Terisi</strong> tidak dapat dipilih.</caption>
        <thead>
            <tr>
                <th>Ruang (kapasitas)</th>
                @foreach ($sessions as $s)
                    <th>{{ $s->name }}<br><small class="muted">{{ $s->timeRange() }}</small></th>
                @endforeach
            </tr>
        </thead>
        <tbody id="availability-body">
            @forelse ($facilities as $f)
                <tr>
                    <td>{{ $f->name }} ({{ $f->capacity }})<br><small class="muted">{{ $f->category?->name }}</small></td>
                    @foreach ($f->availability as $slot)
                        <td>
                            <button type="button" class="slot {{ $slot['taken'] ? 'taken' : '' }} {{ $slot['started'] ? 'started' : '' }}"
                                    data-facility="{{ $f->id }}" data-session="{{ $slot['session_id'] }}"
                                    data-facility-name="{{ $f->name }}" data-session-name="{{ $slot['name'] }}"
                                    @if (!$slot['available']) disabled @endif>
                                {{ $slot['taken'] ? 'Terisi' : ($slot['started'] ? 'Lewat' : 'Tersedia') }}
                            </button>
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($sessions)+1 }}" class="muted">Tidak ada ruang.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card" id="booking-form-card" style="margin-top:16px;max-width:560px">
    <h2>Ringkasan pemesanan</h2>
    <form method="POST" action="{{ route('pemesanan.store') }}" id="booking-form">
        @csrf
        <input type="hidden" name="facility_id" id="sel-facility">
        <input type="hidden" name="session_id" id="sel-session">
        <div class="field">
            <label>Ruang</label><div id="sel-facility-name" class="muted">—</div>
        </div>
        <div class="field">
            <label>Tanggal</label><div id="sel-date">{{ $date }}</div><input type="hidden" name="booking_date" id="sel-booking-date" value="{{ $date }}">
        </div>
        <div class="field">
            <label>Sesi</label><div id="sel-session-name" class="muted">—</div>
        </div>
        <div class="field">
            <label for="purpose">Keperluan</label>
            <input type="text" id="purpose" name="purpose" maxlength="255" required placeholder="Praktikum jaringan kelas C">
        </div>
        <p class="muted" id="category-note"></p>
        <button class="btn block" type="submit" id="book-submit" disabled>Ajukan pemesanan</button>
        <p class="muted" id="book-status" aria-live="polite"></p>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/booking.js') }}" defer></script>
@endpush
