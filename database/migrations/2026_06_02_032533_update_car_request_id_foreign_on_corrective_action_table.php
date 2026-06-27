<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->foreign('car_request_id')
                ->references('id')
                ->on('car_request')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->dropForeign(['car_request_id']);
        });
    }
};