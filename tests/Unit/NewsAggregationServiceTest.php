<?php

namespace Tests\Unit;

use App\Services\NewsAggregationService;
use App\Services\NewsSource\GuardianService;
use App\Services\NewsSource\NewsApiService;
use App\Services\NewsSource\NewYorkTimesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class NewsAggregationServiceTest extends TestCase
{
    use RefreshDatabase;

    private NewsAggregationService $service;
    private $mockGuardianService;
    private $mockNewsApiService;
    private $mockNYTimesService;

    protected function setUp(): void
    {
        parent::setUp();

        // Create mocks for the news source services
        $this->mockGuardianService = Mockery::mock(GuardianService::class);
        $this->mockNewsApiService = Mockery::mock(NewsApiService::class);
        $this->mockNYTimesService = Mockery::mock(NewYorkTimesService::class);

        // Create the service with mocked dependencies
        $this->service = new NewsAggregationService(
            $this->mockGuardianService,
            $this->mockNewsApiService,
            $this->mockNYTimesService
        );
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_aggregate_and_save_calls_all_services(): void
    {
        // Mock successful responses from all services
        $this->mockGuardianService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(5);

        $this->mockNewsApiService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(3);

        $this->mockNYTimesService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(4);

        Log::shouldReceive('info')->times(7); // 3 start logs + 3 success logs + 1 total log

        $totalSaved = $this->service->aggregateAndSave();

        $this->assertEquals(12, $totalSaved);
    }

    public function test_aggregate_and_save_handles_service_failures(): void
    {
        // Mock one service to fail
        $this->mockGuardianService
            ->shouldReceive('fetchNews')
            ->once()
            ->andThrow(new \Exception('API Error'));

        $this->mockNewsApiService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(3);

        $this->mockNYTimesService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(4);

        $totalSaved = $this->service->aggregateAndSave();

        // Should still return the sum of successful services
        $this->assertEquals(7, $totalSaved);
    }

    public function test_aggregate_and_save_handles_all_services_failing(): void
    {
        // Mock all services to fail
        $this->mockGuardianService
            ->shouldReceive('fetchNews')
            ->once()
            ->andThrow(new \Exception('Guardian API Error'));

        $this->mockNewsApiService
            ->shouldReceive('fetchNews')
            ->once()
            ->andThrow(new \Exception('NewsAPI Error'));

        $this->mockNYTimesService
            ->shouldReceive('fetchNews')
            ->once()
            ->andThrow(new \Exception('NYTimes API Error'));

        $totalSaved = $this->service->aggregateAndSave();

        $this->assertEquals(0, $totalSaved);
    }

    public function test_fetch_from_source_with_valid_source(): void
    {
        $this->mockNewsApiService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(5);

        $result = $this->service->fetchFromSource('newsapi');

        $this->assertEquals(5, $result);
    }

    public function test_fetch_from_source_with_valid_source_case_insensitive(): void
    {
        $this->mockGuardianService
            ->shouldReceive('fetchNews')
            ->once()
            ->andReturn(3);

        $result = $this->service->fetchFromSource('GUARDIAN');

        $this->assertEquals(3, $result);
    }

    public function test_fetch_from_source_with_invalid_source(): void
    {
        $result = $this->service->fetchFromSource('invalid_source');

        $this->assertEquals(0, $result);
    }

    public function test_fetch_from_source_handles_service_exception(): void
    {
        $this->mockNewsApiService
            ->shouldReceive('fetchNews')
            ->once()
            ->andThrow(new \Exception('Service Error'));

        Log::shouldReceive('error')->once()->with('Error fetching from newsapi: Service Error');

        $result = $this->service->fetchFromSource('newsapi');

        $this->assertEquals(0, $result);
    }

    public function test_get_service_by_name_returns_correct_service(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('getServiceByName');
        $method->setAccessible(true);

        $guardianService = $method->invoke($this->service, 'guardian');
        $newsApiService = $method->invoke($this->service, 'newsapi');
        $nytService = $method->invoke($this->service, 'nytimes');
        $invalidService = $method->invoke($this->service, 'invalid');

        $this->assertSame($this->mockGuardianService, $guardianService);
        $this->assertSame($this->mockNewsApiService, $newsApiService);
        $this->assertSame($this->mockNYTimesService, $nytService);
        $this->assertNull($invalidService);
    }

    public function test_service_constructor_sets_services_correctly(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $property = $reflection->getProperty('services');
        $property->setAccessible(true);

        $services = $property->getValue($this->service);

        $this->assertArrayHasKey('guardian', $services);
        $this->assertArrayHasKey('newsapi', $services);
        $this->assertArrayHasKey('nytimes', $services);
        $this->assertSame($this->mockGuardianService, $services['guardian']);
        $this->assertSame($this->mockNewsApiService, $services['newsapi']);
        $this->assertSame($this->mockNYTimesService, $services['nytimes']);
    }
}
