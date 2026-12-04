<?php

namespace Database\Factories;

use App\Models\Article;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Article> */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        return ['title' => fake()->sentence(), 'short_description' => fake()->paragraph(), 'hyperlink' => null, 'published_at' => null];
    }
}
