<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/*
 * Pricing Type 1 is for Fixed and 2 for Qty Range
 */

class ProductPriceController extends Controller
{
    protected array $relation_rule = ['product_detail'];
    protected string $model = ProductPrice::class;

    protected array $create_rules = [
        "product_id" => "required|uuid|exists:products,id",
        "product_detail_id" => 'nullable|uuid|exists:product_details,id',
        'min_qty' => 'required_if:pricing_type,2|numeric|min:1',
        'max_qty' => 'required_if:pricing_type,2|numeric|gt:min_qty',
        'price' => 'required|numeric|min:0',
        'unit' => 'nullable|string|max:50',
        'pricing_type' => 'required|numeric|in:1,2',
    ];
    protected array $update_rules = [
        "product_id" => "required|uuid|exists:products,id",
        "product_detail_id" => 'nullable|uuid|exists:product_details,id',
        'min_qty' => 'required_if:pricing_type,2|numeric|min:1',
        'max_qty' => 'required_if:pricing_type,2|numeric|gt:min_qty',
        'price' => 'required|numeric|min:0',
        'unit' => 'nullable|string|max:50',
        'pricing_type' => 'required|numeric|in:1,2',
    ];

    public function customSearch(Request $request, $query)
    {
        $product_id = $request->get("product_id");
        if ($product_id)
            $query->where("product_id", $product_id)->get();
        return $query;
    }

    protected function beforeCreateValidation(Request $request): JsonResponse|null
    {
        $productId = $request->input('product_id');
        $productDetailId = $request->input('product_detail_id');
        $pricingType = (int)$request->input('pricing_type');
        $minQty = $request->input('min_qty');
        $maxQty = $request->input('max_qty');

        // ✅ 1. Ensure product exists
        if (!\App\Models\Product::where('id', $productId)->exists()) {
            return $this->sendError(['product_id' => ['The selected product does not exist.']], 404);
        }

        $hasDetails = \App\Models\ProductDetail::where('product_id', $productId)->exists();

        // ✅ 2. If product has details, product_detail_id is required
        if ($hasDetails) {
            $validator = Validator::make($request->all(), [
                'product_detail_id' => 'required|uuid|exists:product_details,id',
            ]);
            if ($validator->fails()) {
                return $this->sendError($validator->errors(), 422);
            }
        }

        // ✅ 3. Check pricing-type conflicts depending on whether product has detail
        if ($hasDetails) {
            // Check for the same product_detail_id
            $hasFixed = $this->model::where('product_id', $productId)
                ->where('product_detail_id', $productDetailId)
                ->where('pricing_type', 1)
                ->exists();

            $hasQtyRange = $this->model::where('product_id', $productId)
                ->where('product_detail_id', $productDetailId)
                ->where('pricing_type', 2)
                ->exists();
        } else {
            // Check on product level when product_detail_id does not apply
            $hasFixed = $this->model::where('product_id', $productId)
                ->whereNull('product_detail_id')
                ->where('pricing_type', 1)
                ->exists();

            $hasQtyRange = $this->model::where('product_id', $productId)
                ->whereNull('product_detail_id')
                ->where('pricing_type', 2)
                ->exists();
        }

        // Mutual exclusion logic
        if ($pricingType === 1 && $hasQtyRange) {
            return $this->sendError('Cannot add fixed price: qty range already exists for this product or detail.', 422);
        }

        if ($pricingType === 2 && $hasFixed) {
            return $this->sendError('Cannot add qty range: fixed price already exists for this product or detail.', 422);
        }

        // ✅ 4. Fixed Price: only one allowed (per detail or product)
        if ($pricingType === 1) {
            if ($hasFixed) {
                return $this->sendError('Fixed price already exists for this product or detail.', 422);
            }
        }

        // ✅ 5. Qty Range Validation
        if ($pricingType === 2) {
            $conflictQuery = $this->model::where('product_id', $productId)
                ->where('pricing_type', 2);

            if ($hasDetails) {
                $conflictQuery->where('product_detail_id', $productDetailId);
            } else {
                $conflictQuery->whereNull('product_detail_id');
            }

            $conflict = $conflictQuery
                ->where(function ($query) use ($minQty, $maxQty) {
                    $query->whereBetween('min_qty', [$minQty, $maxQty])
                        ->orWhereBetween('max_qty', [$minQty, $maxQty])
                        ->orWhere(function ($q) use ($minQty, $maxQty) {
                            $q->where('min_qty', '<=', $minQty)
                                ->where('max_qty', '>=', $maxQty);
                        });
                })->exists();

            if ($conflict) {
                return $this->sendError('Qty range overlaps with existing price range for this product or detail.', 422);
            }
        }
        return null;
    }

    public function get_product_price(Request $request): JsonResponse
    {
        $product_id = $request->input('product_id');
        $total_unit = (int)$request->input('total_unit');
        $product_detail_id = $request->input('product_detail_id'); // optional

        $product = Product::with('product_details')->find($product_id);

        if (!$product) return response()->json(['message' => 'Select product first'], 404);

        // No product condition (standalone price on product table)
        if ($product->product_details->isEmpty()) {
            $product_price = $this->model::where('product_id', $product_id)->get();

            if ($product_price->isEmpty()) {
                return response()->json([
                    'message' => 'There is no price found for this product',
                ], 404);
            }

            if ($product_price[0]->pricing_type === 1) {
                return $this->sendResponse([
                    'price_type' => 'fixed',
                    'unit_price' => $product_price[0]->price,
                    'total_price' => $product_price[0]->price * $total_unit
                ]);
            } else {
                $filtered_price_rule = $product_price
                    ->where('min_qty', '<=', $total_unit)
                    ->where('max_qty', '>=', $total_unit)
                    ->first();

                if ($filtered_price_rule) {
                    return $this->sendResponse([
                        'price_type' => 'tiered',
                        'unit_price' => $filtered_price_rule->price,
                        'total_price' => $filtered_price_rule->price * $total_unit
                    ]);
                } else {
                    return response()->json([
                        'message' => 'No matching tiered pricing rule found for the given quantity.',
                    ], 400);
                }
            }

        }

        // Product has conditions – user must provide product_condition_id
        if (!$product_detail_id) {
            return response()->json(['message' => 'Product has detail but product detail ID is not found'], 422);
        }

        $product_prices = $this->model::where('product_id', $product_id)->where('product_detail_id', $product_detail_id)->get();
//        dd($product_prices);
        if ($product_prices[0]->pricing_type === 1) {
            return $this->sendResponse([
                'price_type' => 'fixed',
                'unit_price' => $product_prices[0]->price,
                'total_price' => $product_prices[0]->price * $total_unit
            ]);
        }

        if ($product->pricing_type === 'qty_range') {
            $range = $product_prices
                ->where('min_qty', '<=', $total_unit)
                ->where('max_qty', '>=', $total_unit)
                ->first();

            if ($range) {
                return $this->sendResponse([
                    'price_type' => 'tiered',
                    'unit_price' => $range->price,
                    'total_price' => $range->price * $total_unit
                ]);
            } else {
                return response()->json([
                    'message' => 'No matching tiered pricing rule found for the given quantity.',
                ], 400);
            }
        }

        return response()->json(['message' => 'Price not found for selected product/condition/unit'], 404);
    }
}
