<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DemoProductSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'makanan' => 'Makanan',
            'minuman' => 'Minuman',
            'snack' => 'Snack',
            'dessert' => 'Dessert',
        ];

        $categoryIds = [];
        foreach ($categories as $slug => $name) {
            $categoryIds[$slug] = Category::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name]
            )->id;
        }

        $products = [
            ['barcode' => 'MKN-001', 'name' => 'Nasi Goreng Spesial', 'category' => 'makanan', 'cost_price' => 14000, 'selling_price' => 20000, 'stock' => 25, 'min_stock' => 5],
            ['barcode' => 'MKN-002', 'name' => 'Mie Ayam Bakso', 'category' => 'makanan', 'cost_price' => 12000, 'selling_price' => 18000, 'stock' => 20, 'min_stock' => 5],
            ['barcode' => 'MKN-003', 'name' => 'Ayam Geprek Sambal Ijo', 'category' => 'makanan', 'cost_price' => 11000, 'selling_price' => 17000, 'stock' => 30, 'min_stock' => 5],
            ['barcode' => 'MKN-004', 'name' => 'Sate Ayam Madura', 'category' => 'makanan', 'cost_price' => 15000, 'selling_price' => 22000, 'stock' => 15, 'min_stock' => 5],
            ['barcode' => 'MNM-001', 'name' => 'Es Teh Manis', 'category' => 'minuman', 'cost_price' => 2000, 'selling_price' => 5000, 'stock' => 50, 'min_stock' => 10],
            ['barcode' => 'MNM-002', 'name' => 'Es Jeruk Peras', 'category' => 'minuman', 'cost_price' => 3500, 'selling_price' => 7000, 'stock' => 40, 'min_stock' => 10],
            ['barcode' => 'MNM-003', 'name' => 'Kopi Hitam', 'category' => 'minuman', 'cost_price' => 4000, 'selling_price' => 8000, 'stock' => 35, 'min_stock' => 10],
            ['barcode' => 'MNM-004', 'name' => 'Jus Alpukat', 'category' => 'minuman', 'cost_price' => 7000, 'selling_price' => 12000, 'stock' => 18, 'min_stock' => 8],
            ['barcode' => 'SNK-001', 'name' => 'Kentang Goreng', 'category' => 'snack', 'cost_price' => 7000, 'selling_price' => 12000, 'stock' => 22, 'min_stock' => 5],
            ['barcode' => 'SNK-002', 'name' => 'Pisang Goreng Keju', 'category' => 'snack', 'cost_price' => 6000, 'selling_price' => 10000, 'stock' => 4, 'min_stock' => 5],
            ['barcode' => 'DSR-001', 'name' => 'Pudding Coklat', 'category' => 'dessert', 'cost_price' => 5000, 'selling_price' => 9000, 'stock' => 12, 'min_stock' => 4],
            ['barcode' => 'DSR-002', 'name' => 'Es Krim Vanila', 'category' => 'dessert', 'cost_price' => 4500, 'selling_price' => 8000, 'stock' => 0, 'min_stock' => 4],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['barcode' => $product['barcode']],
                [
                    'name' => $product['name'],
                    'category_id' => $categoryIds[$product['category']],
                    'cost_price' => $product['cost_price'],
                    'selling_price' => $product['selling_price'],
                    'stock' => $product['stock'],
                    'min_stock' => $product['min_stock'],
                ]
            );
        }
    }
}
