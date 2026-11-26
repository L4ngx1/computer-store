<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Support\SearchHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with(['category', 'brand']);

        $search = SearchHelper::stringParam($request, 'search');
        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $query->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($request->input('stock') === 'low') {
            $query->where('stock', '<=', 5);
        }

        $products = $query->latest()->paginate(15)->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create()
    {
        $categories = Category::query()->select(['id', 'name'])->orderBy('name')->get();
        $brands = Brand::query()->select(['id', 'name'])->orderBy('name')->get();

        return view('admin.products.create', compact('categories', 'brands'));
    }

    public function show(Product $product)
    {
        $product->load([
            'category',
            'brand',
            'images',
            'attributes',
            'inventoryMovements' => fn ($query) => $query->latest()->take(20),
        ]);

        return view('admin.products.show', compact('product'));
    }

    public function edit(Product $product)
    {
        $product->load(['category', 'brand', 'images', 'attributes']);
        $categories = Category::query()->select(['id', 'name'])->orderBy('name')->get();
        $brands = Brand::query()->select(['id', 'name'])->orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories', 'brands'));
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'description' => 'nullable|string',
            'summary' => 'nullable|string|max:500',
            'stock' => 'nullable|integer|min:0',
            'warranty_period' => 'nullable|integer|min:0|max:120',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $validatedData['slug'] = $this->uniqueSlug($validatedData['name']);
        $validatedData['sku'] = $this->uniqueSku();
        $validatedData['brand_id'] = ! empty($validatedData['brand_id']) ? (int) $validatedData['brand_id'] : null;
        $validatedData['stock'] = (int) ($validatedData['stock'] ?? 0);
        $validatedData['warranty_period'] = $validatedData['warranty_period'] ?? null;
        $validatedData['is_featured'] = $request->boolean('is_featured');
        $validatedData['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        if ($request->hasFile('thumbnail')) {
            $validatedData['thumbnail'] = $request->file('thumbnail')->store('products', 'public');
        }

        $product = Product::create($validatedData);

        if ($product->stock > 0) {
            InventoryMovement::create([
                'product_id' => $product->id,
                'quantity' => $product->stock,
                'type' => 'initial',
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'note' => 'Khởi tạo tồn kho sản phẩm mới',
            ]);
        }

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'product.created',
                'description' => Str::limit("Tạo sản phẩm: {$product->name}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['product_id' => $product->id, 'sku' => $product->sku],
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Tạo sản phẩm thành công.');
    }

    public function update(Request $request, Product $product)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'description' => 'nullable|string',
            'summary' => 'nullable|string|max:500',
            'stock' => 'nullable|integer|min:0',
            'warranty_period' => 'nullable|integer|min:0|max:120',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ]);

        $oldThumbnail = $product->getRawOriginal('thumbnail');
        $oldStock = (int) $product->stock;

        $validatedData['slug'] = $this->uniqueSlug($validatedData['name'], $product->id);
        $validatedData['brand_id'] = ! empty($validatedData['brand_id']) ? (int) $validatedData['brand_id'] : null;
        $validatedData['is_featured'] = $request->boolean('is_featured');
        $validatedData['is_active'] = $request->boolean('is_active');
        $validatedData['warranty_period'] = array_key_exists('warranty_period', $validatedData)
            ? $validatedData['warranty_period']
            : $product->warranty_period;
        $validatedData['stock'] = array_key_exists('stock', $validatedData) && $validatedData['stock'] !== null
            ? (int) $validatedData['stock']
            : $oldStock;

        $newThumbnail = null;
        if ($request->hasFile('thumbnail')) {
            $newThumbnail = $request->file('thumbnail')->store('products', 'public');
            $validatedData['thumbnail'] = $newThumbnail;
        }

        $product->update($validatedData);

        if ($newThumbnail && $oldThumbnail && ! filter_var($oldThumbnail, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($oldThumbnail);
        }

        $stockDelta = (int) $product->stock - $oldStock;
        if ($stockDelta !== 0) {
            InventoryMovement::create([
                'product_id' => $product->id,
                'quantity' => $stockDelta,
                'type' => 'adjustment',
                'reference_type' => Product::class,
                'reference_id' => $product->id,
                'note' => "Cập nhật tồn kho thủ công ({$oldStock} -> {$product->stock})",
            ]);
        }

        if (Auth::id()) {
            AuditLog::create([
                'user_id' => null,
                'actor_id' => Auth::id(),
                'action' => 'product.updated',
                'description' => Str::limit("Cập nhật sản phẩm: {$product->name}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['product_id' => $product->id, 'stock_delta' => $stockDelta],
            ]);
        }

        return redirect()->route('admin.products.index')->with('success', 'Cập nhật sản phẩm thành công.');
    }

    public function destroy(Product $product)
    {
        $thumbnail = $product->getRawOriginal('thumbnail');
        $imagePaths = $product->images()->get()->map(fn ($img) => $img->getRawOriginal('image_path'))->all();
        $productMeta = ['product_id' => $product->id, 'name' => $product->name, 'sku' => $product->sku];

        DB::transaction(function () use ($product, $productMeta) {
            $product->images()->delete();
            $product->attributes()->delete();
            $product->delete();

            if (Auth::id()) {
                AuditLog::create([
                    'user_id' => null,
                    'actor_id' => Auth::id(),
                    'action' => 'product.deleted',
                    'description' => Str::limit("Xóa sản phẩm: {$productMeta['name']}", 250),
                    'ip_address' => request()->ip(),
                    'user_agent' => request()->userAgent(),
                    'metadata' => $productMeta,
                ]);
            }
        });

        foreach (array_filter(array_merge([$thumbnail], $imagePaths)) as $path) {
            if (! filter_var($path, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($path);
            }
        }

        return redirect()->route('admin.products.index')->with('success', 'Đã xóa sản phẩm.');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function uniqueSku(): string
    {
        do {
            $sku = 'SKU-' . strtoupper(Str::random(8));
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }
}
