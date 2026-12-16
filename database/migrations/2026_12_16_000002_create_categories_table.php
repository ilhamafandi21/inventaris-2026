<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        $now = now();

        DB::table('inventory_items')
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->get()
            ->each(function (object $item) use ($now): void {
                DB::table('categories')->insertOrIgnore([
                    'name' => $item->category,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
