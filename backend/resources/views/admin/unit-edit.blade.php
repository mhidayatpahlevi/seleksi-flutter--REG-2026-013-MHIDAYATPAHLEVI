@extends('layouts.app')
@section('title','Ubah unit kerja')
@section('content')
<form class="card card-body shadow-sm" method="post" action="{{ route('admin.unit.update',$unit->id) }}">
    @csrf
    @method('PUT')
    <label for="nama_unit">Nama unit kerja</label>
    <input class="form-control mb-3" id="nama_unit" name="nama_unit" maxlength="150" value="{{ old('nama_unit',$unit->nama_unit) }}" required>
    <div class="text-right">
        <a class="btn btn-link" href="{{ route('admin.unit.index') }}">Batal</a>
        <button class="btn btn-primary">Simpan perubahan</button>
    </div>
</form>
@endsection
