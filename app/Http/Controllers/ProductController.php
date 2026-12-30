<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\CatalogFilter;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $text = fn (string $key) => is_string($value = $request->query($key)) ? trim($value) : '';
        $search = $text('q');
        $categorySlug = $text('category');
        $filter = new CatalogFilter($request);

        $query = Product::visible()->upcoming()
            ->with(['category', 'ticketTypes'])
            ->when($search !== '', fn ($q) => $q->where('name', 'like', '%' . $search . '%'))
            ->when($categorySlug !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $categorySlug)));

        return view('customer.explore', [
            'products' => $filter->apply($query)->paginate(12)->withQueryString(),
            'categories' => Category::active()->orderBy('name')->get(),
            'search' => $search,
            'activeCategory' => $categorySlug,
            'filter' => $filter,
        ]);
    }

    public function show(Request $request, string $identifier)
    {
        $product = Product::findByUrlIdentifier($identifier);

        if ((string) $product->getKey() !== $identifier) {
            return redirect()->route('products.show', $product, 301);
        }

        abort_unless(in_array($product->status, [Product::PUBLISHED, Product::CLOSED], true) && $product->sellerActive(), 404);

        $product->load([
            'category',
            'ticketTypes' => fn ($q) => $q->where('status', 'active')->orderBy('valid_date')->orderBy('price'),
        ]);

        return view('customer.product', ['product' => $product]);
    }
}
