<table>
    <tr>
        <th>No</th>
        <th>Customer Name</th>
        <th>Funeling</th>
        <th>Resource</th>
        <th>Payment Method</th>
        <th>Product</th>
        <th>Product Detail</th>
        <th>Total Unit</th>
        <th>Price</th>
        <th>Total Price</th>
        <th>Custom Price</th>
    </tr>
    @foreach ($rows as $index => $row)
        <tr>
            @php
                $totalItems = count($row->transaction_items);
            @endphp
            <td colspan="{{ $totalItems }}">{{ $index + 1 }}</td>
            <td colspan="{{ $totalItems }}">{{ $row->customer_name }}</td>
            <td colspan="{{ $totalItems }}">{{ $row->funeling->name }}</td>
            <td colspan="{{ $totalItems }}">{{ $row->resource->name }}</td>
            <td colspan="{{ $totalItems }}">{{ $row->payment_method->name }}</td>
            @foreach ($row->transaction_items as $item)
                <td>{{ $item->product->name }}</td>
                <td>{{ $item->product_detail?->name ?? 'No Product Detail' }}</td>
                <td>{{ $item->total_unit }}</td>
                <td>{{ $item->price }}</td>
                <td>{{ $item->total_price }}</td>
                <td>{{ $item->is_custom_price === 1 ? 'Yes' : 'No' }}</td>
            @endforeach
        </tr>
    @endforeach
</table>
