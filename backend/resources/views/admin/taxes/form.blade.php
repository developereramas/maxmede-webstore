@extends('admin.layouts.app')

@section('title', $tax->exists ? 'Edit Pajak' : 'Tambah Pajak')

@section('content')
    <div class="row">
        <div class="col-sm-6 m-auto">
            <div class="card">
                <div class="card-body">
                    <div class="card-header-2"><h5>{{ $tax->exists ? 'Edit Pajak' : 'Tambah Pajak' }}</h5></div>

                    <form method="POST" class="theme-form theme-form-2 mega-form"
                        action="{{ $tax->exists ? route('admin.taxes.update', $tax) : route('admin.taxes.store') }}">
                        @csrf
                        @if ($tax->exists) @method('PUT') @endif

                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Nama *</label>
                            <div class="col-sm-9"><input class="form-control" name="name" value="{{ old('name', $tax->name) }}" placeholder="PPN" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Tarif (%) *</label>
                            <div class="col-sm-9"><input type="number" step="0.01" min="0" max="100" class="form-control" name="rate" value="{{ old('rate', $tax->rate) }}" required></div>
                        </div>
                        <div class="mb-4 row align-items-center">
                            <label class="form-label-title col-sm-3 mb-0">Aktif</label>
                            <div class="col-sm-9">
                                <label class="switch"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $tax->is_active))><span class="switch-state"></span></label>
                            </div>
                        </div>
                        <div class="text-end">
                            <a href="{{ route('admin.taxes.index') }}" class="btn btn-outline-secondary">Batal</a>
                            <button class="btn btn-theme d-inline-block">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
