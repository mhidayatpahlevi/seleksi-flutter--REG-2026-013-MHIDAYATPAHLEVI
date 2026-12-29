<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<style>
@page { margin: 32pt; }
body { font: 9pt "DejaVu Sans"; color: #243757; }
h1 { font-size: 16pt; margin: 5pt 0 12pt; }
p { color: #506687; font-size: 8pt; }
table { width:100%; border-collapse:collapse; table-layout:fixed; }
th,td { padding:6pt 4pt; text-align:left; vertical-align:top; overflow-wrap:break-word; border-bottom:1px solid #dce4ef; }
th { background:#294c87; color:white; }
tr:nth-child(even) td { background:#f1f5fb; }
</style>
</head>
<body>
<p>E-PRESENSI &nbsp; / &nbsp; Dicetak {{ now('Asia/Jakarta')->format('d-m-Y H:i') }} WIB</p>
<h1>{{ $title }}</h1>
<table>
<thead><tr>
@foreach($headers as $label)
<th @if($loop->first) style="width:17%" @endif>{{ $label }}</th>
@endforeach
</tr></thead>
<tbody>
@forelse($rows as $row)
<tr>@foreach($row as $value)<td>{{ $value }}</td>@endforeach</tr>
@empty
<tr><td colspan="{{ count($headers) }}">Tidak ada data untuk filter yang dipilih.</td></tr>
@endforelse
</tbody>
</table>
@if($rekap)<p>Satuan hari. Hadir termasuk terlambat. Lengkap berarti jam masuk dan pulang tercatat.</p>@endif
</body>
</html>
