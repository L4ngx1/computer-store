<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function index()
    {
        $reviews = Auth::user()->reviews()
            ->with('product:id,name,slug')
            ->latest()
            ->paginate(10);

        return view('client.reviews', compact('reviews'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        if (! $product->is_active) {
            return back()->with('error', 'Sản phẩm không còn kinh doanh.');
        }

        $throttleKey = 'review-store:' . Auth::id() . ':' . $product->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 3)) {
            return back()->with('error', 'Bạn đã thao tác quá nhiều lần. Vui lòng thử lại sau ít phút.');
        }
        RateLimiter::hit($throttleKey, 300);

        $cleanedComment = trim(strip_tags((string) $request->input('comment', '')));
        $validator = Validator::make([
            'rating' => $request->input('rating'),
            'comment' => $cleanedComment,
        ], [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.integer' => 'Điểm đánh giá không hợp lệ.',
            'rating.min' => 'Điểm đánh giá thấp nhất là 1 sao.',
            'rating.max' => 'Điểm đánh giá cao nhất là 5 sao.',
            'comment.required' => 'Vui lòng nhập nội dung đánh giá.',
            'comment.min' => 'Nội dung đánh giá cần ít nhất 10 ký tự.',
            'comment.max' => 'Nội dung đánh giá không được vượt quá 2000 ký tự.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        if (Auth::user()->reviews()->where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        }

        try {
            Auth::user()->reviews()->create([
                'product_id' => $product->id,
                'rating' => (int) $request->input('rating'),
                'comment' => $cleanedComment,
                'is_approved' => false,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', 'Bạn đã đánh giá sản phẩm này rồi.');
        }

        return back()->with('success', 'Cảm ơn bạn đã đánh giá! Đánh giá của bạn đang chờ kiểm duyệt.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $review = Auth::user()->reviews()->findOrFail($id);

        $cleanedComment = trim(strip_tags((string) $request->input('comment', '')));
        $validator = Validator::make([
            'rating' => $request->input('rating'),
            'comment' => $cleanedComment,
        ], [
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.min' => 'Điểm đánh giá thấp nhất là 1 sao.',
            'rating.max' => 'Điểm đánh giá cao nhất là 5 sao.',
            'comment.required' => 'Vui lòng nhập nội dung đánh giá.',
            'comment.min' => 'Nội dung đánh giá cần ít nhất 10 ký tự.',
            'comment.max' => 'Nội dung đánh giá không được vượt quá 2000 ký tự.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        $review->update([
            'rating' => (int) $request->input('rating'),
            'comment' => $cleanedComment,
            'is_approved' => false,
        ]);

        return back()->with('success', 'Đã cập nhật đánh giá. Đánh giá của bạn đang chờ kiểm duyệt lại.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $review = Auth::user()->reviews()->findOrFail($id);
        $review->delete();

        return back()->with('success', 'Đã xóa đánh giá của bạn.');
    }
}
