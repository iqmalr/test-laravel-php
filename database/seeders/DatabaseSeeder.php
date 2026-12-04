<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    private const DIGITS = '(SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 '
        .'UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9)';

    public function run(): void
    {
        if (! User::where('email', 'admin@example.com')->exists()) {
            User::factory()->create(['name' => 'Admin', 'email' => 'admin@example.com', 'role' => 'admin']);
        }

        // Dataset dipakai bersama 3 stack: jangan seed ulang kalau sudah ada.
        if (DB::table('products')->exists()) {
            return;
        }

        DB::statement(
            "INSERT INTO products (id, name, category_id, price, created_at, updated_at)
             SELECT id, CONCAT('Product ', id), 1 + id % 10, 5 + (id % 500) / 10, NOW(), NOW()
             FROM ({$this->numbers(5)}) n"
        );

        DB::statement(
            "INSERT INTO orders (id, region_id, ordered_on, created_at, updated_at)
             SELECT id, 1 + id % 8, DATE_ADD('2026-01-01', INTERVAL id % 330 DAY), NOW(), NOW()
             FROM ({$this->numbers(6)}) n WHERE id <= 500000"
        );

        DB::statement(
            'INSERT INTO order_items (order_id, product_id, quantity, unit_price)
             SELECT o.id, 1 + (o.id * 7 + k.n * 13) % 100000, 1 + (o.id + k.n) % 5, 5 + (o.id % 500) / 10
             FROM orders o, (SELECT 0 n UNION SELECT 1) k'
        );
    }

    /** Deret 1..10^places lewat cross join digit. */
    private function numbers(int $places): string
    {
        $tables = $value = [];
        for ($i = 0; $i < $places; $i++) {
            $tables[] = self::DIGITS." d{$i}";
            $value[] = "d{$i}.n * ".(10 ** $i);
        }

        return 'SELECT '.implode(' + ', $value).' + 1 AS id FROM '.implode(', ', $tables);
    }
}
