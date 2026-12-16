<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('internal_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('inventory_item_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_code', 30);
            $table->string('item_name', 150);
            $table->string('from_location', 150);
            $table->string('to_location', 150);
            $table->unsignedInteger('quantity_snapshot');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('internal_movements');
    }
};
