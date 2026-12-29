<?php

namespace App\Http\Controllers\Eo;

use App\Support\PerPage;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Eo\Concerns\OwnsRecords;
use App\Models\AuditLog;
use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    use OwnsRecords;

    public function index()
    {
        return view('eo.categories.index', [
            'categories' => Category::forEo($this->eoId())->withCount('products')->orderBy('name')->paginate(PerPage::from(request()))->withQueryString(),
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

        if ($data['name'] !== $category->name) {
            $data['slug'] = Category::uniqueSlug($data['name'], $category->id);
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
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
