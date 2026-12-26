<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceSession extends Model
{
    /**
     * Rotation interval in seconds for dynamic QR tokens.
     */
    public const TOKEN_WINDOW_SECONDS = 30;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'teacher_id',
        'classroom_id',
        'date',
        'late_after',
        'secret',
        'expires_at',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    // =========================================================================
    // Dynamic QR Token Helpers
    // =========================================================================

    /**
     * Check whether the session is currently open for check-ins.
     */
    public function isOpen(): bool
    {
        return $this->is_active && $this->expires_at->isFuture();
    }

    /**
     * Compute the current time-based rotation window.
     */
    public function currentWindow(): int
    {
        return (int) floor(now()->timestamp / self::TOKEN_WINDOW_SECONDS);
    }

    /**
     * Remaining seconds before the current QR token rotates.
     */
    public function secondsUntilRotation(): int
    {
        $elapsed = now()->timestamp % self::TOKEN_WINDOW_SECONDS;

        return self::TOKEN_WINDOW_SECONDS - $elapsed;
    }

    /**
     * Generate a short 8-character rotating HMAC token for a given window.
     */
    public function generateToken(?int $window = null): string
    {
        $window ??= $this->currentWindow();
        $hash = hash_hmac('sha256', "{$this->id}|{$window}", $this->secret);

        return strtoupper(substr($hash, 0, 8));
    }

    /**
     * Verify a submitted token against the current and immediately previous window.
     */
    public function verifyToken(string $token): bool
    {
        $normalized = strtoupper(trim($token));
        $current = $this->currentWindow();

        return hash_equals($this->generateToken($current), $normalized)
            || hash_equals($this->generateToken($current - 1), $normalized);
    }
}
