@extends('admin.layouts.app')

@section('title', $brand->exists ? 'Edit Brand' : 'Tambah Brand')

@section('content')
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $brand->exists ? 'Edit Brand' : 'Tambah Brand' }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form"
                        action="{{ $brand->exists ? route('admin.brands.update', $brand) : route('admin.brands.store') }}">
                        @csrf
                        @if ($brand->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Nama *</label>
                            <div class="col-sm-9"><input class="form-control" name="name" value="{{ old('name', $brand->name) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Slug</label>
                            <div class="col-sm-9"><input class="form-control" name="slug" value="{{ old('slug', $brand->slug) }}" placeholder="Otomatis dari nama bila kosong"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Logo</label>
                            <div class="col-sm-9">
                                @if ($brand->logo)
                                    <div class="gallery-thumb"><img src="{{ $brand->logoUrl() }}" alt=""></div>
                                @endif
                                <input type="file" class="form-control form-choose" name="logo" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $brand->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.brands.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
