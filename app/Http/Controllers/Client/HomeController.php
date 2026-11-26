<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;

class HomeController extends Controller
{
    public function index()
    {
        $featuredProducts = Product::with(['category:id,name,slug', 'brand:id,name,slug'])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews')
            ->where('is_featured', true)
            ->where('is_active', true)
            ->take(8)
            ->get();

        $newProducts = Product::with(['category:id,name,slug', 'brand:id,name,slug'])
            ->withAvg('approvedReviews', 'rating')
            ->withCount('approvedReviews')
            ->where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        $categories = Category::select(['id', 'name', 'slug', 'image'])
            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
            ->where('is_active', true)
            ->take(6)
            ->get();

        $brands = Brand::select(['id', 'name', 'slug', 'logo'])
            ->whereNotNull('logo')
            ->take(12)
            ->get();

        return view('client.home', compact('featuredProducts', 'newProducts', 'categories', 'brands'));
    }
}
