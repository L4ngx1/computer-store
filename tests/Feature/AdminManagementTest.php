<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\DashboardStats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminManagementTest extends TestCase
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

    public function test_dashboard_stats_counts_all_low_stock_and_uses_completed_at(): void
    {
        $cat = Category::create(['name' => 'CPU', 'slug' => 'cpu', 'is_active' => true]);

        for ($i = 1; $i <= 7; $i++) {
            Product::create([
                'name' => "Low Stock {$i}",
                'slug' => "low-stock-{$i}",
                'sku' => "LOW-{$i}",
                'price' => 1000000,
                'stock' => 2,
                'thumbnail' => 'products/pc-office-1.jpg',
                'category_id' => $cat->id,
                'is_active' => true,
            ]);
        }

        $order = Order::create([
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '0987654321',
            'shipping_address' => 'Ha Noi',
            'total_amount' => 5000000,
            'payment_method' => 'COD',
            'status' => 'completed',
        ]);
        // Created 2 months ago, completed today -> must count in today & this month revenue
        $order->forceFill([
            'created_at' => now()->subMonths(2),
            'completed_at' => now(),
        ])->saveQuietly();

        $stats = (new DashboardStats())->get();
        $this->assertEquals(7, $stats['counts']['low_stock_products']);
        $this->assertCount(5, $stats['low_stock_products']);
        $this->assertEquals(5000000.0, $stats['counts']['revenue_today']);
        $this->assertEquals(5000000.0, $stats['counts']['revenue_month']);
    }

    public function test_admin_can_crud_product_without_brand_and_delete_ordered_product_safely(): void
    {
        Storage::fake('public');
        $admin = $this->createUser([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        $cat = Category::create(['name' => 'PC Custom', 'slug' => 'pc-custom', 'is_active' => true]);

        $this->actingAs($admin)->post('/admin/products', [
            'name' => 'PC Không Thương Hiệu',
            'price' => 15000000,
            'category_id' => $cat->id,
            'brand_id' => '',
            'stock' => 10,
            'warranty_period' => 24,
            'thumbnail' => $this->fakePng(),
            'is_active' => '1',
        ])->assertRedirect('/admin/products');

        $product = Product::where('name', 'PC Không Thương Hiệu')->firstOrFail();
        $this->assertNull($product->brand_id);
        $this->assertEquals(24, $product->warranty_period);
        $rawThumb = $product->getRawOriginal('thumbnail');
        Storage::disk('public')->assertExists($rawThumb);

        // Link product to an order item
        $order = Order::create([
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '0987654321',
            'shipping_address' => 'Ha Noi',
            'total_amount' => 15000000,
            'payment_method' => 'COD',
            'status' => 'pending',
        ]);
        $orderItem = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 1,
            'price' => 15000000,
        ]);

        // Deleting ordered product succeeds, nulls order_items.product_id, and deletes file
        $this->actingAs($admin)->delete("/admin/products/{$product->id}")
            ->assertRedirect('/admin/products')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $orderItem->refresh();
        $this->assertNull($orderItem->product_id);
        $this->assertEquals('PC Không Thương Hiệu', $orderItem->product_name);
        Storage::disk('public')->assertMissing($rawThumb);
    }

    public function test_admin_user_role_customer_validation_and_audit_undo_guardrails(): void
    {
        $admin = $this->createUser([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Create customer user
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Customer One',
            'email' => 'cust1@example.com',
            'password' => 'Client1234',
            'password_confirmation' => 'Client1234',
            'role' => 'customer',
        ])->assertRedirect('/admin/users');

        $cust = User::where('email', 'cust1@example.com')->firstOrFail();
        $this->assertEquals('customer', $cust->role);

        // Password update requires min 8 + letter + number
        $this->actingAs($admin)->put("/admin/users/{$cust->id}", [
            'name' => 'Customer Updated',
            'email' => 'cust1@example.com',
            'role' => 'customer',
            'password' => '123',
            'password_confirmation' => '123',
        ])->assertSessionHasErrors('password');

        // Valid update writes audit log
        $this->actingAs($admin)->put("/admin/users/{$cust->id}", [
            'name' => 'Customer Updated',
            'email' => 'cust1@example.com',
            'role' => 'customer',
        ])->assertRedirect('/admin/users');

        $log = AuditLog::where('user_id', $cust->id)->where('action', 'user.updated')->firstOrFail();

        // First undo succeeds
        $this->actingAs($admin)->post("/admin/audit-logs/{$log->id}/undo")->assertSessionHas('success');
        $cust->refresh();
        $this->assertEquals('Customer One', $cust->name);

        // Second undo on same log is blocked
        $this->actingAs($admin)->post("/admin/audit-logs/{$log->id}/undo")->assertSessionHas('error');

        // Admin cannot demote themselves
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", [
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'role' => 'customer',
        ])->assertSessionHasErrors('role');
    }

    public function test_order_state_machine_and_cancel_restock_and_slug_collision_safety(): void
    {
        $admin = $this->createUser([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin1234'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Brand slug collision safety
        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Asus ROG'])->assertRedirect('/admin/brands');
        $this->actingAs($admin)->post('/admin/brands', ['name' => 'Asus-ROG'])->assertRedirect('/admin/brands');
        $this->assertDatabaseHas('brands', ['slug' => 'asus-rog']);
        $this->assertDatabaseHas('brands', ['slug' => 'asus-rog-2']);

        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $product = Product::create([
            'name' => 'ROG Zephyrus',
            'slug' => 'rog-zephyrus',
            'sku' => 'ROG-Z1',
            'price' => 40000000,
            'stock' => 5,
            'thumbnail' => 'products/laptop-gaming-1.jpg',
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $order = Order::create([
            'customer_name' => 'Buyer',
            'customer_email' => 'buyer@example.com',
            'customer_phone' => '0987654321',
            'shipping_address' => 'Ha Noi',
            'total_amount' => 40000000,
            'payment_method' => 'COD',
            'status' => 'pending',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'quantity' => 2,
            'price' => 40000000,
        ]);

        // Invalid transition pending -> completed is rejected
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'completed'])
            ->assertSessionHas('error');

        // Cannot delete non-cancelled order
        $this->actingAs($admin)->delete("/admin/orders/{$order->id}")
            ->assertSessionHas('error');

        // Cancel order restores stock and logs InventoryMovement
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertSessionHas('success');

        $product->refresh();
        $this->assertEquals(7, $product->stock);
        $this->assertTrue(InventoryMovement::where('product_id', $product->id)->where('type', 'cancel_restock')->exists());

        // Cannot transition out of cancelled
        $this->actingAs($admin)->patch("/admin/orders/{$order->id}/status", ['status' => 'processing'])
            ->assertSessionHas('error');

        // Now cancelled order can be deleted
        $this->actingAs($admin)->delete("/admin/orders/{$order->id}")
            ->assertRedirect('/admin/orders');
    }
}
