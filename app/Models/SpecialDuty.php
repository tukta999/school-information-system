<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SpecialDuty extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'academic_term_id',
        'name',
        'organizational_unit_id',
        'project_id',
        'activity_id',
        'official_order_id',
    ];

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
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

    public function assignments(): HasMany
    {
        return $this->hasMany(SpecialDutyAssignment::class);
    }

    public function personnel(): BelongsToMany
    {
        return $this->belongsToMany(Personnel::class, 'special_duty_assignments')
            ->withPivot('duty_role')
            ->withTimestamps();
    }

    public function scopeForTerm($query, int $academicTermId)
    {
        return $query->where('academic_term_id', $academicTermId);
    }

    protected static function booted(): void
    {
        static::saving(function (SpecialDuty $specialDuty) {
            $term = $specialDuty->academic_term_id ? AcademicTerm::find($specialDuty->academic_term_id) : null;

            if (! $term) {
                throw new \InvalidArgumentException('The selected academic term does not exist.');
            }

            $project = $specialDuty->project_id
                ? Project::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($specialDuty->project_id)
                : null;

            if ($specialDuty->project_id && (! $project || $project->academic_year_id !== $term->academic_year_id)) {
                throw new \InvalidArgumentException('The selected project must belong to the same academic year as the term.');
            }

            $activity = $specialDuty->activity_id
                ? Activity::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($specialDuty->activity_id)
                : null;

            if ($specialDuty->activity_id) {
                if (! $activity) {
                    throw new \InvalidArgumentException('The selected activity does not exist.');
                }

                if ($specialDuty->project_id && $activity->project_id !== $specialDuty->project_id) {
                    throw new \InvalidArgumentException('The selected activity must belong to the selected project.');
                }

                if (! $specialDuty->project_id) {
                    $specialDuty->project_id = $activity->project_id;
                    $project = Project::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($activity->project_id);
                }

                if (! $project || $project->academic_year_id !== $term->academic_year_id) {
                    throw new \InvalidArgumentException('The selected activity must belong to the same academic year as the term.');
                }
            }

            if ($specialDuty->official_order_id) {
                $officialOrder = OfficialOrder::withoutGlobalScope(Scopes\AcademicYearScope::class)->find($specialDuty->official_order_id);

                if (! $officialOrder || $officialOrder->academic_year_id !== $term->academic_year_id) {
                    throw new \InvalidArgumentException('The selected official order must belong to the same academic year as the term.');
                }
            }
        });
    }
}
