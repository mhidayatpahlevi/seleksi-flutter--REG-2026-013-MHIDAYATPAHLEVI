@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card border-0 shadow-lg overflow-hidden w-100" style="max-width:880px">
        <div class="row no-gutters">
            <div class="col-md-6 d-none d-md-flex align-items-center bg-light p-5">
                <img class="img-fluid" src="{{ asset('sbadmin2/img/undraw_posting_photo.svg') }}" alt="">
            </div>
            <div class="col-md-6 p-4 p-lg-5">
                <div class="text-primary font-weight-bold mb-4"><i class="fas fa-fingerprint mr-2"></i>E-Presensi</div>
                <h1 class="h4 mb-4">Masuk ke akun Anda</h1>
                <form method="post" action="{{ route('login.submit') }}">
                    @csrf
                    <label for="email">Email</label>
                    <input class="form-control mb-3" id="email" name="email" type="email" autocomplete="username" value="{{ old('email') }}" required>
                    <label for="password">Kata sandi</label>
                    <input class="form-control mb-4" id="password" name="password" type="password" autocomplete="current-password" required>
                    <button class="btn btn-primary btn-block">Masuk</button>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
