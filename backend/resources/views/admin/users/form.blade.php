@extends('admin.layouts.app')

@section('title', $user->exists ? 'Edit User' : 'Tambah User')

@section('content')
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $user->exists ? 'Edit User' : 'Tambah User' }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form"
                        action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
                        @csrf
                        @if ($user->exists) @method('PUT') @endif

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
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Role *</label>
                            <div class="col-sm-9">
                                <select class="form-select" name="role">
                                    @foreach (\App\Models\User::ROLES as $k => $v)
                                        <option value="{{ $k }}" @selected(old('role', $user->role) === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                                <small class="text-muted">Admin: akses penuh. Staff: produk, kategori, brand, pesanan, ulasan. Customer: tidak bisa masuk backend.</small>
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Password {{ $user->exists ? '' : '*' }}</label>
                            <div class="col-sm-9">
                                <input type="password" class="form-control" name="password" autocomplete="new-password" @required(! $user->exists)>
                                @if ($user->exists)<small class="text-muted">Kosongkan bila tidak diubah.</small>@endif
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Ulangi Password</label>
                            <div class="col-sm-9"><input type="password" class="form-control" name="password_confirmation" autocomplete="new-password"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Foto</label>
                            <div class="col-sm-9">
                                @if ($user->avatar)
                                    <div class="gallery-thumb"><img src="{{ $user->avatarUrl() }}" alt=""></div>
                                @endif
                                <input type="file" class="form-control form-choose" name="avatar" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
