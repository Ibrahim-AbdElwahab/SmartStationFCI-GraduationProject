<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Return a list response. When ?per_page=N is supplied the result is paginated
     * (max 100) and a `meta` block is added; otherwise every row is returned.
     */
    protected function listResponse(Request $request, $query, string $message, array $extra = []): JsonResponse
    {
        $perPage = (int) $request->query('per_page', 0);

        if ($perPage > 0) {
            $page = $query->paginate(min($perPage, 100));

            return response()->json(array_merge([
                'success' => true,
                'message' => $message,
                'count'   => $page->total(),
                'data'    => $page->items(),
                'meta'    => [
                    'current_page' => $page->currentPage(),
                    'last_page'    => $page->lastPage(),
                    'per_page'     => $page->perPage(),
                    'total'        => $page->total(),
                ],
            ], $extra));
        }

        $items = $query->get();

        return response()->json(array_merge([
            'success' => true,
            'message' => $message,
            'count'   => $items->count(),
            'data'    => $items,
        ], $extra));
    }
}
