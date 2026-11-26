<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\OrderItem;
use App\Models\Product;
use App\Support\SearchHelper;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category:id,name,slug', 'brand:id,name,slug'])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews')
            ->where('is_active', true);

        $categorySlug = SearchHelper::stringParam($request, 'category');
        if ($categorySlug !== '') {
            $query->whereHas('category', function ($q) use ($categorySlug) {
                $q->where('slug', $categorySlug);
            });
        }

        $brandSlug = SearchHelper::stringParam($request, 'brand');
        if ($brandSlug !== '') {
            $query->whereHas('brand', function ($q) use ($brandSlug) {
                $q->where('slug', $brandSlug);
            });
        }

        if ($request->boolean('on_sale')) {
            $query->whereNotNull('sale_price')
                ->whereColumn('sale_price', '<', 'price');
        }

        if ($request->boolean('in_stock')) {
            $query->where('stock', '>', 0);
        }

        $minPrice = $request->filled('min_price') ? max(0, (float) $request->input('min_price')) : null;
        $maxPrice = $request->filled('max_price') ? max(0, (float) $request->input('max_price')) : null;

        if ($minPrice !== null) {
            $query->whereRaw('COALESCE(sale_price, price) >= ?', [$minPrice]);
        }

        if ($maxPrice !== null && ($minPrice === null || $maxPrice >= $minPrice)) {
            $query->whereRaw('COALESCE(sale_price, price) <= ?', [$maxPrice]);
        }

        $sort = SearchHelper::stringParam($request, 'sort');
        switch ($sort) {
            case 'price_asc':
                $query->orderByRaw('COALESCE(sale_price, price) ASC');
                break;
            case 'price_desc':
                $query->orderByRaw('COALESCE(sale_price, price) DESC');
                break;
            case 'newest':
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }

        $products = $query->paginate(12)->withQueryString();
        $categories = Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();
        $brands = Brand::withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return view('client.catalog', compact('products', 'categories', 'brands', 'minPrice', 'maxPrice'));
    }

    public function show($slug)
    {
        $product = Product::with(['category', 'brand', 'images', 'attributes'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $distributionRows = $product->approvedReviews()
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->pluck('count', 'rating');

        $totalReviews = (int) $distributionRows->sum();
        $weightedSum = 0;
        foreach ($distributionRows as $rating => $count) {
            $weightedSum += ((int) $rating) * ((int) $count);
        }

        $reviewStats = [
            'average' => $totalReviews > 0 ? round($weightedSum / $totalReviews, 1) : 0.0,
            'total' => $totalReviews,
            'distribution' => $distributionRows->all(),
        ];

        $reviews = $product->approvedReviews()
            ->with('user:id,name')
            ->latest()
            ->paginate(5, ['*'], 'review_page')
            ->withQueryString();

        $reviewerIds = $reviews->getCollection()->pluck('user_id')->filter()->unique()->values();
        $verifiedReviewerIds = $reviewerIds->isNotEmpty()
            ? OrderItem::query()
                ->where('product_id', $product->id)
                ->whereHas('order', fn ($q) => $q
                    ->where('status', 'completed')
                    ->whereIn('user_id', $reviewerIds))
                ->with('order:id,user_id')
                ->get()
                ->pluck('order.user_id')
                ->filter()
                ->unique()
                ->all()
            : [];

        $hasPurchased = auth()->check() ? auth()->user()->hasPurchasedProduct($product->id) : false;

        $myReview = auth()->check()
            ? $product->reviews()->where('user_id', auth()->id())->first()
            : null;

        $isWishlisted = auth()->check()
            ? $product->wishlistedBy()->where('user_id', auth()->id())->exists()
            : false;

        $relatedProducts = Product::with(['images', 'category'])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews')
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->take(4)
            ->get();

        return view('client.product', compact(
            'product',
            'relatedProducts',
            'reviews',
            'reviewStats',
            'hasPurchased',
            'myReview',
            'isWishlisted',
            'verifiedReviewerIds'
        ));
    }
}
