@extends('layouts.app')
@section('title','Riwayat absen')
@section('actions')
    @include('partials.export')
@endsection
@section('content')
@include('admin.filters')
<div class="card shadow-sm">
    <div class="card-header font-weight-bold">{{ $records->total() }} catatan presensi</div>
    @include('partials.presensi',['showEmployee'=>true])
    @if($records->hasPages())
        <div class="card-footer">{{ $records->links('pagination::bootstrap-4') }}</div>
    @endif
</div>
@endsection
