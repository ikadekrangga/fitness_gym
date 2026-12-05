<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProductType;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(private readonly ProductService $products) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(ProductType::class)],
            'category_id' => ['nullable', 'integer'],
            'is_active' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if ($request->has('is_active')) {
            $filters['is_active'] = $request->boolean('is_active');
        }

        return ApiResponse::success(
            ProductResource::collection($this->products->paginate($filters, $this->perPage($request))),
            'Daftar produk.',
        );
    }

    public function show(Product $product): JsonResponse
    {
        return ApiResponse::success(ProductResource::make($product->load('category')));
    }

    public function store(ProductRequest $request): JsonResponse
    {
        return ApiResponse::created(ProductResource::make($this->products->create($request->validated())), 'Produk berhasil ditambahkan.');
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        return ApiResponse::success(ProductResource::make($this->products->update($product, $request->validated())), 'Produk diperbarui.');
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->products->delete($product);

        return ApiResponse::success(null, 'Produk diarsipkan.');
    }
}
