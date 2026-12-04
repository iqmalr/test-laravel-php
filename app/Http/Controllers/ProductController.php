<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->validate(['per_page' => 'integer|min:1|max:100'])['per_page'] ?? 20;

        return Product::orderBy('id')->cursorPaginate($perPage);
    }
}
