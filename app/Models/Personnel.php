<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Crypt;

#[Fillable([
    'user_id',
    'employment_type_id',
    'staff_code',
    'prefix',
    'first_name_th',
    'last_name_th',
    'first_name_en',
    'last_name_en',
    'citizen_id',
    'birth_date',
    'gender',
    'phone',
    'official_email',
    'government_service_start_date',
    'school_start_date',
    'status',
    'school_id',
])]
#[Hidden(['citizen_id_encrypted', 'citizen_id_hash'])]
class Personnel extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'personnel';

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'government_service_start_date' => 'date',
            'school_start_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function employmentType(): BelongsTo
    {
        return $this->belongsTo(EmploymentType::class);
    }

    public function unitAssignments(): HasMany
    {
        return $this->hasMany(PersonnelUnitAssignment::class);
    }

    public function positionHistories(): HasMany
    {
        return $this->hasMany(PersonnelPositionHistory::class);
    }

    public function currentPosition()
    {
        return $this->hasOne(PersonnelPositionHistory::class)
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhere('end_date', '>', now());
            })
            ->where('start_date', '<=', now())
            ->latest('start_date');
    }

    public function rankHistories(): HasMany
    {
        return $this->hasMany(PersonnelRankHistory::class);
    }

    public function currentAcademicRank()
    {
        return $this->hasOne(PersonnelRankHistory::class)
            ->where('effective_date', '<=', now())
            ->latest('effective_date');
    }

    public function educationRecords(): HasMany
    {
        return $this->hasMany(EducationRecord::class);
    }

    public function professionalLicenses(): HasMany
    {
        return $this->hasMany(ProfessionalLicense::class);
    }

    public function officialOrders(): BelongsToMany
    {
        return $this->belongsToMany(OfficialOrder::class, 'official_order_personnel')
            ->withPivot('duty_role', 'notes')
            ->withTimestamps();
    }

    public function teachingLoads(): HasMany
    {
        return $this->hasMany(TeachingLoad::class);
    }

    public function specialDuties(): BelongsToMany
    {
        return $this->belongsToMany(SpecialDuty::class, 'special_duty_assignments')
            ->withPivot('duty_role')
            ->withTimestamps();
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function setCitizenIdAttribute(?string $value): void
    {
        if ($value === null) {
            $this->attributes['citizen_id_encrypted'] = null;
            $this->attributes['citizen_id_hash'] = null;

            return;
        }

        $cleaned = preg_replace('/[\s\-]/', '', $value);

        if (! preg_match('/^\d{13}$/', $cleaned)) {
            throw new \InvalidArgumentException('Citizen ID must be exactly 13 digits.');
        }

        $this->attributes['citizen_id_encrypted'] = Crypt::encryptString($cleaned);
        $this->attributes['citizen_id_hash'] = hash_hmac('sha256', $cleaned, config('app.key'));
    }

    public function getCitizenIdAttribute(): ?string
    {
        if ($this->attributes['citizen_id_encrypted'] ?? null) {
            return Crypt::decryptString($this->attributes['citizen_id_encrypted']);
        }

        return null;
    }

    protected static function booted(): void
    {
        static::creating(function (Personnel $personnel) {
            if ($personnel->user_id) {
                $existingPersonnel = self::where('user_id', $personnel->user_id)
                    ->where('id', '!=', $personnel->id)
                    ->exists();

                if ($existingPersonnel) {
                    throw new \InvalidArgumentException('This user is already linked to another personnel record.');
                }
            }
        });

        static::updating(function (Personnel $personnel) {
            if ($personnel->isDirty('user_id') && $personnel->user_id) {
                $existingPersonnel = self::where('user_id', $personnel->user_id)
                    ->where('id', '!=', $personnel->id)
                    ->exists();

                if ($existingPersonnel) {
                    throw new \InvalidArgumentException('This user is already linked to another personnel record.');
                }
            }
        });
    }
}
