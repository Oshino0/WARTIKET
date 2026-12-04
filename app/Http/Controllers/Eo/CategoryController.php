<?php

namespace App\Http\Controllers\Eo;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CategoryController extends Controller
{
    use OwnsRecords;

    public function index()
    {
        return view('eo.categories.index', [
            'categories' => Category::forEo($this->eoId())->withCount('products')->orderBy('name')->paginate(20),
        ]);
    }

    public function create()
    {
        return view('eo.categories.form', ['category' => new Category(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Category::uniqueSlug($data['name']);
        $data['eo_id'] = $this->eoId();

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category = Category::create($data);
        AuditLog::record('category.created', $category);

        return redirect()->route('eo.categories.index')->with('status', 'Kategori ditambahkan.');
    }

    public function edit(Category $category)
    {
        $this->authorizeOwner($category->eo_id);

        return view('eo.categories.form', compact('category'));
    }

    public function update(Request $request, Category $category)
    {
        $this->authorizeOwner($category->eo_id);

        $data = $this->validated($request);

        if ($request->hasFile('image')) {
            if ($category->image) {
                Storage::disk('public')->delete($category->image);
            }
            $data['image'] = $request->file('image')->store('categories', 'public');
        }

        $category->update($data);
        AuditLog::record('category.updated', $category);

        return redirect()->route('eo.categories.index')->with('status', 'Kategori disimpan.');
    }

    public function destroy(Category $category)
    {
        $this->authorizeOwner($category->eo_id);

        if ($category->products()->exists()) {
            return back()->withErrors(['category' => 'Kategori masih memiliki produk. Pindahkan atau hapus produknya dulu.']);
        }

        $category->delete(); // soft delete
        AuditLog::record('category.deleted', $category);

        return redirect()->route('eo.categories.index')->with('status', 'Kategori dihapus.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        unset($data['image']);

        return $data;
    }
}
