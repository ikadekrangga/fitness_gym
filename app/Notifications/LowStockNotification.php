<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class LowStockNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  Collection<int, Product>  $products */
    public function __construct(private readonly Collection $products) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $outOfStock = $this->products->where('stock', 0)->count();

        return [
            'type' => 'low_stock',
            'title' => $outOfStock > 0 ? "{$outOfStock} produk habis" : 'Stok produk menipis',
            'message' => 'Tambah stok di menu Produk: '.$this->products->pluck('name')->join(', ').'.',
            'products' => $this->products->map(fn (Product $p) => ['id' => $p->id, 'name' => $p->name, 'stock' => $p->stock])->values()->all(),
        ];
    }
}
