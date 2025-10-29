<?php

namespace Database\Factories;

use App\Models\News;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\News>
 */
class NewsFactory extends Factory
{
    protected $model = News::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => $this->faker->randomElement(['NewsAPI', 'The Guardian', 'New York Times']),
            'author' => $this->faker->name(),
            'title' => $this->faker->sentence(8),
            'description' => $this->faker->paragraph(3),
            'url' => $this->faker->url(),
            'urlToImage' => $this->faker->imageUrl(640, 480, 'news'),
            'publishedAt' => $this->faker->dateTimeBetween('-1 month', 'now'),
            'content' => $this->faker->paragraphs(5, true),
            'category' => $this->faker->randomElement(['business', 'technology', 'sports', 'health', 'general']),
        ];
    }

    /**
     * Create news with specific source
     */
    public function fromSource(string $source): static
    {
        return $this->state(fn (array $attributes) => [
            'source' => $source,
        ]);
    }

    /**
     * Create news with specific category
     */
    public function withCategory(string $category): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => $category,
        ]);
    }

    /**
     * Create news with specific author
     */
    public function withAuthor(string $author): static
    {
        return $this->state(fn (array $attributes) => [
            'author' => $author,
        ]);
    }

    /**
     * Create news with specific published date
     */
    public function publishedAt(\DateTime $date): static
    {
        return $this->state(fn (array $attributes) => [
            'publishedAt' => $date,
        ]);
    }
}
