@forelse($heads as $head)
    @php
        $serial = ($heads->currentPage() - 1) * $heads->perPage() + $loop->iteration;
        $productCount = $head->products->count();
    @endphp

    @if($productCount > 0)
        @foreach($head->products as $index => $product)
            <tr>
                @if($index === 0)
                    <td rowspan="{{ $productCount }}">{{ $serial }}</td>
                    <td rowspan="{{ $productCount }}">{{ $head->head_name }}</td>
                @endif
                <td>{{ $product->product_name }}</td>
                <td>{{ $product->manufacture ?? '-' }}</td>
                <td>{{ $product->units }}</td>
                <td>{{ number_format($product->price, 2) }}</td>
                @if($index === 0)
                    <td rowspan="{{ $productCount }}">
                        @if(auth()->user()->isAdmin())
                        <a href="{{ route('heads.edit', $head->id) }}" class="btn btn-sm btn-gold">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <form action="{{ route('heads.destroy', $head->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this head?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-delete">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </form>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
    @else
        <tr>
            <td>{{ $serial }}</td>
            <td>{{ $head->head_name }}</td>
            <td colspan="4" class="text-muted">No Products</td>
            <td>
                @if(auth()->user()->isAdmin())
                        <a href="{{ route('heads.edit', $head->id) }}" class="btn btn-sm btn-gold">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <form action="{{ route('heads.destroy', $head->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this head?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-delete">
                        <i class="fas fa-trash"></i> Delete
                    </button>
                </form>
                        @endif
            </td>
        </tr>
    @endif
@empty
    <tr>
        <td colspan="7" class="text-center text-muted fw-bold">No Records Found</td>
    </tr>
@endforelse
