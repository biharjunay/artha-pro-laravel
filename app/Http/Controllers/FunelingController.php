<?php

namespace App\Http\Controllers;

use App\Models\Funeling;

class FunelingController extends Controller
{
    protected string $model = Funeling::class;

    protected array $create_rules = [
        "name" => "required|string",
    ];
}
