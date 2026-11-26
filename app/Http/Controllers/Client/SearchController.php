<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function index(Request $request)
    {
        $keyword = SearchHelper::stringParam($request, 'q');

        $products = Product::query()->where('is_active', true);

        if ($keyword !== '') {
            $like = '%' . SearchHelper::escapeLike($keyword) . '%';
            $products->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            });
        } else {
            $products->whereRaw('1 = 0');
        }

        $products = $products
            ->with(['category:id,name,slug'])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews')
            ->paginate(12)
            ->withQueryString();

        return view('client.search', compact('products', 'keyword'));
    }

    public function suggest(Request $request): JsonResponse
    {
        $keyword = SearchHelper::stringParam($request, 'q');

        if ($keyword === '') {
            return response()->json(['items' => []]);
        }

        $like = '%' . SearchHelper::escapeLike($keyword) . '%';

        /** @var \Illuminate\Database\Eloquent\Collection<int, Product> $products */
        $products = Product::query()
            ->where('is_active', true)
            ->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like)
                    ->orWhere('summary', 'like', $like);
            })
            ->with('category:id,name')
            ->orderByDesc('is_featured')
            ->limit(5)
            ->get();

        $items = $products->map(function ($product) {
            /** @var Product $product */
            $price = (float) ($product->sale_price ?? $product->price);

            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'url' => route('client.product', $product->slug),
                'category' => $product->category?->name ?? 'Sản phẩm',
                'price' => $price,
                'price_formatted' => number_format($price, 0, ',', '.') . 'đ',
                'thumbnail' => $product->thumbnail ?: '/images/placeholder-product.svg',
                'in_stock' => $product->stock > 0,
            ];
        })->values();

        return response()->json(['items' => $items]);
    }
}
