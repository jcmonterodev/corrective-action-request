<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('car_follow_up', function (Blueprint $table) {
            $table->dropColumn('corrective_action_id');
            $table->unsignedBigInteger('car_request_id')->after('id');
            $table->foreign('car_request_id')->references('id')->on('car_request')->onDelete('cascade');
        });
    }
    

    public function down(): void
    {
        Schema::table('car_follow_up', function (Blueprint $table) {
            $table->dropForeign(['car_request_id']);
            $table->dropColumn('car_request_id');
            $table->unsignedBigInteger('corrective_action_id')->after('id');
        });
    }
};