<?php

namespace App\Http\Controllers;

use App\Models\Head;
use App\Models\Sale;
use Illuminate\Http\Request;

class HeadController extends Controller
{
    // Show the create form
    public function create()
    {
        return view('heads.create');
    }

    // Store new head(s)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'head_name' => 'required|array|min:1',
            'head_name.*' => 'required|string|max:255',
        ]);

        foreach ($validated['head_name'] as $headName) {
            $headName = trim($headName);

            if ($headName === '') {
                continue;
            }

            Head::firstOrCreate(['head_name' => $headName]);
        }

        return redirect()->route('heads.create')->with('success', 'Heads added successfully.');
    }

    // Edit a specific head
    public function edit(Head $head)
    {
        return view('heads.edit', compact('head'));
    }

    // Update a specific head
    public function update(Request $request, Head $head)
    {
        $validated = $request->validate([
            'head_name' => 'required|string|max:255',
        ]);

        $head->update(['head_name' => trim($validated['head_name'])]);

        return redirect()->route('heads.report')->with('success', 'Head updated successfully.');
    }

    // Delete a head
    public function destroy(Head $head)
    {
        $hasSales = $head->sales()->exists()
            || Sale::whereHas('product', fn ($q) => $q->where('head_id', $head->id))->exists();

        if ($hasSales) {
            return redirect()->route('heads.report')
                ->with('error', 'Is head ki sales maujood hain, is liye ye delete nahi ho sakta. Purane bills mehfooz rahenge.');
        }

        $head->delete();

        return redirect()->route('heads.report')->with('success', 'Head deleted successfully.');
    }

    // Report page with server-side search + pagination
    public function report(Request $request)
    {
        $request->validate([
            'search' => 'nullable|string|max:255',
        ]);

        $search = $request->input('search');

        $heads = Head::with('products')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('head_name', 'like', "%{$search}%")
                        ->orWhereHas('products', function ($sub) use ($search) {
                            $sub->where('product_name', 'like', "%{$search}%")
                                ->orWhere('manufacture', 'like', "%{$search}%")
                                ->orWhere('units', 'like', "%{$search}%")
                                ->orWhere('price', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        if ($request->ajax()) {
            return response()->json([
                'table' => view('heads.partials.table', compact('heads'))->render(),
                'pagination' => view('heads.partials.pagination', compact('heads'))->render(),
            ]);
        }

        return view('heads.report', compact('heads', 'search'));
    }
}
