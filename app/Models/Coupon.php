<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'value',
        'min_order_amount',
        'max_discount',
        'usage_limit',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_amount' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Evaluate coupon eligibility and computed discount against a subtotal.
     *
     * @return array{valid: bool, error: ?string, discount: float}
     */
    public function evaluateFor(float $subtotal): array
    {
        if (! $this->is_active) {
            return ['valid' => false, 'error' => 'Mã giảm giá hiện đang tạm ngưng.', 'discount' => 0.0];
        }

        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return ['valid' => false, 'error' => 'Mã giảm giá chưa tới thời gian áp dụng.', 'discount' => 0.0];
        }

        if ($this->expires_at && $now->gt($this->expires_at)) {
            return ['valid' => false, 'error' => 'Mã giảm giá đã hết hạn sử dụng.', 'discount' => 0.0];
        }

        if ($this->usage_limit !== null && $this->usage_limit > 0 && $this->used_count >= $this->usage_limit) {
            return ['valid' => false, 'error' => 'Mã giảm giá đã hết lượt sử dụng.', 'discount' => 0.0];
        }

        $minAmount = (float) $this->min_order_amount;
        if ($subtotal < $minAmount) {
            $formattedMin = number_format($minAmount, 0, ',', '.') . 'đ';

            return ['valid' => false, 'error' => "Đơn hàng tối thiểu {$formattedMin} mới áp dụng được mã này.", 'discount' => 0.0];
        }

        if ($this->type === 'percent') {
            $discount = round($subtotal * ((float) $this->value / 100), 0);
            if ($this->max_discount !== null && (float) $this->max_discount > 0) {
                $discount = min($discount, (float) $this->max_discount);
            }
        } else {
            $discount = (float) $this->value;
        }

        $discount = max(0.0, min($discount, $subtotal));

        return ['valid' => true, 'error' => null, 'discount' => $discount];
    }
}
