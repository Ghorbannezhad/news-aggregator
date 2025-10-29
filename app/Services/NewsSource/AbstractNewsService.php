<?php

namespace App\Services\NewsSource;

use App\Models\News;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class AbstractNewsService implements NewsSourceInterface
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $sourceName;

    abstract protected function getApiEndpoint(): string;
    abstract protected function mapArticles(array $articles): array;

    public function fetchNews(int $pageSize = 50): int
    {
        try {
            $response = Http::get($this->getApiEndpoint(), $this->getRequestParams($pageSize));

            if ($response->successful()) {
                $data = $response->json();
                return $this->processArticles($this->extractArticles($data));
            }

            Log::error(static::class . ' API error: ' . $response->body());
            return 0;
        } catch (\Exception $e) {
            Log::error(static::class . ' API exception: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Process articles and save to database
     */
    protected function processArticles(array $articles): int
    {
        $savedCount = 0;

        foreach ($articles as $article) {
            try {
                $mapped_article = $this->mapArticles($article);
                $url = $mapped_article['url'];
                if (!$url || News::where('url', $url)->exists()) {
                    continue;
                }

                News::create($mapped_article);
                $savedCount++;
            } catch (\Exception $e) {
                Log::error('Error saving article in ' . static::class . ': ' . $e->getMessage());
            }
        }

        return $savedCount;
    }

    /**
     * Optionally override in child to customize request params
     */
    protected function getRequestParams(int $pageSize): array
    {
        return [];
    }

    /**
     * Optionally override in child to extract articles from response
     */
    protected function extractArticles(array $data): array
    {
        return $data['articles'] ?? [];
    }
}
