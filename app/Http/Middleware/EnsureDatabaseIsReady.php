<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class EnsureDatabaseIsReady
{
    public function handle(Request $request, Closure $next): Response
    {
        $needsMigration = ! Schema::hasTable('migrations')
            || ! Schema::hasTable('users')
            || ! Schema::hasColumn('users', 'is_admin')
            || ! Schema::hasTable('inventory_items')
            || ! Schema::hasTable('categories')
            || ! Schema::hasTable('stock_transactions')
            || ! Schema::hasColumn('stock_transactions', 'item_category')
            || ! Schema::hasColumn('stock_transactions', 'item_location')
            || ! Schema::hasColumn('stock_transactions', 'invoice_number')
            || ! Schema::hasColumn('stock_transactions', 'destination')
            || ! Schema::hasColumn('stock_transactions', 'transaction_date')
            || ! Schema::hasTable('internal_movements');

        if ($needsMigration) {
            $exitCode = Artisan::call('migrate', ['--force' => true]);

            if ($exitCode !== 0) {
                throw new RuntimeException(trim(Artisan::output()) ?: 'Database migrations failed.');
            }
        }

        return $next($request);
    }
}
