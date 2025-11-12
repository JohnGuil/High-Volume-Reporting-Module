<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reportJobs(): HasMany
    {
        return $this->hasMany(ReportJob::class);
    }

    public function reportPresets(): HasMany
    {
        return $this->hasMany(ReportPreset::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(ReportAuditLog::class);
    }

    /**
     * Get count of running exports for this user
     */
    public function getRunningExportsCount(): int
    {
        return $this->reportJobs()
            ->whereIn('status', ['queued', 'running'])
            ->count();
    }

    /**
     * Check if user can create a new export
     */
    public function canCreateExport(): bool
    {
        $maxConcurrent = config('reporting.max_concurrent_exports_per_user', 5);
        return $this->getRunningExportsCount() < $maxConcurrent;
    }
}
