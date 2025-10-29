<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use App\Services\NewsSource\GuardianService;
use App\Services\NewsSource\NewsApiService;
use App\Services\NewsSource\NewYorkTimesService;

class NewsAggregationService
{
    protected array $services;

    public function __construct(
        GuardianService $guardianService,
        NewsApiService $newsApiService,
        NewYorkTimesService $nytService
    ) {
        $this->services = [
            'guardian' => $guardianService,
            'newsapi' => $newsApiService,
            'nytimes' => $nytService,
        ];
    }

    /**
     * Fetch and save news from all sources
     */
    public function aggregateAndSave(): int
    {
        $totalSaved = 0;

        foreach ($this->services as $key => $service) {
            $serviceName = class_basename($service);

            try {
                Log::info("Starting news aggregation from {$serviceName}");
                $savedCount = $service->fetchNews();
                $totalSaved += $savedCount;
                $this->logAggregation($serviceName, $savedCount);
            } catch (\Exception $e) {
                Log::error("Error aggregating news from {$serviceName}: " . $e->getMessage());
            }
        }

        Log::info("Total articles saved: {$totalSaved}");
        return $totalSaved;
    }

    /**
     * Fetch from one specific source
     */
    public function fetchFromSource(string $sourceName): int
    {
        $service = $this->getServiceByName($sourceName);

        if (!$service) {
            Log::warning("Unknown news source: {$sourceName}");
            return 0;
        }

        try {
            return $service->fetchNews();
        } catch (\Exception $e) {
            Log::error("Error fetching from {$sourceName}: " . $e->getMessage());
            return 0;
        }
    }

    private function getServiceByName(string $sourceName): ?object
    {
        return $this->services[strtolower($sourceName)] ?? null;
    }

    private function logAggregation(string $serviceName, int $count): void
    {
        Log::info("{$serviceName}: saved {$count} articles");
    }
}
