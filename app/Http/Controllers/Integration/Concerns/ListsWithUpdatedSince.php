<?php

namespace App\Http\Controllers\Integration\Concerns;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** B5: ?updated_since=<ISO date> and ?per_page= (default 100). */
trait ListsWithUpdatedSince
{
    protected function listParams(Request $request): array
    {
        $request->validate([
            'updated_since' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return [
            'since' => $request->filled('updated_since')
                ? Carbon::parse($request->query('updated_since'))->setTimezone(config('app.timezone'))
                : null,
            'per_page' => (int) $request->query('per_page', 100),
        ];
    }

    protected function applySince(EloquentBuilder|QueryBuilder $q, ?Carbon $since, string $column = 'updated_at'): void
    {
        if ($since) {
            $q->where($column, '>=', $since->format('Y-m-d H:i:s'));
        }
    }
}
