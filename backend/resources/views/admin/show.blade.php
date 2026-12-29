@extends('layouts.app')
@section('title', $employee->nama)
@section('actions')
<a class="btn btn-primary" href="{{ route('pegawai.edit',$employee->id) }}">Ubah pegawai</a>
@endsection
@section('content')
<dl class="card card-body shadow-sm mb-4">
    @foreach(['NIP'=>$employee->nip,'Email'=>$employee->email,'Jabatan'=>$employee->jabatan,'Unit kerja'=>$employee->nama_unit] as $label=>$value)
        <dt>{{ $label }}</dt><dd class="text-break">{{ $value }}</dd>
    @endforeach
</dl>
<div class="card shadow-sm mb-4">
    <h2 class="card-header h6 font-weight-bold">10 presensi terakhir</h2>
    @include('partials.presensi')
</div>
<div class="d-flex justify-content-between flex-wrap">
    <a class="btn btn-light" href="{{ route('pegawai.index') }}">Kembali</a>
    @if($records->isEmpty())
        <form method="post" action="{{ route('pegawai.destroy',$employee->id) }}" data-confirm="Hapus pegawai?" data-detail="Data pegawai dan akun login akan dihapus permanen." data-action="Ya, hapus" data-destructive="true">
            @csrf
            @method('DELETE')
            <button class="btn btn-outline-danger">Hapus pegawai</button>
        </form>
    @else
        <small>Pegawai dengan riwayat presensi tidak dapat dihapus.</small>
    @endif
</div>
@endsection
