<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ProductService
{
    public function create(array $data): Product
    {
        $data['slug'] = Str::slug($data['name'] ?? '');

        if (isset($data['image']) && $data['image']->isValid()) {
            $data['image_path'] = $this->handleImageUpload($data['image']);
            unset($data['image']);
        }

        return Product::create($data);
    }

    public function update(Product $product, array $data): Product
    {
        if (isset($data['image']) && $data['image']->isValid()) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            $data['image_path'] = $this->handleImageUpload($data['image']);
        }

        unset($data['image']);
        $product->update($data);

        return $product->fresh();
    }

    public function delete(Product $product): void
    {
        if ($product->transactionItems()->exists()) {
            throw new \RuntimeException(
                "Produk \"{$product->name}\" tidak dapat dihapus karena sudah tercatat dalam histori transaksi."
            );
        }

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();
    }

    protected function handleImageUpload($image): string
    {
        $path = $image->store('products', 'public');
        $fullPath = Storage::disk('public')->path($path);
        $fileSize = filesize($fullPath);

        if ($fileSize > 1024 * 1024) {
            $manager = new ImageManager(new Driver());
            $img = $manager->read($fullPath);
            $width = $img->width();
            if ($width > 1200) {
                $img->scale(width: 1200);
            }
            $img->save();
        }

        return $path;
    }
}
