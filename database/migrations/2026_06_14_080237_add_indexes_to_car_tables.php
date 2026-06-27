<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // car_request — filtered/sorted/grouped heavily on dashboard
        Schema::table('car_request', function (Blueprint $table) {
            $table->index('status');
            $table->index('date_issued');
            $table->index('updated_at');
            $table->index(['status', 'date_issued']); // for the monthly summary query
        });

        // car_corrective_action — used in overdue update + dashboard joins
        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->index('status');
            $table->index('timeline');
            $table->index('action_owner_id');
            $table->index(['status', 'timeline']); // for the overdue update query
        });

        // car_follow_up — has status + date filters, likely used similarly
        Schema::table('car_follow_up', function (Blueprint $table) {
            $table->index('car_request_id');
            $table->index('status');
            $table->index('follow_up_date');
            $table->index('set_new_date');
        });

        // car_email_logs — likely filtered by type/date for reporting
        Schema::table('car_email_logs', function (Blueprint $table) {
            $table->index('email_type');
            $table->index('sent_date');
        });

        // car_activity_logs — likely queried by user/page/date for audit trails
        Schema::table('car_activity_logs', function (Blueprint $table) {
            $table->index('user_id');
            $table->index('action');
            $table->index('created_at');
        });

        // car_user_permissions — filtered by status
        Schema::table('car_user_permissions', function (Blueprint $table) {
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::table('car_request', function (Blueprint $table) {
            $table->dropIndex(['car_request_status_index']);
            $table->dropIndex(['car_request_date_issued_index']);
            $table->dropIndex(['car_request_updated_at_index']);
            $table->dropIndex(['car_request_status_date_issued_index']);
        });

        Schema::table('car_corrective_action', function (Blueprint $table) {
            $table->dropIndex(['car_corrective_action_status_index']);
            $table->dropIndex(['car_corrective_action_timeline_index']);
            $table->dropIndex(['car_corrective_action_action_owner_id_index']);
            $table->dropIndex(['car_corrective_action_status_timeline_index']);
        });

        Schema::table('car_follow_up', function (Blueprint $table) {
            $table->dropIndex(['car_follow_up_car_request_id_index']);
            $table->dropIndex(['car_follow_up_status_index']);
            $table->dropIndex(['car_follow_up_follow_up_date_index']);
            $table->dropIndex(['car_follow_up_set_new_date_index']);
        });

        Schema::table('car_email_logs', function (Blueprint $table) {
            $table->dropIndex(['car_email_logs_email_type_index']);
            $table->dropIndex(['car_email_logs_sent_date_index']);
        });

        Schema::table('car_activity_logs', function (Blueprint $table) {
            $table->dropIndex(['car_activity_logs_user_id_index']);
            $table->dropIndex(['car_activity_logs_action_index']);
            $table->dropIndex(['car_activity_logs_created_at_index']);
        });

        Schema::table('car_user_permissions', function (Blueprint $table) {
            $table->dropIndex(['car_user_permissions_status_index']);
        });
    }
};
