<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Helpers\TestHelpers;

class NewsApiTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    public function test_unauthenticated_user_cannot_access_news_endpoints(): void
    {
        $response = $this->getJson('/api/news');
        $response->assertStatus(401);

        $response = $this->getJson('/api/news/1');
        $response->assertStatus(401);

        $response = $this->getJson('/api/news/categories/list');
        $response->assertStatus(401);

        $response = $this->getJson('/api/news/sources/list');
        $response->assertStatus(401);

        $response = $this->getJson('/api/news/authors/list');
        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_get_all_news(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(5);

        $response = $this->getJson('/api/news');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'source',
                        'author',
                        'title',
                        'description',
                        'url',
                        'urlToImage',
                        'publishedAt',
                        'content',
                        'category',
                        'created_at',
                        'updated_at',
                    ]
                ],
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ]
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(5, $response->json('meta.total'));
    }

    public function test_news_api_returns_paginated_results(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(15);

        $response = $this->getJson('/api/news?per_page=5');

        $response->assertStatus(200);
        $this->assertCount(5, $response->json('data'));
        $this->assertEquals(5, $response->json('meta.per_page'));
        $this->assertEquals(15, $response->json('meta.total'));
        $this->assertEquals(3, $response->json('meta.last_page'));
    }

    public function test_news_api_can_filter_by_category(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(3, ['category' => 'technology']);
        $this->createNewsArticles(2, ['category' => 'sports']);

        $response = $this->getJson('/api/news?category=technology');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));

        // Verify all returned articles have technology category
        foreach ($response->json('data') as $article) {
            $this->assertEquals('technology', $article['category']);
        }
    }

    public function test_news_api_can_filter_by_source(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(3, ['source' => 'NewsAPI']);
        $this->createNewsArticles(2, ['source' => 'The Guardian']);

        $response = $this->getJson('/api/news?source=newsapi');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));

        // Verify all returned articles are from NewsAPI
        foreach ($response->json('data') as $article) {
            $this->assertEquals('NewsAPI', $article['source']);
        }
    }

    public function test_news_api_can_filter_by_author(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(3, ['author' => 'John Doe']);
        $this->createNewsArticles(2, ['author' => 'Jane Smith']);

        $response = $this->getJson('/api/news?author=John');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));

        // Verify all returned articles are by John Doe
        foreach ($response->json('data') as $article) {
            $this->assertStringContainsString('John', $article['author']);
        }
    }

    public function test_news_api_can_search_in_title_and_description(): void
    {
        $this->createAuthenticatedUser();
        $this->createNewsArticles(2, ['title' => 'Technology News Today']);
        $this->createNewsArticles(1, ['description' => 'Latest technology updates']);
        $this->createNewsArticles(2, ['title' => 'Sports News']);

        $response = $this->getJson('/api/news?search=technology');

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));
    }

    public function test_news_api_can_filter_by_date_range(): void
    {
        $this->createAuthenticatedUser();
        
        $oldDate = now()->subDays(10);
        $recentDate = now()->subDays(2);
        
        $this->createNewsArticles(2, ['publishedAt' => $oldDate]);
        $this->createNewsArticles(3, ['publishedAt' => $recentDate]);

        $fromDate = now()->subDays(5)->format('Y-m-d');
        $response = $this->getJson("/api/news?from={$fromDate}");

        $response->assertStatus(200);
        $this->assertCount(3, $response->json('data'));
        $this->assertEquals(3, $response->json('meta.total'));
    }

    public function test_news_api_can_combine_multiple_filters(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(2, [
            'category' => 'technology',
            'source' => 'NewsAPI',
            'author' => 'Tech Writer'
        ]);
        
        $this->createNewsArticles(1, [
            'category' => 'technology',
            'source' => 'The Guardian',
            'author' => 'Tech Writer'
        ]);

        $response = $this->getJson('/api/news?category=technology&source=newsapi&author=Tech');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
        $this->assertEquals(2, $response->json('meta.total'));
    }

    public function test_news_api_orders_by_published_date_desc(): void
    {
        $this->createAuthenticatedUser();
        
        $oldDate = now()->subDays(5);
        $newDate = now()->subDays(1);
        
        $oldNews = $this->createNewsArticles(1, ['publishedAt' => $oldDate])->first();
        $newNews = $this->createNewsArticles(1, ['publishedAt' => $newDate])->first();

        $response = $this->getJson('/api/news');

        $response->assertStatus(200);
        $articles = $response->json('data');
        
        // First article should be the newer one
        $this->assertEquals($newNews->id, $articles[0]['id']);
        $this->assertEquals($oldNews->id, $articles[1]['id']);
    }

    public function test_authenticated_user_can_get_single_news_item(): void
    {
        $this->createAuthenticatedUser();
        $news = $this->createNewsArticles(1)->first();

        $response = $this->getJson("/api/news/{$news->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'source',
                    'author',
                    'title',
                    'description',
                    'url',
                    'urlToImage',
                    'publishedAt',
                    'content',
                    'category',
                    'created_at',
                    'updated_at',
                ]
            ]);

        $this->assertTrue($response->json('success'));
        $this->assertEquals($news->id, $response->json('data.id'));
    }

    public function test_get_single_news_returns_404_for_nonexistent_news(): void
    {
        $this->createAuthenticatedUser();

        $response = $this->getJson('/api/news/999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'News not found'
            ]);
    }

    public function test_news_api_can_get_categories(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(2, ['category' => 'technology']);
        $this->createNewsArticles(1, ['category' => 'sports']);
        $this->createNewsArticles(1, ['category' => 'business']);

        $response = $this->getJson('/api/news/categories/list');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data'
            ]);

        $this->assertTrue($response->json('success'));
        $categories = $response->json('data');
        
        $this->assertContains('business', $categories);
        $this->assertContains('sports', $categories);
        $this->assertContains('technology', $categories);
        $this->assertCount(3, $categories);
    }

    public function test_news_api_can_get_sources(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(2, ['source' => 'NewsAPI']);
        $this->createNewsArticles(1, ['source' => 'The Guardian']);
        $this->createNewsArticles(1, ['source' => 'New York Times']);

        $response = $this->getJson('/api/news/sources/list');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data'
            ]);

        $this->assertTrue($response->json('success'));
        $sources = $response->json('data');
        
        $this->assertContains('NewsAPI', $sources);
        $this->assertContains('The Guardian', $sources);
        $this->assertContains('New York Times', $sources);
        $this->assertCount(3, $sources);
    }

    public function test_news_api_can_get_authors(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(2, ['author' => 'John Doe']);
        $this->createNewsArticles(1, ['author' => 'Jane Smith']);
        $this->createNewsArticles(1, ['author' => 'Bob Wilson']);

        $response = $this->getJson('/api/news/authors/list');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data'
            ]);

        $this->assertTrue($response->json('success'));
        $authors = $response->json('data');
        
        $this->assertContains('Bob Wilson', $authors);
        $this->assertContains('Jane Smith', $authors);
        $this->assertContains('John Doe', $authors);
        $this->assertCount(3, $authors);
    }

    public function test_categories_endpoint_excludes_null_categories(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(1, ['category' => 'technology']);
        $this->createNewsArticles(1, ['category' => null]);

        $response = $this->getJson('/api/news/categories/list');

        $response->assertStatus(200);
        $categories = $response->json('data');
        
        $this->assertContains('technology', $categories);
        $this->assertCount(1, $categories);
    }

    public function test_authors_endpoint_excludes_null_authors(): void
    {
        $this->createAuthenticatedUser();
        
        $this->createNewsArticles(1, ['author' => 'John Doe']);
        $this->createNewsArticles(1, ['author' => null]);

        $response = $this->getJson('/api/news/authors/list');

        $response->assertStatus(200);
        $authors = $response->json('data');
        
        $this->assertContains('John Doe', $authors);
        $this->assertCount(1, $authors);
    }

    public function test_empty_news_collection_returns_empty_results(): void
    {
        $this->createAuthenticatedUser();

        $response = $this->getJson('/api/news');

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
        $this->assertEquals(0, $response->json('meta.total'));

        $response = $this->getJson('/api/news/categories/list');
        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));

        $response = $this->getJson('/api/news/sources/list');
        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));

        $response = $this->getJson('/api/news/authors/list');
        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
    }
}
