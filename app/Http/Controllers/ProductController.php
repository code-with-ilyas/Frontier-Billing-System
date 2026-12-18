<?php

namespace App\Http\Controllers;

use App\Models\Head;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
            'filter' => 'nullable|in:all,head,product,manufacture,units,price',
        ]);

        $query = Product::with('head');
        $search = $request->input('search');
        $filter = $request->input('filter', 'all');

        // Server-side search across all pages (the old page filtered
        // only the rows already on screen, one page at a time).
        if ($request->filled('search')) {
            $query->where(function ($q) use ($search, $filter) {
                match ($filter) {
                    'head' => $q->whereHas('head', fn ($sub) => $sub->where('head_name', 'like', "%{$search}%")),
                    'product' => $q->where('product_name', 'like', "%{$search}%"),
                    'manufacture' => $q->where('manufacture', 'like', "%{$search}%"),
                    'units' => $q->where('units', 'like', "%{$search}%"),
                    'price' => $q->where('price', 'like', "%{$search}%"),
                    default => $q->where('product_name', 'like', "%{$search}%")
                        ->orWhere('manufacture', 'like', "%{$search}%")
                        ->orWhere('units', 'like', "%{$search}%")
                        ->orWhere('price', 'like', "%{$search}%")
                        ->orWhereHas('head', fn ($sub) => $sub->where('head_name', 'like', "%{$search}%")),
                };
            });
        }

        $products = $query->latest()->paginate(15)->withQueryString();
        $heads = Head::orderBy('head_name')->get();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('products.partials.table', compact('products'))->render(),
                'pagination' => $products->links('pagination::bootstrap-5')->render(),
            ]);
        }

        return view('products.index', compact('products', 'heads'));
    }

    public function create()
    {
        $heads = Head::orderBy('head_name')->get();

        return view('products.create', compact('heads'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'head_id' => 'required|exists:heads,id',
            'product_name' => 'required|string|max:255',
            'manufacture' => 'nullable|string|max:255',
            'units' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
        ]);

        Product::create($validated);

        return redirect()->route('products.create')->with('success', 'Product added successfully!');
    }

    public function show(Product $product)
    {
        $product->load('head');
        $recentSales = $product->sales()
            ->with('bill')
            ->latest('issue_date')
            ->latest('id')
            ->take(8)
            ->get();

        return view('products.show', compact('product', 'recentSales'));
    }

    public function edit($id)
    {
        $product = Product::findOrFail($id);
        $heads = Head::orderBy('head_name')->get();

        return view('products.edit', compact('product', 'heads'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'head_id' => 'required|exists:heads,id',
            'product_name' => 'required|string|max:255',
            'manufacture' => 'nullable|string|max:255',
            'units' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
        ]);

        Product::findOrFail($id)->update($validated);

        return redirect()->route('heads.report')->with('success', 'Product updated successfully!');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);

        if ($product->sales()->exists()) {
            return redirect()->route('products.index')
                ->with('error', 'Is product ki sales maujood hain, is liye ye delete nahi ho sakta. Purane bills mehfooz rahenge.');
        }

        $product->delete();

        return redirect()->route('products.index')->with('success', 'Product deleted successfully!');
    }

    public function getProductsByHead($headId)
    {
        $products = Product::where('head_id', $headId)
            ->select('id', 'product_name')
            ->get();

        return response()->json($products);
    }
}
