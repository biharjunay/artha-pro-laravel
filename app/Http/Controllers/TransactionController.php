<?php

namespace App\Http\Controllers;

use App\Exports\TransactionExport;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class TransactionController extends Controller
{
    public string $model = Transaction::class;
    protected array $relation_rule = ['transaction_items.product.product_details', 'resource', 'payment_method', 'funeling'];
    protected array $create_rules = [
        'resource_id' => 'required|uuid|exists:resources,id',
        'payment_method_id' => 'required|uuid|exists:payment_methods,id',
        'funeling_id' => 'required|exists:funelings,id',
        'amount' => 'required|numeric',
        'customer_name' => 'required',
        'notes' => 'nullable|string',
        'transaction_items' => 'required|array',
        'transaction_items.*.product_id' => 'required|uuid|exists:products,id',
        'transaction_items.*.product_detail_id' => 'nullable|uuid|exists:product_details,id',
        'transaction_items.*.total_unit' => 'required|numeric',
        'transaction_items.*.price' => 'required|numeric',
        'transaction_items.*.total_price' => 'required|numeric',
        'transaction_items.*.is_custom_price' => 'required|numeric',
    ];

    protected array $update_rules = [
        'resource_id' => 'required|uuid|exists:resources,id',
        'payment_method_id' => 'required|uuid|exists:payment_methods,id',
        'funeling_id' => 'required|exists:funelings,id',
        'amount' => 'required|numeric',
        'customer_name' => 'required',
        'notes' => 'nullable|string',
        'transaction_items' => 'required|array',
        'transaction_items.*.product_id' => 'required|uuid|exists:products,id',
        'transaction_items.*.product_detail_id' => 'nullable|uuid|exists:product_details,id',
        'transaction_items.*.total_unit' => 'required|numeric',
        'transaction_items.*.price' => 'required|numeric',
        'transaction_items.*.total_price' => 'required|numeric',
        'transaction_items.*.is_custom_price' => 'required|numeric',
    ];

    protected function customSearch(Request $request, $query)
    {
        $transaction_id = $request->get("transaction_id");
        if ($transaction_id)
            $query->where('transaction_id', $transaction_id);
        return $query;
    }

    protected function beforeCreateValidation(Request $request): ?\Illuminate\Http\JsonResponse
    {
        return $this->validateProductDetails($request);
    }

    protected function beforeUpdateValidation(Request $request): ?\Illuminate\Http\JsonResponse
    {
        return $this->validateProductDetails($request);
    }

    private function validateProductDetails(Request $request): ?\Illuminate\Http\JsonResponse
    {
        $items = $request->input('transaction_items', []);

        foreach ($items as $index => $item) {
            $productId = $item['product_id'] ?? null;

            if ($productId) {
                $product = Product::withCount('product_details')->find($productId);

                if ($product && $product->product_details_count > 0 && empty($item['product_detail_id'])) {
                    return response()->json([
                        'errors' => [
                            "transaction_items.$index.product_detail_id" => [
                                'Product detail is required for the selected product.'
                            ]
                        ]
                    ], 422);
                }
            }
        }

        return null;
    }


    protected function afterCreate(array $request, $result, $firstRequest): void
    {
        $transaction_id = $result->id;
        foreach ($request['transaction_items'] as $item) {
            TransactionItem::create([
                'transaction_id' => $transaction_id,
                'product_id' => $item['product_id'],
                'product_detail_id' => $item['product_detail_id'] ?? null,
                'total_unit' => $item['total_unit'],
                'price' => $item['price'],
                'total_price' => $item['total_price'],
                'is_custom_price' => $item['is_custom_price'],
            ]);
        }
    }

    protected function afterUpdate(array $request, $result, $firstRequest): void
    {
        $transaction_id = $result->id;

        TransactionItem::where('transaction_id', $transaction_id)->delete();

        foreach ($request['transaction_items'] as $item) {
            TransactionItem::create([
                'transaction_id' => $transaction_id,
                'product_id' => $item['product_id'],
                'product_detail_id' => $item['product_detail_id'] ?? null,
                'total_unit' => $item['total_unit'],
                'price' => $item['price'],
                'total_price' => $item['total_price'],
                'is_custom_price' => $item['is_custom_price'],
            ]);
        }
    }

    public function total(Request $request): JsonResponse
    {
        $model = (new $this->model)->query();
        $date = Carbon::now();
        if ($request->has('date')) {
            $date = Carbon::parse($request->date);
            $model->whereDate('created_at', $date);
        } else if ($request->has('month')) {
            $model->whereMonth('created_at', $request->month)->whereYear('created_at', $request->get('year') ?? $date->year);
        } elseif ($request->has('year')) {
            $model->whereYear('created_at', $request->year);
        }

        $transactionsWithSum = (clone $model)->withSum('transaction_items', 'total_price');

        return response()->json([
            'total_transactions' => $model->count(),
            'total_amount' => $transactionsWithSum->get()->sum('transaction_items_sum_total_price')
        ]);
    }
    public function transactionSummary(Request $request): JsonResponse
    {
        $view = $request->get('view', 'daily');
        $year = $request->get('year', now()->year);
        $month = $request->get('month', now()->month);

        if ($view === 'daily') {
            $data = Transaction::selectRaw('
                    DAY(created_at) as day,
                    SUM(amount) as total_amount
                ')
                ->whereYear('created_at', $year)
                ->whereMonth('created_at', $month)
                ->groupBy('day')
                ->orderBy('day')
                ->get();

            return response()->json([
                'view' => 'daily',
                'year' => $year,
                'month' => $month,
                'data' => $data
            ]);
        }

        if ($view === 'monthly') {
            $data = Transaction::selectRaw('
                    MONTH(created_at) as month,
                    SUM(amount) as total_amount
                ')
                ->whereYear('created_at', $year)
                ->groupBy('month')
                ->orderBy('month')
                ->get();

            return response()->json([
                'view' => 'monthly',
                'year' => $year,
                'data' => $data
            ]);
        }

        if ($view === 'yearly') {
            $data = Transaction::selectRaw('
                    YEAR(created_at) as year,
                    SUM(amount) as total_amount
                ')
                ->groupBy('year')
                ->orderBy('year')
                ->get();

            return response()->json([
                'view' => 'yearly',
                'data' => $data
            ]);
        }

        return response()->json([
            'message' => 'Invalid view type. Use "daily", "monthly", or "yearly".'
        ], 400);
    }

    public function export()
    {
        return Excel::download(new TransactionExport, 'transactions.csv', \Maatwebsite\Excel\Excel::CSV);
    }

}
