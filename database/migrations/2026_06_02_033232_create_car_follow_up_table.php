<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_follow_up', function (Blueprint $table) {
            $table->id();
            $table->foreignId('corrective_action_id')
                ->constrained('car_corrective_action')
                ->onDelete('cascade');
            $table->text('findings');
            $table->date('follow_up_date');
            $table->date('set_new_date')->nullable();
            $table->enum('status', ['outstanding', 'closed']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_follow_up');
    }
};