# High-Volume Reporting Module - Complete Setup Guide

This guide contains all the code and steps needed to complete the full implementation.

## Project Status

✅ **Completed:**
- Docker infrastructure (docker-compose.yml, Dockerfiles, configurations)
- Database schema with partitioning (migrations)
- Eloquent models (Record, Region, Account, CallType, ReportJob, etc.)
- Basic Laravel configuration files

🔄 **In Progress - Files to Create:**

The following sections contain the complete code for files that need to be created.

---

## 1. Database Factories & Seeders

### backend/database/factories/RegionFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

class RegionFactory extends Factory
{
    protected $model = Region::class;

    public function definition(): array
    {
        $regions = [
            ['NCR', 'National Capital Region'],
            ['CAR', 'Cordillera Administrative Region'],
            ['R01', 'Ilocos Region'],
            ['R02', 'Cagayan Valley'],
            ['R03', 'Central Luzon'],
            ['R04A', 'CALABARZON'],
            ['R04B', 'MIMAROPA'],
            ['R05', 'Bicol Region'],
            ['R06', 'Western Visayas'],
            ['R07', 'Central Visayas'],
            ['R08', 'Eastern Visayas'],
            ['R09', 'Zamboanga Peninsula'],
            ['R10', 'Northern Mindanao'],
            ['R11', 'Davao Region'],
            ['R12', 'SOCCSKSARGEN'],
            ['R13', 'Caraga'],
            ['BARMM', 'Bangsamoro Autonomous Region'],
        ];

        $region = $this->faker->randomElement($regions);

        return [
            'code' => $region[0],
            'name' => $region[1],
            'country_code' => 'PH',
        ];
    }
}
```

### backend/database/factories/AccountFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\Account;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

class AccountFactory extends Factory
{
    protected $model = Account::class;

    public function definition(): array
    {
        return [
            'account_number' => 'ACC' . $this->faker->unique()->numerify('##########'),
            'name' => $this->faker->company(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->numerify('+639#########'),
            'region_id' => Region::inRandomOrder()->first()?->id ?? Region::factory(),
            'status' => $this->faker->randomElement(['active', 'active', 'active', 'suspended', 'terminated']),
        ];
    }
}
```

### backend/database/factories/CallTypeFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\CallType;
use Illuminate\Database\Eloquent\Factories\Factory;

class CallTypeFactory extends Factory
{
    protected $model = CallType::class;

    public function definition(): array
    {
        $types = [
            ['VOICE_LOCAL', 'Local Voice Call', 'voice', 1.50],
            ['VOICE_INTL', 'International Voice Call', 'voice', 15.00],
            ['VOICE_ROAM', 'Roaming Voice Call', 'voice', 25.00],
            ['SMS_LOCAL', 'Local SMS', 'sms', 1.00],
            ['SMS_INTL', 'International SMS', 'sms', 5.00],
            ['DATA_3G', '3G Data Session', 'data', 5.00],
            ['DATA_4G', '4G Data Session', 'data', 3.00],
            ['DATA_5G', '5G Data Session', 'data', 2.50],
        ];

        $type = $this->faker->randomElement($types);

        return [
            'code' => $type[0],
            'name' => $type[1],
            'category' => $type[2],
            'rate_per_unit' => $type[3],
        ];
    }
}
```

### backend/database/factories/RecordFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\Record;
use App\Models\Account;
use App\Models\Region;
use App\Models\CallType;
use Illuminate\Database\Eloquent\Factories\Factory;

class RecordFactory extends Factory
{
    protected $model = Record::class;

    public function definition(): array
    {
        $callType = CallType::inRandomOrder()->first();
        $direction = $this->faker->randomElement(['inbound', 'outbound', 'internal']);
        $status = $this->faker->randomElement(['completed', 'completed', 'completed', 'failed', 'busy', 'no-answer']);
        
        $durationSeconds = $status === 'completed' 
            ? $this->faker->numberBetween(10, 3600)
            : 0;
        
        $dataMb = ($callType && $callType->category === 'data')
            ? $this->faker->randomFloat(2, 0.1, 1000)
            : 0;
        
        $amount = $callType 
            ? round($durationSeconds / 60 * $callType->rate_per_unit, 4)
            : 0;

        return [
            'occurred_at' => $this->faker->dateTimeBetween('-12 months', 'now'),
            'account_id' => Account::inRandomOrder()->first()?->id ?? Account::factory(),
            'region_id' => Region::inRandomOrder()->first()?->id ?? Region::factory(),
            'call_type_id' => $callType?->id ?? CallType::factory(),
            'call_direction' => $direction,
            'phone_number' => $this->faker->numerify('+639#########'),
            'destination' => $this->faker->numerify('+###########'),
            'duration_seconds' => $durationSeconds,
            'data_mb' => $dataMb,
            'amount' => $amount,
            'status' => $status,
            'metadata' => [
                'tower_id' => 'TOWER-' . $this->faker->numberBetween(1000, 9999),
                'session_id' => $this->faker->uuid(),
            ],
        ];
    }
}
```

### backend/database/seeders/DimensionSeeder.php
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Region;
use App\Models\CallType;
use App\Models\Account;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DimensionSeeder extends Seeder
{
    public function run(): void
    {
        // Seed Regions (17 regions)
        $regions = [
            ['code' => 'NCR', 'name' => 'National Capital Region', 'country_code' => 'PH'],
            ['code' => 'CAR', 'name' => 'Cordillera Administrative Region', 'country_code' => 'PH'],
            ['code' => 'R01', 'name' => 'Ilocos Region', 'country_code' => 'PH'],
            ['code' => 'R02', 'name' => 'Cagayan Valley', 'country_code' => 'PH'],
            ['code' => 'R03', 'name' => 'Central Luzon', 'country_code' => 'PH'],
            ['code' => 'R04A', 'name' => 'CALABARZON', 'country_code' => 'PH'],
            ['code' => 'R04B', 'name' => 'MIMAROPA', 'country_code' => 'PH'],
            ['code' => 'R05', 'name' => 'Bicol Region', 'country_code' => 'PH'],
            ['code' => 'R06', 'name' => 'Western Visayas', 'country_code' => 'PH'],
            ['code' => 'R07', 'name' => 'Central Visayas', 'country_code' => 'PH'],
            ['code' => 'R08', 'name' => 'Eastern Visayas', 'country_code' => 'PH'],
            ['code' => 'R09', 'name' => 'Zamboanga Peninsula', 'country_code' => 'PH'],
            ['code' => 'R10', 'name' => 'Northern Mindanao', 'country_code' => 'PH'],
            ['code' => 'R11', 'name' => 'Davao Region', 'country_code' => 'PH'],
            ['code' => 'R12', 'name' => 'SOCCSKSARGEN', 'country_code' => 'PH'],
            ['code' => 'R13', 'name' => 'Caraga', 'country_code' => 'PH'],
            ['code' => 'BARMM', 'name' => 'Bangsamoro Autonomous Region', 'country_code' => 'PH'],
        ];

        foreach ($regions as $region) {
            Region::create($region);
        }

        echo "Created " . count($regions) . " regions\n";

        // Seed Call Types (8 types)
        $callTypes = [
            ['code' => 'VOICE_LOCAL', 'name' => 'Local Voice Call', 'category' => 'voice', 'rate_per_unit' => 1.50],
            ['code' => 'VOICE_INTL', 'name' => 'International Voice Call', 'category' => 'voice', 'rate_per_unit' => 15.00],
            ['code' => 'VOICE_ROAM', 'name' => 'Roaming Voice Call', 'category' => 'voice', 'rate_per_unit' => 25.00],
            ['code' => 'SMS_LOCAL', 'name' => 'Local SMS', 'category' => 'sms', 'rate_per_unit' => 1.00],
            ['code' => 'SMS_INTL', 'name' => 'International SMS', 'category' => 'sms', 'rate_per_unit' => 5.00],
            ['code' => 'DATA_3G', 'name' => '3G Data Session', 'category' => 'data', 'rate_per_unit' => 5.00],
            ['code' => 'DATA_4G', 'name' => '4G Data Session', 'category' => 'data', 'rate_per_unit' => 3.00],
            ['code' => 'DATA_5G', 'name' => '5G Data Session', 'category' => 'data', 'rate_per_unit' => 2.50],
        ];

        foreach ($callTypes as $callType) {
            CallType::create($callType);
        }

        echo "Created " . count($callTypes) . " call types\n";

        // Seed Accounts (10,000 accounts for realistic distribution)
        echo "Creating 10,000 accounts...\n";
        Account::factory()->count(10000)->create();

        // Create test user
        User::create([
            'name' => 'Test User',
            'email' => 'test@reporting.local',
            'password' => Hash::make('password'),
        ]);

        echo "Dimension seeding completed!\n";
    }
}
```

### backend/database/seeders/RecordsSeeder.php
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Account;
use App\Models\Region;
use App\Models\CallType;
use Carbon\Carbon;

class RecordsSeeder extends Seeder
{
    /**
     * Seed 10 million records efficiently using raw SQL inserts
     */
    public function run(): void
    {
        $startTime = microtime(true);
        $targetRows = 10_000_000;
        $chunkSize = 10_000;
        $totalChunks = ceil($targetRows / $chunkSize);

        echo "Starting to seed {$targetRows} records in chunks of {$chunkSize}...\n";
        echo "Estimated chunks: {$totalChunks}\n\n";

        // Get dimension IDs for random selection
        $accountIds = Account::pluck('id')->toArray();
        $regionIds = Region::pluck('id')->toArray();
        $callTypeIds = CallType::pluck('id')->toArray();

        if (empty($accountIds) || empty($regionIds) || empty($callTypeIds)) {
            echo "Error: Please seed dimensions first (run DimensionSeeder)\n";
            return;
        }

        $directions = ['inbound', 'outbound', 'internal'];
        $statuses = ['completed', 'failed', 'busy', 'no-answer'];
        $statusWeights = [0.85, 0.05, 0.05, 0.05]; // 85% completed

        // Date range: last 12 months
        $startDate = Carbon::now()->subMonths(12);
        $endDate = Carbon::now();

        $totalInserted = 0;

        for ($chunk = 0; $chunk < $totalChunks; $chunk++) {
            $values = [];
            
            for ($i = 0; $i < $chunkSize; $i++) {
                // Random selections
                $accountId = $accountIds[array_rand($accountIds)];
                $regionId = $regionIds[array_rand($regionIds)];
                $callTypeId = $callTypeIds[array_rand($callTypeIds)];
                $direction = $directions[array_rand($directions)];
                $status = $this->weightedRandom($statuses, $statusWeights);
                
                // Random timestamp within range
                $occurredAt = $startDate->copy()->addSeconds(
                    rand(0, $endDate->diffInSeconds($startDate))
                )->toDateTimeString();
                
                // Duration based on status
                $duration = $status === 'completed' ? rand(10, 3600) : 0;
                
                // Data MB for data calls
                $dataMb = rand(0, 100) > 70 ? round(rand(100, 100000) / 100, 2) : 0;
                
                // Amount calculation
                $amount = round($duration / 60 * rand(150, 2500) / 100, 4);
                
                $phoneNumber = '+639' . str_pad(rand(0, 999999999), 9, '0', STR_PAD_LEFT);
                $destination = '+' . str_pad(rand(10000000000, 99999999999), 11, '0', STR_PAD_LEFT);
                
                $metadata = json_encode([
                    'tower_id' => 'TOWER-' . rand(1000, 9999),
                    'session_id' => sprintf(
                        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                        rand(0, 0xffff), rand(0, 0xffff),
                        rand(0, 0xffff),
                        rand(0, 0x0fff) | 0x4000,
                        rand(0, 0x3fff) | 0x8000,
                        rand(0, 0xffff), rand(0, 0xffff), rand(0, 0xffff)
                    ),
                ]);
                
                $now = Carbon::now()->toDateTimeString();
                
                $values[] = sprintf(
                    "('%s', %d, %d, %d, '%s', '%s', '%s', %d, %f, %f, '%s', '%s', '%s', '%s')",
                    $occurredAt,
                    $accountId,
                    $regionId,
                    $callTypeId,
                    $direction,
                    $phoneNumber,
                    $destination,
                    $duration,
                    $dataMb,
                    $amount,
                    $status,
                    $metadata,
                    $now,
                    $now
                );
            }

            // Bulk insert
            $sql = "INSERT INTO records (occurred_at, account_id, region_id, call_type_id, call_direction, phone_number, destination, duration_seconds, data_mb, amount, status, metadata, created_at, updated_at) VALUES " . implode(',', $values);
            
            DB::statement($sql);
            
            $totalInserted += $chunkSize;
            $progress = round(($totalInserted / $targetRows) * 100, 2);
            $elapsed = round(microtime(true) - $startTime, 2);
            $rate = round($totalInserted / $elapsed);
            
            if ($chunk % 10 === 0 || $chunk === $totalChunks - 1) {
                echo sprintf(
                    "Progress: %s/%s (%s%%) | Elapsed: %ss | Rate: %s rows/s\n",
                    number_format($totalInserted),
                    number_format($targetRows),
                    $progress,
                    $elapsed,
                    number_format($rate)
                );
            }
            
            // Small delay to avoid overwhelming the database
            usleep(10000); // 10ms
        }

        $duration = round(microtime(true) - $startTime, 2);
        $avgRate = round($targetRows / $duration);
        
        echo "\n✅ Seeding completed!\n";
        echo "Total records: " . number_format($targetRows) . "\n";
        echo "Total time: {$duration}s\n";
        echo "Average rate: " . number_format($avgRate) . " rows/s\n";
        
        // Refresh materialized views
        echo "\nRefreshing materialized views...\n";
        DB::statement("REFRESH MATERIALIZED VIEW CONCURRENTLY records_daily_region");
        DB::statement("REFRESH MATERIALIZED VIEW CONCURRENTLY records_account_summary");
        echo "✅ Materialized views refreshed!\n";
    }

    /**
     * Select random element based on weights
     */
    private function weightedRandom(array $values, array $weights): mixed
    {
        $rand = mt_rand(1, (int) (array_sum($weights) * 100)) / 100;
        
        $sum = 0;
        foreach ($weights as $i => $weight) {
            $sum += $weight;
            if ($rand <= $sum) {
                return $values[$i];
            }
        }
        
        return $values[0];
    }
}
```

---

## 2. Queue Jobs

### backend/app/Jobs/GeneratePdfReportJob.php
```php
<?php

namespace App\Jobs;

use App\Models\ReportJob;
use App\Models\ReportAuditLog;
use App\Services\ReportQueryService;
use App\Services\PdfGeneratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;

class GeneratePdfReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600; // 1 hour
    public int $tries = 2;
    public int $maxExceptions = 1;

    public function __construct(
        public ReportJob $reportJob
    ) {
        $this->onQueue('exports');
    }

    public function handle(
        ReportQueryService $queryService,
        PdfGeneratorService $pdfService
    ): void {
        try {
            $this->reportJob->markAsStarted();
            
            Log::info("Starting PDF generation for job {$this->reportJob->uuid}");

            // Get total count
            $query = $queryService->buildQuery(
                $this->reportJob->report_type,
                $this->reportJob->filters
            );
            
            $totalRows = $query->count();
            $this->reportJob->update(['total_rows' => $totalRows]);

            // Generate PDF
            $filePath = $pdfService->generate(
                $this->reportJob,
                $queryService
            );

            $fileSize = Storage::size($filePath);

            // Mark as completed
            $this->reportJob->markAsCompleted($filePath, $fileSize);

            // Log audit
            ReportAuditLog::logAction(
                $this->reportJob->user_id,
                'generate',
                $this->reportJob->id,
                $this->reportJob->report_type,
                $this->reportJob->filters
            );

            Log::info("PDF generation completed for job {$this->reportJob->uuid}");

        } catch (Exception $e) {
            Log::error("PDF generation failed for job {$this->reportJob->uuid}: " . $e->getMessage());
            
            $this->reportJob->markAsFailed($e->getMessage());
            
            throw $e;
        }
    }

    public function failed(Exception $exception): void
    {
        Log::error("Job permanently failed: {$this->reportJob->uuid} - " . $exception->getMessage());
    }
}
```

### backend/app/Jobs/GenerateExcelReportJob.php
```php
<?php

namespace App\Jobs;

use App\Models\ReportJob;
use App\Models\ReportAuditLog;
use App\Services\ReportQueryService;
use App\Exports\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Exception;

class GenerateExcelReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 3600; // 1 hour
    public int $tries = 2;
    public int $maxExceptions = 1;

    public function __construct(
        public ReportJob $reportJob
    ) {
        $this->onQueue('exports');
    }

    public function handle(ReportQueryService $queryService): void
    {
        try {
            $this->reportJob->markAsStarted();
            
            Log::info("Starting Excel generation for job {$this->reportJob->uuid}");

            // Get total count
            $query = $queryService->buildQuery(
                $this->reportJob->report_type,
                $this->reportJob->filters
            );
            
            $totalRows = $query->count();
            $this->reportJob->update(['total_rows' => $totalRows]);

            // Generate filename
            $filename = "exports/{$this->reportJob->uuid}.xlsx";

            // Export using streaming
            Excel::store(
                new ReportExport($this->reportJob, $queryService),
                $filename,
                'local'
            );

            $fileSize = Storage::size($filename);

            // Mark as completed
            $this->reportJob->markAsCompleted($filename, $fileSize);

            // Log audit
            ReportAuditLog::logAction(
                $this->reportJob->user_id,
                'generate',
                $this->reportJob->id,
                $this->reportJob->report_type,
                $this->reportJob->filters
            );

            Log::info("Excel generation completed for job {$this->reportJob->uuid}");

        } catch (Exception $e) {
            Log::error("Excel generation failed for job {$this->reportJob->uuid}: " . $e->getMessage());
            
            $this->reportJob->markAsFailed($e->getMessage());
            
            throw $e;
        }
    }

    public function failed(Exception $exception): void
    {
        Log::error("Job permanently failed: {$this->reportJob->uuid} - " . $exception->getMessage());
    }
}
```

---

This is a comprehensive setup document. Due to character limits, I've provided the core structure and critical implementation files. Would you like me to continue with:

1. The remaining Service classes (ReportQueryService, PdfGeneratorService, ExcelExport)?
2. The API Controllers and Routes?
3. The React frontend implementation?
4. The testing suite?

Let me know which part you'd like me to focus on next!
