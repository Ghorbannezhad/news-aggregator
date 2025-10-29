<?php

namespace App\Services\NewsSource;

class NewYorkTimesService extends AbstractNewsService
{
    const SOURCE_NAME = 'New York Times';

    public function __construct()
    {
        $this->baseUrl = config('services.nytimes.base_url');
        $this->apiKey = config('services.nytimes.api_key');
        $this->sourceName = self::SOURCE_NAME;
    }

    protected function getApiEndpoint(): string
    {
        return $this->baseUrl . '/search/v2/articlesearch.json';
    }

    protected function getRequestParams(int $pageSize = 10): array
    {
        return [
            'api-key' => $this->apiKey,
            'sort' => 'newest',
            'page' => 0
        ];
    }

    protected function extractArticles(array $data): array
    {
        return $data['response']['docs'] ?? $data['results'] ?? [];
    }

    protected function mapArticles(array $article): array
    {
        return [
            'source' => self::SOURCE_NAME,
            'author' => $article['byline']['original'] ?? null,
            'title' => $article['headline']['main'] ?? $article['headline']['print_headline'] ?? 'No Title',
            'description' => $article['abstract'] ?? $article['lead_paragraph'] ?? null,
            'url' => $article['web_url'],
            'urlToImage' => $this->getImageUrl($article),
            'publishedAt' => $article['pub_date'],
            'content' => $article['lead_paragraph'] ?? null,
            'category' => strtolower($article['news_desk'] ?? 'general'),
        ];
    }

    private function getImageUrl(array $article): string|null
    {
        if (isset($article['multimedia']) && is_array($article['multimedia'])) {
            return $article['multimedia']['default']['url'] ?? $article['multimedia']['thumbnail']['url'] ?? null; 
        }
        return null;
    }
}
