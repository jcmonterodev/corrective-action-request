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
        Schema::create('car_car_requests', function (Blueprint $table) {
            $table->id();
            $table->string('car_no', 20)->unique();
            $table->date('date_issued');
            $table->string('category');
            $table->string('source', 45);
            $table->string('customer_supplier')->nullable();
            $table->string('contact')->nullable();
            $table->string('process_function')->nullable();
            $table->string('iso_clause_no')->nullable();
            $table->string('classification')->default('non-conformity');
            $table->date('date_incident');
            $table->text('findings');
            $table->text('immediate_action');
            $table->text('root_cause');
            $table->string('created_by', 10);
            $table->string('updated_by', 10)->nullable();
            $table->enum('status', ['open', 'inprogress', 'cancel', 'escalated', 'closed'])->default('open');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('car_car_requests');
    }
};