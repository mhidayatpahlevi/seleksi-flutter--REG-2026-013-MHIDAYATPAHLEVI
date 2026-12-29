@extends('layouts.app')
@section('title', 'Data pegawai')
@section('actions')
<a class="btn btn-primary shadow-sm" href="{{ route('pegawai.create', request()->only('unit_id')) }}"><i class="fas fa-plus mr-2"></i>Tambah pegawai</a>
@endsection
@section('content')
@include('admin.filters')
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover text-gray-800 mb-0 text-nowrap">
            <thead><tr><th>Pegawai</th><th>Unit kerja</th><th>Jabatan</th><th>Presensi hari ini</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><a class="font-weight-bold" href="{{ route('pegawai.show',$row->id) }}">{{ $row->nama }}</a><small class="d-block">NIP {{ $row->nip }}</small></td>
                    <td>{{ $row->nama_unit }}</td><td>{{ $row->jabatan }}</td>
                    <td>{{ $row->jam_masuk ? ucfirst($row->status).($row->jam_pulang ? ' · Sudah pulang' : '') : 'Belum masuk' }}</td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('pegawai.edit',$row->id) }}">Ubah</a>
                        <a class="btn btn-sm btn-light" href="{{ route('pegawai.show',$row->id) }}">Detail</a>
                    </td>
                </tr>
            @empty
                <tr><td class="text-center py-5" colspan="5">{{ request()->filled('q') || request()->filled('unit_id') ? 'Pegawai tidak ditemukan.' : 'Belum ada pegawai terdaftar.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($rows->hasPages()) <div class="card-footer">{{ $rows->links('pagination::bootstrap-4') }}</div> @endif
</div>
@endsection
