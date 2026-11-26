<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAttribute;
use App\Models\User;
use App\Support\OrderStatusManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StorefrontEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(array $attrs): User
    {
        $user = new User();
        $user->forceFill($attrs)->save();

        return $user;
    }

    public function test_live_search_suggest_and_ajax_add_to_cart(): void
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $activeProduct = Product::create([
            'name' => 'Laptop Gaming Asus ROG',
            'slug' => 'laptop-gaming-asus-rog',
            'sku' => 'ROG-01',
            'price' => 25000000,
            'sale_price' => 22500000,
            'stock' => 3,
            'category_id' => $cat->id,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Laptop Hidden',
            'slug' => 'laptop-hidden',
            'sku' => 'HIDE-01',
            'price' => 10000000,
            'stock' => 5,
            'category_id' => $cat->id,
            'is_active' => false,
        ]);

        // Array param safety & live suggest match
        $this->getJson('/page/search/suggest?q[]=bad')->assertStatus(200)->assertJson(['items' => []]);
        $suggest = $this->getJson('/page/search/suggest?q=ROG')->assertStatus(200);
        $this->assertCount(1, $suggest->json('items'));
        $this->assertEquals('Laptop Gaming Asus ROG', $suggest->json('items.0.name'));

        // AJAX add to cart + clamping + out of stock
        $this->postJson("/page/cart/add/{$activeProduct->id}", ['quantity' => 5])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'cart_count' => 3,
                'quantity' => 3,
            ]);

        $oosProduct = Product::create([
            'name' => 'Out Of Stock GPU',
            'slug' => 'oos-gpu',
            'sku' => 'OOS-1',
            'price' => 15000000,
            'stock' => 0,
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $this->postJson("/page/cart/add/{$oosProduct->id}")->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_product_comparison_toggle_limit_and_clear(): void
    {
        $cat = Category::create(['name' => 'PC', 'slug' => 'pc', 'is_active' => true]);
        $brand = Brand::create(['name' => 'ASUS', 'slug' => 'asus', 'is_active' => true]);

        $products = [];
        for ($i = 1; $i <= 5; $i++) {
            $p = Product::create([
                'name' => "PC Compare {$i}",
                'slug' => "pc-compare-{$i}",
                'sku' => "CMP-{$i}",
                'price' => 10000000 + $i * 1000000,
                'stock' => 5,
                'category_id' => $cat->id,
                'brand_id' => $brand->id,
                'is_active' => true,
            ]);
            ProductAttribute::create(['product_id' => $p->id, 'name' => 'RAM', 'value' => ($i * 8) . 'GB']);
            $products[] = $p;
        }

        for ($i = 0; $i < 4; $i++) {
            $this->postJson("/page/compare/toggle/{$products[$i]->id}")
                ->assertStatus(200)
                ->assertJson(['compared' => true, 'count' => $i + 1]);
        }

        // 5th product exceeds limit of 4
        $this->postJson("/page/compare/toggle/{$products[4]->id}")
            ->assertStatus(422)
            ->assertJson(['success' => false, 'count' => 4]);

        $this->get('/page/compare')
            ->assertStatus(200)
            ->assertSee('PC Compare 1')
            ->assertSee('RAM')
            ->assertSee('8GB');

        $this->deleteJson('/page/compare/clear')->assertStatus(200)->assertJson(['count' => 0]);
        $this->get('/page/compare')->assertStatus(200)->assertSee('Chưa có sản phẩm nào để so sánh');
    }

    public function test_coupon_apply_checkout_bank_transfer_invoice_and_cancel_decrements_usage(): void
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $product = Product::create([
            'name' => 'Workstation Pro',
            'slug' => 'workstation-pro',
            'sku' => 'WS-01',
            'price' => 10000000,
            'stock' => 5,
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'SALE10',
            'name' => 'Giảm 10%',
            'type' => 'percent',
            'value' => 10,
            'min_order_amount' => 1000000,
            'max_discount' => 1500000,
            'usage_limit' => 5,
            'is_active' => true,
        ]);

        $customer = $this->createUser([
            'name' => 'Customer Verified',
            'email' => 'verified-buyer@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $otherCustomer = $this->createUser([
            'name' => 'Other User',
            'email' => 'other@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        CartItem::create(['user_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($customer)
            ->postJson('/page/checkout/coupon', ['code' => 'INVALIDCODE'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($customer)
            ->postJson('/page/checkout/coupon', ['code' => 'sale10'])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'code' => 'SALE10',
                'discount' => 1000000,
                'total' => 9000000,
            ]);

        $this->actingAs($customer)->post('/page/checkout', [
            'email' => 'verified-buyer@example.com',
            'first_name' => 'Nguyen',
            'last_name' => 'An',
            'address' => '123 Nguyen Trai',
            'city' => 'Ha Noi',
            'zip' => '100000',
            'phone' => '0987654321',
            'shipping' => 'standard',
            'payment_method' => 'BANK_TRANSFER',
        ])->assertRedirect(route('client.account') . '#orders');

        $order = Order::firstOrFail();
        $this->assertEquals('SALE10', $order->coupon_code);
        $this->assertEquals(1000000.0, (float) $order->discount_amount);
        $this->assertEquals(9000000.0, (float) $order->total_amount);
        $this->assertEquals('BANK_TRANSFER', $order->payment_method);
        $this->assertEquals(1, $coupon->fresh()->used_count);

        // Printable invoice ownership protection
        $this->actingAs($otherCustomer)->get("/page/orders/{$order->id}/invoice")->assertStatus(403);
        $this->actingAs($customer)
            ->get("/page/orders/{$order->id}/invoice")
            ->assertStatus(200)
            ->assertSee('HÓA ĐƠN BÁN HÀNG #' . $order->id)
            ->assertSee('SALE10');

        // Cancelling order restores stock & decrements coupon usage count
        OrderStatusManager::transition($order, 'cancelled', $customer->id);
        $this->assertEquals(5, $product->fresh()->stock);
        $this->assertEquals(0, $coupon->fresh()->used_count);
    }

    public function test_admin_coupons_contacts_invoice_and_csv_export(): void
    {
        $admin = $this->createUser([
            'name' => 'Super Admin',
            'email' => 'admin-enh@example.com',
            'password' => Hash::make('AdminPass123'),
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        // Admin Coupons CRUD
        $this->actingAs($admin)->post('/admin/coupons', [
            'code' => 'TET2026',
            'name' => 'Lì xì đầu năm',
            'type' => 'fixed',
            'value' => 300000,
            'min_order_amount' => 2000000,
            'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'));

        $coupon = Coupon::where('code', 'TET2026')->firstOrFail();
        $this->actingAs($admin)->get('/admin/coupons')->assertStatus(200)->assertSee('TET2026');
        $this->actingAs($admin)->put("/admin/coupons/{$coupon->id}", [
            'code' => 'TET2026',
            'name' => 'Lì xì cập nhật',
            'type' => 'fixed',
            'value' => 350000,
            'min_order_amount' => 2000000,
            'is_active' => '0',
        ])->assertRedirect(route('admin.coupons.index'));
        $this->assertFalse($coupon->fresh()->is_active);
        $this->actingAs($admin)->delete("/admin/coupons/{$coupon->id}")->assertRedirect(route('admin.coupons.index'));
        $this->assertDatabaseMissing('coupons', ['id' => $coupon->id]);

        // Admin Contact Inbox
        $contact = ContactMessage::create([
            'name' => 'Khách hỏi đáp',
            'email' => 'guest@example.com',
            'subject' => 'Báo giá build PC',
            'message' => 'Xin báo giá cấu hình gaming tầm 25 triệu.',
            'status' => 'new',
        ]);
        $this->actingAs($admin)->get('/admin/contacts')->assertStatus(200)->assertSee('Báo giá build PC');
        $this->actingAs($admin)->patch("/admin/contacts/{$contact->id}/status", [
            'status' => 'replied',
            'admin_note' => 'Đã gửi mail báo giá chi tiết.',
        ])->assertRedirect();
        $this->assertEquals('replied', $contact->fresh()->status);
        $this->assertNotNull($contact->fresh()->replied_at);

        // Admin Orders Invoice + CSV Export
        $order = Order::create([
            'customer_name' => 'Khách Export',
            'customer_email' => 'export@example.com',
            'customer_phone' => '0909123456',
            'shipping_address' => 'Ha Noi',
            'payment_method' => 'COD',
            'status' => 'pending',
            'total_amount' => 15000000,
        ]);

        $this->actingAs($admin)->get("/admin/orders/{$order->id}/invoice")
            ->assertStatus(200)
            ->assertSee('Khách Export');

        $csvRes = $this->actingAs($admin)->get('/admin/orders/export');
        $csvRes->assertStatus(200);
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('content-type'));
        $this->assertStringContainsString('Khách Export', $csvRes->streamedContent());

        // Admin Dashboard renders with chart canvases
        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertStatus(200)
            ->assertSee('revenueChart')
            ->assertSee('orderStatusChart');
    }

    public function test_ajax_cart_update_catalog_filters_and_order_reorder(): void
    {
        $cat = Category::create(['name' => 'Laptop', 'slug' => 'laptop', 'is_active' => true]);
        $inStock = Product::create([
            'name' => 'Laptop In Stock',
            'slug' => 'laptop-in-stock',
            'sku' => 'IN-1',
            'price' => 15000000,
            'stock' => 4,
            'category_id' => $cat->id,
            'is_active' => true,
        ]);
        Product::create([
            'name' => 'Laptop Out Of Stock',
            'slug' => 'laptop-out-stock',
            'sku' => 'OOS-2',
            'price' => 30000000,
            'stock' => 0,
            'category_id' => $cat->id,
            'is_active' => true,
        ]);

        // Catalog in_stock & max_price filters
        $this->get('/page/catalog?in_stock=1&max_price=20000000')
            ->assertStatus(200)
            ->assertSee('Laptop In Stock')
            ->assertDontSee('Laptop Out Of Stock');

        // AJAX Cart update, remove, clear
        $this->postJson("/page/cart/add/{$inStock->id}", ['quantity' => 1])->assertStatus(200);
        $this->postJson('/page/cart/update', ['quantities' => [$inStock->id => 10]])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'clamped' => true,
                'cart_count' => 4,
            ]);
        $this->deleteJson("/page/cart/remove/{$inStock->id}")
            ->assertStatus(200)
            ->assertJson(['success' => true, 'cart_count' => 0]);

        // Reorder & status filter
        $buyer = $this->createUser([
            'name' => 'Reorder Buyer',
            'email' => 'reorder@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);
        $other = $this->createUser([
            'name' => 'Stranger',
            'email' => 'stranger@example.com',
            'password' => Hash::make('Password123'),
            'role' => 'customer',
            'email_verified_at' => now(),
        ]);

        $order = Order::create([
            'user_id' => $buyer->id,
            'customer_name' => 'Reorder Buyer',
            'customer_email' => 'reorder@example.com',
            'customer_phone' => '0911222333',
            'shipping_address' => 'Ha Noi',
            'payment_method' => 'COD',
            'status' => 'completed',
            'total_amount' => 30000000,
        ]);
        $order->items()->create([
            'product_id' => $inStock->id,
            'product_name' => $inStock->name,
            'quantity' => 2,
            'price' => 15000000,
        ]);

        $this->actingAs($other)->post("/page/orders/{$order->id}/reorder")->assertStatus(403);
        $this->actingAs($buyer)->post("/page/orders/{$order->id}/reorder")->assertRedirect(route('client.cart'));
        $this->assertEquals(2, CartItem::where('user_id', $buyer->id)->where('product_id', $inStock->id)->value('quantity'));

        $this->actingAs($buyer)->get('/page/account?order_status=completed#orders')
            ->assertStatus(200)
            ->assertSee('#' . $order->id);

        // Buy now redirect to checkout
        $this->actingAs($buyer)->post("/page/cart/add/{$inStock->id}", ['buy_now' => 1])
            ->assertRedirect(route('client.checkout'));
    }
}
