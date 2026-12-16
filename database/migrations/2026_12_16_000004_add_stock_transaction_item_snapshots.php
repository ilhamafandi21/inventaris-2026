<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table): void {
            $table->string('item_category', 100)->nullable()->after('item_name')->index();
            $table->string('item_location', 150)->nullable()->after('item_category')->index();
            $table->index('item_code');
        });

        DB::table('stock_transactions')
            ->whereNull('item_category')
            ->whereNotNull('inventory_item_id')
            ->select(['id', 'inventory_item_id'])
            ->orderBy('id')
            ->get()
            ->each(function (object $transaction): void {
                $item = DB::table('inventory_items')
                    ->where('id', $transaction->inventory_item_id)
                    ->first(['category', 'location']);

                if ($item) {
                    DB::table('stock_transactions')
                        ->where('id', $transaction->id)
                        ->update([
                            'item_category' => $item->category,
                            'item_location' => $item->location,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('stock_transactions', function (Blueprint $table): void {
            $table->dropIndex(['item_category']);
            $table->dropIndex(['item_location']);
            $table->dropIndex(['item_code']);
            $table->dropColumn(['item_category', 'item_location']);
        });
    }
};
