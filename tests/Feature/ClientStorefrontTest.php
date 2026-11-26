<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientStorefrontTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_guest_account_redirects_to_login_instead_of_500(): void
    {
        $this->get('/page/account')->assertRedirect('/login');
        $this->get('/page/wishlist')->assertRedirect('/login');
        $this->get('/page/checkout')->assertRedirect('/login');
    }

    public function test_catalog_search_and_product_detail_work_without_brand_and_escape_xss(): void
    {
        $cat = Category::create(['name' => 'PC Custom', 'slug' => 'pc-custom', 'is_active' => true]);
        $brand = Brand::create(['name' => 'ASUS', 'slug' => 'asus']);

        $noBrandProduct = Product::create([
            'name' => 'Custom Build RTX',
            'slug' => 'custom-build-rtx',
            'sku' => 'CUSTOM-001',
            'summary' => 'PC lắp ráp tối ưu gaming',
            'description' => '<script>alert("xss")</script>Mo ta chi tiet',
            'price' => 25000000,
            'sale_price' => 22000000,
            'stock' => 5,
            'warranty_period' => 24,
            'thumbnail' => 'products/pc-gaming-1.jpg',
            'category_id' => $cat->id,
            'brand_id' => null,
            'is_active' => true,
            'is_featured' => true,
        ]);

        Product::create([
            'name' => 'ASUS Monitor',
            'slug' => 'asus-monitor',
            'sku' => 'MON-001',
            'price' => 5000000,
            'stock' => 10,
            'thumbnail' => 'products/pc-office-1.jpg',
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $this->get('/')->assertStatus(200)->assertSee('Custom Build RTX');
        $this->get('/page/catalog?on_sale=1')->assertStatus(200)->assertSee('Custom Build RTX')->assertDontSee('ASUS Monitor');
        $this->get('/page/search?q=CUSTOM-001')->assertStatus(200)->assertSee('Custom Build RTX');
        // Array query parameter must not crash with 500
        $this->get('/page/search?q[]=invalid')->assertStatus(200);

        $detail = $this->get('/page/product/' . $noBrandProduct->slug);
        $detail->assertStatus(200);
        $detail->assertSee('Không có thương hiệu');
        $detail->assertSee('24 tháng');
        $detail->assertDontSee('<script>alert("xss")</script>', false);
        $detail->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_account_profile_password_update_and_pending_order_cancellation(): void
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Laptop Pro',
            'slug' => 'laptop-pro',
            'sku' => 'LAP-PRO-1',
            'price' => 30000000,
            'stock' => 8,
            'thumbnail' => 'products/laptop-gaming-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $user = $this->createUser([
            'name' => 'Nguyen Khach',
            'email' => 'khach@example.com',
            'password' => Hash::make('OldPass123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        // Wrong current password fails validation
        $this->actingAs($user)->put('/page/account', [
            'name' => 'Nguyen Khach',
            'email' => 'khach@example.com',
            'current_password' => 'WrongPass',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertSessionHasErrors('current_password');

        // Correct current password succeeds
        $this->actingAs($user)->put('/page/account', [
            'name' => 'Nguyen Khach Moi',
            'email' => 'khach@example.com',
            'phone' => '0987654321',
            'current_password' => 'OldPass123',
            'password' => 'NewPass123',
            'password_confirmation' => 'NewPass123',
        ])->assertSessionHas('success');

        $user->refresh();
        $this->assertEquals('Nguyen Khach Moi', $user->name);
        $this->assertTrue(Hash::check('NewPass123', $user->password));

        // Customer cancels their pending order -> stock restored
        $order = Order::create([
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => '0987654321',
            'shipping_address' => 'Ha Noi',
            'total_amount' => 60000000,
            'payment_method' => 'COD',
            'status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'price' => 30000000,
        ]);

        $this->actingAs($user)->get("/page/orders/{$order->id}")->assertStatus(200)->assertSee('Laptop Pro');

        $this->actingAs($user)->post("/page/orders/{$order->id}/cancel")
            ->assertRedirect(route('client.account') . '#orders')
            ->assertSessionHas('success');

        $order->refresh();
        $product->refresh();
        $this->assertEquals('cancelled', $order->status);
        $this->assertEquals(10, $product->stock);
        $this->assertTrue(InventoryMovement::where('product_id', $product->id)->where('type', 'cancel_restock')->exists());
    }

    public function test_wishlist_reviews_and_contact_form(): void
    {
        $cat = Category::create(['name' => 'Gear', 'slug' => 'gear', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Gaming Mouse',
            'slug' => 'gaming-mouse',
            'sku' => 'MOU-001',
            'price' => 1200000,
            'stock' => 15,
            'thumbnail' => 'products/pc-gaming-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $user = $this->createUser([
            'name' => 'Reviewer',
            'email' => 'rev@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        // Wishlist toggle JSON & page
        $this->actingAs($user)
            ->postJson("/page/wishlist/{$product->id}")
            ->assertStatus(200)
            ->assertJson(['added' => true]);

        $this->actingAs($user)->get('/page/wishlist')->assertStatus(200)->assertSee('Gaming Mouse');

        // Review rejects pure HTML tags that become empty after strip_tags
        $this->actingAs($user)->post("/page/reviews/{$product->id}", [
            'rating' => 5,
            'comment' => '<b><i><u></u></i></b>',
        ])->assertSessionHasErrors('comment');

        // Valid review saves
        $this->actingAs($user)->post("/page/reviews/{$product->id}", [
            'rating' => 5,
            'comment' => 'Chuột cầm rất ôm tay, cảm biến cực kỳ chính xác!',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('product_reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'is_approved' => false,
        ]);

        // Contact form saves message
        $this->post('/page/contact', [
            'name' => 'Khách Cần Tư Vấn',
            'email' => 'contact@example.com',
            'phone' => '0912345678',
            'subject' => 'Hỏi cấu hình PC',
            'message' => 'Tôi muốn tư vấn bộ PC tầm giá 25 triệu đồng.',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'email' => 'contact@example.com',
            'subject' => 'Hỏi cấu hình PC',
        ]);
    }
}
