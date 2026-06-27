<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('car_corrective_action', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('car_request_id');
            $table->text('action');
            $table->date('timeline');
            $table->enum('status', ['open', 'inprogress', 'completed', 'overdue'])->default('open');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_corrective_action');
    }
};