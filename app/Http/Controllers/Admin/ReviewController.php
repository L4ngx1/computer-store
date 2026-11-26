<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ProductReview;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Kiểm duyệt đánh giá sản phẩm trong khu vực quản trị.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProductReview::with(['product:id,name,slug', 'user:id,name,email'])->latest();

        if ($request->filled('status')) {
            $query->where('is_approved', $request->input('status') === 'approved');
        }

        if ($request->filled('rating')) {
            $query->where('rating', (int) $request->input('rating'));
        }

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->input('product_id'));
        }

        $q = SearchHelper::stringParam($request, 'q');
        if ($q !== '') {
            $like = '%' . SearchHelper::escapeLike($q) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('comment', 'like', $like)
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like))
                    ->orWhereHas('product', fn ($product) => $product
                        ->where('name', 'like', $like));
            });
        }

        $reviews = $query->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews'));
    }

    public function approve(Request $request, ProductReview $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $review->user_id,
                'actor_id' => Auth::id(),
                'action' => 'review.approved',
                'description' => Str::limit("Duyệt đánh giá #{$review->id}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['review_id' => $review->id, 'product_id' => $review->product_id],
            ]);
        }

        return back()->with('success', 'Đã duyệt đánh giá.');
    }

    public function reject(Request $request, ProductReview $review): RedirectResponse
    {
        $review->update(['is_approved' => false]);

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $review->user_id,
                'actor_id' => Auth::id(),
                'action' => 'review.rejected',
                'description' => Str::limit("Ẩn đánh giá #{$review->id}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['review_id' => $review->id, 'product_id' => $review->product_id],
            ]);
        }

        return back()->with('success', 'Đã chuyển đánh giá sang trạng thái chờ duyệt.');
    }

    public function destroy(Request $request, ProductReview $review): RedirectResponse
    {
        $meta = ['review_id' => $review->id, 'product_id' => $review->product_id, 'user_id' => $review->user_id];
        $review->delete();

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => $meta['user_id'],
                'actor_id' => Auth::id(),
                'action' => 'review.deleted',
                'description' => Str::limit("Xóa đánh giá #{$meta['review_id']}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => $meta,
            ]);
        }

        return back()->with('success', 'Đã xóa đánh giá.');
    }
}
