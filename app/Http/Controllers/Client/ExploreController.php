<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatalogRequest;
use App\Models\Package;
use App\Models\Studio;
use App\Queries\PackageCatalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ExploreController extends Controller
{
    public function studios(CatalogRequest $request): View
    {
        $filters = $request->validated();
        $studios = Studio::whereHas('photographer', fn (Builder $q) => $q->where('role', 'photographer'));
        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $studios->where(fn (Builder $q) => $q->where('studio_name', 'like', $term)->orWhere('description', 'like', $term));
        }
        if (! empty($filters['location'])) {
            $studios->where('location', 'like', '%'.$filters['location'].'%');
        }

        return view('client.explore.studios', [
            'studios' => $studios->orderBy('studio_name')->orderBy('id')->paginate(12)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function studio(CatalogRequest $request, Studio $studio, PackageCatalog $catalog): View
    {
        abort_unless($studio->photographer()->where('role', 'photographer')->exists(), 404);
        $filters = $request->validated();

        return view('client.explore.studio', [
            'studio' => $studio,
            'packages' => $catalog->query(array_replace($filters, ['studio_id' => $studio->id]))->paginate(12)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function packages(CatalogRequest $request, PackageCatalog $catalog): View
    {
        return view('client.explore.packages', [
            'packages' => $catalog->query($request->validated())->with('studio')->paginate(12)->withQueryString(),
            'filters' => $request->validated(),
        ]);
    }

    public function package(Package $package): View
    {
        Gate::authorize('browse', Package::class);
        $package = Package::available()->with('studio', 'items')->findOrFail($package->id);

        return view('client.explore.package', compact('package'));
    }
}
