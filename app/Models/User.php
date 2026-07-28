<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function personnel(): HasOne
    {
        return $this->hasOne(Personnel::class);
    }

    public function uploadedStudentImportBatches(): HasMany
    {
        return $this->hasMany(StudentImportBatch::class, 'uploaded_by');
    }

    /** @return Collection<int, Role> */
    public function assignableRoles(): Collection
    {
        $query = Role::query()->with('permissions')->orderBy('name');

        if ($this->hasRole('super_admin')) {
            return $query->get();
        }

        $permissionNames = $this->getAllPermissions()->pluck('name');

        return $query
            ->whereNotIn('name', ['admin', 'super_admin'])
            ->get()
            ->filter(fn (Role $role) => $role->permissions->pluck('name')->diff($permissionNames)->isEmpty())
            ->values();
    }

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
}
