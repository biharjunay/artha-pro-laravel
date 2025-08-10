<?php

namespace App\Http\Controllers;

use App\Exports\ProductExport;
use App\Models\Product;
use Maatwebsite\Excel\Facades\Excel;

class ProductController extends Controller
{
    protected array $relation_rule = ['category', 'product_details', 'product_prices'];
    protected string $model = Product::class;
    protected array $create_rules = [
        'category_id' => 'required|uuid|exists:product_categories,id',
        'name' => 'required|string',
        'description' => 'required|string',
    ];

    protected array $update_rules = [
        'category_id' => 'required|uuid|exists:product_categories,id',
        'name' => 'required|string',
        'description' => 'required|string',
    ];

    public function customSearch(\Illuminate\Http\Request $request, $query)
    {
        $with_price = $request->query('with_price');
        if ($with_price)
            $query = $query->has('product_prices');
        return $query;
    }

    public function export()
    {
        return Excel::download(new ProductExport, 'products.csv', \Maatwebsite\Excel\Excel::CSV);
    }
}
