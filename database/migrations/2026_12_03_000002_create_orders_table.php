<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->integer('region_id');
            $table->date('ordered_on');
            $table->timestamps();

            $table->index(['ordered_on', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
