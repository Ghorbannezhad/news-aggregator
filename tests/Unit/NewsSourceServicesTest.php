<?php

namespace Tests\Unit;

use App\Models\News;
use App\Services\NewsSource\AbstractNewsService;
use App\Services\NewsSource\NewsApiService;
use App\Services\NewsSource\GuardianService;
use App\Services\NewsSource\NewYorkTimesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class NewsSourceServicesTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_news_api_service_constructor_sets_correct_values(): void
    {
        $service = new NewsApiService();

        $reflection = new \ReflectionClass($service);
        
        $baseUrlProperty = $reflection->getProperty('baseUrl');
        $baseUrlProperty->setAccessible(true);
        
        $apiKeyProperty = $reflection->getProperty('apiKey');
        $apiKeyProperty->setAccessible(true);
        
        $sourceNameProperty = $reflection->getProperty('sourceName');
        $sourceNameProperty->setAccessible(true);

        $this->assertEquals('https://newsapi.org/v2', $baseUrlProperty->getValue($service));
        $this->assertEquals('test-newsapi-key', $apiKeyProperty->getValue($service));
        $this->assertEquals('NewsAPI', $sourceNameProperty->getValue($service));
    }

    public function test_news_api_service_get_api_endpoint(): void
    {
        $service = new NewsApiService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getApiEndpoint');
        $method->setAccessible(true);

        $endpoint = $method->invoke($service);

        $this->assertEquals('https://newsapi.org/v2/top-headlines', $endpoint);
    }

    public function test_news_api_service_get_request_params(): void
    {
        $service = new NewsApiService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getRequestParams');
        $method->setAccessible(true);

        $params = $method->invoke($service, 20);

        $expectedParams = [
            'apiKey' => 'test-newsapi-key',
            'category' => 'business',
            'country' => 'us',
            'pageSize' => 20,
            'sortBy' => 'publishedAt',
            'language' => 'en'
        ];

        $this->assertEquals($expectedParams, $params);
    }

    public function test_news_api_service_extract_articles(): void
    {
        $service = new NewsApiService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('extractArticles');
        $method->setAccessible(true);

        $data = [
            'status' => 'ok',
            'articles' => [
                ['title' => 'Article 1'],
                ['title' => 'Article 2']
            ]
        ];

        $articles = $method->invoke($service, $data);

        $this->assertCount(2, $articles);
        $this->assertEquals('Article 1', $articles[0]['title']);
        $this->assertEquals('Article 2', $articles[1]['title']);
    }

    public function test_news_api_service_map_articles(): void
    {
        $service = new NewsApiService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('mapArticles');
        $method->setAccessible(true);

        $article = [
            'author' => 'John Doe',
            'title' => 'Test Article',
            'description' => 'Test Description',
            'url' => 'https://example.com/article',
            'urlToImage' => 'https://example.com/image.jpg',
            'publishedAt' => '2024-01-01T10:00:00Z',
            'content' => 'Test content'
        ];

        $mappedArticle = $method->invoke($service, $article);

        $expected = [
            'source' => 'NewsAPI',
            'author' => 'John Doe',
            'title' => 'Test Article',
            'description' => 'Test Description',
            'url' => 'https://example.com/article',
            'urlToImage' => 'https://example.com/image.jpg',
            'publishedAt' => '2024-01-01T10:00:00Z',
            'content' => 'Test content',
            'category' => 'business',
        ];

        $this->assertEquals($expected, $mappedArticle);
    }

    public function test_guardian_service_constructor_sets_correct_values(): void
    {
        $service = new GuardianService();

        $reflection = new \ReflectionClass($service);
        
        $baseUrlProperty = $reflection->getProperty('baseUrl');
        $baseUrlProperty->setAccessible(true);
        
        $apiKeyProperty = $reflection->getProperty('apiKey');
        $apiKeyProperty->setAccessible(true);
        
        $sourceNameProperty = $reflection->getProperty('sourceName');
        $sourceNameProperty->setAccessible(true);

        $this->assertEquals('https://content.guardianapis.com', $baseUrlProperty->getValue($service));
        $this->assertEquals('test-guardian-key', $apiKeyProperty->getValue($service));
        $this->assertEquals('The Guardian', $sourceNameProperty->getValue($service));
    }

    public function test_guardian_service_get_api_endpoint(): void
    {
        $service = new GuardianService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getApiEndpoint');
        $method->setAccessible(true);

        $endpoint = $method->invoke($service);

        $this->assertEquals('https://content.guardianapis.com/search', $endpoint);
    }

    public function test_guardian_service_get_request_params(): void
    {
        $service = new GuardianService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getRequestParams');
        $method->setAccessible(true);

        $params = $method->invoke($service, 15);

        $expectedParams = [
            'api-key' => 'test-guardian-key',
            'page-size' => 15,
            'show-fields' => 'all',
            'order-by' => 'newest',
        ];

        $this->assertEquals($expectedParams, $params);
    }

    public function test_guardian_service_extract_articles(): void
    {
        $service = new GuardianService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('extractArticles');
        $method->setAccessible(true);

        $data = [
            'response' => [
                'status' => 'ok',
                'results' => [
                    ['webTitle' => 'Guardian Article 1'],
                    ['webTitle' => 'Guardian Article 2']
                ]
            ]
        ];

        $articles = $method->invoke($service, $data);

        $this->assertCount(2, $articles);
        $this->assertEquals('Guardian Article 1', $articles[0]['webTitle']);
        $this->assertEquals('Guardian Article 2', $articles[1]['webTitle']);
    }

    public function test_guardian_service_map_articles(): void
    {
        $service = new GuardianService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('mapArticles');
        $method->setAccessible(true);

        $article = [
            'webTitle' => 'Guardian Test Article',
            'webUrl' => 'https://guardian.com/article',
            'webPublicationDate' => '2024-01-01T10:00:00Z',
            'sectionName' => 'Technology',
            'fields' => [
                'byline' => 'Guardian Author',
                'headline' => 'Guardian Test Article',
                'trailText' => 'Guardian Description',
                'thumbnail' => 'https://guardian.com/image.jpg',
                'body' => 'Guardian content'
            ]
        ];

        $mappedArticle = $method->invoke($service, $article);

        $expected = [
            'source' => 'The Guardian',
            'author' => 'Guardian Author',
            'title' => 'Guardian Test Article',
            'description' => 'Guardian Description',
            'url' => 'https://guardian.com/article',
            'urlToImage' => 'https://guardian.com/image.jpg',
            'publishedAt' => '2024-01-01T10:00:00Z',
            'content' => 'Guardian content',
            'category' => 'technology',
        ];

        $this->assertEquals($expected, $mappedArticle);
    }

    public function test_new_york_times_service_constructor_sets_correct_values(): void
    {
        $service = new NewYorkTimesService();

        $reflection = new \ReflectionClass($service);
        
        $baseUrlProperty = $reflection->getProperty('baseUrl');
        $baseUrlProperty->setAccessible(true);
        
        $apiKeyProperty = $reflection->getProperty('apiKey');
        $apiKeyProperty->setAccessible(true);
        
        $sourceNameProperty = $reflection->getProperty('sourceName');
        $sourceNameProperty->setAccessible(true);

        $this->assertEquals('https://api.nytimes.com/svc', $baseUrlProperty->getValue($service));
        $this->assertEquals('test-nytimes-key', $apiKeyProperty->getValue($service));
        $this->assertEquals('New York Times', $sourceNameProperty->getValue($service));
    }

    public function test_new_york_times_service_get_api_endpoint(): void
    {
        $service = new NewYorkTimesService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getApiEndpoint');
        $method->setAccessible(true);

        $endpoint = $method->invoke($service);

        $this->assertEquals('https://api.nytimes.com/svc/search/v2/articlesearch.json', $endpoint);
    }

    public function test_new_york_times_service_get_request_params(): void
    {
        $service = new NewYorkTimesService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('getRequestParams');
        $method->setAccessible(true);

        $params = $method->invoke($service, 25);

        $expectedParams = [
            'api-key' => 'test-nytimes-key',
            'sort' => 'newest',
            'page' => 0
        ];

        $this->assertEquals($expectedParams, $params);
    }

    public function test_new_york_times_service_extract_articles(): void
    {
        $service = new NewYorkTimesService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('extractArticles');
        $method->setAccessible(true);

        $data = [
            'response' => [
                'docs' => [
                    ['headline' => ['main' => 'NYT Article 1']],
                    ['headline' => ['main' => 'NYT Article 2']]
                ]
            ]
        ];

        $articles = $method->invoke($service, $data);

        $this->assertCount(2, $articles);
        $this->assertEquals('NYT Article 1', $articles[0]['headline']['main']);
        $this->assertEquals('NYT Article 2', $articles[1]['headline']['main']);
    }

    public function test_new_york_times_service_map_articles(): void
    {
        $service = new NewYorkTimesService();
        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('mapArticles');
        $method->setAccessible(true);

        $article = [
            'headline' => ['main' => 'NYT Test Article'],
            'web_url' => 'https://nytimes.com/article',
            'pub_date' => '2024-01-01T10:00:00Z',
            'news_desk' => 'Technology',
            'byline' => ['original' => 'By NYT Author'],
            'abstract' => 'NYT Description',
            'lead_paragraph' => 'NYT content',
            'multimedia' => [
                [
                    'url' => 'https://nytimes.com/image.jpg',
                    'type' => 'image'
                ]
            ]
        ];

        $mappedArticle = $method->invoke($service, $article);

        $expected = [
            'source' => 'New York Times',
            'author' => 'By NYT Author',
            'title' => 'NYT Test Article',
            'description' => 'NYT Description',
            'url' => 'https://nytimes.com/article',
            'urlToImage' => null, // Will be null due to multimedia structure
            'publishedAt' => '2024-01-01T10:00:00Z',
            'content' => 'NYT content',
            'category' => 'technology',
        ];

        $this->assertEquals($expected, $mappedArticle);
    }

    public function test_abstract_news_service_process_articles_saves_unique_articles(): void
    {
        // Create a concrete implementation for testing
        $service = new class extends AbstractNewsService {
            protected string $baseUrl = 'https://test.com';
            protected string $apiKey = 'test-key';
            protected string $sourceName = 'Test Source';

            protected function getApiEndpoint(): string { return 'https://test.com/api'; }
            protected function mapArticles(array $article): array {
                return [
                    'source' => $this->sourceName,
                    'title' => $article['title'],
                    'url' => $article['url'],
                    'publishedAt' => now(),
                ];
            }
        };

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('processArticles');
        $method->setAccessible(true);

        $articles = [
            ['title' => 'Article 1', 'url' => 'https://example.com/1'],
            ['title' => 'Article 2', 'url' => 'https://example.com/2'],
        ];

        $savedCount = $method->invoke($service, $articles);

        $this->assertEquals(2, $savedCount);
        $this->assertDatabaseCount('news', 2);
    }

    public function test_abstract_news_service_process_articles_skips_duplicate_urls(): void
    {
        // Create existing news with same URL
        News::factory()->create(['url' => 'https://example.com/duplicate']);

        // Create a concrete implementation for testing
        $service = new class extends AbstractNewsService {
            protected string $baseUrl = 'https://test.com';
            protected string $apiKey = 'test-key';
            protected string $sourceName = 'Test Source';

            protected function getApiEndpoint(): string { return 'https://test.com/api'; }
            protected function mapArticles(array $article): array {
                return [
                    'source' => $this->sourceName,
                    'title' => $article['title'],
                    'url' => $article['url'],
                    'publishedAt' => now(),
                ];
            }
        };

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('processArticles');
        $method->setAccessible(true);

        $articles = [
            ['title' => 'New Article', 'url' => 'https://example.com/new'],
            ['title' => 'Duplicate Article', 'url' => 'https://example.com/duplicate'],
        ];

        $savedCount = $method->invoke($service, $articles);

        $this->assertEquals(1, $savedCount);
        $this->assertDatabaseCount('news', 2); // 1 existing + 1 new
    }
}
