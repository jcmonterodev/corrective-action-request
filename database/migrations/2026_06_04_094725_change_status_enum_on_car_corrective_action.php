<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
         Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->enum('status', [
                'open',
                'in-progress',
                'completed',
                'overdue',
            ])->default('open')->change();
        });
    }

    public function down(): void
    {
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->enum('status', [
                'open',
                'inprogress',
                'completed',
                'overdue',
            ])->default('open')->change();
        });
    }
};