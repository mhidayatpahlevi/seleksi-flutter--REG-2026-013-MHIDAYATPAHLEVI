@extends('layouts.app')
@section('title','Rekap presensi bulanan')
@section('actions')
    @include('partials.export')
@endsection
@section('content')
@include('admin.filters')
<div class="card shadow-sm">
    <div class="card-header font-weight-bold">{{ \Illuminate\Support\Carbon::parse($bulan.'-01')->locale('id')->isoFormat('MMMM YYYY') }} · {{ $rows->total() }} pegawai</div>
    <div class="table-responsive">
        <table class="table table-hover text-gray-800 text-nowrap mb-0">
            <thead><tr><th>Pegawai</th><th>Unit kerja</th><th>Hadir</th><th>Terlambat</th><th>Lengkap</th><th>Tanpa jam pulang</th><th>Pulang awal</th></tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td><a href="{{ route('admin.riwayat',['bulan'=>$bulan,'q'=>$row->nip]) }}">{{ $row->nama }}</a><small class="d-block">{{ $row->nip }}</small></td>
                        <td>{{ $row->nama_unit }}</td>
                        <td>{{ $row->hadir ?? 0 }}</td>
                        <td>{{ $row->terlambat ?? 0 }}</td>
                        <td>{{ $row->lengkap ?? 0 }}</td>
                        <td>{{ ($row->hadir ?? 0) - ($row->lengkap ?? 0) }}</td>
                        <td>{{ $row->awal ?? 0 }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4">Tidak ada pegawai yang sesuai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">
        <small>Hitungan dalam hari. Hadir termasuk terlambat. Presensi lengkap memiliki jam masuk dan pulang. Unit mengikuti penempatan saat ini.</small>
        @if($rows->hasPages()) {{ $rows->links('pagination::bootstrap-4') }} @endif
    </div>
</div>
@endsection
