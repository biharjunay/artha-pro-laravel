<?php

namespace App\Http\Controllers;

use App\Models\ProductDetail;
use App\Models\ProductPrice;
use Illuminate\Http\Request;

class ProductDetailController extends Controller
{
    protected string $model = ProductDetail::class;

    protected array $create_rules = [
        "name" => "required|string",
        "product_id" => "required|uuid|exists:products,id",
    ];

    protected array $update_rules = [
        "name" => "required|string",
        "product_id" => "required|uuid|exists:products,id",
    ];

    public function customSearch(Request $request, $query)
    {
        $product_id = $request->get("product_id");
        if ($product_id) {
            $query->where("product_id", $product_id);
        }
        return $query;
    }

    /**
     * Handle logic before creating a product detail.
     * If any product_price exists without detail for the same product, delete them.
     */
    protected function beforeCreate(array $input)
    {
        $productId = $input['product_id'];

        // ❌ Delete product prices without detail when product detail is added
        ProductPrice::where('product_id', $productId)
            ->whereNull('product_detail_id')
            ->delete();

        return $input;
    }
}
