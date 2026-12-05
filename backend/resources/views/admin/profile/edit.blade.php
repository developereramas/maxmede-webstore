@extends('admin.layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>Profil Saya</h5></div>
                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.profile.update') }}" class="theme-form theme-form-2 mega-form">
                        @csrf
                        @method('PUT')
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Foto</label>
                            <div class="col-sm-9">
                                <div class="gallery-thumb"><img src="{{ $user->avatarUrl() }}" alt=""></div>
                                <input type="file" class="form-control form-choose" name="avatar" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Nama *</label>
                            <div class="col-sm-9"><input class="form-control" name="name" value="{{ old('name', $user->name) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Email *</label>
                            <div class="col-sm-9"><input type="email" class="form-control" name="email" value="{{ old('email', $user->email) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">No. HP</label>
                            <div class="col-sm-9"><input class="form-control" name="phone" value="{{ old('phone', $user->phone) }}"></div>
                        </div>

                        <div class="card-header-2 mt-4"><h5>Ganti Password</h5></div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Password Lama</label>
                            <div class="col-sm-9"><input type="password" class="form-control" name="current_password" autocomplete="current-password"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Password Baru</label>
                            <div class="col-sm-9"><input type="password" class="form-control" name="password" autocomplete="new-password"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Ulangi Password</label>
                            <div class="col-sm-9"><input type="password" class="form-control" name="password_confirmation" autocomplete="new-password"></div>
                        </div>
                        <div class="text-end"><button class="btn btn-theme d-inline-block">Simpan</button></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
