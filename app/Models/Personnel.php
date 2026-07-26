<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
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
    'government_service_end_date',
    'school_start_date',
    'status',
    'employment_status',
    'is_foreign_teacher',
    'school_id',
])]
#[Hidden(['citizen_id_encrypted', 'citizen_id_hash'])]
class Personnel extends Model
{
    use HasFactory, SoftDeletes;

    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    public const GENDERS = [
        self::GENDER_MALE,
        self::GENDER_FEMALE,
    ];

    public const EMPLOYMENT_STATUS_NORMAL = 'normal';

    public const EMPLOYMENT_STATUS_RETIRED = 'retired';

    public const EMPLOYMENT_STATUS_TRANSFERRED = 'transferred';

    public const EMPLOYMENT_STATUS_RESIGNED = 'resigned';

    public const EMPLOYMENT_STATUS_DECEASED = 'deceased';

    public const EMPLOYMENT_STATUSES = [
        self::EMPLOYMENT_STATUS_NORMAL,
        self::EMPLOYMENT_STATUS_RETIRED,
        self::EMPLOYMENT_STATUS_TRANSFERRED,
        self::EMPLOYMENT_STATUS_RESIGNED,
        self::EMPLOYMENT_STATUS_DECEASED,
    ];

    public const EMPLOYMENT_STATUS_LABELS = [
        self::EMPLOYMENT_STATUS_NORMAL => 'ปกติ',
        self::EMPLOYMENT_STATUS_RETIRED => 'เกษียณ',
        self::EMPLOYMENT_STATUS_TRANSFERRED => 'ย้าย',
        self::EMPLOYMENT_STATUS_RESIGNED => 'ลาออก',
        self::EMPLOYMENT_STATUS_DECEASED => 'เสียชีวิต',
    ];

    protected $table = 'personnel';

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'government_service_start_date' => 'date',
            'government_service_end_date' => 'date',
            'school_start_date' => 'date',
            'is_foreign_teacher' => 'boolean',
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

    public function currentPosition(): HasOne
    {
        return $this->hasOne(PersonnelPositionHistory::class)
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            })
            ->whereDate('start_date', '<=', today())
            ->latest('start_date');
    }

    public function rankHistories(): HasMany
    {
        return $this->hasMany(PersonnelRankHistory::class);
    }

    public function currentAcademicRank(): HasOne
    {
        return $this->hasOne(PersonnelRankHistory::class)
            ->whereDate('effective_date', '<=', today())
            ->latest('effective_date');
    }

    public function currentPrimaryUnitAssignment(): HasOne
    {
        return $this->hasOne(PersonnelUnitAssignment::class)
            ->where('is_primary', true)
            ->whereDate('start_date', '<=', today())
            ->where(function ($query) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', today());
            })
            ->latest('start_date');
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

    public function employmentStatusLabel(): string
    {
        return self::EMPLOYMENT_STATUS_LABELS[$this->employment_status] ?? 'ไม่ระบุ';
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function profilePhoto(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable')
            ->where('category', 'image')
            ->where('is_cover', true)
            ->latestOfMany();
    }

    public function retirementDate(): ?CarbonImmutable
    {
        if (! $this->birth_date) {
            return null;
        }

        $sixtiethBirthday = CarbonImmutable::instance($this->birth_date)
            ->startOfDay()
            ->addYearsNoOverflow(60);
        $retirementDate = CarbonImmutable::create(
            $sixtiethBirthday->year,
            9,
            30,
            0,
            0,
            0,
            $sixtiethBirthday->timezone,
        );

        return $sixtiethBirthday->greaterThan($retirementDate)
            ? $retirementDate->addYear()
            : $retirementDate;
    }

    public function governmentServiceDuration(?CarbonInterface $asOf = null): ?CarbonInterval
    {
        if (! $this->government_service_start_date) {
            return null;
        }

        $startDate = CarbonImmutable::instance($this->government_service_start_date)->startOfDay();
        $calculationDate = $this->government_service_end_date
            ? CarbonImmutable::instance($this->government_service_end_date)->startOfDay()
            : CarbonImmutable::instance($asOf ?? now())->startOfDay();

        if (! $this->government_service_end_date && ($retirementDate = $this->retirementDate())) {
            $calculationDate = $calculationDate->min($retirementDate);
        }

        if ($calculationDate->lessThan($startDate)) {
            return CarbonInterval::seconds(0);
        }

        return $startDate->diffAsCarbonInterval($calculationDate, true);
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
