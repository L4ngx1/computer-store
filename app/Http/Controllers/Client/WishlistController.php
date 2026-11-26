<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function toggle(Product $product): JsonResponse|RedirectResponse
    {
        if (! $product->is_active) {
            if (request()->wantsJson()) {
                return response()->json(['message' => 'Sản phẩm không còn kinh doanh.'], 404);
            }

            return back()->with('error', 'Sản phẩm không còn kinh doanh.');
        }

        $wishlist = Wishlist::where('user_id', Auth::id())
            ->where('product_id', $product->id)
            ->first();

        if ($wishlist) {
            $wishlist->delete();
            $message = 'Đã xóa khỏi danh sách yêu thích.';
            $added = false;
        } else {
            try {
                Wishlist::create([
                    'user_id' => Auth::id(),
                    'product_id' => $product->id,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Concurrent double-click: already added
            }
            $message = 'Đã thêm vào danh sách yêu thích.';
            $added = true;
        }

        if (request()->wantsJson()) {
            return response()->json(['added' => $added, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function index()
    {
        $wishlists = Auth::user()->wishlist()
            ->whereHas('product', fn ($q) => $q->where('is_active', true))
            ->with('product:id,name,slug,thumbnail,price,sale_price,stock,is_active')
            ->latest()
            ->paginate(12);

        return view('client.wishlist', compact('wishlists'));
    }
}
