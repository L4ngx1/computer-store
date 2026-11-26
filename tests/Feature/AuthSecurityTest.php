<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_client_login_records_last_login_and_merges_guest_cart(): void
    {
        $category = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $brand = Brand::create(['name' => 'ASUS', 'slug' => 'asus']);
        $product = Product::create([
            'name' => 'ASUS Vivobook',
            'slug' => 'asus-vivobook',
            'sku' => 'SKU-VIVO-1',
            'price' => 15000000,
            'stock' => 10,
            'thumbnail' => 'products/test.jpg',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'is_active' => true,
        ]);

        $user = $this->createUser([
            'name' => 'Khach Hang',
            'email' => 'client@example.com',
            'password' => Hash::make('Secret123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $this->post('/page/cart/add/' . $product->id, ['quantity' => 2]);

        $response = $this->post('/login', [
            'email' => 'client@example.com',
            'password' => 'Secret123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertNotNull($user->last_login_ip);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 2,
        ]);
    }

    public function test_register_creates_customer_and_merges_guest_cart(): void
    {
        Notification::fake();

        $category = Category::create(['name' => 'PC', 'slug' => 'pc', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Custom PC',
            'slug' => 'custom-pc',
            'sku' => 'SKU-PC-1',
            'price' => 20000000,
            'stock' => 5,
            'thumbnail' => 'products/test.jpg',
            'category_id' => $category->id,
            'is_active' => true,
        ]);

        $this->post('/page/cart/add/' . $product->id, ['quantity' => 1]);

        $response = $this->post('/register', [
            'last_name' => 'Nguyễn',
            'first_name' => 'Văn A',
            'email' => 'NewUser@Example.com',
            'phone' => '0912345678',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
        ]);

        $response->assertRedirect('/verify-email');

        $user = User::where('email', 'newuser@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('Nguyễn Văn A', $user->name);
        $this->assertEquals('customer', $user->role);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_locked_user_is_blocked_on_web_and_api_and_active_session_is_invalidated(): void
    {
        $admin = $this->createUser([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = $this->createUser([
            'name' => 'Locked Customer',
            'email' => 'locked@example.com',
            'password' => Hash::make('Client1234'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $plainToken = $customer->issueApiToken();

        // Locking revokes API token
        $this->actingAs($admin)->patch("/admin/users/{$customer->id}/lock", [
            'locked_reason' => 'Spam',
        ])->assertRedirect();

        $customer->refresh();
        $this->assertTrue($customer->is_locked);
        $this->assertNull($customer->api_token);

        // API login rejected
        $this->postJson('/api/login', [
            'email' => 'locked@example.com',
            'password' => 'Client1234',
        ])->assertStatus(403);

        // Old API token rejected
        $this->withToken($plainToken)->getJson('/api/me')->assertStatus(401);

        // Web login rejected
        $this->post('/login', [
            'email' => 'locked@example.com',
            'password' => 'Client1234',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Existing web session invalidated by EnsureUserNotLocked
        $this->actingAs($customer)->get('/page/account')->assertRedirect('/login');
    }

    public function test_api_token_is_hashed_and_revoked_on_logout_and_password_change(): void
    {
        $user = $this->createUser([
            'name' => 'API User',
            'email' => 'apiuser@example.com',
            'password' => Hash::make('Secret123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $loginResp = $this->postJson('/api/login', [
            'email' => 'apiuser@example.com',
            'password' => 'Secret123',
        ])->assertStatus(200);

        $plainToken = $loginResp->json('data.api_token');
        $this->assertNotEmpty($plainToken);

        // DB stores SHA-256 hash, not plaintext
        $user->refresh();
        $this->assertNotEquals($plainToken, $user->api_token);
        $this->assertEquals(User::hashApiToken($plainToken), $user->api_token);

        // Authenticated request works
        $this->withToken($plainToken)->getJson('/api/me')->assertStatus(200);

        // Changing password rotates token
        $changeResp = $this->withToken($plainToken)->patchJson('/api/me/password', [
            'current_password' => 'Secret123',
            'password' => 'NewSecret123',
            'password_confirmation' => 'NewSecret123',
        ])->assertStatus(200);

        $newToken = $changeResp->json('data.api_token');
        $this->assertNotEquals($plainToken, $newToken);

        // Old token rejected, new token accepted
        $this->withToken($plainToken)->getJson('/api/me')->assertStatus(401);
        $this->withToken($newToken)->getJson('/api/me')->assertStatus(200);

        // Logout revokes token
        $this->withToken($newToken)->postJson('/api/logout')->assertStatus(200);
        $this->withToken($newToken)->getJson('/api/me')->assertStatus(401);
    }

    public function test_admin_login_is_rate_limited_and_blocks_non_admins(): void
    {
        $this->createUser([
            'name' => 'Normal Customer',
            'email' => 'norm@example.com',
            'password' => Hash::make('Secret123'),
            'role' => 'customer',
        ]);

        $this->post('/admin/login', [
            'email' => 'norm@example.com',
            'password' => 'Secret123',
        ])->assertSessionHasErrors('email');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', [
                'email' => 'admin@example.com',
                'password' => 'wrong',
            ]);
        }

        $this->post('/admin/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong',
        ])->assertSessionHasErrors('email');
    }
}
