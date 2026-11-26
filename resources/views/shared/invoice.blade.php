<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hóa đơn #{{ $order->id }} - Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { font-family: "Inter", system-ui, -apple-system, sans-serif; font-size: 0.875rem; background: #f3f6fb; color: #172033; -webkit-font-smoothing: antialiased; }
        .invoice-paper { max-width: 820px; margin: 24px auto; background: #fff; border-radius: 16px; box-shadow: 0 12px 36px rgba(15, 23, 42, .08); padding: 40px; }
        @media print {
            body { background: #fff !important; }
            .no-print { display: none !important; }
            .invoice-paper { margin: 0; box-shadow: none; padding: 12px; max-width: 100%; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mt-3 mb-2 no-print" style="max-width: 820px; margin: 0 auto;">
            <a href="{{ ($isAdmin ?? false) ? route('admin.orders.show', $order->id) : route('client.orders.show', $order->id) }}" class="btn btn-outline-secondary btn-sm rounded-pill">
                <i class="bi bi-arrow-left me-1"></i> Quay lại đơn hàng
            </a>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> In hóa đơn
            </button>
        </div>

        <div class="invoice-paper">
            <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4 flex-wrap gap-3">
                <div>
                    <h1 class="h4 fw-bold mb-1 text-primary">COMPUTER STORE</h1>
                    <div class="small text-muted">175 Tây Sơn, Đống Đa, Hà Nội</div>
                    <div class="small text-muted">Hotline: (+84) 0364 939 939 · support@computerstore.vn</div>
                </div>
                <div class="text-md-end">
                    <div class="h5 fw-bold mb-1">HÓA ĐƠN BÁN HÀNG #{{ $order->id }}</div>
                    <div class="small text-muted">Ngày đặt: {{ $order->created_at->format('d/m/Y H:i') }}</div>
                    <div class="small">Trạng thái: <span class="badge bg-secondary">{{ strtoupper($order->status) }}</span></div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="small text-uppercase text-muted fw-bold mb-1">Thông tin khách hàng</div>
                    <div class="fw-bold">{{ $order->customer_name }}</div>
                    <div class="small">{{ $order->customer_email }}</div>
                    <div class="small">{{ $order->customer_phone }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-uppercase text-muted fw-bold mb-1">Địa chỉ giao hàng &amp; Thanh toán</div>
                    <div class="small">{{ $order->shipping_address }}</div>
                    <div class="small mt-1">Thanh toán: <strong>{{ $order->payment_method === 'BANK_TRANSFER' ? 'Chuyển khoản ngân hàng' : 'Thanh toán khi nhận hàng (COD)' }}</strong></div>
                    @if($order->note)
                        <div class="small text-muted mt-1">{{ $order->note }}</div>
                    @endif
                </div>
            </div>

            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Sản phẩm</th>
                            <th class="text-center">SL</th>
                            <th class="text-end">Đơn giá</th>
                            <th class="text-end">Thành tiền</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $subtotal = 0; @endphp
                        @foreach($order->items as $idx => $item)
                            @php
                                $line = (float) $item->price * (int) $item->quantity;
                                $subtotal += $line;
                            @endphp
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $item->product_name }}</td>
                                <td class="text-center">{{ $item->quantity }}</td>
                                <td class="text-end">{{ number_format($item->price, 0, ',', '.') }}đ</td>
                                <td class="text-end fw-semibold">{{ number_format($line, 0, ',', '.') }}đ</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="row justify-content-end">
                <div class="col-md-5">
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Tạm tính</span>
                        <span>{{ number_format($subtotal, 0, ',', '.') }}đ</span>
                    </div>
                    @if((float) ($order->discount_amount ?? 0) > 0)
                        <div class="d-flex justify-content-between mb-2 small text-success">
                            <span>Giảm giá ({{ $order->coupon_code }})</span>
                            <span>-{{ number_format($order->discount_amount, 0, ',', '.') }}đ</span>
                        </div>
                    @endif
                    <div class="d-flex justify-content-between mb-2 small">
                        <span class="text-muted">Phí vận chuyển</span>
                        <span>Miễn phí</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Tổng thanh toán</span>
                        <span class="text-primary">{{ number_format($order->total_amount, 0, ',', '.') }}đ</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
