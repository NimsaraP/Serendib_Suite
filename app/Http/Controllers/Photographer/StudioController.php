<?php

namespace App\Http\Controllers\Photographer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StudioRequest;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StudioController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Studio::class);

        return view('photographer.studios.index', [
            'studios' => $request->user()->studios()->latest('id')->paginate(12),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Studio::class);

        return view('photographer.studios.create', ['studio' => new Studio]);
    }

    public function store(StudioRequest $request): RedirectResponse
    {
        $studio = $request->user()->studios()->create($request->validated());

        return to_route('photographer.studios.show', $studio)->with('status', 'Studio created.');
    }

    public function show(Studio $studio): View
    {
        Gate::authorize('view', $studio);

        return view('photographer.studios.show', compact('studio'));
    }

    public function edit(Studio $studio): View
    {
        Gate::authorize('update', $studio);

        return view('photographer.studios.edit', compact('studio'));
    }

    public function update(StudioRequest $request, Studio $studio): RedirectResponse
    {
        $studio->update($request->validated());

        return to_route('photographer.studios.show', $studio)->with('status', 'Studio updated.');
    }
}
