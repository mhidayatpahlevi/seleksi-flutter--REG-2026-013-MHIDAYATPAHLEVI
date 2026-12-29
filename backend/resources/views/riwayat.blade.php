@extends('layouts.app')
@section('title', 'Riwayat presensi')
@section('actions')
    @include('partials.export')
@endsection
@section('content')
<div class="card shadow-sm">
    <form action="{{ route('riwayat') }}" class="card-header d-flex align-items-center flex-wrap">
        <label for="bulan" class="mr-3 my-1">Bulan</label>
        <input type="month" name="bulan" id="bulan" class="form-control w-auto mr-2 my-1" value="{{ $bulan }}" required>
        <button class="btn btn-primary my-1">Tampilkan</button>
        @error('bulan') <span class="text-danger">{{ $message }}</span> @enderror
    </form>
    @include('partials.presensi')
</div>
@endsection
