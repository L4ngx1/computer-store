@extends('layouts.site')

@section('title', 'Danh sách yêu thích')

@section('content')
    <div class="small text-secondary mb-4">Trang chủ › <a href="{{ route('client.account') }}" class="text-decoration-none">Tài khoản</a> › Danh sách yêu thích</div>

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
        <h1 class="h2 fw-bold mb-0">Danh sách yêu thích</h1>
        <a href="{{ route('client.account') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i> Về tài khoản
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="status">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif

    @if ($wishlists->isEmpty())
        <div class="text-center py-5 bg-light rounded-4 border">
            <i class="bi bi-heart display-4 text-secondary" aria-hidden="true"></i>
            <p class="lead mt-3 mb-3">Bạn chưa có sản phẩm yêu thích nào.</p>
            <a href="{{ route('client.catalog') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">Khám phá sản phẩm</a>
        </div>
    @else
        <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4">
            @foreach ($wishlists as $wishlist)
                @php $product = $wishlist->product; @endphp
                @if ($product)
                    @include('partials.lucian.product-card', ['product' => $product])
                @endif
            @endforeach
        </div>

        <div class="d-flex justify-content-center mt-4">
            {{ $wishlists->links('pagination::bootstrap-5') }}
        </div>
    @endif
@endsection
