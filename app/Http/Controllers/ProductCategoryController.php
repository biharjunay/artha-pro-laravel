<?php

namespace App\Http\Controllers;

use App\Models\ProductCategory;

class ProductCategoryController extends Controller
{
    protected string $model = ProductCategory::class;
    public array $create_rules = [
        'name' => 'required|unique:product_categories',
        'description' => 'required|unique:product_categories',
    ];

    protected array $update_rules = [
        'name' => 'required|unique:product_categories',
        'description' => 'required|unique:product_categories',
    ];
}
