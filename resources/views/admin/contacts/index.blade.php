@extends('admin.master')

@section('title', 'Tin nhắn liên hệ')

@section('content')
@php
    $statusMap = [
        'new' => ['Mới', 'danger'],
        'read' => ['Đã đọc', 'info'],
        'replied' => ['Đã phản hồi', 'success'],
    ];
@endphp

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <p class="text-uppercase text-muted small mb-1">Quản trị / Chăm sóc khách hàng</p>
        <h1 class="h3 mb-0">Hộp thư liên hệ</h1>
    </div>
    <span class="badge bg-primary fs-6">{{ $newCount }} tin nhắn mới</span>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="GET" class="admin-filter-card row g-2 align-items-end mb-4 p-3">
            <div class="col-md-6">
                <label class="form-label" for="contactFilterQ">Tìm kiếm</label>
                <input type="search" id="contactFilterQ" name="q" class="form-control" value="{{ is_string(request('q')) ? request('q') : '' }}" placeholder="Tên, email, tiêu đề, nội dung...">
            </div>
            <div class="col-md-3">
                <label class="form-label" for="contactFilterStatus">Trạng thái</label>
                <select id="contactFilterStatus" name="status" class="form-select">
                    <option value="">Tất cả</option>
                    @foreach($statusMap as $key => $meta)
                        <option value="{{ $key }}" {{ request('status') === $key ? 'selected' : '' }}>{{ $meta[0] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1"><i class="bi bi-search me-1"></i>Lọc</button>
                <a href="{{ route('admin.contacts.index') }}" class="btn btn-light border flex-grow-1">Đặt lại</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Người gửi</th>
                        <th>Tiêu đề &amp; Nội dung</th>
                        <th>Trạng thái</th>
                        <th>Xử lý &amp; Ghi chú</th>
                        <th class="text-end">Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($messages as $msg)
                        @php $badge = $statusMap[$msg->status] ?? ['Mới', 'secondary']; @endphp
                        <tr>
                            <td class="fw-semibold">#{{ $msg->id }}</td>
                            <td>
                                <div class="fw-semibold">{{ $msg->name }}</div>
                                <div class="small text-muted">{{ $msg->email }}</div>
                                @if($msg->phone)
                                    <div class="small text-muted">{{ $msg->phone }}</div>
                                @endif
                            </td>
                            <td style="max-width: 320px;">
                                <div class="fw-semibold">{{ $msg->subject }}</div>
                                <div class="small text-muted">{{ $msg->message }}</div>
                                <div class="small text-muted mt-1">{{ optional($msg->created_at)->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $badge[1] }}">{{ $badge[0] }}</span>
                            </td>
                            <td style="min-width: 240px;">
                                <form action="{{ route('admin.contacts.updateStatus', $msg) }}" method="POST" class="d-grid gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="form-select form-select-sm" aria-label="Trạng thái liên hệ #{{ $msg->id }}">
                                        @foreach($statusMap as $key => $meta)
                                            <option value="{{ $key }}" {{ ($msg->status ?? 'new') === $key ? 'selected' : '' }}>{{ $meta[0] }}</option>
                                        @endforeach
                                    </select>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="admin_note" class="form-control" value="{{ $msg->admin_note }}" placeholder="Ghi chú xử lý...">
                                        <button type="submit" class="btn btn-outline-primary">Lưu</button>
                                    </div>
                                </form>
                            </td>
                            <td class="text-end">
                                <form action="{{ route('admin.contacts.destroy', $msg) }}" method="POST" data-confirm-title="Xóa tin nhắn" data-confirm="Xóa tin nhắn #{{ $msg->id }}?" data-confirm-btn="Xóa">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Xóa liên hệ #{{ $msg->id }}"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Chưa có tin nhắn liên hệ nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $messages->links() }}
    </div>
</div>
@endsection
