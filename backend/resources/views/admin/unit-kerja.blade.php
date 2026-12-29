@extends('layouts.app')
@section('title', 'Unit kerja')
@section('actions')
<button class="btn btn-primary" data-toggle="collapse" data-target="#unitForm" aria-controls="unitForm" aria-expanded="{{ $errors->has('nama_unit') ? 'true' : 'false' }}">
    <i class="fas fa-plus mr-2"></i>Tambah unit kerja
</button>
@endsection
@section('content')
<div class="collapse @error('nama_unit') show @enderror" id="unitForm">
    <form class="card card-body shadow-sm mb-3" method="post" action="{{ route('admin.unit.store') }}">
        @csrf
        <label for="nama_unit">Nama unit kerja</label>
        <div class="d-flex flex-wrap">
            <input id="nama_unit" class="form-control col-md-8 mr-md-2 mb-2" name="nama_unit" value="{{ old('nama_unit') }}" maxlength="150" required>
            <button class="btn btn-primary mb-2">Simpan</button>
        </div>
    </form>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover text-gray-800 mb-0">
            <thead class="bg-light"><tr><th>Nama unit kerja</th><th><span class="d-none d-md-inline">Jumlah </span>Pegawai</th><th>Aksi</th></tr></thead>
            <tbody>
                @forelse($units as $unit)
                    <tr>
                        <td class="text-break"><a href="{{ route('pegawai.index',['unit_id'=>$unit->id]) }}">{{ $unit->nama_unit }}</a></td>
                        <td>{{ $unit->jumlah }}</td>
                        <td><a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('pegawai.create',['unit_id'=>$unit->id]) }}" aria-label="Tambah pegawai"><i class="fas fa-user-plus"></i><span class="d-none d-md-inline"> Tambah pegawai</span></a>
                            <a class="btn btn-sm btn-light" href="{{ route('admin.unit.edit',$unit->id) }}">Ubah</a>
                            @if(!$unit->jumlah)
                                <form class="d-inline" action="{{ route('admin.unit.destroy',$unit->id) }}" method="post" data-confirm="Hapus unit kerja?" data-detail="{{ $unit->nama_unit }} akan dihapus permanen." data-action="Ya, hapus" data-destructive="true">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center py-5">Belum ada unit kerja.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($units->hasPages())
        <div class="card-footer">{{ $units->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
