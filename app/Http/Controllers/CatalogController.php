<?php

namespace App\Http\Controllers;

use App\Models\Seller;

class CatalogController extends Controller
{
    public function show(Seller $seller)
    {
        $products = $seller->products()
            ->where('is_available', true)
            ->latest()
            ->get();

        return view('catalog', compact('seller', 'products'));
    }
}
