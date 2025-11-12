<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create materialized view for daily region summaries
        DB::statement("
            CREATE MATERIALIZED VIEW records_daily_region AS
            SELECT
                DATE(occurred_at) as report_date,
                region_id,
                call_type_id,
                call_direction,
                status,
                COUNT(*) as total_calls,
                SUM(duration_seconds) as total_duration,
                SUM(data_mb) as total_data_mb,
                SUM(amount) as total_amount,
                AVG(duration_seconds) as avg_duration,
                MIN(duration_seconds) as min_duration,
                MAX(duration_seconds) as max_duration,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_calls,
                COUNT(CASE WHEN status = 'failed' THEN 1 END) as failed_calls
            FROM records
            GROUP BY report_date, region_id, call_type_id, call_direction, status
        ");

        // Create indexes on materialized view
        DB::statement("CREATE UNIQUE INDEX idx_records_daily_region_unique ON records_daily_region (report_date, region_id, call_type_id, call_direction, status)");
        DB::statement("CREATE INDEX idx_records_daily_region_date ON records_daily_region (report_date DESC)");
        DB::statement("CREATE INDEX idx_records_daily_region_region ON records_daily_region (region_id, report_date DESC)");

        // Create materialized view for account summaries
        DB::statement("
            CREATE MATERIALIZED VIEW records_account_summary AS
            SELECT
                account_id,
                DATE(occurred_at) as report_date,
                call_type_id,
                COUNT(*) as total_calls,
                SUM(duration_seconds) as total_duration,
                SUM(amount) as total_amount,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_calls,
                COUNT(CASE WHEN status != 'completed' THEN 1 END) as failed_calls
            FROM records
            GROUP BY account_id, report_date, call_type_id
        ");

        // Create indexes on account summary view
        DB::statement("CREATE UNIQUE INDEX idx_records_account_summary_unique ON records_account_summary (account_id, report_date, call_type_id)");
        DB::statement("CREATE INDEX idx_records_account_summary_account ON records_account_summary (account_id, report_date DESC)");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP MATERIALIZED VIEW IF EXISTS records_account_summary");
        DB::statement("DROP MATERIALIZED VIEW IF EXISTS records_daily_region");
    }
};
