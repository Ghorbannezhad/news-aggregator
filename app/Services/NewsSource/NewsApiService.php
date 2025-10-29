<?php

namespace App\Services\NewsSource;

class NewsApiService extends AbstractNewsService
{
    const SOURCE_NAME = 'NewsAPI';
    const CATEGORY = 'business';
    const COUNTRY = 'us';

    public function __construct()
    {
        $this->baseUrl = config('services.newsapi.base_url');
        $this->apiKey = config('services.newsapi.api_key');
        $this->sourceName = self::SOURCE_NAME;
    }

    protected function getApiEndpoint(): string
    {
        return $this->baseUrl . '/top-headlines';
    }

    protected function getRequestParams(int $pageSize = 10): array
    {
        return [
            'apiKey' => $this->apiKey,
            'category' => self::CATEGORY,
            'country' => self::COUNTRY,
            'pageSize' => $pageSize,
            'sortBy' => 'publishedAt',
            'language' => 'en'
        ];
    }

    protected function extractArticles(array $data): array
    {
        return $data['articles'] ?? [];
    }

    protected function mapArticles(array $article): array
    {
        return [
            'source' => $this->sourceName,
            'author' => $article['author'] ?? null,
            'title' => $article['title'] ?? null,
            'description' => $article['description'] ?? null,
            'url' => $article['url'] ?? null,
            'urlToImage' => $article['urlToImage'] ?? null,
            'publishedAt' => $article['publishedAt'] ?? null,
            'content' => $article['content'] ?? null,
            'category' => self::CATEGORY,
        ];
    }
}
