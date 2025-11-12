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
        // Create the parent table (template)
        DB::statement("
            CREATE TABLE records (
                id BIGSERIAL,
                occurred_at TIMESTAMPTZ NOT NULL,
                account_id BIGINT NOT NULL,
                region_id BIGINT NOT NULL,
                call_type_id BIGINT NOT NULL,
                call_direction VARCHAR(10) NOT NULL CHECK (call_direction IN ('inbound', 'outbound', 'internal')),
                phone_number VARCHAR(20),
                destination VARCHAR(100),
                duration_seconds INT NOT NULL DEFAULT 0,
                data_mb DECIMAL(10, 2) DEFAULT 0,
                amount DECIMAL(10, 4) NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL CHECK (status IN ('completed', 'failed', 'busy', 'no-answer')),
                metadata JSONB,
                created_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id, occurred_at)
            ) PARTITION BY RANGE (occurred_at)
        ");

        // Create indexes on the parent table (will be inherited by partitions)
        DB::statement("CREATE INDEX idx_records_occurred_at ON records (occurred_at DESC)");
        DB::statement("CREATE INDEX idx_records_account_occurred ON records (account_id, occurred_at DESC)");
        DB::statement("CREATE INDEX idx_records_region_occurred ON records (region_id, occurred_at DESC)");
        DB::statement("CREATE INDEX idx_records_call_type ON records (call_type_id)");
        DB::statement("CREATE INDEX idx_records_status ON records (status) WHERE status != 'completed'");

        // Create monthly partitions for 2024 and 2025
        $this->createMonthlyPartitions();

        // Add foreign key constraints (note: must be added after partitions exist)
        DB::statement("
            ALTER TABLE records 
            ADD CONSTRAINT fk_records_account 
            FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
        ");
        
        DB::statement("
            ALTER TABLE records 
            ADD CONSTRAINT fk_records_region 
            FOREIGN KEY (region_id) REFERENCES regions(id) ON DELETE CASCADE
        ");
        
        DB::statement("
            ALTER TABLE records 
            ADD CONSTRAINT fk_records_call_type 
            FOREIGN KEY (call_type_id) REFERENCES call_types(id) ON DELETE CASCADE
        ");
    }

    /**
     * Create monthly partitions
     */
    private function createMonthlyPartitions(): void
    {
        $months = [
            ['2024-01-01', '2024-02-01'],
            ['2024-02-01', '2024-03-01'],
            ['2024-03-01', '2024-04-01'],
            ['2024-04-01', '2024-05-01'],
            ['2024-05-01', '2024-06-01'],
            ['2024-06-01', '2024-07-01'],
            ['2024-07-01', '2024-08-01'],
            ['2024-08-01', '2024-09-01'],
            ['2024-09-01', '2024-10-01'],
            ['2024-10-01', '2024-11-01'],
            ['2024-11-01', '2024-12-01'],
            ['2024-12-01', '2025-01-01'],
            ['2025-01-01', '2025-02-01'],
            ['2025-02-01', '2025-03-01'],
            ['2025-03-01', '2025-04-01'],
            ['2025-04-01', '2025-05-01'],
            ['2025-05-01', '2025-06-01'],
            ['2025-06-01', '2025-07-01'],
            ['2025-07-01', '2025-08-01'],
            ['2025-08-01', '2025-09-01'],
            ['2025-09-01', '2025-10-01'],
            ['2025-10-01', '2025-11-01'],
            ['2025-11-01', '2025-12-01'],
            ['2025-12-01', '2026-01-01'],
        ];

        foreach ($months as [$start, $end]) {
            $tableName = 'records_' . str_replace('-', '_', substr($start, 0, 7));
            
            DB::statement("
                CREATE TABLE {$tableName} PARTITION OF records
                FOR VALUES FROM ('{$start}') TO ('{$end}')
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP TABLE IF EXISTS records CASCADE");
    }
};
