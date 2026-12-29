<form class="row align-items-end mb-3" method="get">
    @isset($bulan)
        <div class="col-lg-3 mb-2">
            <label for="bulan">Bulan</label>
            <input type="month" class="form-control" id="bulan" name="bulan" value="{{ $bulan }}" required>
        </div>
    @endisset
    <div class="col-lg-3 mb-2">
        <label for="unit_id">Unit kerja</label>
        <select class="custom-select" name="unit_id" id="unit_id">
            <option value="">Semua unit kerja</option>
            @foreach($units as $id=>$name)
                <option value="{{ $id }}" @selected(request('unit_id') == $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-lg-3 mb-2">
        <label for="q">Cari pegawai</label>
        <input class="form-control" type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Nama atau NIP">
    </div>
    <div class="col-lg-3 mb-2">
        <button class="btn btn-primary">Terapkan</button>
        <a class="btn btn-link" href="{{ url()->current() }}">Reset</a>
    </div>
</form>
