<?php

namespace App\Console\Commands;

use Database\Seeders\DemoProductSeeder;
use Illuminate\Console\Command;

class SeedDemoCommand extends Command
{
    protected $signature = 'pos:seed';
    protected $description = 'Isi data dummy kategori dan produk (tidak menjalankan migrate)';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => DemoProductSeeder::class]);

        $this->info('Data dummy kategori dan produk berhasil diisi.');

        return self::SUCCESS;
    }
}
