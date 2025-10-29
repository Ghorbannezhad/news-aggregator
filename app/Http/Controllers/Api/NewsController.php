<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class NewsController extends Controller
{
    /**
     * Get all news with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $query = News::query();

        // Filter by category
        if ($request->has('category')) {
            $category = strtolower($request->get('category'));
            $query->whereRaw('LOWER(category) = ?', [$category]);
        }

        if ($request->has('source')) {
            $source = strtolower($request->get('source'));
            $query->whereRaw('LOWER(source) = ?', [$source]);
        }

        // Filter by author
        if ($request->has('author')) {
            $query->where('author', 'like', '%' . $request->get('author') . '%');
        }

        // Search in title and description
        if ($request->has('search')) {
            $searchTerm = strtolower($request->get('search'));
            $query->where(function ($q) use ($searchTerm) {
                $q->whereRaw('LOWER(title) LIKE ?', ['%' . $searchTerm . '%'])
                  ->orWhereRaw('LOWER(description) LIKE ?', ['%' . $searchTerm . '%'])
                  ->orWhereRaw('LOWER(content) LIKE ?', ['%' . $searchTerm . '%']);
            });
        }

        // Filter by date range
        if ($request->has('from')) {
            $query->where('publishedAt', '>=', $request->get('from'));
        }

        if ($request->has('to')) {
            $query->where('publishedAt', '<=', $request->get('to'));
        }

        // Sort by publishedAt (newest first)
        $query->orderBy('publishedAt', 'desc');

        // Paginate results
        $perPage = $request->get('per_page', 10);
        $news = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $news->items(),
            'meta' => [
                'current_page' => $news->currentPage(),
                'last_page' => $news->lastPage(),
                'per_page' => $news->perPage(),
                'total' => $news->total(),
            ]
        ]);
    }

    /**
     * Get a single news item
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        $news = News::find($id);

        if (!$news) {
            return response()->json([
                'success' => false,
                'message' => 'News not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $news
        ]);
    }

    /**
     * Get available categories
     *
     * @return JsonResponse
     */
    public function categories(): JsonResponse
    {
        $categories = News::select('category')
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $categories
        ]);
    }

    /**
     * Get sources
     *
     * @return JsonResponse
     */
    public function sources(): JsonResponse
    {
        $sources = News::select('source')
            ->whereNotNull('source')
            ->distinct()
            ->pluck('source')
            ->sort()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $sources
        ]);
    }

        /**
     * Get authors
     *
     * @return JsonResponse
     */
    public function authors(): JsonResponse
    {
        $authors = News::select('author')
            ->whereNotNull('author')
            ->distinct()
            ->pluck('author')
            ->sort()
            ->values();

        return response()->json([
            'success' => true,
            'data' => $authors
        ]);
    }
}
