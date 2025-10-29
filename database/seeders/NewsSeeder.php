<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class NewsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create sample news articles
        $sampleNews = [
            [
                'source' => 'The Guardian',
                'author' => 'John Smith',
                'title' => 'Breaking: Major Technology Breakthrough Announced',
                'description' => 'Scientists have made a significant breakthrough in quantum computing that could revolutionize the industry.',
                'url' => 'https://example.com/tech-breakthrough',
                'urlToImage' => 'https://example.com/image1.jpg',
                'publishedAt' => now()->subHours(2),
                'content' => 'This is a sample news article about a major technology breakthrough...',
                'category' => 'technology',
            ],
            [
                'source' => 'NewsApi',
                'author' => 'Jane Doe',
                'title' => 'Sports Update: Championship Game Results',
                'description' => 'The championship game ended with an unexpected victory for the underdog team.',
                'url' => 'https://example.com/sports-championship',
                'urlToImage' => 'https://example.com/image2.jpg',
                'publishedAt' => now()->subHours(4),
                'content' => 'This is a sample sports news article about championship results...',
                'category' => 'sports',
            ],
            [
                'source' => 'The New York Times',
                'author' => 'Robert Johnson',
                'title' => 'Business Market Analysis: Q4 Performance',
                'description' => 'Market analysts report strong Q4 performance across multiple sectors.',
                'url' => 'https://example.com/business-q4',
                'urlToImage' => 'https://example.com/image3.jpg',
                'publishedAt' => now()->subHours(6),
                'content' => 'This is a sample business news article about Q4 market performance...',
                'category' => 'business',
            ],
            [
                'source' => 'The Guardian',
                'author' => 'Sarah Wilson',
                'title' => 'Health News: New Medical Research Findings',
                'description' => 'Recent medical research has uncovered new treatment options for chronic conditions.',
                'url' => 'https://example.com/health-research',
                'urlToImage' => 'https://example.com/image4.jpg',
                'publishedAt' => now()->subHours(8),
                'content' => 'This is a sample health news article about medical research...',
                'category' => 'health',
            ],
            [
                'source' => 'NewsApi',
                'author' => 'Michael Brown',
                'title' => 'General News: Community Event Success',
                'description' => 'The annual community event was a huge success with record attendance.',
                'url' => 'https://example.com/community-event',
                'urlToImage' => 'https://example.com/image5.jpg',
                'publishedAt' => now()->subHours(10),
                'content' => 'This is a sample general news article about a community event...',
                'category' => 'general',
            ],
        ];

        foreach ($sampleNews as $newsData) {
            News::create($newsData);
        }

        // Create a test user
        User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);
    }
}
