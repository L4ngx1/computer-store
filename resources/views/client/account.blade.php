@extends('layouts.site')

@section('title', 'Tài khoản')

@section('content')
    <div class="small text-secondary mb-4">Trang chủ › Tài khoản</div>

    @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle me-1"></i> {{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif
    @if ($message = Session::get('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle me-1"></i> {{ $message }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @php
        $errorSection = 'account';
        if ($errors->hasAny(['password', 'password_confirmation', 'current_password'])) {
            $errorSection = 'password';
        } elseif ($errors->has('phone')) {
            $errorSection = 'contact';
        } elseif ($errors->has('address')) {
            $errorSection = 'address';
        }
    @endphp

    <div class="row">
        <!-- Sidebar Navigation -->
        <div class="col-lg-3 mb-4">
            <div class="list-group sticky-top" style="top: 20px;">
                <a href="#account" class="list-group-item list-group-item-action active" data-section="account">
                    <i class="bi bi-person me-2"></i> Thông tin tài khoản
                </a>
                <a href="#contact" class="list-group-item list-group-item-action" data-section="contact">
                    <i class="bi bi-telephone me-2"></i> Thông tin liên hệ
                </a>
                <a href="#address" class="list-group-item list-group-item-action" data-section="address">
                    <i class="bi bi-map me-2"></i> Địa chỉ
                </a>
                <a href="#password" class="list-group-item list-group-item-action" data-section="password">
                    <i class="bi bi-shield-lock me-2"></i> Đổi mật khẩu
                </a>
                <a href="#orders" class="list-group-item list-group-item-action" data-section="orders">
                    <i class="bi bi-box me-2"></i> Lịch sử đơn hàng
                </a>
                <a href="{{ route('client.wishlist.index') }}" class="list-group-item list-group-item-action">
                    <i class="bi bi-heart me-2"></i> Danh sách yêu thích
                </a>
                <a href="{{ route('client.reviews.mine') }}" class="list-group-item list-group-item-action">
                    <i class="bi bi-chat-square-text me-2"></i> Đánh giá của tôi
                </a>
                <form action="{{ route('logout') }}" method="POST" class="mt-2">
                    @csrf
                    <button type="submit" class="list-group-item list-group-item-action list-group-item-danger w-100 text-start" style="border-top: 1px solid #dee2e6;">
                        <i class="bi bi-box-arrow-right me-2"></i> Đăng xuất
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-lg-9">
            <form action="{{ route('client.account.update') }}" method="POST" id="profileForm">
                @csrf
                @method('PUT')

                <!-- Account Information -->
                <div class="card shadow-sm mb-4" data-section-id="account">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Thông tin tài khoản</h5>
                    </div>
                    <div class="card-body">
                        <div class="row mb-3">
                            <div class="col-md-6 mb-3 mb-md-0">
                                <label for="name" class="form-label">Họ tên <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror"
                                       id="name" name="name" value="{{ old('name', $user->name) }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                       id="email" name="email" value="{{ old('email', $user->email) }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="account_current_password" class="form-label">Mật khẩu hiện tại <span class="text-muted small">(bắt buộc nếu đổi email)</span></label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                   id="account_current_password" autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại khi thay đổi email">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="border rounded-3 p-3 d-flex flex-column flex-md-row align-items-md-center gap-3 {{ $user->email_verified_at ? 'bg-light' : 'bg-warning-subtle border-warning' }}">
                            <div class="d-flex align-items-center gap-2 flex-grow-1">
                                <i class="bi {{ $user->email_verified_at ? 'bi-patch-check-fill text-success' : 'bi-exclamation-triangle-fill text-warning' }} fs-4" aria-hidden="true"></i>
                                <div>
                                    <div class="fw-semibold small">Xác minh email</div>
                                    @if($user->email_verified_at)
                                        <div class="small text-muted">Đã xác minh ngày {{ $user->email_verified_at->format('d/m/Y H:i') }}.</div>
                                    @else
                                        <div class="small text-muted">Email chưa được xác minh. Hãy xác minh để sử dụng đầy đủ tính năng (đánh giá, thanh toán...).</div>
                                    @endif
                                </div>
                            </div>
                            <div class="d-flex gap-2 flex-shrink-0">
                                @if(!$user->email_verified_at)
                                    <button type="button" class="btn btn-sm btn-primary rounded-pill" onclick="document.getElementById('resendVerificationForm').submit()">
                                        Gửi lại email xác minh
                                    </button>
                                @endif
                                <a href="{{ route('client.reviews.mine') }}" class="btn btn-sm btn-outline-secondary rounded-pill">
                                    <i class="bi bi-chat-square-text me-1"></i> Đánh giá của tôi
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Information -->
                <div class="card shadow-sm mb-4" data-section-id="contact">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-telephone"></i> Thông tin liên hệ</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="phone" class="form-label">Điện thoại</label>
                            <input type="tel" class="form-control @error('phone') is-invalid @enderror"
                                   id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
                            @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Address Information -->
                <div class="card shadow-sm mb-4" data-section-id="address">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-map"></i> Địa chỉ</h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="address" class="form-label">Địa chỉ</label>
                            <textarea class="form-control @error('address') is-invalid @enderror"
                                      id="address" name="address" rows="3">{{ old('address', $user->address) }}</textarea>
                            @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Change Password -->
                <div class="card shadow-sm mb-4" data-section-id="password">
                    <div class="card-header bg-light">
                        <h5 class="mb-0"><i class="bi bi-shield-lock"></i> Đổi mật khẩu</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted small">Để trống nếu không muốn đổi mật khẩu. Mật khẩu mới phải có ít nhất 8 ký tự, gồm chữ cái và số.</p>
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Mật khẩu hiện tại <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                   id="current_password" name="current_password" autocomplete="current-password">
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mật khẩu mới</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" autocomplete="new-password">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Xác nhận mật khẩu mới</label>
                            <input type="password" class="form-control"
                                   id="password_confirmation" name="password_confirmation" autocomplete="new-password">
                        </div>
                    </div>
                </div>

                <!-- Save Button -->
                <div class="card shadow-sm mb-4" data-section-id="account contact address password">
                    <div class="card-body d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i> Lưu thay đổi
                        </button>
                        <a href="{{ route('home') }}" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-1"></i> Hủy
                        </a>
                    </div>
                </div>
            </form>

            <!-- Orders Section (inside col-lg-9) -->
            <div class="card shadow-sm" id="ordersSectionCard" data-section-id="orders">
                <div class="card-header bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h5 class="mb-0"><i class="bi bi-box"></i> Lịch sử đơn hàng</h5>
                    @php
                        $currentOrderStatus = $orderStatus ?? '';
                        $orderFilterTabs = [
                            '' => 'Tất cả',
                            'pending' => 'Chờ xử lý',
                            'processing' => 'Đang xử lý',
                            'shipping' => 'Đang giao',
                            'completed' => 'Hoàn thành',
                            'cancelled' => 'Đã hủy',
                        ];
                    @endphp
                    <div class="d-flex flex-wrap gap-1">
                        @foreach($orderFilterTabs as $stKey => $stLabel)
                            <a href="{{ route('client.account', $stKey !== '' ? ['order_status' => $stKey] : []) }}#orders"
                               class="btn btn-sm rounded-pill {{ $currentOrderStatus === $stKey ? 'btn-primary' : 'btn-outline-secondary' }}">
                                {{ $stLabel }}
                            </a>
                        @endforeach
                    </div>
                </div>
                @php
                    $statusLabels = [
                        'pending' => ['Chờ xử lý', 'warning'],
                        'processing' => ['Đang xử lý', 'info'],
                        'shipping' => ['Đang giao', 'primary'],
                        'completed' => ['Hoàn thành', 'success'],
                        'cancelled' => ['Đã hủy', 'danger'],
                    ];
                @endphp
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Mã đơn hàng</th>
                                <th>Ngày đặt</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Hành động</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    <td><strong>#{{ $order->id }}</strong></td>
                                    <td>{{ $order->created_at->format('d/m/Y') }}</td>
                                    <td>{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td>
                                    <td>
                                        <span class="badge bg-{{ $statusLabels[$order->status][1] ?? 'secondary' }}">
                                            {{ $statusLabels[$order->status][0] ?? $order->status }}
                                        </span>
                                    </td>
                                    <td class="d-flex gap-1 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->id }}">
                                            <i class="bi bi-eye"></i> Chi tiết
                                        </button>
                                        <a href="{{ route('client.orders.show', $order) }}" class="btn btn-sm btn-outline-secondary" title="Xem trang đơn hàng">
                                            <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                        <a href="{{ route('client.orders.invoice', $order) }}" class="btn btn-sm btn-outline-dark" title="In hóa đơn">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                         <form method="POST" action="{{ route('client.orders.reorder', $order) }}" class="d-inline">
                                             @csrf
                                             <button type="submit" class="btn btn-sm btn-outline-success" title="Mua lại các sản phẩm trong đơn này">Mua lại</button>
                                         </form>
                                         @if($order->status === 'pending')
                                             <form method="POST" action="{{ route('client.orders.cancel', $order) }}" class="d-inline" data-confirm-title="Hủy đơn hàng #{{ $order->id }}" data-confirm="Bạn chắc chắn muốn hủy đơn hàng #{{ $order->id }}?" data-confirm-btn="Hủy đơn">
                                                 @csrf
                                                 <button type="submit" class="btn btn-sm btn-outline-danger">Hủy đơn</button>
                                             </form>
                                         @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">
                                        <i class="bi bi-inbox"></i> Bạn chưa có đơn hàng nào
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($orders->hasPages())
                    <div class="card-footer bg-white d-flex justify-content-center">
                        {{ $orders->fragment('orders')->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($orders->isNotEmpty())
        @foreach ($orders as $order)
            <div class="modal fade" id="orderModal{{ $order->id }}" tabindex="-1" aria-labelledby="orderModalLabel{{ $order->id }}" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header bg-light">
                            <h5 class="modal-title fw-bold" id="orderModalLabel{{ $order->id }}">
                                <i class="bi bi-receipt"></i> Chi tiết đơn hàng #{{ $order->id }}
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row mb-4">
                                <div class="col-md-6 mb-3 mb-md-0">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-person"></i> Thông tin giao nhận</h6>
                                    <div class="p-3 bg-light rounded-3 small">
                                        <p class="mb-1"><strong>Họ tên:</strong> {{ $order->customer_name }}</p>
                                        <p class="mb-1"><strong>Điện thoại:</strong> {{ $order->customer_phone }}</p>
                                        <p class="mb-1"><strong>Email:</strong> {{ $order->customer_email }}</p>
                                        <p class="mb-0"><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</p>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-info-circle"></i> Thông tin đơn hàng</h6>
                                    <div class="p-3 bg-light rounded-3 small">
                                        <p class="mb-1"><strong>Ngày đặt:</strong> {{ $order->created_at->format('d/m/Y H:i') }}</p>
                                        <p class="mb-1"><strong>Trạng thái:</strong>
                                            <span class="badge bg-{{ $statusLabels[$order->status][1] ?? 'secondary' }}">
                                                {{ $statusLabels[$order->status][0] ?? $order->status }}
                                            </span>
                                        </p>
                                        <p class="mb-1"><strong>Thanh toán:</strong> {{ $order->payment_method }}</p>
                                        @if($order->note)
                                            <p class="mb-0 text-muted"><strong>Ghi chú:</strong> {{ $order->note }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <h6 class="fw-bold text-primary mb-2"><i class="bi bi-box-seam"></i> Danh sách sản phẩm</h6>
                            <div class="table-responsive border rounded-3">
                                <table class="table table-hover mb-0 align-middle">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Sản phẩm</th>
                                            <th class="text-center" style="width: 80px;">SL</th>
                                            <th class="text-end" style="width: 140px;">Đơn giá</th>
                                            <th class="text-end" style="width: 160px;">Thành tiền</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($order->items as $item)
                                            <tr>
                                                <td><div class="fw-semibold">{{ $item->product_name }}</div></td>
                                                <td class="text-center">{{ $item->quantity }}</td>
                                                <td class="text-end">{{ number_format($item->price, 0, ',', '.') }} ₫</td>
                                                <td class="text-end fw-semibold">{{ number_format($item->price * $item->quantity, 0, ',', '.') }} ₫</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot class="table-light">
                                        <tr class="fw-bold">
                                            <td colspan="3" class="text-end text-uppercase small">Tổng tiền thanh toán:</td>
                                            <td class="text-end text-danger fs-5">{{ number_format($order->total_amount, 0, ',', '.') }} ₫</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer bg-light-subtle">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    @endif

    <form id="resendVerificationForm" method="POST" action="{{ route('verification.resend') }}" class="d-none">
        @csrf
    </form>

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuItems = document.querySelectorAll('.list-group [data-section]');
            const profileForm = document.getElementById('profileForm');
            const ordersCard = document.getElementById('ordersSectionCard');
            const formCards = profileForm ? profileForm.querySelectorAll('.card') : [];
            const currentPwdAccount = document.getElementById('account_current_password');
            const currentPwdMain = document.getElementById('current_password');

            if (currentPwdAccount && currentPwdMain) {
                currentPwdAccount.addEventListener('input', () => {
                    currentPwdMain.value = currentPwdAccount.value;
                });
                currentPwdMain.addEventListener('input', () => {
                    currentPwdAccount.value = currentPwdMain.value;
                });
            }

            function showSection(sectionName) {
                const validSections = ['account', 'contact', 'address', 'password', 'orders'];
                if (!validSections.includes(sectionName)) {
                    sectionName = 'account';
                }

                const isFormSection = ['account', 'contact', 'address', 'password'].includes(sectionName);

                if (isFormSection) {
                    if (profileForm) profileForm.style.display = 'block';
                    if (ordersCard) ordersCard.style.display = 'none';

                    formCards.forEach(card => {
                        const cardId = card.getAttribute('data-section-id');
                        if (!cardId) return;
                        const isTargetCard = cardId === sectionName;
                        const isSaveButtonCard = cardId.includes(' ');
                        card.style.display = (isTargetCard || isSaveButtonCard) ? 'block' : 'none';
                    });
                } else {
                    if (profileForm) profileForm.style.display = 'none';
                    if (ordersCard) ordersCard.style.display = 'block';
                }

                menuItems.forEach(item => item.classList.remove('active'));
                const activeItem = document.querySelector(`[data-section="${sectionName}"]`);
                if (activeItem) activeItem.classList.add('active');
            }

            menuItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    const sectionName = this.getAttribute('data-section');
                    history.pushState(null, null, '#' + sectionName);
                    showSection(sectionName);
                });
            });

            window.addEventListener('popstate', () => {
                const sectionName = window.location.hash.substring(1) || 'account';
                showSection(sectionName);
            });

            const hasValidationErrors = @json($errors->any());
            const errorSection = @json($errorSection);
            const hashSection = window.location.hash.substring(1);
            const initialSection = hasValidationErrors ? errorSection : (hashSection || 'account');
            showSection(initialSection);
        });
    </script>
@endpush
@endsection
