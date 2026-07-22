<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'school_code',
    'name_th',
    'name_en',
    'short_name',
    'affiliation',
    'phone',
    'email',
    'website',
    'logo_path',
    'is_active',
    'is_default',
    'default_set_by',
    'default_set_at',
    'created_by',
    'updated_by',
])]
class School extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active'      => 'boolean',
            'is_default'     => 'boolean',
            'default_set_at' => 'datetime',
        ];
    }

    // ─── Relations ────────────────────────────────────────────────────────────

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function defaultSetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'default_set_by');
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function organizationalUnits(): HasMany
    {
        return $this->hasMany(OrganizationalUnit::class);
    }

    public function personnel(): HasMany
    {
        return $this->hasMany(Personnel::class);
    }

    // ─── Scopes ───────────────────────────────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    /**
     * ชื่อแสดงผล: ใช้ชื่อย่อถ้ามี ไม่งั้นใช้ชื่อเต็มภาษาไทย
     */
    public function getDisplayNameAttribute(): string
    {
        return $this->short_name ?: $this->name_th;
    }

    /**
     * URL ของ logo — ส่งผ่าน route เพื่อไม่เปิดเผย stored_path
     */
    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        return route('settings.schools.logo', $this);
    }

    // ─── Business Logic ───────────────────────────────────────────────────────

    /**
     * กำหนดสถานศึกษานี้เป็น default (ใช้ transaction เพื่อความปลอดภัย)
     */
    public function setAsDefault(User $actor): void
    {
        DB::transaction(function () use ($actor) {
            self::withoutGlobalScopes()
                ->where('is_default', true)
                ->update(['is_default' => false]);

            $this->update([
                'is_default'     => true,
                'default_set_by' => $actor->id,
                'default_set_at' => now(),
            ]);
        });
    }

    public function isDeletable(): bool
    {
        if ($this->is_default) {
            return false;
        }

        return ! $this->academicYears()->exists()
            && ! $this->organizationalUnits()->exists()
            && ! $this->personnel()->exists();
    }

    /**
     * ตรวจว่าสามารถปิดใช้งานได้ (ต้องไม่ใช่ default ที่มีแค่รายการเดียว)
     */
    public function isDeactivatable(): bool
    {
        if (! $this->is_default) {
            return true;
        }

        // ถ้าเป็น default ต้องมีสถานศึกษาอื่นที่ active อยู่ด้วย
        return self::active()
            ->where('id', '!=', $this->id)
            ->exists();
    }

    /**
     * ลบ logo จาก disk
     */
    public function deleteLogo(): void
    {
        if ($this->logo_path && Storage::disk('local')->exists($this->logo_path)) {
            Storage::disk('local')->delete($this->logo_path);
        }

        $this->update(['logo_path' => null]);
    }
}
