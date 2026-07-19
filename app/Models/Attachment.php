<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'file_id',
        'attachable_type',
        'attachable_id',
        'category',
        'sort_order',
        'is_cover',
        'is_public',
        'title',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'is_cover' => 'boolean',
        'is_public' => 'boolean',
    ];

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeImages($query)
    {
        return $query->where('category', 'image');
    }

    public function scopeDocuments($query)
    {
        return $query->where('category', 'document');
    }

    public function scopeVideos($query)
    {
        return $query->where('category', 'video');
    }

    public function scopeCertificates($query)
    {
        return $query->where('category', 'certificate');
    }

    public function scopePublic($query)
    {
        return $query->where('is_public', true);
    }

    public function scopeCover($query)
    {
        return $query->where('is_cover', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('created_at');
    }
}
