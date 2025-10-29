<?php

namespace Tests\Feature;

use App\Models\News;
use App\Services\NewsAggregationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Helpers\TestHelpers;

class NewsAggregationIntegrationTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Set up test configuration
        config([
            'services.newsapi.base_url' => 'https://newsapi.org/v2',
            'services.newsapi.api_key' => 'test-newsapi-key',
            'services.guardian.base_url' => 'https://content.guardianapis.com',
            'services.guardian.api_key' => 'test-guardian-key',
            'services.nytimes.base_url' => 'https://api.nytimes.com/svc',
            'services.nytimes.api_key' => 'test-nytimes-key',
        ]);
    }

    public function test_news_aggregation_service_can_fetch_from_all_sources(): void
    {
        // Mock successful responses from all APIs in a single Http::fake call
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'newsapi.org')) {
                $responseData = [
                    'status' => 'ok',
                    'totalResults' => 2,
                    'articles' => [
                        [
                            'title' => 'NewsAPI Article 1',
                            'description' => 'NewsAPI description 1',
                            'url' => 'https://newsapi.com/article1',
                            'urlToImage' => 'https://newsapi.com/image1.jpg',
                            'publishedAt' => '2024-01-01T10:00:00Z',
                            'author' => 'NewsAPI Author',
                            'content' => 'NewsAPI content',
                        ],
                        [
                            'title' => 'NewsAPI Article 2',
                            'description' => 'NewsAPI description 2',
                            'url' => 'https://newsapi.com/article2',
                            'urlToImage' => 'https://newsapi.com/image2.jpg',
                            'publishedAt' => '2024-01-02T10:00:00Z',
                            'author' => 'NewsAPI Author 2',
                            'content' => 'NewsAPI content 2',
                        ],
                    ],
                ];
                return Http::response($responseData, 200);
            } elseif (str_contains($request->url(), 'content.guardianapis.com')) {
                $responseData = [
                    'response' => [
                        'status' => 'ok',
                        'total' => 1,
                        'results' => [
                            [
                                'webTitle' => 'Guardian Article 1',
                                'webUrl' => 'https://guardian.com/article1',
                                'webPublicationDate' => '2024-01-01T10:00:00Z',
                                'sectionName' => 'Technology',
                                'fields' => [
                                    'headline' => 'Guardian Article 1',
                                    'trailText' => 'Guardian description 1',
                                    'thumbnail' => 'https://guardian.com/image1.jpg',
                                    'byline' => 'Guardian Author',
                                    'body' => 'Guardian content',
                                ],
                            ],
                        ],
                    ],
                ];
                return Http::response($responseData, 200);
            } elseif (str_contains($request->url(), 'api.nytimes.com')) {
                $responseData = [
                    'status' => 'OK',
                    'copyright' => 'Copyright (c) 2024',
                    'response' => [
                        'docs' => [
                            [
                                'headline' => ['main' => 'NYT Article 1'],
                                'web_url' => 'https://nytimes.com/article1',
                                'pub_date' => '2024-01-01T10:00:00Z',
                                'section_name' => 'Technology',
                                'byline' => ['original' => 'By NYT Author'],
                                'abstract' => 'NYT description 1',
                                'multimedia' => [
                                    ['url' => 'https://nytimes.com/image1.jpg', 'type' => 'image'],
                                ],
                                'lead_paragraph' => 'NYT content',
                            ],
                        ],
                        'meta' => [
                            'hits' => 1,
                            'offset' => 0,
                            'time' => 10,
                        ],
                    ],
                ];
                return Http::response($responseData, 200);
            }
            return Http::response(['error' => 'Not mocked'], 404);
        });

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        // Should save 4 articles total (2 from NewsAPI + 1 from Guardian + 1 from NYT)
        $this->assertEquals(4, $totalSaved);
        $this->assertDatabaseCount('news', 4);

        // Verify NewsAPI articles
        $this->assertDatabaseHas('news', [
            'source' => 'NewsAPI',
            'title' => 'NewsAPI Article 1',
            'url' => 'https://newsapi.com/article1',
        ]);

        $this->assertDatabaseHas('news', [
            'source' => 'NewsAPI',
            'title' => 'NewsAPI Article 2',
            'url' => 'https://newsapi.com/article2',
        ]);

        // Verify Guardian article
        $this->assertDatabaseHas('news', [
            'source' => 'The Guardian',
            'title' => 'Guardian Article 1',
            'url' => 'https://guardian.com/article1',
        ]);

        // Verify NYT article
        $this->assertDatabaseHas('news', [
            'source' => 'New York Times',
            'title' => 'NYT Article 1',
            'url' => 'https://nytimes.com/article1',
        ]);
    }


    public function test_news_aggregation_prevents_duplicate_articles(): void
    {
        // Create existing article with same URL
        News::factory()->create([
            'url' => 'https://example.com/duplicate',
            'source' => 'NewsAPI',
        ]);

        // Mock API response with duplicate URL
        $this->mockNewsApiResponse([
            [
                'title' => 'Duplicate Article',
                'description' => 'Duplicate description',
                'url' => 'https://example.com/duplicate',
                'urlToImage' => 'https://example.com/image.jpg',
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => 'Author',
                'content' => 'Content',
            ],
            [
                'title' => 'New Article',
                'description' => 'New description',
                'url' => 'https://example.com/new',
                'urlToImage' => 'https://example.com/image2.jpg',
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => 'Author',
                'content' => 'Content',
            ],
        ]);

        // Mock other APIs to return empty results
        $this->mockGuardianApiResponse([]);
        $this->mockNYTimesApiResponse([]);

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        // Should only save 1 new article (duplicate skipped)
        $this->assertEquals(1, $totalSaved);
        $this->assertDatabaseCount('news', 2); // 1 existing + 1 new

        $this->assertDatabaseHas('news', [
            'url' => 'https://example.com/new',
            'title' => 'New Article',
        ]);
    }

    public function test_news_aggregation_service_can_fetch_from_specific_source(): void
    {
        $this->mockNewsApiResponse([
            [
                'title' => 'NewsAPI Article',
                'description' => 'NewsAPI description',
                'url' => 'https://newsapi.com/article',
                'urlToImage' => 'https://newsapi.com/image.jpg',
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => 'NewsAPI Author',
                'content' => 'NewsAPI content',
            ],
        ]);

        $service = app(NewsAggregationService::class);
        $savedCount = $service->fetchFromSource('newsapi');

        $this->assertEquals(1, $savedCount);
        $this->assertDatabaseCount('news', 1);

        $this->assertDatabaseHas('news', [
            'source' => 'NewsAPI',
            'title' => 'NewsAPI Article',
        ]);
    }

    public function test_news_aggregation_service_handles_invalid_source(): void
    {
        $service = app(NewsAggregationService::class);
        $savedCount = $service->fetchFromSource('invalid_source');

        $this->assertEquals(0, $savedCount);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_aggregation_with_malformed_api_response(): void
    {
        // Mock malformed response
        Http::fake([
            'newsapi.org/*' => Http::response(['invalid' => 'data'], 200),
        ]);

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        // Should handle gracefully and save 0 articles
        $this->assertEquals(0, $totalSaved);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_aggregation_with_empty_api_response(): void
    {
        // Mock empty responses for all APIs
        Http::fake(function ($request) {
            if (str_contains($request->url(), 'newsapi.org')) {
                return Http::response(['status' => 'ok', 'totalResults' => 0, 'articles' => []], 200);
            } elseif (str_contains($request->url(), 'content.guardianapis.com')) {
                return Http::response(['response' => ['status' => 'ok', 'total' => 0, 'results' => []]], 200);
            } elseif (str_contains($request->url(), 'api.nytimes.com')) {
                return Http::response([
                    'status' => 'OK',
                    'copyright' => 'Copyright (c) 2024',
                    'response' => [
                        'docs' => [],
                        'meta' => ['hits' => 0, 'offset' => 0, 'time' => 10],
                    ],
                ], 200);
            }
            return Http::response(['error' => 'Not mocked'], 404);
        });

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        $this->assertEquals(0, $totalSaved);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_aggregation_with_network_timeout(): void
    {
        // Mock network timeout
        Http::fake([
            'newsapi.org/*' => Http::response('', 408), // Request Timeout
            'content.guardianapis.com/*' => Http::response('', 408),
            'api.nytimes.com/*' => Http::response('', 408),
        ]);

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        $this->assertEquals(0, $totalSaved);
        $this->assertDatabaseCount('news', 0);
    }

    public function test_news_aggregation_preserves_data_integrity(): void
    {
        $this->mockNewsApiResponse([
            [
                'title' => 'Test Article',
                'description' => 'Test description with special characters: éñü',
                'url' => 'https://example.com/test',
                'urlToImage' => 'https://example.com/image.jpg',
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => 'Test Author',
                'content' => 'Test content with <script>alert("xss")</script>',
            ],
        ]);

        $this->mockGuardianApiResponse([]);
        $this->mockNYTimesApiResponse([]);

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        $this->assertEquals(1, $totalSaved);

        $news = News::first();
        $this->assertEquals('Test Article', $news->title);
        $this->assertEquals('Test description with special characters: éñü', $news->description);
        $this->assertEquals('Test content with <script>alert("xss")</script>', $news->content);
    }

    public function test_news_aggregation_with_large_dataset(): void
    {
        // Create a large dataset to test performance
        $largeDataset = [];
        for ($i = 1; $i <= 100; $i++) {
            $largeDataset[] = [
                'title' => "Article {$i}",
                'description' => "Description {$i}",
                'url' => "https://example.com/article{$i}",
                'urlToImage' => "https://example.com/image{$i}.jpg",
                'publishedAt' => '2024-01-01T10:00:00Z',
                'author' => "Author {$i}",
                'content' => "Content {$i}",
            ];
        }

        $this->mockNewsApiResponse($largeDataset);
        $this->mockGuardianApiResponse([]);
        $this->mockNYTimesApiResponse([]);

        $service = app(NewsAggregationService::class);
        $totalSaved = $service->aggregateAndSave();

        $this->assertEquals(100, $totalSaved);
        $this->assertDatabaseCount('news', 100);
    }
}
