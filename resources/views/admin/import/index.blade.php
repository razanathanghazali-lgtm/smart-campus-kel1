@extends('layouts.app')
@section('title', 'Impor Data')

@section('content')
<div class="card" style="max-width:520px">
    <h2>Impor data pengguna lama</h2>
    <p class="muted">CSV dengan kolom: name,email,nim_nip,nim_legacy,faculty,study_program,role,academic_status,last_login_at,password.
    NIM dinormalisasi; akun ganda dengan email sama digabung; kasus ambigu ditulis ke laporan.</p>
    <form method="POST" action="{{ route('admin.impor.store') }}" enctype="multipart/form-data">@csrf
        <div class="field"><label for="file">Berkas CSV</label><input type="file" id="file" name="file" accept=".csv,text/csv" required></div>
        <button class="btn" type="submit">Impor</button>
    </form>
    <p class="muted">Contoh berkas seed: <code>database/seeds/legacy_users.csv</code></p>
</div>

@if ($report)
    <h2>Laporan impor</h2>
    <div class="table-wrap"><table class="data"><tbody>
        <tr><th>Dinormalisasi</th><td>{{ $report['normalized'] }}</td></tr>
        <tr><th>Diimpor baru</th><td>{{ $report['imported'] }}</td></tr>
        <tr><th>Digabung (merged)</th><td>{{ $report['merged'] }}</td></tr>
        <tr><th>Perlu ditinjau</th><td>{{ count($report['review']) }}</td></tr>
    </tbody></table></div>
    @if (count($report['review']))
        <h3>Kasus perlu ditinjau (tidak digabung diam-diam)</h3>
        <ul>@foreach($report['review'] as $r)<li>{{ json_encode($r, JSON_UNESCAPED_UNICODE) }}</li>@endforeach</ul>
    @endif
@endif
@endsection
