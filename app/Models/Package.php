<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'photographer_id',
        'studio_id',
        'package_name',
        'description',
        'price',
        'duration_hours',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'duration_hours' => 'float',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Get the photographer that owns the package.
     */
    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }

    /**
     * Get the studio associated with the package.
     */
    public function studio(): BelongsTo
    {
        return $this->belongsTo(Studio::class, 'studio_id');
    }

    /**
     * Get the items included in the package.
     */
    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class, 'package_id');
    }

    /**
     * Get all bookings associated with this package.
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'package_id');
    }

    /**
     * Scope a query to only include active packages.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeAvailable(Builder $query): void
    {
        $query->active()->whereHas('photographer', fn (Builder $owner) => $owner->where('role', 'photographer'))
            ->whereHas('studio', fn (Builder $owner) => $owner
                ->whereColumn('studios.photographer_id', 'packages.photographer_id'));
    }

    public function hasOwnedStudio(): bool
    {
        return $this->studio_id !== null && $this->studio()->where('photographer_id', $this->photographer_id)->exists();
    }
}
