<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Household extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_ARCHIVED = 'archived';

    public const VULNERABILITY_OPTIONS = [
        'Senior Citizen (60+)',
        'Person with Disability (PWD)',
        'Pregnant Woman',
        'Lactating Mother',
        'Infant / Toddler (0-2 yrs)',
        'Child (3-17 yrs)',
        'Solo Parent',
        'Chronic Illness / Bedridden',
        'Indigenous Peoples (IP)',
        'Low-Income / Indigent',
        'Unemployed / Livelihood Affected',
        'Living in High-Risk / Hazard Zone',
    ];

    public const RELATIONSHIP_OPTIONS = [
        'Household Head',
        'Spouse',
        'Son',
        'Daughter',
        'Father',
        'Mother',
        'Brother',
        'Sister',
        'Grandfather',
        'Grandmother',
        'Grandson',
        'Granddaughter',
        'Uncle',
        'Aunt',
        'Nephew',
        'Niece',
        'Cousin',
        'In-Law',
        'Stepchild',
        'Adopted Child',
        'Ward / Guardian',
        'Domestic Helper / Caregiver',
        'Boarder / Tenant',
        'Other Relative',
    ];

    protected $fillable = [
        'household_code',
        'barangay_id',
        'registered_by',
        'updated_by',
        'household_head_name',
        'purok',
        'contact_number',
        'complete_address',
        'notes',
        'status',
        'submitted_at',
        'reviewed_by',
        'reviewed_at',
        'resubmitted_at',
        'return_remarks',
        'archived_by',
        'archived_at',
        'archive_reason',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'resubmitted_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(HouseholdMember::class)->orderByDesc('is_household_head')->orderBy('id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(HouseholdRegistrationReview::class)->latest();
    }
}