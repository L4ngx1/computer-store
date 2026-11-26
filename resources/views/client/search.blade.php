@extends('layouts.site')

@section('title', 'Tìm kiếm sản phẩm')

@section('content')
    <div class="row justify-content-center mb-5">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="text-center mb-4">
                <h1 class="fw-bold">Tìm kiếm</h1>
                <p class="text-secondary">Tìm kiếm sản phẩm theo tên, mã SKU hoặc mô tả ngắn.</p>
            </div>
            <form action="{{ route('client.search') }}" method="GET" class="d-flex shadow-sm rounded-pill p-1 bg-white">
                <input type="text" name="q" class="form-control border-0 rounded-pill px-4"
                    placeholder="Nhập từ khóa tìm kiếm..." aria-label="Từ khóa tìm kiếm" value="{{ $keyword }}" required>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">Tìm kiếm</button>
            </form>
        </div>
    </div>

    @if($keyword !== '')
        <div class="mb-4 border-bottom pb-3">
            <h2 class="h5 fw-bold">Kết quả tìm kiếm cho: <span class="text-primary">"{{ $keyword }}"</span></h2>
            <div class="text-secondary small">{{ $products->total() }} sản phẩm được tìm thấy.</div>
        </div>

        @if($products->isEmpty())
            <div class="alert alert-info text-center p-5 rounded-4 border-0 shadow-sm bg-white">
                <i class="bi bi-search display-4 text-secondary mb-3"></i>
                <h3 class="h5 fw-bold">Không có kết quả!</h3>
                <p class="text-secondary mb-0">Rất tiếc, chúng tôi không tìm thấy sản phẩm nào phù hợp với từ khóa của bạn.</p>
            </div>
        @else
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 mb-5">
                @foreach($products as $product)
                    @include('partials.lucian.product-card', ['product' => $product])
                @endforeach
            </div>

            <div class="d-flex justify-content-center">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @endif
    @endif
@endsection
