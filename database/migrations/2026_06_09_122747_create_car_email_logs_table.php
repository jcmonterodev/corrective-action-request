<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('car_email_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('car_request_id')
                ->constrained('car_request') // ✅ pass the table name explicitly
                ->onDelete('cascade');
            $table->string('email_type');       // e.g. 'assigned_reminder_day_1', 'timeline_overdue_action_5'
            $table->string('recipient_email');
            $table->date('sent_date');          // prevents re-sending same email same day
            $table->timestamps();

            // One email per type, per recipient, per day per CAR
            $table->unique(
                ['car_request_id', 'email_type', 'recipient_email', 'sent_date'],
                'car_email_logs_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('car_email_logs');
    }
};
