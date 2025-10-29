<?php

namespace Tests\Feature;

use App\Services\NewsAggregationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Mockery;
use Tests\TestCase;
use Tests\Helpers\TestHelpers;

class FetchNewsCommandTest extends TestCase
{
    use RefreshDatabase, TestHelpers;

    private $mockNewsService;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock the NewsAggregationService
        $this->mockNewsService = Mockery::mock(NewsAggregationService::class);
        $this->app->instance(NewsAggregationService::class, $this->mockNewsService);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_fetch_news_command_fetches_from_all_sources(): void
    {
        $this->mockNewsService
            ->shouldReceive('aggregateAndSave')
            ->once()
            ->andReturn(15);

        $this->artisan('news:fetch')
            ->expectsOutput('Fetching news from all sources...')
            ->expectsOutput('Total articles saved: 15')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_fetches_from_specific_source(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->once()
            ->with('newsapi')
            ->andReturn(5);

        $this->artisan('news:fetch newsapi')
            ->expectsOutput('Fetching news from newsapi...')
            ->expectsOutput('Saved 5 articles from newsapi')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_handles_guardian_source(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->once()
            ->with('guardian')
            ->andReturn(3);

        $this->artisan('news:fetch guardian')
            ->expectsOutput('Fetching news from guardian...')
            ->expectsOutput('Saved 3 articles from guardian')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_handles_nytimes_source(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->once()
            ->with('nytimes')
            ->andReturn(7);

        $this->artisan('news:fetch nytimes')
            ->expectsOutput('Fetching news from nytimes...')
            ->expectsOutput('Saved 7 articles from nytimes')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_handles_case_insensitive_source(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->once()
            ->with('NEWSAPI')
            ->andReturn(4);

        $this->artisan('news:fetch NEWSAPI')
            ->expectsOutput('Fetching news from NEWSAPI...')
            ->expectsOutput('Saved 4 articles from NEWSAPI')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_handles_zero_articles_saved(): void
    {
        $this->mockNewsService
            ->shouldReceive('aggregateAndSave')
            ->once()
            ->andReturn(0);

        $this->artisan('news:fetch')
            ->expectsOutput('Fetching news from all sources...')
            ->expectsOutput('Total articles saved: 0')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_with_invalid_source(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->once()
            ->with('invalid_source')
            ->andReturn(0);

        $this->artisan('news:fetch invalid_source')
            ->expectsOutput('Fetching news from invalid_source...')
            ->expectsOutput('Saved 0 articles from invalid_source')
            ->assertExitCode(0);
    }

    public function test_fetch_news_command_can_be_called_multiple_times(): void
    {
        $this->mockNewsService
            ->shouldReceive('aggregateAndSave')
            ->times(3)
            ->andReturn(10);

        // Run the command multiple times
        $this->artisan('news:fetch')->assertExitCode(0);
        $this->artisan('news:fetch')->assertExitCode(0);
        $this->artisan('news:fetch')->assertExitCode(0);
    }

    public function test_fetch_news_command_with_different_sources(): void
    {
        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->with('newsapi')
            ->once()
            ->andReturn(5);

        $this->mockNewsService
            ->shouldReceive('fetchFromSource')
            ->with('guardian')
            ->once()
            ->andReturn(3);

        $this->artisan('news:fetch newsapi')->assertExitCode(0);
        $this->artisan('news:fetch guardian')->assertExitCode(0);
    }

    public function test_fetch_news_command_description_is_correct(): void
    {
        $command = Artisan::all()['news:fetch'];
        
        $this->assertEquals('Fetch news from external sources and save to the database', $command->getDescription());
    }
}
