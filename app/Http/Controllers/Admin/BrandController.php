<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Brand;
use App\Support\SearchHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(Request $request): View
    {
        $query = Brand::query()->withCount('products');

        $search = SearchHelper::stringParam($request, 'search');
        if ($search !== '') {
            $like = '%' . SearchHelper::escapeLike($search) . '%';
            $query->where('name', 'like', $like);
        }

        $brands = $query->latest()->paginate(15)->withQueryString();

        return view('admin.brands.index', compact('brands'));
    }

    public function create(): View
    {
        return view('admin.brands.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:brands,name',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data['slug'] = $this->uniqueSlug($data['name']);
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        }

        $brand = Brand::create($data);

        if (Auth::id()) {
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'brand.created',
                'description' => Str::limit("Thêm thương hiệu: {$brand->name}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['brand_id' => $brand->id],
            ]);
        }

        return redirect()->route('admin.brands.index')
            ->with('success', 'Thêm thương hiệu thành công!');
    }

    public function show(Brand $brand): View
    {
        $brand->loadCount('products');

        return view('admin.brands.show', compact('brand'));
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.form', compact('brand'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255|unique:brands,name,' . $brand->id,
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $data['slug'] = $this->uniqueSlug($data['name'], $brand->id);

        $oldLogo = null;
        if ($request->hasFile('logo')) {
            $oldLogo = $brand->getRawOriginal('logo');
            $data['logo'] = $request->file('logo')->store('brands', 'public');
        } else {
            unset($data['logo']);
        }

        $brand->update($data);
        $this->deleteStoredImage($oldLogo);

        if (Auth::id()) {
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'brand.updated',
                'description' => Str::limit("Cập nhật thương hiệu: {$brand->name}", 250),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'metadata' => ['brand_id' => $brand->id],
            ]);
        }

        return redirect()->route('admin.brands.index')
            ->with('success', 'Cập nhật thương hiệu thành công!');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return redirect()->route('admin.brands.index')
                ->with('error', 'Không thể xóa thương hiệu đang có sản phẩm.');
        }

        $oldLogo = $brand->getRawOriginal('logo');
        $meta = ['brand_id' => $brand->id, 'name' => $brand->name];
        $brand->delete();
        $this->deleteStoredImage($oldLogo);

        if (Auth::id()) {
            AuditLog::create([
                'actor_id' => Auth::id(),
                'action' => 'brand.deleted',
                'description' => Str::limit("Xóa thương hiệu: {$meta['name']}", 250),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'metadata' => $meta,
            ]);
        }

        return redirect()->route('admin.brands.index')
            ->with('success', 'Đã xóa thương hiệu!');
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'brand';
        $slug = $base;
        $suffix = 2;

        while (Brand::query()->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path && ! filter_var($path, FILTER_VALIDATE_URL) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
