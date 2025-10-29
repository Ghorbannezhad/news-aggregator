<?php

namespace App\Console\Commands;

use App\Services\NewsAggregationService;
use Illuminate\Console\Command;

class FetchNewsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:fetch {source? : Specific source to fetch from (guardian, newsapi, nytimes)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch news from external sources and save to the database';

    /**
     * Create a new command instance.
     */
    public function __construct(protected NewsAggregationService $newsService)
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $source = $this->argument('source');

        if ($source) {
            $this->info("Fetching news from {$source}...");
            $savedCount = $this->newsService->fetchFromSource($source);
            $this->info("Saved {$savedCount} articles from {$source}");
        } else {
            $this->info("Fetching news from all sources...");
            $savedCount = $this->newsService->aggregateAndSave();
            $this->info("Total articles saved: {$savedCount}");
        }

        return Command::SUCCESS;
    }
}
