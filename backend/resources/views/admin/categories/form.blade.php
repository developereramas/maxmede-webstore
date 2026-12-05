@extends('admin.layouts.app')

@section('title', $category->exists ? 'Edit Kategori' : 'Tambah Kategori')

@section('content')
    <div class="row">
        <div class="col-sm-8 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $category->exists ? 'Edit Kategori' : 'Tambah Kategori' }}</h5></div>

                    <form method="POST" enctype="multipart/form-data" class="theme-form theme-form-2 mega-form"
                        action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
                        @csrf
                        @if ($category->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Nama *</label>
                            <div class="col-sm-9"><input class="form-control" name="name" value="{{ old('name', $category->name) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Slug</label>
                            <div class="col-sm-9"><input class="form-control" name="slug" value="{{ old('slug', $category->slug) }}" placeholder="Otomatis dari nama bila kosong"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Kategori Induk</label>
                            <div class="col-sm-9">
                                <select class="form-select" name="parent_id">
                                    <option value="">- Kategori utama -</option>
                                    @foreach ($parents as $p)
                                        <option value="{{ $p->id }}" @selected(old('parent_id', $category->parent_id) == $p->id)>{{ $p->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="mb-4 row">
                            <label class="form-label-title col-sm-3 mb-0">Deskripsi</label>
                            <div class="col-sm-9"><textarea class="form-control" name="description" rows="3">{{ old('description', $category->description) }}</textarea></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Urutan</label>
                            <div class="col-sm-9"><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}"></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Gambar / Ikon</label>
                            <div class="col-sm-9">
                                @if ($category->image)
                                    <div class="gallery-thumb"><img src="{{ $category->imageUrl() }}" alt=""></div>
                                @endif
                                <input type="file" class="form-control form-choose" name="image" accept="image/*">
                            </div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.categories.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
