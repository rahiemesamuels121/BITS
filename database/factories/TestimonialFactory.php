<?php

namespace Database\Factories;

use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Testimonial> */
class TestimonialFactory extends Factory
{
    public function definition(): array
    {
        return ['username' => fake()->name(), 'title' => 'Programme participant', 'body' => fake()->paragraph(), 'is_published' => false];
    }
}
