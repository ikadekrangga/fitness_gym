<?php

namespace App\Http\Controllers;
use App\Models\ProductCategory;
use App\Services\ProductCategoryService;
use App\Helpers\ApiResponse;

use Illuminate\Http\Request;

class ProductCategoryController extends Controller
{
    protected $productCategoryService;

    public function __construct(ProductCategoryService $productCategoryService){
        $this->productCategoryService = $productCategoryService;
    }

    public function createProductCategory(Request $request){
        try{
            $request->validate([
                'name' => 'required',
                'description' => 'required'
            ]);

            $productCategory = $this->productCategoryService->createProductCategory($request->all());

            return ApiResponse::success(
                $productCategory,
                'Product category created successfully!',
                201
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to create product category',
                400,
                $e->getMessage()
            );
        }
    }

    public function getProductCategoryList(Request $request){
        try{
            $productCategory = $this->productCategoryService->getProductCategoryList();

            return ApiResponse::success(
                $productCategory,
                'Product category list retrieved successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to retrieve product category list',
                400,
                $e->getMessage()
            );
        }
    }

    public function updateProductCategory(Request $request, $id){
        try{
            $request->validate([
                'name' => 'required',
                'description' => 'required'
            ]);

            $productCategory = $this->productCategoryService->updateProductCategory(ProductCategory::findOrFail($id), $request->all());

            return ApiResponse::success(
                $productCategory,
                'Product category updated successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to update product category',
                400,
                $e->getMessage()
            );
        }
    }

    public function deleteProductCategory(Request $request, $id){
        try{
            $productCategory = $this->productCategoryService->deleteProductCategory(ProductCategory::findOrFail($id));

            return ApiResponse::success(
                $productCategory,
                'Product category deleted successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to delete product category',
                400,
                $e->getMessage()
            );
        }
    }

    public function findProductCategory(Request $request, $id){
        try{
            $productCategory = $this->productCategoryService->findProductCategory($id);

            return ApiResponse::success(
                $productCategory,
                'Product category found successfully!',
                200
            );
        }catch(\Exception $e){
            return ApiResponse::error(
                'Failed to find product category',
                404,
                $e->getMessage()
            );
        }
    }
}
