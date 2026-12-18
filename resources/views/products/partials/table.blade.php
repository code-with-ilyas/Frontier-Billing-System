@forelse($products as $product)
    <tr>
        <td>{{ ($products->currentPage() - 1) * $products->perPage() + $loop->iteration }}</td>
        <td class="head">{{ $product->head->head_name ?? 'N/A' }}</td>
        <td class="product">{{ $product->product_name }}</td>
        <td class="manufacture">{{ $product->manufacture ?? '-' }}</td>
        <td class="units">{{ $product->units }}</td>
        <td class="price">{{ number_format($product->price, 2) }}</td>
        <td class="d-flex justify-content-center gap-1">
            <a href="{{ route('products.show', $product->id) }}" class="btn btn-sm btn-info">
                <i class="fas fa-eye"></i> View
            </a>
            @if(auth()->user()->isAdmin())
            <a href="{{ route('products.edit', $product->id) }}" class="btn btn-sm btn-edit">
                <i class="fas fa-edit"></i> Edit
            </a>
            <form action="{{ route('products.destroy', $product->id) }}" method="POST"
                onsubmit="return confirm('Are you sure you want to delete this product?');" class="d-inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-delete">
                    <i class="fas fa-trash"></i> Delete
                </button>
            </form>
            @endif
        </td>
    </tr>
@empty
    <tr>
        <td colspan="7" class="text-center fw-bold text-muted">No products found 🍽️</td>
    </tr>
@endforelse
