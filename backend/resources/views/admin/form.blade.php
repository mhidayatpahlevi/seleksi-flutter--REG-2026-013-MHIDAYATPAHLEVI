@extends('layouts.app')
@section('title', $employee ? 'Ubah pegawai' : 'Tambah pegawai')
@section('content')
<form class="card shadow-sm" method="post" action="{{ $employee ? route('pegawai.update',$employee->id) : route('pegawai.store') }}">
    @csrf
    @if($employee) @method('PUT') @endif
    <div class="card-body">
        <h2 class="h6 text-primary font-weight-bold mb-3">Data kepegawaian</h2>
        <div class="row">
            @foreach(['nama'=>['Nama lengkap',150],'nip'=>['NIP',30],'jabatan'=>['Jabatan',100]] as $key=>[$label,$limit])
                <div class="form-group col-md-6">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $key }}" name="{{ $key }}" maxlength="{{ $limit }}" required
                        value="{{ old($key,$employee?->$key) }}">
                </div>
            @endforeach
            <div class="form-group col-md-6">
                <label for="unit_id">Unit kerja</label>
                <select class="custom-select" name="unit_id" id="unit_id">
                    @foreach($units as $id=>$name)
                        <option value="{{ $id }}" @selected(old('unit_id',$employee?->unit_kerja_id ?? request('unit_id')) == $id)>{{ $name }}</option>
                    @endforeach
                    <option value="" @selected(!old('unit_id',$employee?->unit_kerja_id ?? request('unit_id')))>Tambah unit baru…</option>
                </select>
                <label class="mt-2" for="unit">Nama unit baru</label>
                <input class="form-control" id="unit" name="unit" maxlength="150" value="{{ old('unit') }}">
            </div>
        </div>
        <hr>
        <h2 class="h6 text-primary font-weight-bold mb-3">Akun login</h2>
        <div class="form-group">
            <label for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" required value="{{ old('email',$employee?->email) }}">
        </div>
        <div class="row">
            @foreach(['password'=>'Kata sandi','password_confirmation'=>'Konfirmasi kata sandi'] as $key=>$label)
                <div class="form-group col-md-6">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input class="form-control" id="{{ $key }}" name="{{ $key }}" type="password" autocomplete="new-password" minlength="12" maxlength="72" @required(!$employee)>
                </div>
            @endforeach
        </div>
        <small>Minimal 12 karakter. {{ $employee ? 'Kosongkan kedua kolom untuk mempertahankan kata sandi lama.' : '' }}</small>
    </div>
    <div class="card-footer text-right">
        <a class="btn btn-link" href="{{ route('pegawai.index') }}">Batal</a>
        <button class="btn btn-primary">Simpan pegawai</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $('#unit_id').on('change', function () {
        const create = !this.value;
        $('label[for="unit"], #unit').toggle(create);
        $('#unit').prop('required', create).prop('disabled', !create);
    }).trigger('change');
</script>
@endpush
