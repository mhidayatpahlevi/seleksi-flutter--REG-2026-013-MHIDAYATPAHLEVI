@extends('layouts.app')
@section('title','Absen NIP')
@section('content')
<main class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="card border-0 shadow-lg w-100" style="max-width:500px">
        <div class="card-body p-4 p-md-5">
            <div class="text-primary font-weight-bold mb-4"><i class="fas fa-fingerprint mr-2"></i>E-Presensi</div>
            <h1 class="h4">Absen dengan NIP</h1>
            <p class="text-muted">{{ now('Asia/Jakarta')->locale('id')->isoFormat('dddd, D MMMM YYYY') }}</p>
            <form method="post" action="{{ route('absen.simpan') }}" id="absen" autocomplete="off">
                @csrf
                <label for="nip">Nomor Induk Pegawai</label>
                <input id="nip" name="nip" class="form-control form-control-lg" placeholder="Masukkan NIP" maxlength="30" required autofocus>
                <div id="pesan" class="mt-3" role="status"></div>
                <div id="profil" hidden>
                    <dl class="border-top mt-3 pt-3 text-break">
                        <dt>Nama</dt><dd id="nama"></dd>
                        <dt>Jabatan</dt><dd id="jabatan"></dd>
                        <dt>Unit kerja</dt><dd id="unit"></dd>
                    </dl>
                    <button id="catat" class="btn btn-primary btn-block btn-lg" disabled></button>
                </div>
            </form>
        </div>
        <form method="post" action="{{ route('absen.tutup') }}" class="card-footer text-center">
            @csrf
            <button class="btn btn-link text-secondary btn-sm">Tutup mode absen</button>
        </form>
    </div>
</main>
@endsection
@push('scripts')
<script>
(() => {
    const field = document.getElementById('nip');
    const form = document.getElementById('absen');
    const button = document.getElementById('catat');
    const profile = document.getElementById('profil');
    const message = document.getElementById('pesan');
    let timer, lookup, selected;
    function clearProfile() {
        clearTimeout(timer);
        lookup?.abort();
        selected = null;
        profile.hidden = true;
        button.disabled = true;
        for (const key of ['nama','jabatan','unit']) document.getElementById(key).textContent = '';
        message.textContent = '';
        message.className = 'mt-3';
    }
    function reset() {
        clearProfile();
        field.value = '';
        field.focus();
    }
    async function post(url, data, signal) {
        const controller = new AbortController();
        signal?.addEventListener('abort', () => controller.abort(), {once:true});
        const timeout = setTimeout(() => controller.abort(), 15000);
        let response, result;
        try {
            response = await fetch(url, {
                method: 'POST', signal: controller.signal,
                headers: {'Content-Type':'application/json', Accept:'application/json','X-CSRF-TOKEN':form.elements._token.value},
                body: JSON.stringify(data)
            });
            result = await response.json();
        } catch {
            throw new Error(data.aksi
                ? 'Hasil absen belum diketahui. Masukkan ulang NIP untuk memeriksa status.'
                : 'Data tidak dapat dimuat. Periksa koneksi dan coba lagi.');
        } finally {
            clearTimeout(timeout);
        }
        if (!response.ok) throw new Error(response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebentar.' :
            response.status === 419 ? 'Sesi habis. Muat ulang halaman.' :
            [403,404,409].includes(response.status) ? result.message : data.aksi ? 'Hasil absen belum diketahui. Masukkan ulang NIP untuk memeriksa status.' : 'Gagal memuat data pegawai.');
        return result;
    }
    field.addEventListener('input', () => {
        clearProfile();
        const nip = field.value.trim();
        if (!nip) return;
        timer = setTimeout(async () => {
            lookup = new AbortController();
            const signal = lookup.signal;
            message.textContent = 'Mencari pegawai…';
            try {
                const data = await post(@json(route('absen.cari')), {nip}, signal);
                if (signal.aborted) return;
                for (const key of ['nama','jabatan','unit']) document.getElementById(key).textContent = data[key];
                message.textContent = data.aksi === 'masuk' ? 'Belum absen masuk hari ini.'
                    : data.aksi === 'pulang' ? 'Sudah absen masuk. Belum absen pulang.'
                    : 'Absen masuk dan pulang hari ini sudah lengkap.';
                profile.hidden = false;
                button.hidden = !data.aksi;
                button.disabled = !data.aksi;
                button.textContent = data.aksi === 'masuk' ? 'Absen masuk' : 'Absen pulang';
                selected = {nip, tanggal:data.tanggal, aksi:data.aksi};
            } catch (error) {
                if (signal.aborted) return;
                message.textContent = error.message;
            }
            timer = setTimeout(reset, 30000);
        }, 550);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (!selected?.aksi || button.disabled) return;
        clearTimeout(timer);
        button.disabled = true;
        field.readOnly = true;
        let notification;
        try {
            const result = await post(form.action, selected);
            notification = {icon: 'success', titleText: 'Presensi berhasil', text: result.message, timer: 3000};
        } catch (error) {
            notification = {icon: 'error', titleText: 'Presensi belum dikonfirmasi', text: error.message, timer: 15000};
        }
        reset();
        field.readOnly = false;
        await portalAlert.fire({...notification, timerProgressBar: true, returnFocus: false});
        field.focus();
    });
    window.addEventListener('pageshow',reset);
})();
</script>
@endpush
