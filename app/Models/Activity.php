<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ScopedBy([Scopes\AcademicYearScope::class])]
class Activity extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'project_id',
        'academic_term_id',
        'code',
        'name',
        'start_date',
        'end_date',
        'venue',
        'status',
        'details',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function academicTerm(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class);
    }

    public function organizationalUnits(): BelongsToMany
    {
        return $this->belongsToMany(OrganizationalUnit::class, 'activity_organizational_units')
            ->withPivot('responsibility_role')
            ->withTimestamps();
    }

    public function ownerUnits(): BelongsToMany
    {
        return $this->organizationalUnits()->wherePivot('responsibility_role', 'owner');
    }

    public function coordinatorUnits(): BelongsToMany
    {
        return $this->organizationalUnits()->wherePivot('responsibility_role', 'coordinator');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeForTerm($query, int $termId)
    {
        return $query->where('academic_term_id', $termId);
    }
}
