<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
   public function index(Request $request)
{
    $products = DB::table('products')
        ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
        ->select(
            'products.id',
            'products.name',
            'products.price',
            'products.stock',
            'categories.name as category_name'
        )
        ->when($request->search, function ($query, $search) {
            $query->where('products.name', 'like', "%{$search}%");
        })
        ->when($request->category_id, function ($query, $categoryId) {
            $query->where('products.category_id', $categoryId);
        })
        ->orderBy('products.id', 'desc')
        ->paginate(10)
        ->withQueryString();

    return response()->json($products);
}

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
        $data = $request->validate([
            'name'        => 'required|string|max:255',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'nullable|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
        ]);

        $product = Product::create($data);

        return response()->json($product, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        //
        return response()->json($product);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        //
        $data = $request->validate([
            'name'        => 'sometimes|required|string|max:255',
            'price'       => 'sometimes|required|numeric|min:0',
            'stock'       => 'sometimes|integer|min:0',
            'category_id' => 'sometimes|nullable|exists:categories,id',
        ]);

        $product->update($data);

        return response()->json($product);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        //
          $product->delete();

        return response()->json(null, 204);
    }
}
