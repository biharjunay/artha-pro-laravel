<?php

namespace App\Http\Controllers;

use App\Models\PaymentMethod;

class PaymentMethodController extends Controller
{
    protected string $model = PaymentMethod::class;

    protected array $create_rules = [
        'name' =>  'required|unique:payment_methods',
    ];
    protected array $update_rules = [
        'name' =>  'required|unique:payment_methods',
    ];
}
