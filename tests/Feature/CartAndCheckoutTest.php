<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_cart_clamps_stock_and_checkout_requires_verified_email(): void
    {
        $cat = Category::create(['name' => 'GPU', 'slug' => 'gpu', 'is_active' => true]);
        $product = Product::create([
            'name' => 'RTX 4070',
            'slug' => 'rtx-4070',
            'sku' => 'VGA-4070',
            'price' => 18000000,
            'sale_price' => 16500000,
            'stock' => 3,
            'thumbnail' => 'products/pc-gaming-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $unverified = $this->createUser([
            'name' => 'Unverified',
            'email' => 'unverified@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
        ]);

        // Add more than stock -> clamped to 3
        $this->actingAs($unverified)->post("/page/cart/add/{$product->id}", ['quantity' => 10])
            ->assertSessionHas('cart_success');

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $unverified->id,
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        // Unverified user redirected to verify-email
        $this->actingAs($unverified)->get('/page/checkout')->assertRedirect('/verify-email');

        // Verify email -> checkout succeeds, deducts stock, clears cart, redirects to #orders
        $unverified->forceFill(['email_verified_at' => now()])->save();

        $checkoutResp = $this->actingAs($unverified)->post('/page/checkout', [
            'email' => 'unverified@example.com',
            'first_name' => 'Nguyen',
            'last_name' => 'Khach',
            'address' => '175 Tay Son',
            'city' => 'Ha Noi',
            'zip' => '100000',
            'phone' => '0987654321',
            'shipping' => 'standard',
        ]);

        $checkoutResp->assertRedirect(route('client.account') . '#orders');
        $checkoutResp->assertSessionHas('success');

        $product->refresh();
        $this->assertEquals(0, $product->stock);
        $this->assertEquals(0, CartItem::where('user_id', $unverified->id)->count());
        $this->assertDatabaseHas('orders', [
            'user_id' => $unverified->id,
            'total_amount' => 49500000,
            'status' => 'pending',
        ]);
    }

    public function test_out_of_stock_product_cannot_be_updated_to_positive_quantity(): void
    {
        $cat = Category::create(['name' => 'RAM', 'slug' => 'ram', 'is_active' => true]);
        $product = Product::create([
            'name' => 'DDR5 32GB',
            'slug' => 'ddr5-32gb',
            'sku' => 'RAM-32',
            'price' => 3500000,
            'stock' => 2,
            'thumbnail' => 'products/pc-office-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $user = $this->createUser([
            'name' => 'Buyer',
            'email' => 'buyer@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        CartItem::create(['user_id' => $user->id, 'product_id' => $product->id, 'quantity' => 1]);
        $product->update(['stock' => 0]);

        $this->actingAs($user)->post('/page/cart/update', [
            'quantities' => [$product->id => 5],
        ])->assertRedirect('/page/cart');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
        ]);
    }
}
