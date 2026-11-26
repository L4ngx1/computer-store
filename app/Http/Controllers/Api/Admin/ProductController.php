<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\ApiController;
use App\Models\AuditLog;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductImage;
use App\Support\SearchHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()->with(['category:id,name,slug', 'brand:id,name,slug']);

        $keyword = SearchHelper::stringParam($request, 'q');
        if ($keyword !== '') {
            $like = '%' . SearchHelper::escapeLike($keyword) . '%';
            $query->where(function ($builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('sku', 'like', $like);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', (int) $request->input('brand_id'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));
        $products = $query->latest()->paginate($perPage)->withQueryString();

        return $this->paginated($products, 'Lấy danh sách sản phẩm thành công.');
    }

    public function show(Product $product): JsonResponse
    {
        $product->load([
            'category',
            'brand',
            'images',
            'attributes',
            'inventoryMovements' => fn ($query) => $query->latest()->take(20),
        ]);

        return $this->success($product, 'Lấy chi tiết sản phẩm thành công.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku',
            'slug' => 'nullable|string|unique:products,slug',
            'summary' => 'nullable|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'stock' => 'required|integer|min:0',
            'warranty_period' => 'nullable|integer|min:0|max:120',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'is_active' => 'required|boolean',
            'is_featured' => 'required|boolean',
            'attributes' => 'nullable|array',
            'attributes.*.name' => 'nullable|string|max:255',
            'attributes.*.value' => 'nullable|string|max:255',
            'thumbnail' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $uploadedFiles = [];

        DB::beginTransaction();
        try {
            $thumbnailPath = $request->file('thumbnail')->store('products/thumbnails', 'public');
            $uploadedFiles[] = $thumbnailPath;

            $slugSource = ! empty($validated['slug']) ? (string) $validated['slug'] : $validated['name'];

            $product = Product::create([
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'slug' => $this->uniqueSlug($slugSource),
                'summary' => $validated['summary'] ?? null,
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'sale_price' => $validated['sale_price'] ?? null,
                'stock' => (int) $validated['stock'],
                'warranty_period' => $validated['warranty_period'] ?? null,
                'category_id' => (int) $validated['category_id'],
                'brand_id' => ! empty($validated['brand_id']) ? (int) $validated['brand_id'] : null,
                'is_active' => (bool) $validated['is_active'],
                'is_featured' => (bool) $validated['is_featured'],
                'thumbnail' => $thumbnailPath,
            ]);

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    if (! $imageFile) {
                        continue;
                    }
                    $imagePath = $imageFile->store('products/images', 'public');
                    $uploadedFiles[] = $imagePath;
                    $product->images()->create(['image_path' => $imagePath]);
                }
            }

            foreach ($validated['attributes'] ?? [] as $attribute) {
                if (filled($attribute['name'] ?? null) && filled($attribute['value'] ?? null)) {
                    $product->attributes()->create([
                        'name' => $attribute['name'],
                        'value' => $attribute['value'],
                    ]);
                }
            }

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
                    'actor_id' => Auth::id(),
                    'action' => 'product.created',
                    'description' => Str::limit("Tạo sản phẩm: {$product->name}", 250),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['product_id' => $product->id, 'sku' => $product->sku],
                ]);
            }

            DB::commit();

            return $this->success(
                $product->load(['category', 'brand', 'images', 'attributes']),
                'Sản phẩm đã được tạo thành công.',
                201
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error('Error creating product: ' . $e->getMessage());

            foreach ($uploadedFiles as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return $this->error('Đã có lỗi xảy ra khi tạo sản phẩm. Vui lòng thử lại.', 500);
        }
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|unique:products,sku,' . $product->id,
            'slug' => 'nullable|string|unique:products,slug,' . $product->id,
            'summary' => 'nullable|string',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0|lte:price',
            'stock' => 'required|integer|min:0',
            'warranty_period' => 'nullable|integer|min:0|max:120',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'is_active' => 'required|boolean',
            'is_featured' => 'required|boolean',
            'attributes' => 'nullable|array',
            'attributes.*.name' => 'nullable|string|max:255',
            'attributes.*.value' => 'nullable|string|max:255',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'delete_thumbnail' => 'nullable|boolean',
            'delete_images' => 'nullable|array',
            'delete_images.*' => 'integer',
            'replace_images' => 'nullable|array',
            'replace_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $newFiles = [];
        $oldFilesToDelete = [];
        $oldStock = (int) $product->stock;

        DB::beginTransaction();
        try {
            $updateData = [
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'summary' => $validated['summary'] ?? null,
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'sale_price' => $validated['sale_price'] ?? null,
                'stock' => (int) $validated['stock'],
                'warranty_period' => $validated['warranty_period'] ?? null,
                'category_id' => (int) $validated['category_id'],
                'brand_id' => ! empty($validated['brand_id']) ? (int) $validated['brand_id'] : null,
                'is_active' => (bool) $validated['is_active'],
                'is_featured' => (bool) $validated['is_featured'],
            ];

            $slugSource = ! empty($validated['slug']) ? (string) $validated['slug'] : $validated['name'];
            $updateData['slug'] = $this->uniqueSlug($slugSource, $product->id);

            if ($request->hasFile('thumbnail')) {
                $oldThumb = $product->getRawOriginal('thumbnail');
                if ($oldThumb) {
                    $oldFilesToDelete[] = $oldThumb;
                }
                $newThumb = $request->file('thumbnail')->store('products/thumbnails', 'public');
                $newFiles[] = $newThumb;
                $updateData['thumbnail'] = $newThumb;
            } elseif ($request->boolean('delete_thumbnail')) {
                $oldThumb = $product->getRawOriginal('thumbnail');
                if ($oldThumb) {
                    $oldFilesToDelete[] = $oldThumb;
                }
                $updateData['thumbnail'] = null;
            }

            $deleteIds = array_map('intval', $validated['delete_images'] ?? []);
            if (! empty($deleteIds)) {
                $imagesToDelete = $product->images()->whereIn('id', $deleteIds)->get();
                foreach ($imagesToDelete as $image) {
                    /** @var ProductImage $image */
                    $imagePath = $image->getRawOriginal('image_path');
                    if ($imagePath) {
                        $oldFilesToDelete[] = $imagePath;
                    }
                    $image->delete();
                }
            }

            foreach ($request->file('replace_images', []) as $imageId => $replacementFile) {
                if (! $replacementFile) {
                    continue;
                }
                /** @var ProductImage|null $image */
                $image = $product->images()->whereKey((int) $imageId)->first();
                if (! $image instanceof ProductImage || in_array((int) $imageId, $deleteIds, true)) {
                    continue;
                }

                $oldPath = $image->getRawOriginal('image_path');
                if ($oldPath) {
                    $oldFilesToDelete[] = $oldPath;
                }

                $newPath = $replacementFile->store('products/images', 'public');
                $newFiles[] = $newPath;
                $image->update(['image_path' => $newPath]);
            }

            if ($request->hasFile('images')) {
                foreach ($request->file('images') as $imageFile) {
                    if (! $imageFile) {
                        continue;
                    }
                    $imagePath = $imageFile->store('products/images', 'public');
                    $newFiles[] = $imagePath;
                    $product->images()->create(['image_path' => $imagePath]);
                }
            }

            $product->update($updateData);

            $product->attributes()->delete();
            foreach ($validated['attributes'] ?? [] as $attribute) {
                if (filled($attribute['name'] ?? null) && filled($attribute['value'] ?? null)) {
                    $product->attributes()->create([
                        'name' => $attribute['name'],
                        'value' => $attribute['value'],
                    ]);
                }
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
                    'actor_id' => Auth::id(),
                    'action' => 'product.updated',
                    'description' => Str::limit("Cập nhật sản phẩm: {$product->name}", 250),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'metadata' => ['product_id' => $product->id, 'stock_delta' => $stockDelta],
                ]);
            }

            DB::commit();

            foreach (array_unique(array_filter($oldFilesToDelete)) as $path) {
                if (! filter_var($path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return $this->success(
                $product->fresh(['category', 'brand', 'images', 'attributes']),
                'Sản phẩm đã được cập nhật thành công.'
            );
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Error updating product {$product->id}: " . $e->getMessage());

            foreach ($newFiles as $path) {
                if ($path && Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return $this->error('Đã có lỗi xảy ra khi cập nhật. Vui lòng thử lại.', 500);
        }
    }

    public function destroy(Product $product): JsonResponse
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
            if (! filter_var($path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        return $this->success(null, 'Sản phẩm đã được xóa.');
    }

    private function uniqueSlug(string $value, ?int $ignoreId = null): string
    {
        $base = Str::slug($value) ?: 'product';
        $slug = $base;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
