<?php

namespace App\Queries;

use App\Models\Package;
use Illuminate\Database\Eloquent\Builder;

class PackageCatalog
{
    public function query(array $filters): Builder
    {
        $query = Package::available();
        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(fn (Builder $q) => $q->where('package_name', 'like', $term)
                ->orWhere('description', 'like', $term)
                ->orWhereHas('studio', fn (Builder $s) => $s->where('studio_name', 'like', $term)));
        }
        if (! empty($filters['location'])) {
            $query->whereHas('studio', fn (Builder $q) => $q->where('location', 'like', '%'.$filters['location'].'%'));
        }
        if (! empty($filters['studio_id'])) {
            $query->where('studio_id', $filters['studio_id']);
        }
        foreach (['min_price' => ['price', '>='], 'max_price' => ['price', '<='], 'max_duration' => ['duration_hours', '<=']] as $key => [$column, $operator]) {
            if (isset($filters[$key])) {
                $query->where($column, $operator, $filters[$key]);
            }
        }
        [$column, $direction] = match ($filters['sort'] ?? 'name') {
            'price_asc' => ['price', 'asc'], 'price_desc' => ['price', 'desc'],
            'duration' => ['duration_hours', 'asc'], default => ['package_name', 'asc'],
        };

        return $query->orderBy($column, $direction)->orderBy('id');
    }
}
