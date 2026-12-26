<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'role_id',
        'classroom_id',
        'name',
        'username',
        'email',
        'phone',
        'telegram_chat_id',
        'address',
        'profile_photo_path',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // =========================================================================
    // Relationships
    // =========================================================================

    /**
     * Get the role this user belongs to.
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the classroom this user is enrolled in (as a student).
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * Get the classrooms where this user is assigned as homeroom teacher.
     */
    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    /**
     * Get the attendance records for this user (as a student).
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    /**
     * Get the attendance records submitted by this user (as a teacher).
     */
    public function recordedAttendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'teacher_id');
    }

    /**
     * Get the bills for this user (as a student).
     */
    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class, 'student_id');
    }

    /**
     * Get the leave requests submitted by this user (as a student).
     */
    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class, 'student_id');
    }

    /**
     * Get the audit activity logs performed by this user.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Get the students linked to this user (as a parent/guardian).
     */
    public function children(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'parent_id', 'student_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    /**
     * Get the parents/guardians linked to this user (as a student).
     */
    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_student', 'student_id', 'parent_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    // =========================================================================
    // Role Helpers
    // =========================================================================

    /**
     * Check if the user has the given role slug.
     */
    public function hasRole(string $slug): bool
    {
        return $this->role->slug === $slug;
    }

    /**
     * Check if the user is a Head Admin.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole(Role::HEAD_ADMIN);
    }

    /**
     * Check if the user is a Teacher.
     */
    public function isTeacher(): bool
    {
        return $this->hasRole(Role::TEACHER);
    }

    /**
     * Check if the user is a Student.
     */
    public function isStudent(): bool
    {
        return $this->hasRole(Role::STUDENT);
    }

    /**
     * Check if the user is a Parent / Guardian.
     */
    public function isParent(): bool
    {
        return $this->hasRole(Role::PARENT);
    }

    // =========================================================================
    // Accessors
    // =========================================================================

    /**
     * Get the URL for the user's profile photo.
     * Returns a default avatar URL if no photo is uploaded.
     */
    protected function profilePhotoUrl(): Attribute
    {
        return Attribute::get(function () {
            if ($this->profile_photo_path) {
                return Storage::disk('public')->url($this->profile_photo_path);
            }

            // Generate a default avatar using UI Avatars service (initials-based)
            $name = urlencode($this->name);

            return "https://ui-avatars.com/api/?name={$name}&color=7F9CF5&background=EBF4FF&size=128";
        });
    }
}
