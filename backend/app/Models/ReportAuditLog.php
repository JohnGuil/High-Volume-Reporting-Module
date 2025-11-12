<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportAuditLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'report_job_id',
        'action',
        'report_type',
        'filters',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected $casts = [
        'filters' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($log) {
            if (empty($log->created_at)) {
                $log->created_at = now();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reportJob(): BelongsTo
    {
        return $this->belongsTo(ReportJob::class);
    }

    /**
     * Log a report action
     */
    public static function logAction(
        int $userId,
        string $action,
        ?int $reportJobId = null,
        ?string $reportType = null,
        ?array $filters = null,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): void {
        static::create([
            'user_id' => $userId,
            'report_job_id' => $reportJobId,
            'action' => $action,
            'report_type' => $reportType,
            'filters' => $filters,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
        ]);
    }
}
