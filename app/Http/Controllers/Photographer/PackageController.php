<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\PackageRequest;
use App\Http\Requests\PackageStatusRequest;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Package::class);

        return view('photographer.packages.index', [
            'packages' => $request->user()->packages()
                ->with(['studio' => fn ($query) => $query->where('photographer_id', $request->user()->id)])
                ->withCount('items')->latest('id')->paginate(12),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Package::class);

        return view('photographer.packages.create', [
            'package' => new Package(['is_active' => true]),
            'studios' => $request->user()->studios()->orderBy('studio_name')->get(),
        ]);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $package = DB::transaction(function () use ($request, $data) {
            $package = $request->user()->packages()->create(Arr::except($data, ['items', 'items_text']));
            $package->items()->createMany(array_map(fn (string $name) => ['item_name' => $name], $data['items']));

            return $package;
        });

        return to_route('photographer.packages.show', $package)->with('status', 'Package created.');
    }

    public function show(Package $package): View
    {
        Gate::authorize('view', $package);
        $package->load([
            'studio' => fn ($query) => $query->where('photographer_id', $package->photographer_id),
            'items',
        ]);

        return view('photographer.packages.show', compact('package'));
    }

    public function edit(Request $request, Package $package): View
    {
        Gate::authorize('update', $package);
        $package->load('items');

        return view('photographer.packages.edit', [
            'package' => $package,
            'studios' => $request->user()->studios()->orderBy('studio_name')->get(),
        ]);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($package, $data) {
            $package = Package::whereKey($package->id)->lockForUpdate()->firstOrFail();
            $package->update(Arr::except($data, ['items', 'items_text']));
            $package->items()->delete();
            $package->items()->createMany(array_map(fn (string $name) => ['item_name' => $name], $data['items']));
        });

        return to_route('photographer.packages.show', $package)->with('status', 'Package updated.');
    }

    public function status(PackageStatusRequest $request, Package $package): RedirectResponse
    {
        DB::transaction(function () use ($request, $package) {
            $package = Package::whereKey($package->id)->lockForUpdate()->firstOrFail();
            if ($request->boolean('is_active') && ! $package->hasOwnedStudio()) {
                throw ValidationException::withMessages(['is_active' => 'Assign a studio you own before activating this package.']);
            }
            $package->update($request->validated());
        });

        return to_route('photographer.packages.show', $package)->with('status', 'Package availability updated.');
    }
}
