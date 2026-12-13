<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'status',
        'barangay_id',
        'created_by',
        'contact_number',
        'position',
        'appointment_letter_path',
        'government_id_path',
        'barangay_authorization_path',
        'rejection_reason',
        'account_status',
        'last_login_at',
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
            'last_login_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Barangay Relationship
    |--------------------------------------------------------------------------
    */

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class, 'barangay_id');
    }

    /*
    |--------------------------------------------------------------------------
    | User Account Relationships
    |--------------------------------------------------------------------------
    */

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function createdUsers(): HasMany
    {
        return $this->hasMany(User::class, 'created_by');
    }

    /*
    |--------------------------------------------------------------------------
    | Account Activity Relationships
    |--------------------------------------------------------------------------
    */

    public function accountActivities(): HasMany
    {
        return $this->hasMany(AccountActivity::class, 'subject_user_id');
    }

    public function performedActivities(): HasMany
    {
        return $this->hasMany(AccountActivity::class, 'actor_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Role Checking
    |--------------------------------------------------------------------------
    */

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    /*
    |--------------------------------------------------------------------------
    | Account Status
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        if ($this->role === 'admin') {
            return $this->status === 'approved'
                && $this->account_status === 'active';
        }

        return $this->status === 'active'
            && $this->account_status === 'active';
    }

    /*
    |--------------------------------------------------------------------------
    | Household Relationships
    |--------------------------------------------------------------------------
    */

    public function registeredHouseholds(): HasMany
    {
        return $this->hasMany(Household::class, 'registered_by');
    }

    public function reviewedHouseholds(): HasMany
    {
        return $this->hasMany(Household::class, 'reviewed_by');
    }

    public function householdReviews(): HasMany
    {
        return $this->hasMany(
            HouseholdRegistrationReview::class,
            'reviewed_by'
        );
    }

     /*
    |--------------------------------------------------------------------------
    | RECORD EVACUATION
    |--------------------------------------------------------------------------
    */


    public function recordedEvacuations(): HasMany
{
    return $this->hasMany(
        EvacuationRecord::class,
        'recorded_by'
    );
}

public function updatedEvacuations(): HasMany
{
    return $this->hasMany(
        EvacuationRecord::class,
        'updated_by'
    );
}

public function evacuationMovements(): HasMany
{
    return $this->hasMany(
        EvacuationRecordMovement::class,
        'performed_by'
    );
}
}