@extends('layouts.site')

@section('title', 'Chi tiết đơn hàng #' . $order->id)

@section('content')
    @php
        $statusLabels = [
            'pending' => ['Chờ xử lý', 'warning'],
            'processing' => ['Đang xử lý', 'info'],
            'shipping' => ['Đang giao', 'primary'],
            'completed' => ['Hoàn thành', 'success'],
            'cancelled' => ['Đã hủy', 'danger'],
        ];
        $statusInfo = $statusLabels[$order->status] ?? [$order->status, 'secondary'];
        $timelineSteps = [
            ['key' => 'pending', 'label' => 'Đặt hàng', 'icon' => 'bi-receipt'],
            ['key' => 'processing', 'label' => 'Đóng gói & Xử lý', 'icon' => 'bi-box-seam'],
            ['key' => 'shipping', 'label' => 'Đang vận chuyển', 'icon' => 'bi-truck'],
            ['key' => 'completed', 'label' => 'Hoàn thành', 'icon' => 'bi-check2-circle'],
        ];
        $statusOrderMap = ['pending' => 0, 'processing' => 1, 'shipping' => 2, 'completed' => 3];
        $currentIdx = $statusOrderMap[$order->status] ?? -1;
    @endphp

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <div class="small text-secondary mb-1">Trang chủ › <a href="{{ route('client.account') }}#orders" class="text-decoration-none">Đơn hàng</a> › #{{ $order->id }}</div>
            <h1 class="h3 fw-bold mb-0 tabular-nums">Đơn hàng #{{ $order->id }}</h1>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="{{ route('client.orders.invoice', $order) }}" class="btn btn-outline-primary rounded-pill px-4">
                <i class="bi bi-printer me-1" aria-hidden="true"></i> Hóa đơn
            </a>
            <form method="POST" action="{{ route('client.orders.reorder', $order) }}">
                @csrf
                <button type="submit" class="btn btn-outline-success rounded-pill px-4">
                    <i class="bi bi-arrow-repeat me-1" aria-hidden="true"></i> Mua lại
                </button>
            </form>
            @if ($order->status === 'pending')
                <form method="POST" action="{{ route('client.orders.cancel', $order) }}" data-confirm-title="Hủy đơn hàng #{{ $order->id }}" data-confirm="Bạn chắc chắn muốn hủy đơn hàng #{{ $order->id }}?" data-confirm-btn="Hủy đơn">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger rounded-pill px-4">Hủy đơn hàng</button>
                </form>
            @endif
            <a href="{{ route('client.account') }}#orders" class="btn btn-outline-secondary rounded-pill px-4">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Quay lại
            </a>
        </div>
    </div>

    @if ($order->status === 'cancelled')
        <div class="alert alert-danger rounded-4 d-flex align-items-center gap-2 mb-4" role="status">
            <i class="bi bi-x-circle-fill fs-5" aria-hidden="true"></i>
            <div>Đơn hàng này đã bị hủy. Tồn kho sản phẩm đã được hoàn lại.</div>
        </div>
    @else
        <div class="order-timeline mb-4" aria-label="Tiến trình xử lý đơn hàng">
            @foreach($timelineSteps as $idx => $step)
                @php
                    $isDone = $currentIdx > $idx || ($order->status === 'completed' && $idx === 3);
                    $isCur = $currentIdx === $idx && $order->status !== 'completed';
                @endphp
                <div class="order-timeline-step {{ $isDone ? 'is-done' : ($isCur ? 'is-cur' : '') }}">
                    <i class="bi {{ $isDone ? 'bi-check-lg' : $step['icon'] }}" aria-hidden="true"></i>
                    <div class="fw-semibold">{{ $step['label'] }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-4 mb-4 overflow-hidden">
                <div class="card-header bg-white fw-bold py-3">Sản phẩm trong đơn</div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Sản phẩm</th>
                                <th class="text-center">SL</th>
                                <th class="text-end">Đơn giá</th>
                                <th class="text-end">Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        @if ($item->product)
                                            <a href="{{ route('client.product', $item->product->slug) }}" class="fw-semibold text-decoration-none text-dark">{{ $item->product_name }}</a>
                                        @else
                                            <span class="fw-semibold">{{ $item->product_name }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center tabular-nums">{{ $item->quantity }}</td>
                                    <td class="text-end tabular-nums">{{ number_format($item->price, 0, ',', '.') }}đ</td>
                                    <td class="text-end fw-semibold tabular-nums">{{ number_format($item->price * $item->quantity, 0, ',', '.') }}đ</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            @if((float) ($order->discount_amount ?? 0) > 0)
                                <tr>
                                    <td colspan="3" class="text-end text-success">Giảm giá ({{ $order->coupon_code }}):</td>
                                    <td class="text-end text-success fw-semibold tabular-nums">-{{ number_format($order->discount_amount, 0, ',', '.') }}đ</td>
                                </tr>
                            @endif
                            <tr class="fw-bold">
                                <td colspan="3" class="text-end">Tổng cộng:</td>
                                <td class="text-end text-danger fs-5 tabular-nums">{{ number_format($order->total_amount, 0, ',', '.') }}đ</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white fw-bold py-3">Thông tin giao nhận</div>
                <div class="card-body small">
                    <p class="mb-1"><strong>Trạng thái:</strong> <span class="badge bg-{{ $statusInfo[1] }}">{{ $statusInfo[0] }}</span></p>
                    <p class="mb-1 tabular-nums"><strong>Ngày đặt:</strong> {{ $order->created_at->format('d/m/Y H:i') }}</p>
                    <p class="mb-1"><strong>Người nhận:</strong> {{ $order->customer_name }}</p>
                    <p class="mb-1 tabular-nums"><strong>Điện thoại:</strong> {{ $order->customer_phone }}</p>
                    <p class="mb-1"><strong>Email:</strong> {{ $order->customer_email }}</p>
                    <p class="mb-1"><strong>Địa chỉ:</strong> {{ $order->shipping_address }}</p>
                    <p class="mb-0"><strong>Thanh toán:</strong> {{ $order->payment_method }}</p>
                    @if ($order->note)
                        <hr>
                        <p class="mb-0 text-muted"><strong>Ghi chú:</strong> {{ $order->note }}</p>
                    @endif
                </div>
            </div>

            @if ($order->statusHistories->isNotEmpty())
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-white fw-bold py-3">Lịch sử trạng thái</div>
                    <div class="card-body small">
                        @foreach ($order->statusHistories as $history)
                            <div class="border-bottom pb-2 mb-2">
                                <div class="fw-semibold">{{ $statusLabels[$history->to_status][0] ?? $history->to_status }}</div>
                                <div class="text-muted tabular-nums">{{ $history->created_at->format('d/m/Y H:i') }}</div>
                                @if ($history->note)
                                    <div class="text-secondary">{{ $history->note }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
