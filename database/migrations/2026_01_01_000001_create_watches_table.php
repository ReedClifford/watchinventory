<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('watches', function (Blueprint $table) {
            $table->id();
            $table->string('brand', 80);
            $table->string('name', 100);
            $table->string('serial', 100)->unique();
            $table->string('rfid', 100)->unique();
            $table->decimal('reseller_price', 12, 2);
            $table->string('status', 16)->index();
            $table->date('eta')->nullable();
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('watches');
    }
};
