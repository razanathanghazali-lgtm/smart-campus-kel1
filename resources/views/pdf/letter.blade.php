<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><title>Surat {{ $letter->letter_number }}</title>
<style>
    body { font-family: DejaVu Sans, Arial, sans-serif; color:#1c2430; font-size:12px; }
    .kop { text-align:center; border-bottom:3px solid #2f4f5f; padding-bottom:8px; margin-bottom:16px; }
    .kop h1 { font-size:18px; margin:0; color:#2f4f5f; }
    table { width:100%; border-collapse:collapse; margin:12px 0; }
    td { padding:4px 6px; vertical-align:top; }
    .num { width:120px; }
    .sign { margin-top:48px; text-align:right; }
</style></head>
<body>
    <div class="kop">
        <h1>UNIVERSITAS CAKRAWALA DIGITAL</h1>
        <div>Smart Campus Integrated Service Platform</div>
    </div>

    <p><strong>Nomor:</strong> {{ $letter->letter_number }}<br>
       <strong>Tanggal terbit:</strong> {{ optional($letter->processed_at ?? $letter->created_at)->format('d-m-Y') }}</p>

    <h2>{{ strtoupper($letter->letterType?->name ?? 'SURAT') }}</h2>

    <p>Yang bertanda tangan di bawah ini menerangkan bahwa:</p>
    <table>
        <tr><td class="num">Nama</td><td>: {{ $letter->user?->name }}</td></tr>
        <tr><td>NIM / NIP</td><td>: {{ $letter->user?->nim_nip }}</td></tr>
        <tr><td>Fakultas</td><td>: {{ $letter->user?->faculty?->name ?? '-' }}</td></tr>
        <tr><td>Program studi</td><td>: {{ $letter->user?->studyProgram?->name ?? '-' }}</td></tr>
        <tr><td>Status akademik</td><td>: {{ $letter->user?->academic_status ?? '-' }}</td></tr>
    </table>

    <p><strong>Keperluan:</strong> {{ $letter->purpose }}</p>
    <p>Surat ini diterbitkan oleh sistem setelah disetujui petugas. Tanda tangan berupa teks nama pejabat (bukan tanda tangan digital).</p>

    <div class="sign">
        <p>Universitas Cakrawala Digital, {{ now()->format('d-m-Y') }}<br>
        Petugas yang menyetujui,</p>
        <br><br><br>
        <strong>{{ $letter->approvedBy?->name ?? 'Petugas Administrasi' }}</strong>
    </div>
</body>
</html>
