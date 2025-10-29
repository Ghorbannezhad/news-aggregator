<?php

namespace App\Services\NewsSource;


class GuardianService extends AbstractNewsService
{
    const SOURCE_NAME = 'The Guardian';

    public function __construct()
    {
        $this->baseUrl = config('services.guardian.base_url');
        $this->apiKey = config('services.guardian.api_key');
        $this->sourceName = self::SOURCE_NAME;
    }

    protected function getApiEndpoint(): string
    {
        return $this->baseUrl . '/search';
    }

    protected function getRequestParams(int $pageSize = 10): array
    {
        return [
            'api-key' => $this->apiKey,
            'page-size' => $pageSize,
            'show-fields' => 'all',
            'order-by' => 'newest',
        ];
    }

    protected function extractArticles(array $data): array
    {
        return $data['response']['results'] ?? [];
    }

    protected function mapArticles(array $article): array
    {
        return [
            'source' => $this->sourceName,
            'author' => $article['fields']['byline'] ?? null,
            'title' => $article['fields']['headline'] ?? $article['webTitle'],
            'description' => $article['fields']['trailText'] ?? null,
            'url' => $article['webUrl'],
            'urlToImage' => $article['fields']['thumbnail'] ?? null,
            'publishedAt' => $article['webPublicationDate'],
            'content' => $article['fields']['body'] ?? null,
            'category' =>strtolower($article['sectionName'] ?? 'general'),
        ];
    }
}
