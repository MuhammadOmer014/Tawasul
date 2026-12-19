<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Sorting for an admin table, from ?sort=…&direction=… in the query string.
 *
 * Only the keys a screen lists can be sorted on, each mapped to a real
 * column (or a withCount alias), so nothing from the URL reaches orderBy
 * unchecked. Anything else falls back to newest first, as before.
 */
final class TableSort
{
    /**
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  array<string, string>  $columns  sort key => column to order by
     * @return array{sort: string|null, direction: 'asc'|'desc'}
     */
    public static function apply(Builder $query, Request $request, array $columns): array
    {
        $sort = $request->string('sort')->toString();
        $direction = $request->string('direction')->lower()->toString() === 'asc' ? 'asc' : 'desc';

        if (! array_key_exists($sort, $columns)) {
            $query->latest($query->getModel()->getQualifiedKeyName());

            return ['sort' => null, 'direction' => 'desc'];
        }

        // The key breaks ties, so paging through equal values stays stable.
        $query->orderBy($columns[$sort], $direction)
            ->orderBy($query->getModel()->getQualifiedKeyName(), $direction);

        return ['sort' => $sort, 'direction' => $direction];
    }
}
