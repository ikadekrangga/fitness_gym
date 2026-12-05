<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    /** @param  array{type?: string, category_id?: int, is_active?: bool, search?: string}  $filters */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return Product::query()
            ->with('category')
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['category_id'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when(isset($filters['is_active']), fn ($q) => $q->where('is_active', $filters['is_active']))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->whereLike('name', "%{$search}%"))
            ->orderBy('type')
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Product
    {
        return Product::create($data)->load('category');
    }

    public function update(Product $product, array $data): Product
    {
        if (isset($data['type']) && $data['type'] !== $product->type->value && $product->memberships()->exists()) {
            throw new BusinessRuleException('Tipe produk tidak bisa diubah karena sudah dipakai membership.');
        }

        $product->update($data);

        return $product->load('category');
    }

    /** Products are archived (soft delete) so past invoices keep their item names. */
    public function delete(Product $product): void
    {
        $product->update(['is_active' => false]);
        $product->delete();
    }

    public function createCategory(array $data): ProductCategory
    {
        return ProductCategory::create($data);
    }

    public function updateCategory(ProductCategory $category, array $data): ProductCategory
    {
        $category->update($data);

        return $category;
    }

    public function deleteCategory(ProductCategory $category): void
    {
        if ($category->products()->exists()) {
            throw new BusinessRuleException('Kategori masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu.');
        }

        $category->delete();
    }
}
