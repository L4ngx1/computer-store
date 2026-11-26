@extends('admin.master')

@section('title', 'Quản lý Người dùng')

@section('content')
<div class="container-fluid mt-4">
    <div class="card admin-filter-card">
        <div class="card-body">
            <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-12">
                    <label for="userSearchInput" class="form-label">Tìm kiếm</label>
                    <div class="input-group">
                        <input type="text" id="userSearchInput" name="search" class="form-control" placeholder="Tìm tên, email, số điện thoại..." value="{{ is_string(request('search')) ? request('search') : '' }}">
                        <button class="btn btn-primary" type="submit">
                            <i class="bi bi-search me-1"></i> Tìm kiếm
                        </button>
                        @if (request('search'))
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-danger" title="Xóa tìm kiếm" aria-label="Xóa tìm kiếm">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="d-flex justify-content-end mb-3">
        <a data-admin-modal data-modal-title="Tạo người dùng mới" href="{{ route('admin.users.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tạo người dùng mới
        </a>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Tên</th>
                        <th>Email</th>
                        <th>Điện thoại</th>
                        <th>Vai trò</th>
                        <th>Trạng thái tài khoản</th>
                        <th>Hành động</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td>{{ $user->id }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar-circle bg-primary text-white rounded-circle me-2"
                                         style="width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1, 'UTF-8'), 'UTF-8') }}
                                    </div>
                                    <strong>{{ $user->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $user->email }}</td>
                            <td>{{ $user->phone ?? '-' }}</td>
                            <td>
                                <span class="badge {{ $user->isAdmin() ? 'bg-danger' : 'bg-info' }}">
                                    {{ $user->isAdmin() ? 'Admin' : 'Khách hàng' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge {{ $user->is_locked ? 'bg-secondary' : 'bg-success' }}">
                                    {{ $user->is_locked ? 'Đã khóa' : 'Hoạt động' }}
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a data-admin-modal data-modal-title="Chi tiết người dùng" href="{{ route('admin.users.show', $user->id) }}" class="btn btn-outline-primary" title="Xem chi tiết" aria-label="Xem {{ $user->name }}">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a data-admin-modal data-modal-title="Chỉnh sửa người dùng" href="{{ route('admin.users.edit', $user->id) }}" class="btn btn-outline-warning" title="Chỉnh sửa" aria-label="Sửa {{ $user->name }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-danger js-delete-user-btn"
                                            data-user-name="{{ $user->name }}"
                                            data-delete-action="{{ route('admin.users.destroy', $user->id) }}"
                                            title="Xóa" aria-label="Xóa {{ $user->name }}">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="bi bi-inbox"></i> Không có người dùng nào
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($users->hasPages())
        <div class="d-flex justify-content-center mt-4">
            {{ $users->links() }}
        </div>
    @endif
</div>

<!-- Single Shared Delete Modal outside .table-responsive -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteUserModalTitle">Xác nhận xóa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                Bạn chắc chắn muốn xóa người dùng <strong id="deleteUserNameText">này</strong>?
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <form id="deleteUserForm" action="" method="POST" class="d-inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Xóa</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.js-delete-user-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('deleteUserNameText').textContent = btn.dataset.userName || 'này';
            document.getElementById('deleteUserForm').action = btn.dataset.deleteAction || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('deleteUserModal')).show();
        });
    });
</script>
@endpush
