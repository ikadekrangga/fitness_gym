<?php
namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Services\ProductService;
use App\Models\Product;

use Illuminate\Http\Request;

class ProductController extends Controller
    {
        protected $productService;

        public function __construct(ProductService $productService){
            $this->productService = $productService;
        }

        public function createProduct(Request $request){
            try{
                
                $validated = $request->validate([
                    'category_id' => 'required|exists:product_categories,id',
                    'name' => 'required|string|unique:products,name',
                    'type' => 'required',
                    'price' => 'required|numeric',
                    'stock' => 'required | numeric',
                    'is_active' => 'required|boolean'
                ]);

                $product = $this->productService->createProduct($validated);

                return ApiResponse::success(
                    $product, 
                    'Product Created Successfully!',
                    201
                );
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to Create Product',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function updateProduct(Request $request, $id){
            try{
                $validated = $request->validate([
                    'category_id' => 'required|exists:product_categories,id',
                    'name' => 'required|string|unique:products,name,'.$id,
                    'type' => 'required',
                    'price' => 'required|numeric',
                    'stock' => 'required|numeric',
                    'is_active' => 'required|boolean'
                ]);

                $product = Product::findOrFail($id);
                $product = $this->productService->updateProduct($product, $validated);

                return ApiResponse::success(
                    $product, 
                    'Product updated successfully!',
                    201
                );

            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to Update Product',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function deleteProduct($id){
            try{
                $product = $this->productService->deleteProduct($id);

                return ApiResponse::success(
                    $product, 
                    'Product deleted successfully!',
                    201
                );

            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to Delete Product',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function getProductByCategory($id){
            try{
                $product = $this->productService->getProductByCategory($id);

                return ApiResponse::success(
                    $product, 
                    'Product retrieved successfully!',
                    200
                );
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to retrieve product',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function getProductById($id){
            try{
                $product = $this->productService->getProductById($id);

                return ApiResponse::success(
                    $product, 
                    'Product retrieved successfully!',
                    200
                );
                
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to retrieve product',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function getProductList(Request $request){
            try{
                $productList = $this->productService->getProductList();

                return ApiResponse::success(
                    $productList, 
                    'Product list retrieved successfully!',
                    200
                );
                
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to retrieve product list',
                    400,
                    $e->getMessage()
                );
            }
        }

        public function getProductByType($type){
            try{
                $product = $this->productService->getProductByType($type);

                return ApiResponse::success(
                    $product, 
                    'Product retrieved successfully!',
                    200
                );
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to retrieve product',
                    400,
                    $e->getMessage()
                );       
            }
        }

        public function getProductByStock(Request $request){
            try{
                $validated = $request->validate([
                    'stock' => 'required|integer'
                ]);

                $product = $this->productService->getProductByStock($validated['stock']);

                return ApiResponse::success(
                    $product,
                    'Product retrieved successfully!',
                  200
                );
            }catch(\Exception $e){
                return ApiResponse::error(
                    'Failed to retrieve product',
                    400,
                    $e->getMessage()
                );
            }
        }

    }