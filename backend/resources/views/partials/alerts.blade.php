<script src="{{ asset('vendor/sweetalert2/sweetalert2.min.js') }}"></script>
<script>
    const portalAlert = Swal.mixin({
        confirmButtonColor: '#3557c5',
        confirmButtonText: 'Tutup',
        cancelButtonText: 'Batal',
        heightAuto: false,
    });

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const result = await portalAlert.fire({
                icon: 'warning',
                titleText: form.dataset.confirm,
                text: form.dataset.detail,
                confirmButtonText: form.dataset.action,
                confirmButtonColor: form.dataset.destructive ? '#c0392b' : '#3557c5',
                showCancelButton: true,
                focusCancel: true,
                reverseButtons: true,
            });
            if (result.isConfirmed) {
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    });

    @if($errors->any())
        portalAlert.fire({
            icon: 'error',
            titleText: 'Periksa kembali data Anda',
            text: {{ Js::from(implode(' ', $errors->all())) }},
        });
    @elseif(session('success'))
        portalAlert.fire({
            icon: 'success',
            titleText: 'Berhasil',
            text: {{ Js::from(session('success')) }},
            timer: 3000,
            timerProgressBar: true,
        });
    @endif
</script>
