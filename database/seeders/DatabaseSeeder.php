<?php

namespace Database\Seeders;

use App\Models\Seller;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $seller = Seller::updateOrCreate(
            ['slug' => 'mouneh'],
            [
                'name' => 'مونة',
                // غيّري الرقم لرقم واتساب الحقيقي بصيغة دولية بدون + (مثال: 962791234567)
                'whatsapp' => config('shop.seed_whatsapp'),
                'description' => 'منتجات بلدية',
            ]
        );

        if ($seller->products()->count() === 0) {
            $seller->products()->createMany([
                ['name' => 'زيتون أخضر', 'description' => 'كيلو، تكبيس بيت', 'price' => 4.50],
                ['name' => 'زيتون أسود', 'description' => 'كيلو، مملّح', 'price' => 5.00],
                ['name' => 'زيت زيتون', 'description' => 'لتر، عصرة أولى', 'price' => 9.00],
            ]);
        }
    }
}
