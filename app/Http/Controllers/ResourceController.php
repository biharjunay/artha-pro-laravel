<?php

namespace App\Http\Controllers;

use App\Models\Resource;

class ResourceController extends Controller
{
    protected string $model = Resource::class;
    protected array $create_rules = [
        "name"=> "required|string",
    ];
}
