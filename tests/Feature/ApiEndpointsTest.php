<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    private function fakePng(string $name = 'thumb.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );
    }

    public function test_api_checkout_requires_verified_email_clears_cart_and_matches_summary(): void
    {
        $cat = Category::create(['name' => 'PC', 'slug' => 'pc', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Gaming PC',
            'slug' => 'gaming-pc',
            'sku' => 'PC-1',
            'price' => 20000000,
            'sale_price' => 18000000,
            'stock' => 10,
            'thumbnail' => 'products/pc-gaming-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $user = $this->createUser([
            'name' => 'API Client',
            'email' => 'apiclient@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
        ]);

        $token = $user->issueApiToken();

        // Add item to cart
        $this->withToken($token)->postJson('/api/cart/items', [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertStatus(201);

        // Summary matches subtotal (no bogus shipping 21 or 10% tax)
        $summary = $this->withToken($token)->postJson('/api/cart/summary', [
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertStatus(200);
        $this->assertEquals(36000000, $summary->json('data.total'));

        // Unverified checkout blocked with 403
        $this->withToken($token)->postJson('/api/checkout', [
            'customer_name' => 'API Client',
            'customer_email' => 'apiclient@example.com',
            'customer_phone' => '0912345678',
            'shipping_address' => 'Ha Noi',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertStatus(403);

        // Verify user -> checkout succeeds, clears cart, order visible in /api/orders
        $user->forceFill(['email_verified_at' => now()])->save();

        $checkout = $this->withToken($token)->postJson('/api/checkout', [
            'customer_name' => 'API Client',
            'customer_email' => 'apiclient@example.com',
            'customer_phone' => '0912345678',
            'shipping_address' => 'Ha Noi',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertStatus(201);

        $orderId = $checkout->json('data.id');
        $this->assertEquals(36000000, (float) $checkout->json('data.total_amount'));

        $cartAfter = $this->withToken($token)->getJson('/api/cart')->assertStatus(200);
        $this->assertCount(0, $cartAfter->json('data.items'));

        $this->withToken($token)->getJson('/api/orders')->assertStatus(200);
        $this->withToken($token)->getJson("/api/orders/{$orderId}")->assertStatus(200);
    }

    public function test_api_admin_product_endpoints_and_brand_delete_protection(): void
    {
        Storage::fake('public');

        $admin = $this->createUser([
            'name' => 'Admin API',
            'email' => 'adminapi@example.com',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $token = $admin->issueApiToken();

        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $brand = Brand::create(['name' => 'Dell', 'slug' => 'dell']);

        // POST /api/admin/products without brand_id succeeds with 201
        $createResp = $this->withToken($token)->post('/api/admin/products', [
            'name' => 'API Custom Laptop',
            'sku' => 'API-LAP-01',
            'price' => 25000000,
            'stock' => 5,
            'warranty_period' => 12,
            'category_id' => $cat->id,
            'is_active' => 1,
            'is_featured' => 0,
            'thumbnail' => $this->fakePng(),
        ], ['Accept' => 'application/json']);

        $createResp->assertStatus(201);
        $productId = $createResp->json('data.id');
        $this->assertNotNull($productId);

        // Previously missing index & show now return 200
        $this->withToken($token)->getJson('/api/admin/products')
            ->assertStatus(200)
            ->assertJsonFragment(['sku' => 'API-LAP-01']);

        $this->withToken($token)->getJson("/api/admin/products/{$productId}")
            ->assertStatus(200)
            ->assertJsonPath('data.warranty_period', 12);

        // Update omitting optional brand_id succeeds cleanly
        $this->withToken($token)->patchJson("/api/admin/products/{$productId}", [
            'name' => 'API Custom Laptop v2',
            'sku' => 'API-LAP-01',
            'price' => 24000000,
            'stock' => 6,
            'category_id' => $cat->id,
            'is_active' => true,
            'is_featured' => true,
        ])->assertStatus(200);

        // Brand with products cannot be deleted via API (no cascade wipe!)
        Product::create([
            'name' => 'Dell XPS',
            'slug' => 'dell-xps',
            'sku' => 'DELL-XPS',
            'price' => 30000000,
            'stock' => 3,
            'thumbnail' => 'products/laptop-gaming-1.jpg',
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $this->withToken($token)->deleteJson("/api/admin/brands/{$brand->id}")
            ->assertStatus(422);
        $this->assertDatabaseHas('brands', ['id' => $brand->id]);

        // Cancel order via API restores stock
        $orderResp = $this->withToken($token)->postJson('/api/admin/orders', [
            'customer_name' => 'Walk-in',
            'customer_email' => 'walkin@example.com',
            'customer_phone' => '0901234567',
            'shipping_address' => 'Showroom',
            'payment_method' => 'COD',
            'items' => [['product_id' => $productId, 'quantity' => 2]],
        ])->assertStatus(201);

        $orderId = $orderResp->json('data.id');
        $this->assertEquals(4, Product::find($productId)->stock);

        $this->withToken($token)->patchJson("/api/admin/orders/{$orderId}/status", [
            'status' => 'cancelled',
        ])->assertStatus(200);

        $this->assertEquals(6, Product::find($productId)->stock);

        // Delete product via API
        $this->withToken($token)->deleteJson("/api/admin/products/{$productId}")
            ->assertStatus(200);
    }
}
