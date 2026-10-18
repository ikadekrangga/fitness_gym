<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;

class ProductService{
    public function getProductById($productId){
        return Product::findOrFail($productId);
    }

    public function getProductList(){
        

        $products = Product::all();
        if($products->isEmpty()){
            throw new \Exception('No products found');
        }
        
        return $products;
    }
    
    public function createProduct(array $data){
        return Product::create([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'type' => $data['type'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $data['is_active']
        ]);
    }

    public function updateProduct($product, array $data){
        $product->update([
            'category_id' => $data['category_id'],
            'name' => $data['name'],
            'type' => $data['type'],
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $data['is_active']
        ]);
        return $product;
    }

    public function deleteProduct($productId){
        return Product::where('id', $productId)->update([
            'is_active' => false
        ]);
    }

    public function getProductByCategory($category){
        return Product::where('category_id', $category)->get();
    }

    public function getProductByType($type){
        return Product::where('type', $type)->get();
    }

    public function getProductByStock($stock){
        return Product::where('stock', $stock)->get();
    }

}
