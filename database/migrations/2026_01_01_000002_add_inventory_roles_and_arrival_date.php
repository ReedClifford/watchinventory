<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('role', 16)->default('viewer'));
        Schema::table('watches', fn (Blueprint $table) => $table->date('received_on')->nullable());
    }

    public function down(): void
    {
        Schema::table('watches', fn (Blueprint $table) => $table->dropColumn('received_on'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
