<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use App\Traits\UploadImageTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Builder;

class ProductController extends Controller
{
       use UploadImageTrait;
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         $query = Product::with('categories');

        // search filter
        if ($request->filled('search')) {
            $search = $request->search; // keyword
            // search by name and description and sku
            $query->where(function (Builder $query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        // pagination
        $per_page = $request->get('per_page', 9);
        $products = $query->paginate($per_page);

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products,
            'links' => [
                'next' => $products->nextPageUrl(),
                'prev' => $products->previousPageUrl(),
            ]
        ], 200);
    }
    

    /**
     * Store a newly created resource in storage.
     */
     public function store(Request $request)
    {

     
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:products',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'integer|min:0',
            'sku' => 'required|string|max:255|unique:products',
            'is_active' => 'boolean',
            'categories' => 'array',
            'categories.*' => 'exists:categories,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // 2MB
            'images' => 'nullable|array',
             'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);
        
        // if ($request->hasFile('image')) {
           
        //     $data['image'] = $request->file('image')->storeAs('products', $data['slug'], 'public');
        // }
        if ($request->hasFile('image')) {

    $uploaded = $this->uploadProductImage(
        $request->file('image')
    );

    $data['image'] = $uploaded['image'];
}
      
        $product = Product::create($data);
       if ($request->hasFile('images')) {

    foreach ($request->file('images') as $image) {

        $uploaded = $this->uploadProductImage($image);

        $product->images()->create([

            'image' => $uploaded['image'],

            'thumbnail' => $uploaded['thumbnail'],
        ]);
    }
}

        if ($request->has('categories')) {
            $product->categories()->attach($data['categories']);
        }
        $product->load('categories');
        

        Cache::forget('products'); 
        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product
        ], 201);
    }


    /**
     * Display the specified resource.
     */
    public function show(Product $product)
    {
        $productCached = Cache::remember('product_' . $product->id, 300, function () use ($product) {
            return $product->load('categories');
        });
        return response()->json([
            'success' => true,
            'message' => 'Product retrieved successfully',
            'data' => $productCached
        ], 200);
      
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Product $product)
    {
        // validate the request for update and merge with existing data
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'slug' => 'sometimes|required|string|max:255|unique:products,slug,' . $product->id,
            'description' => 'sometimes|nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'stock' => 'sometimes|integer|min:0',
            'sku' => 'sometimes|required|string|max:255|unique:products,sku,' . $product->id,
            'is_active' => 'sometimes|boolean',
            'categories' => 'sometimes|array',
            'categories.*' => 'sometimes|exists:categories,id',
            'image' => 'sometimes|nullable|image|mimes:jpeg,png,jpg|max:2048', // 2MB
             'images' => 'sometimes|nullable|array',
             'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->has('name')) {
            $product->name = $request->name;
            $product->slug = Str::slug($request->name, '-');
        }
        if ($request->has('description')) $product->description = $request->description;
        if ($request->has('price')) $product->price = $request->price;
        if ($request->has('stock')) $product->stock = $request->stock;
        if ($request->has('sku')) $product->sku = $request->sku;
        if ($request->has('is_active')) $product->is_active = $request->is_active;

        // check if image uploaded
        // if ($request->hasFile('image')) {
            
        //     $product->image = $request->file('image')->storeAs('products', $product->slug, 'public');
            
        // }
           if ($request->hasFile('image')) {

        // delete old image
        $this->deleteImage($product->image);

        $uploaded = $this->uploadProductImage(
            $request->file('image')
        );

        $product->image = $uploaded['image'];
    }

        // update the product
        $product->save();

         if ($request->hasFile('images')) {

        foreach ($request->file('images') as $image) {

            $uploaded = $this->uploadProductImage($image);

            $product->images()->create([

                'image' => $uploaded['image'],

                'thumbnail' => $uploaded['thumbnail'],
            ]);
        }
    }
        // sync categories
        if ($request->has('categories')) {
            $product->categories()->sync($request->categories);
        }

        // load the categories
        $product->load('categories');
       

        // clear the cache
        Cache::forget('product_' . $product->id);
        Cache::forget('products'); // clear the cache

        // return the product
        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product)
    {
        // if the product has image, delete it
        if ($product->image) {
            
            Storage::disk('public')->delete($product->image);
        }
          foreach ($product->images as $image) {

        $this->deleteImage($image->image);
    }

        // clear the cache
        Cache::forget('product_' . $product->id);
        Cache::forget('products'); // clear the cache

        $product->delete();



        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ], 200);
    }

    // undo soft delete
    public function undoDelete(Request $request, Product $product)
    {
        if ($request->user()->hasRole('admin')) {
            $product->restore();
            return response()->json([
                'success' => true,
                'message' => 'Product restored successfully',
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'You are not authorized to perform this action',
        ], 403);
    }
    // permanent delete
    public function permanentDelete(Request $request, Product $product)
    {
        if ($request->user()->hasRole('admin')) {
            $product->forceDelete();
            return response()->json([
                'success' => true,
                'message' => 'Product permanently deleted successfully',
            ], 200);
        }

        return response()->json([
            'success' => false,
            'message' => 'You are not authorized to perform this action',
        ], 403);
    }

    // index of admin products
    public function adminIndex(Request $request)
    {
        // get all products (default)

        $products = Product::withTrashed()->get();

        if ($request->user()->hasRole('admin')) {
            $products = Product::withTrashed()->get();
            return response()->json([
                'success' => true,
                'message' => 'Products retrieved successfully',
                'data' => $products
            ], 200);
        }
        return response()->json([
            'success' => false,
            'message' => 'You are not authorized to perform this action',
        ], 403);
    }

    // filter products by name, description, price
    public function filter(Request $request)
    {
        $products = Product::query()
            ->when($request->price_min, fn($query) =>
            $query->where('price', '>=', $request->price_min))
            ->when($request->price_max, fn($query) =>
            $query->where('price', '<=', $request->price_max))
            ->when($request->q, function ($query) use ($request) {
                $query->where(
                    fn($query) =>
                    $query->where('name', 'like', "%{$request->q}%")
                        ->orWhere('description', 'like', "%{$request->q}%")
                );
            })->get();

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved successfully',
            'data' => $products
        ], 200);
    }
}