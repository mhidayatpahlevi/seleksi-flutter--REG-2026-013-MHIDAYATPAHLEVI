@extends('layouts.app')
@section('title','Jam kerja')
@section('content')
<form class="card shadow-sm" method="post" action="{{ route('admin.jam.update') }}">
    @csrf
    @method('PUT')
    <div class="card-header font-weight-bold">Jadwal semua unit kerja (WIB)</div>
    <div class="card-body">
        <div class="row">
            @foreach(['masuk'=>'Jam masuk','pulang'=>'Jam pulang','toleransi'=>'Toleransi masuk (menit)'] as $key=>$label)
                <div class="col-md-4 form-group">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $key }}" name="{{ $key }}" required
                        @if($key === 'toleransi') type="number" min="0" max="1439" @else type="time" @endif
                        value="{{ old($key,substr((string)$jadwal->$key,0,5)) }}">
                </div>
            @endforeach
        </div>
        <p id="preview" class="text-primary font-weight-bold"></p>
        <p class="mb-0">Jadwal berlaku untuk presensi masuk berikutnya. Pulang sebelum jadwal tetap dicatat dan ditandai sebagai pulang awal.</p>
    </div>
    <div class="card-footer text-right"><button class="btn btn-primary">Simpan jam kerja</button></div>
</form>
@endsection
@push('scripts')
<script>
    function previewSchedule() {
        const start = document.getElementById('masuk').valueAsNumber / 60000;
        const limit = start + document.getElementById('toleransi').valueAsNumber;
        const end = document.getElementById('pulang').valueAsNumber / 60000;
        document.getElementById('preview').textContent = Number.isInteger(limit) && limit >= start && limit < end
            ? 'Batas masuk tepat waktu hingga ' + new Date(limit * 60000).toISOString().slice(11,16) + ' WIB.'
            : 'Periksa urutan jam kerja dan toleransi.';
    }
    document.querySelectorAll('input.form-control').forEach(input => input.addEventListener('input', previewSchedule));
    previewSchedule();
</script>
@endpush
