@extends('admin.layouts.app')

@section('title', 'Users')

@section('content')
    <div class="card card-table">
        <div class="card-body">
            <div class="title-header option-title d-sm-flex d-block">
                <h5>Semua User</h5>
                <form class="d-inline-flex align-items-center gap-2" method="GET">
                    <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Nama / email / HP">
                    <select name="role" class="form-select" onchange="this.form.submit()">
                        <option value="">Semua role</option>
                        @foreach (\App\Models\User::ROLES as $k => $v)
                            <option value="{{ $k }}" @selected(request('role') === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <a class="btn btn-solid text-nowrap" href="{{ route('admin.users.create') }}">Tambah User</a>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table all-package theme-table">
                    <thead><tr><th>Foto</th><th>Nama</th><th>Email</th><th>HP</th><th>Role</th><th>Pesanan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td><div class="table-image"><img src="{{ $user->avatarUrl() }}" class="img-fluid rounded-circle" alt=""></div></td>
                                <td>{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->phone ?: '-' }}</td>
                                <td><span class="badge {{ ['admin' => 'badge-light-danger', 'staff' => 'badge-light-info', 'customer' => 'badge-light-secondary'][$user->role] }}">{{ \App\Models\User::ROLES[$user->role] }}</span></td>
                                <td>{{ $user->orders_count }}</td>
                                <td><span class="badge {{ $user->is_active ? 'badge-light-success' : 'badge-light-danger' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                                <td>
                                    <ul>
                                        <li><a href="{{ route('admin.users.edit', $user) }}"><i class="ri-pencil-line"></i></a></li>
                                        @unless ($user->is(auth()->user()))
                                            <li><a href="#" class="btn-delete" data-url="{{ route('admin.users.destroy', $user) }}" data-text="Hapus user {{ $user->name }}?"><i class="ri-delete-bin-line"></i></a></li>
                                        @endunless
                                    </ul>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-muted py-4">Tidak ada user.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $users->links() }}
        </div>
    </div>
@endsection
