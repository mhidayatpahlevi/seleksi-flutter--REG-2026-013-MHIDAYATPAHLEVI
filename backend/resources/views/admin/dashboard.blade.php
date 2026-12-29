@extends('layouts.app')
@section('title', 'Dashboard admin')
@section('actions')
<a class="btn btn-primary shadow-sm" href="{{ route('pegawai.create', request()->only('unit_id')) }}"><i class="fas fa-plus mr-2"></i>Tambah pegawai</a>
@endsection
@section('content')
@include('admin.filters')
<div class="row">
    @foreach([['Total pegawai',$total,'users','primary'],['Hadir hari ini',$hadir,'user-check','success'],['Belum masuk',$total-$hadir,'clock','warning']] as [$label,$count,$icon,$color])
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-left-{{ $color }}">
                <div class="card-body d-flex justify-content-between align-items-center py-3">
                    <div>{{ $label }}<strong class="h4 font-weight-bold d-block mb-0">{{ $count }}</strong></div>
                    <i class="fas fa-{{ $icon }} fa-2x text-{{ $color }}"></i>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between flex-wrap">
        <strong>Presensi hari ini</strong>
        <a href="{{ route('admin.riwayat',request()->only('unit_id','q')) }}">Lihat riwayat</a>
    </div>
    @include('partials.presensi',['showEmployee'=>true])
</div>
@endsection
