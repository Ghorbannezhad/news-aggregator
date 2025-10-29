<?php

namespace Tests\Helpers;

use App\Models\User;
use App\Models\News;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;

trait TestHelpers
{
    /**
     * Create an authenticated user for testing
     */
    protected function createAuthenticatedUser(array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        Sanctum::actingAs($user);
        return $user;
    }

    /**
     * Create news articles for testing
     */
    protected function createNewsArticles(int $count = 5, array $attributes = []): \Illuminate\Database\Eloquent\Collection
    {
        return News::factory()->count($count)->create($attributes);
    }

    /**
     * Mock HTTP responses for news services
     */
    protected function mockNewsApiResponse(array $articles = []): void
    {
        $defaultArticles = [
            [
                'title' => 'Test Article 1',
                'description' => 'Test description 1',
                'url' => 'https://example.com/article1',
                'urlToImage' => 'https://example.com/image1.jpg',
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => 'Test Author',
                'content' => 'Test content',
            ],
            [
                'title' => 'Test Article 2',
                'description' => 'Test description 2',
                'url' => 'https://example.com/article2',
                'urlToImage' => 'https://example.com/image2.jpg',
                'publishedAt' => '2024-01-02T10:00:00Z',
                'author' => 'Test Author 2',
                'content' => 'Test content 2',
            ],
        ];

        $responseData = [
            'status' => 'ok',
            'totalResults' => count($articles ?: $defaultArticles),
            'articles' => $articles ?: $defaultArticles,
        ];

        Http::fake(function ($request) use ($responseData) {
            if (str_contains($request->url(), 'newsapi.org')) {
                return Http::response($responseData, 200);
            }
            return Http::response(['error' => 'Not mocked'], 404);
        });
    }

    /**
     * Mock Guardian API response
     */
    protected function mockGuardianApiResponse(array $articles = []): void
    {
        $defaultArticles = [
            [
                'webTitle' => 'Guardian Test Article 1',
                'webUrl' => 'https://guardian.com/article1',
                'webPublicationDate' => '2024-01-01T10:00:00Z',
                'sectionName' => 'Technology',
                'fields' => [
                    'headline' => 'Guardian Test Article 1',
                    'trailText' => 'Guardian test description 1',
                    'thumbnail' => 'https://guardian.com/image1.jpg',
                    'byline' => 'Guardian Author',
                    'body' => 'Guardian test content',
                ],
            ],
        ];

        $responseData = [
            'response' => [
                'status' => 'ok',
                'total' => count($articles ?: $defaultArticles),
                'results' => $articles ?: $defaultArticles,
            ],
        ];

        Http::fake(function ($request) use ($responseData) {
            if (str_contains($request->url(), 'content.guardianapis.com')) {
                return Http::response($responseData, 200);
            }
            return Http::response(['error' => 'Not mocked'], 404);
        });
    }

    /**
     * Mock New York Times API response
     */
    protected function mockNYTimesApiResponse(array $articles = []): void
    {
        $defaultArticles = [
            [
                'headline' => [
                    'main' => 'NYT Test Article 1',
                ],
                'web_url' => 'https://nytimes.com/article1',
                'pub_date' => '2024-01-01T10:00:00Z',
                'section_name' => 'Technology',
                'byline' => [
                    'original' => 'By NYT Author',
                ],
                'abstract' => 'NYT test description 1',
                'multimedia' => [
                    [
                        'url' => 'https://nytimes.com/image1.jpg',
                        'type' => 'image',
                    ],
                ],
                'lead_paragraph' => 'NYT test content',
            ],
        ];

        $responseData = [
            'status' => 'OK',
            'copyright' => 'Copyright (c) 2024',
            'response' => [
                'docs' => $articles ?: $defaultArticles,
                'meta' => [
                    'hits' => count($articles ?: $defaultArticles),
                    'offset' => 0,
                    'time' => 10,
                ],
            ],
        ];

        Http::fake(function ($request) use ($responseData) {
            if (str_contains($request->url(), 'api.nytimes.com')) {
                return Http::response($responseData, 200);
            }
            return Http::response(['error' => 'Not mocked'], 404);
        });
    }

    /**
     * Assert JSON response structure
     */
    protected function assertJsonResponseStructure(array $response, array $expectedStructure): void
    {
        foreach ($expectedStructure as $key => $value) {
            if (is_array($value)) {
                $this->assertArrayHasKey($key, $response);
                $this->assertJsonResponseStructure($response[$key], $value);
            } else {
                $this->assertArrayHasKey($key, $response);
            }
        }
    }

    /**
     * Assert pagination structure
     */
    protected function assertPaginationStructure(array $response): void
    {
        $this->assertArrayHasKey('data', $response);
        $this->assertArrayHasKey('meta', $response);
        $this->assertArrayHasKey('current_page', $response['meta']);
        $this->assertArrayHasKey('last_page', $response['meta']);
        $this->assertArrayHasKey('per_page', $response['meta']);
        $this->assertArrayHasKey('total', $response['meta']);
    }
}
