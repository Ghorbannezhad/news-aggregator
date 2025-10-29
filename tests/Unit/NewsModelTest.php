<?php

namespace Tests\Unit;

use App\Models\News;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_model_has_correct_fillable_fields(): void
    {
        $news = new News();
        $expectedFillable = [
            'source',
            'author',
            'title',
            'description',
            'url',
            'urlToImage',
            'publishedAt',
            'content',
            'category',
        ];

        $this->assertEquals($expectedFillable, $news->getFillable());
    }

    public function test_news_model_casts_published_at_to_datetime(): void
    {
        $news = new News();
        $casts = $news->getCasts();

        $this->assertArrayHasKey('publishedAt', $casts);
        $this->assertEquals('datetime', $casts['publishedAt']);
    }

    public function test_news_can_be_created_with_valid_data(): void
    {
        $newsData = [
            'source' => 'Test Source',
            'author' => 'Test Author',
            'title' => 'Test Title',
            'description' => 'Test Description',
            'url' => 'https://example.com/test',
            'urlToImage' => 'https://example.com/image.jpg',
            'publishedAt' => now(),
            'content' => 'Test content',
            'category' => 'technology',
        ];

        $news = News::create($newsData);

        $this->assertInstanceOf(News::class, $news);
        $this->assertEquals($newsData['source'], $news->source);
        $this->assertEquals($newsData['author'], $news->author);
        $this->assertEquals($newsData['title'], $news->title);
        $this->assertEquals($newsData['description'], $news->description);
        $this->assertEquals($newsData['url'], $news->url);
        $this->assertEquals($newsData['urlToImage'], $news->urlToImage);
        $this->assertEquals($newsData['category'], $news->category);
        $this->assertInstanceOf(\Carbon\Carbon::class, $news->publishedAt);
    }

    public function test_news_can_be_created_using_factory(): void
    {
        $news = News::factory()->create();

        $this->assertInstanceOf(News::class, $news);
        $this->assertNotNull($news->source);
        $this->assertNotNull($news->title);
        $this->assertNotNull($news->url);
        $this->assertInstanceOf(\Carbon\Carbon::class, $news->publishedAt);
    }

    public function test_news_model_has_unique_url_constraint(): void
    {
        $url = 'https://example.com/unique-article';
        
        // Create first news item
        News::factory()->create(['url' => $url]);
        
        // Try to create second news item with same URL
        $this->expectException(\Illuminate\Database\QueryException::class);
        News::factory()->create(['url' => $url]);
    }

}
