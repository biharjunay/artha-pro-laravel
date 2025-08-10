<table>
    <thead>
    <tr>
        <th>No</th>
        <th>Category</th>
        <th>Product Name</th>
        <th>Description</th>
        <th>Product Type</th>
        <th>Price</th>
        <th>Price Type</th>
    </tr>
    </thead>
    <tbody>
    @foreach($rows as $index => $product)
        @php
            $details = $product->product_details;
            $hasDetails = count($details) > 0;
            $rowspan = max(count($details), 1);
        @endphp

        <tr>
            <td rowspan="{{ $rowspan }}">{{ $index + 1 }}</td>
            <td rowspan="{{ $rowspan }}">{{ $product->category['name'] ?? '-' }}</td>
            <td rowspan="{{ $rowspan }}">{{ $product->name }}</td>
            <td rowspan="{{ $rowspan }}">{{ $product->description }}</td>

        @if ($hasDetails)
            @foreach($details as $i => $detail)
                @if ($i > 0)
                    <tr>@endif
                        <td>{{ $detail['name'] ?? '-' }}</td>
                        <td>
                            @forelse($detail['product_prices'] as $price)
                                {{ $price['pricing_type'] == 2 ? "$price[min_qty] - $price[max_qty]: " : '' }}
                                Rp. {{ number_format((float) $price['price'], 0, ',', '.') }}/{{ $price['unit'] }}
                                <br>
                            @empty
                                -
                            @endforelse
                        </td>
                        <td>
                            {{ ($detail['product_prices'][0]['pricing_type'] ?? null) == 1 ? 'Fixed' : 'Qty Range' }}
                        </td>
                        @if ($i > 0)</tr>
                @endif
            @endforeach
        @else
            <td>No Product Detail</td>
            <td>
                @forelse($product['product_prices'] as $price)
                    {{ $price['pricing_type'] == 2 ? "$price[min_qty] - $price[max_qty]: " : '' }}
                    Rp. {{ number_format((float) $price['price'], 0, ',', '.') }}/{{ $price['unit'] }}
                    <br>
                @empty
                    -
                @endforelse
            </td>
            <td>
                {{ ($product['product_prices'][0]['pricing_type'] ?? null) == 1 ? 'Fixed' : 'Qty Range' }}
            </td>
            @endif
            </tr>
            @endforeach
    </tbody>
</table>
