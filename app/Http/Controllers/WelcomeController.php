<?php

namespace App\Http\Controllers;

use App\Enums\ProductType;
use App\Http\Resources\ProductResource;
use App\Models\Customer;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Features;

/** Public landing page (Halaman Informasi Gym): packages and products come from the database. */
class WelcomeController extends Controller
{
    public function __invoke(): Response
    {
        $products = Product::query()->active()->with('category')->orderBy('type')->orderBy('price')->get();

        return Inertia::render('Welcome', [
            'canRegister' => Features::enabled(Features::registration()),
            'packages' => ProductResource::collection($products->where('type', ProductType::Membership)->sortBy('duration')->values())->resolve(),
            'products' => ProductResource::collection(
                $products->whereIn('type', [ProductType::Suplemen, ProductType::Drink])->take(4)->values()
            )->resolve(),
            'memberCount' => Customer::count(),
        ]);
    }
}
