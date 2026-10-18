<?php
namespace App\Services;

use App\Models\ProductCategory;

class ProductCategoryService{
    public function findProductCategory($productCategoryId){
        return ProductCategory::findOrFail($productCategoryId);
    }

    public function createProductCategory($data){
        return ProductCategory::create([
            'name' => $data['name'],
            'description' => $data['description']
        ]);
    }

    public function updateProductCategory($productCategory, $data){
        return $productCategory->update([
            'name' => $data['name'],
            'description' => $data['description']
        ]);
    }

    public function deleteProductCategory($productCategory){
        return ProductCategory::destroy($productCategory->id);
    }

    public function getProductCategoryList(){
        return ProductCategory::all();
    }
}