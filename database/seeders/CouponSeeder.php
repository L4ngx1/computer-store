<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    public function run(): void
    {
        Coupon::query()->updateOrCreate(
            ['code' => 'WELCOME10'],
            [
                'name' => 'Ưu đãi thành viên mới 10%',
                'type' => 'percent',
                'value' => 10,
                'min_order_amount' => 1000000,
                'max_discount' => 2000000,
                'usage_limit' => null,
                'is_active' => true,
            ]
        );

        Coupon::query()->updateOrCreate(
            ['code' => 'PC500K'],
            [
                'name' => 'Giảm ngay 500.000đ đơn từ 5 triệu',
                'type' => 'fixed',
                'value' => 500000,
                'min_order_amount' => 5000000,
                'max_discount' => null,
                'usage_limit' => null,
                'is_active' => true,
            ]
        );
    }
}
