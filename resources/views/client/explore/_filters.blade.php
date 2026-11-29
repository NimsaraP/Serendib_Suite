<form method="GET" class="filter-form">
    <x-form-field label="Search" name="q" :value="$filters['q'] ?? ''" maxlength="100" />
    @if (! isset($studio))<x-form-field label="Location" name="location" :value="$filters['location'] ?? ''" maxlength="100" />@endif
    @if ($packageFilters ?? false)
        <x-form-field label="Minimum price (LKR)" name="min_price" type="number" :value="$filters['min_price'] ?? ''" min="0" step="0.01" />
        <x-form-field label="Maximum price (LKR)" name="max_price" type="number" :value="$filters['max_price'] ?? ''" min="0" step="0.01" />
        <x-form-field label="Maximum duration (hours)" name="max_duration" type="number" :value="$filters['max_duration'] ?? ''" min="0.1" step="0.1" />
        <div class="form-field"><label for="sort">Sort packages <x-ui.icon name="chevron" /></label><select id="sort" name="sort">@foreach (['name' => 'Name', 'price_asc' => 'Lowest price', 'price_desc' => 'Highest price', 'duration' => 'Shortest duration'] as $key => $label)<option value="{{ $key }}" @selected(($filters['sort'] ?? 'name') === $key)>{{ $label }}</option>@endforeach</select></div>
    @endif
    <div class="filter-actions"><button class="btn btn-primary" type="submit"><x-ui.icon name="search" />Search</button><a class="underline" href="{{ url()->current() }}">Clear filters</a></div>
</form>
