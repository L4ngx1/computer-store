<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CartSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::query()->where('email', 'khachhang@gmail.com')->first();
        if (! $customer) {
            return;
        }

        $products = Product::query()->where('is_active', true)->take(3)->get();

        foreach ($products as $index => $product) {
            CartItem::updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'product_id' => $product->id,
                ],
                [
                    'quantity' => min(max(1, $index + 1), max(1, (int) $product->stock)),
                ]
            );
        }
    }
}
