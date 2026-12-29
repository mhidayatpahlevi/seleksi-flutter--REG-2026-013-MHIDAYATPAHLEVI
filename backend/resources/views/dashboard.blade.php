@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="row">
    @foreach([
        ['Masuk hari ini', $hariIni?->jam_masuk, 'primary','sign-in-alt'],
        ['Pulang hari ini', $hariIni?->jam_pulang, 'success','sign-out-alt'],
        ['Hadir bulan ini', $jumlah.' hari', 'info','calendar-check']
    ] as [$label,$value,$color,$icon])
        <div class="col-lg-4 mb-4">
            <div class="card border-left-{{ $color }} shadow-sm">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-xs text-uppercase font-weight-bold text-{{ $color }} mb-1">{{ $label }}</div>
                        <div class="h5 font-weight-bold mb-0">{{ $loop->last ? $value : ($value ? \Illuminate\Support\Carbon::parse($value)->timezone('Asia/Jakarta')->format('H:i').' WIB' : 'Belum tercatat') }}</div>
                    </div>
                    <i class="fas fa-{{ $icon }} fa-2x text-gray-300"></i>
                </div>
            </div>
        </div>
    @endforeach
</div>
<div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between flex-wrap">
        <strong>Presensi terbaru</strong>
        <a href="{{ route('riwayat') }}">Lihat riwayat</a>
    </div>
    @include('partials.presensi')
</div>
@endsection
