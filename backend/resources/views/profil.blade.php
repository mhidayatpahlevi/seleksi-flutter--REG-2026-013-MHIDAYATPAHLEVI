@extends('layouts.app')
@section('title', 'Profil pegawai')
@section('content')
<div class="card shadow-sm">
    <dl class="card-body row mb-0">
        @foreach(['Nama'=>$pegawai->nama,'NIP'=>$pegawai->nip,'Email'=>auth()->user()->email,'Jabatan'=>$pegawai->jabatan,'Unit kerja'=>$pegawai->nama_unit] as $label=>$value)
            <dt class="col-md-3">{{ $label }}</dt>
            <dd class="col-md-9 text-break">{{ $value }}</dd>
        @endforeach
    </dl>
</div>
@endsection
