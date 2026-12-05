<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Product\ProductCategoryRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;

class ProductCategoryController extends Controller
{
    public function __construct(private readonly ProductService $products) {}

    public function index(): JsonResponse
    {
        return ApiResponse::success(
            ProductCategoryResource::collection(ProductCategory::withCount('products')->orderBy('name')->get()),
            'Daftar kategori produk.',
        );
    }

    public function show(ProductCategory $productCategory): JsonResponse
    {
        return ApiResponse::success(ProductCategoryResource::make($productCategory->loadCount('products')));
    }

    public function store(ProductCategoryRequest $request): JsonResponse
    {
        return ApiResponse::created(ProductCategoryResource::make($this->products->createCategory($request->validated())), 'Kategori ditambahkan.');
    }

    public function update(ProductCategoryRequest $request, ProductCategory $productCategory): JsonResponse
    {
        return ApiResponse::success(ProductCategoryResource::make($this->products->updateCategory($productCategory, $request->validated())), 'Kategori diperbarui.');
    }

    public function destroy(ProductCategory $productCategory): JsonResponse
    {
        $this->products->deleteCategory($productCategory);

        return ApiResponse::success(null, 'Kategori dihapus.');
    }
}
