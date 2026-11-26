@extends('layouts.site')

@section('title', 'Giỏ hàng')

@section('content')
<div class="my-4">
    @include('partials.lucian.checkout-steps', ['currentStep' => 0])
    <h1 class="h2 fw-bold mb-4">Giỏ hàng của bạn</h1>

    @if(session('checkout_success'))
        <div class="alert alert-success" role="alert">{{ session('checkout_success') }}</div>
    @endif

    @if($cartItems->isEmpty())
        <div class="text-center py-5 bg-light rounded-4 border">
            <i class="bi bi-cart-x display-3 text-secondary" aria-hidden="true"></i>
            <p class="lead mt-3 mb-3">Giỏ hàng của bạn đang trống.</p>
            <a href="{{ route('client.catalog') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">Tiếp tục mua sắm</a>
        </div>
    @else
        <div class="row g-5">
            <div class="col-lg-8">
                <form action="{{ route('client.cart.update') }}" method="POST" id="cart-form">
                    @csrf
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h2 class="h5 mb-0">Có <span id="cartItemKindsCount">{{ $cartItems->count() }}</span> sản phẩm trong giỏ</h2>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" id="clearCartBtn">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i> Xóa tất cả
                        </button>
                    </div>

                    <div class="list-group list-group-flush border rounded-4 overflow-hidden shadow-sm">
                        @foreach($cartItems as $item)
                            @php
                                $unitPrice = (float) ($item->product->sale_price ?? $item->product->price);
                                $lineTotal = $unitPrice * $item->quantity;
                            @endphp
                            <div class="list-group-item px-4 py-3" data-cart-row="{{ $item->product->id }}">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-md-2 text-center">
                                        <a href="{{ route('client.product', $item->product->slug) }}">
                                            <img src="{{ $item->product->thumbnail ?: '/images/placeholder-product.svg' }}" alt="{{ $item->product->name }}" class="img-fluid rounded" width="80" height="80" style="max-height: 80px; object-fit: contain;">
                                        </a>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <a href="{{ route('client.product', $item->product->slug) }}" class="text-dark fw-bold text-decoration-none d-block">{{ $item->product->name }}</a>
                                        <p class="small text-muted mb-0">SKU: {{ $item->product->sku }} · Kho: {{ $item->product->stock }}</p>
                                    </div>
                                    <div class="col-6 col-md-2 tabular-nums">
                                        <span class="fw-bold text-primary d-block" data-line-total="{{ $item->product->id }}">{{ number_format($lineTotal, 0, ',', '.') }}đ</span>
                                        <small class="text-muted d-block">{{ number_format($unitPrice, 0, ',', '.') }}đ / SP</small>
                                    </div>
                                    <div class="col-6 col-md-2">
                                        <div class="input-group input-group-sm" style="width: 118px;">
                                            <button class="btn btn-outline-secondary js-cart-step" data-delta="-1" type="button" aria-label="Giảm số lượng">-</button>
                                            <input type="number"
                                                   name="quantities[{{ $item->product->id }}]"
                                                   data-product-id="{{ $item->product->id }}"
                                                   aria-label="Số lượng {{ $item->product->name }}"
                                                   class="form-control text-center tabular-nums js-cart-qty"
                                                   value="{{ $item->quantity }}"
                                                   min="1"
                                                   max="{{ $item->product->stock }}">
                                            <button class="btn btn-outline-secondary js-cart-step" data-delta="1" type="button" aria-label="Tăng số lượng">+</button>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-2 text-md-end">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger border-0 js-cart-remove"
                                                data-product-id="{{ $item->product->id }}"
                                                data-product-name="{{ $item->product->name }}"
                                                aria-label="Xóa {{ $item->product->name }}"
                                                title="Xóa sản phẩm">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </form>

                <form id="remove-item-form" action="" method="POST" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
                <form id="clear-cart-form" action="{{ route('client.cart.clear') }}" method="POST" class="d-none">
                    @csrf
                    @method('DELETE')
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 position-sticky" style="top: 5.5rem;">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-4">Tổng cộng</h2>
                        <div class="d-flex justify-content-between mb-2 tabular-nums">
                            <span class="text-muted">Tạm tính</span>
                            <span class="fw-bold" id="cartSubtotalText">{{ number_format($total, 0, ',', '.') }}đ</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Phí vận chuyển</span>
                            <span class="fw-bold text-success">Miễn phí</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5 mb-4 tabular-nums">
                            <span>Tổng tiền</span>
                            <span class="text-primary" id="cartTotalText">{{ number_format($total, 0, ',', '.') }}đ</span>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="{{ Auth::check() ? route('client.checkout') : route('login.form', ['redirect' => 'checkout']) }}" class="btn btn-primary btn-lg rounded-pill fw-bold">Tiến hành thanh toán</a>
                            <a href="{{ route('client.catalog') }}" class="btn btn-outline-secondary rounded-pill">Tiếp tục mua sắm</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const cartForm = document.getElementById('cart-form');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const cartBadge = document.getElementById('siteCartBadge');
    const subtotalEl = document.getElementById('cartSubtotalText');
    const totalEl = document.getElementById('cartTotalText');

    function syncCartUi(data) {
        if (subtotalEl && data.total_formatted) subtotalEl.textContent = data.total_formatted;
        if (totalEl && data.total_formatted) totalEl.textContent = data.total_formatted;
        if (cartBadge && typeof data.cart_count !== 'undefined') {
            const count = parseInt(data.cart_count || '0', 10);
            cartBadge.textContent = String(count);
            cartBadge.classList.toggle('d-none', count <= 0);
        }
        if (data.items) {
            Object.entries(data.items).forEach(([pid, info]) => {
                const lineEl = document.querySelector(`[data-line-total="${pid}"]`);
                if (lineEl) lineEl.textContent = info.line_total_formatted;
                const qtyInput = document.querySelector(`.js-cart-qty[data-product-id="${pid}"]`);
                if (qtyInput && Number(qtyInput.value) !== Number(info.quantity)) {
                    qtyInput.value = info.quantity;
                }
            });
        }
    }

    async function ajaxUpdateQuantities(payloadObj) {
        if (!cartForm) return;
        try {
            const res = await fetch(cartForm.action, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ quantities: payloadObj })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                syncCartUi(data);
                if (data.clamped && window.storeToast) {
                    window.storeToast(data.message, 'error');
                }
                return;
            }
        } catch (err) {}
        cartForm.submit();
    }

    document.querySelectorAll('.js-cart-step').forEach((btn) => {
        btn.addEventListener('click', () => {
            const delta = parseInt(btn.dataset.delta || '0', 10);
            const input = btn.parentElement?.querySelector('.js-cart-qty');
            if (!input) return;
            const current = parseInt(input.value || '1', 10);
            const min = parseInt(input.min || '1', 10);
            const max = parseInt(input.max || '9999', 10);
            const next = Math.max(min, Math.min(max, current + delta));
            if (next === current) {
                if (delta > 0 && current >= max && window.storeToast) {
                    window.storeToast('Đã đạt số lượng tối đa trong kho (' + max + ').', 'error');
                }
                return;
            }
            input.value = next;
            ajaxUpdateQuantities({ [input.dataset.productId]: next });
        });
    });

    document.querySelectorAll('.js-cart-qty').forEach((input) => {
        input.addEventListener('change', () => {
            const min = parseInt(input.min || '1', 10);
            const max = parseInt(input.max || '9999', 10);
            const val = Math.max(min, Math.min(max, parseInt(input.value || '1', 10)));
            input.value = val;
            ajaxUpdateQuantities({ [input.dataset.productId]: val });
        });
    });

    document.querySelectorAll('.js-cart-remove').forEach((btn) => {
        btn.addEventListener('click', () => {
            const productId = btn.dataset.productId;
            const name = btn.dataset.productName || 'sản phẩm này';
            const removeUrl = '{{ route("client.cart.remove", ["id" => "DUMMY_ID"]) }}'.replace('DUMMY_ID', productId);

            const doRemove = () => {
                const form = document.getElementById('remove-item-form');
                form.action = removeUrl;
                form.submit();
            };

            if (typeof window.openAppConfirm === 'function') {
                window.openAppConfirm({
                    title: 'Xóa sản phẩm khỏi giỏ hàng',
                    message: 'Bạn có chắc muốn xóa "' + name + '" khỏi giỏ hàng?',
                    confirmText: 'Xóa',
                    onConfirm: doRemove
                });
            } else {
                doRemove();
            }
        });
    });

    const clearBtn = document.getElementById('clearCartBtn');
    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            const doClear = () => document.getElementById('clear-cart-form')?.submit();
            if (typeof window.openAppConfirm === 'function') {
                window.openAppConfirm({
                    title: 'Xóa toàn bộ giỏ hàng',
                    message: 'Bạn có chắc muốn xóa toàn bộ sản phẩm trong giỏ hàng?',
                    confirmText: 'Xóa tất cả',
                    onConfirm: doClear
                });
            } else {
                doClear();
            }
        });
    }
});
</script>
@endpush
