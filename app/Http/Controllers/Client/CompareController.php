<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    public const MAX_ITEMS = 4;

    public function index(): View
    {
        $ids = array_values(array_unique(array_map('intval', (array) session('compare_ids', []))));
        $products = collect();

        if (! empty($ids)) {
            $loaded = Product::query()
                ->whereIn('id', $ids)
                ->where('is_active', true)
                ->with(['category:id,name,slug', 'brand:id,name,slug', 'attributes'])
                ->get()
                ->keyBy('id');

            $products = collect($ids)
                ->map(fn ($id) => $loaded->get($id))
                ->filter()
                ->values();
        }

        $attributeNames = $products
            ->flatMap(function ($p) {
                /** @var Product $p */
                return $p->attributes->pluck('name');
            })
            ->filter()
            ->unique()
            ->values();

        return view('client.compare', compact('products', 'attributeNames'));
    }

    public function toggle(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        $ids = array_values(array_unique(array_map('intval', (array) session('compare_ids', []))));

        if (in_array($product->id, $ids, true)) {
            $ids = array_values(array_filter($ids, fn ($id) => $id !== $product->id));
            session(['compare_ids' => $ids]);
            $message = 'Đã xóa sản phẩm khỏi danh sách so sánh.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'compared' => false,
                    'count' => count($ids),
                    'message' => $message,
                ]);
            }

            return redirect()->back()->with('cart_success', $message);
        }

        if (! $product->is_active) {
            $message = 'Sản phẩm hiện không khả dụng.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'message' => $message, 'count' => count($ids)], 422)
                : redirect()->back()->with('cart_error', $message);
        }

        if (count($ids) >= self::MAX_ITEMS) {
            $message = 'Chỉ có thể so sánh tối đa ' . self::MAX_ITEMS . ' sản phẩm cùng lúc.';

            return $request->expectsJson()
                ? response()->json(['success' => false, 'compared' => false, 'count' => count($ids), 'message' => $message], 422)
                : redirect()->back()->with('cart_error', $message);
        }

        $ids[] = $product->id;
        session(['compare_ids' => $ids]);
        $message = 'Đã thêm "' . $product->name . '" vào so sánh (' . count($ids) . '/' . self::MAX_ITEMS . ').';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'compared' => true,
                'count' => count($ids),
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('cart_success', $message);
    }

    public function clear(Request $request): JsonResponse|RedirectResponse
    {
        session()->forget('compare_ids');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'count' => 0,
                'message' => 'Đã xóa toàn bộ danh sách so sánh.',
            ]);
        }

        return redirect()->route('client.compare')->with('cart_success', 'Đã xóa toàn bộ danh sách so sánh.');
    }
}
