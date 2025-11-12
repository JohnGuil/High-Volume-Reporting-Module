<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ReportJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'user_id',
        'report_type',
        'format',
        'filters',
        'status',
        'total_rows',
        'processed_rows',
        'current_section',
        'percent',
        'file_path',
        'file_size',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'total_rows' => 'integer',
        'processed_rows' => 'integer',
        'percent' => 'decimal:2',
        'file_size' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($reportJob) {
            if (empty($reportJob->uuid)) {
                $reportJob->uuid = (string) Str::uuid();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if job is in progress
     */
    public function isInProgress(): bool
    {
        return in_array($this->status, ['queued', 'running']);
    }

    /**
     * Check if job is completed
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check if job has failed
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Update progress
     */
    public function updateProgress(int $processedRows, ?string $currentSection = null): void
    {
        $this->processed_rows = $processedRows;
        
        if ($this->total_rows > 0) {
            $this->percent = round(($processedRows / $this->total_rows) * 100, 2);
        }
        
        if ($currentSection !== null) {
            $this->current_section = $currentSection;
        }
        
        $this->save();
    }

    /**
     * Mark job as started
     */
    public function markAsStarted(): void
    {
        $this->update([
            'status' => 'running',
            'started_at' => now(),
        ]);
    }

    /**
     * Mark job as completed
     */
    public function markAsCompleted(string $filePath, int $fileSize): void
    {
        $this->update([
            'status' => 'completed',
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'finished_at' => now(),
            'percent' => 100,
        ]);
    }

    /**
     * Mark job as failed
     */
    public function markAsFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'finished_at' => now(),
        ]);
    }
}
