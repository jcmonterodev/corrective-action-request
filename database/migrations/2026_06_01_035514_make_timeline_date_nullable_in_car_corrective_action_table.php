<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->date('timeline')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->date('timeline')->nullable(false)->change();
        });
    }
};