<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[Fillable([
    'academic_year_id',
    'award_type',
    'title',
    'category',
    'competition_name',
    'award_level',
    'award_level_other',
    'result',
    'organizer',
    'award_date',
    'venue',
    'school_name_snapshot',
    'organizational_unit_id',
    'project_id',
    'activity_id',
    'official_order_id',
    'description',
    'notes',
    'status',
    'published_at',
    'submitted_at',
    'submitted_by',
    'approved_at',
    'approved_by',
    'rejected_at',
    'rejected_by',
    'rejection_reason',
    'created_by',
    'updated_by',
])]
class Award extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_STUDENT = 'student';

    public const TYPE_SCHOOL = 'school';

    public const ALLOWED_TYPES = [
        self::TYPE_STUDENT,
        self::TYPE_SCHOOL,
    ];

    public const STATUS_PUBLISHED = 'published';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STUDENT_ALLOWED_STATUSES = [
        self::STATUS_PUBLISHED,
    ];

    public const SCHOOL_ALLOWED_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    public const LEVEL_SCHOOL = 'school';

    public const LEVEL_NETWORK = 'network';

    public const LEVEL_DISTRICT = 'district';

    public const LEVEL_PROVINCE = 'province';

    public const LEVEL_REGION = 'region';

    public const LEVEL_NATIONAL = 'national';

    public const LEVEL_INTERNATIONAL = 'international';

    public const LEVEL_OTHER = 'other';

    public const ALLOWED_AWARD_LEVELS = [
        self::LEVEL_SCHOOL,
        self::LEVEL_NETWORK,
        self::LEVEL_DISTRICT,
        self::LEVEL_PROVINCE,
        self::LEVEL_REGION,
        self::LEVEL_NATIONAL,
        self::LEVEL_INTERNATIONAL,
        self::LEVEL_OTHER,
    ];

    public const LEVEL_LABELS = [
        self::LEVEL_SCHOOL => 'ระดับโรงเรียน',
        self::LEVEL_NETWORK => 'ระดับกลุ่มโรงเรียน',
        self::LEVEL_DISTRICT => 'ระดับเขตพื้นที่การศึกษา',
        self::LEVEL_PROVINCE => 'ระดับจังหวัด',
        self::LEVEL_REGION => 'ระดับภาค',
        self::LEVEL_NATIONAL => 'ระดับประเทศ',
        self::LEVEL_INTERNATIONAL => 'ระดับนานาชาติ',
        self::LEVEL_OTHER => 'อื่น ๆ',
    ];

    protected function casts(): array
    {
        return [
            'award_date' => 'date',
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function organizationalUnit(): BelongsTo
    {
        return $this->belongsTo(OrganizationalUnit::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withoutGlobalScope(Scopes\AcademicYearScope::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class)->withoutGlobalScope(Scopes\AcademicYearScope::class);
    }

    public function officialOrder(): BelongsTo
    {
        return $this->belongsTo(OfficialOrder::class)->withoutGlobalScope(Scopes\AcademicYearScope::class);
    }

    public function studentRecipients(): HasMany
    {
        return $this->hasMany(AwardStudentRecipient::class);
    }

    public function personnel(): BelongsToMany
    {
        return $this->belongsToMany(Personnel::class, 'award_personnel')
            ->withPivot('duty_role', 'prefix', 'first_name', 'last_name')
            ->withTimestamps();
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function submittedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function scopeForYear($query, int $academicYearId)
    {
        return $query->where('academic_year_id', $academicYearId);
    }

    public function scopeStudentType($query)
    {
        return $query->where('award_type', self::TYPE_STUDENT);
    }

    public function scopeSchoolType($query)
    {
        return $query->where('award_type', self::TYPE_SCHOOL);
    }

    public function scopeVisibleTo($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            $q->where('status', self::STATUS_PUBLISHED)
                ->orWhere('status', self::STATUS_APPROVED)
                ->orWhere('created_by', $user->id);
        });
    }

    public function isStudentType(): bool
    {
        return $this->award_type === self::TYPE_STUDENT;
    }

    public function getAwardLevelLabelAttribute(): string
    {
        if ($this->award_level === self::LEVEL_OTHER && $this->award_level_other) {
            return $this->award_level_other;
        }

        return self::LEVEL_LABELS[$this->award_level] ?? (string) $this->award_level;
    }

    public function isSchoolType(): bool
    {
        return $this->award_type === self::TYPE_SCHOOL;
    }

    protected static function booted(): void
    {
        static::creating(function (Award $award) {
            if (! $award->uuid) {
                $award->uuid = Str::uuid()->toString();
            }
        });

        static::saving(function (Award $award) {
            if (! in_array($award->award_type, self::ALLOWED_TYPES, true)) {
                throw new \InvalidArgumentException('Invalid award_type.');
            }

            if (! in_array($award->award_level, self::ALLOWED_AWARD_LEVELS, true)) {
                throw new \InvalidArgumentException('Invalid award_level.');
            }

            if ($award->award_level === self::LEVEL_OTHER && empty($award->award_level_other)) {
                throw new \InvalidArgumentException('award_level_other is required when award_level is other.');
            }

            if ($award->isStudentType()) {
                if (! in_array($award->status, self::STUDENT_ALLOWED_STATUSES, true)) {
                    throw new \InvalidArgumentException('Student awards must use the published status.');
                }
            } else {
                if (! in_array($award->status, self::SCHOOL_ALLOWED_STATUSES, true)) {
                    throw new \InvalidArgumentException('School awards cannot use the published status.');
                }

                if (empty($award->school_name_snapshot)) {
                    throw new \InvalidArgumentException('school_name_snapshot is required for school awards.');
                }
            }

            $academicYear = $award->academic_year_id ? AcademicYear::find($award->academic_year_id) : null;

            if (! $academicYear) {
                throw new \InvalidArgumentException('The selected academic year does not exist.');
            }

            $project = $award->project_id
                ? Project::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($award->project_id)
                : null;

            if ($award->project_id && (! $project || $project->academic_year_id !== $award->academic_year_id)) {
                throw new \InvalidArgumentException('The selected project must belong to the same academic year as the award.');
            }

            if ($award->activity_id) {
                $activity = Activity::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($award->activity_id);

                if (! $activity) {
                    throw new \InvalidArgumentException('The selected activity does not exist.');
                }

                if ($award->project_id && $activity->project_id !== $award->project_id) {
                    throw new \InvalidArgumentException('The selected activity must belong to the selected project.');
                }

                $activityProject = Project::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($activity->project_id);

                if (! $activityProject || $activityProject->academic_year_id !== $award->academic_year_id) {
                    throw new \InvalidArgumentException('The selected activity must belong to the same academic year as the award.');
                }
            }

            if ($award->official_order_id) {
                $officialOrder = OfficialOrder::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($award->official_order_id);

                if (! $officialOrder || $officialOrder->academic_year_id !== $award->academic_year_id) {
                    throw new \InvalidArgumentException('The selected official order must belong to the same academic year as the award.');
                }
            }
        });
    }
}
