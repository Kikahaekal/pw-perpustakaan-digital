<?php

namespace Database\Factories;

use App\Models\BookFlag;
use App\Models\Buku;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookFlag>
 */
class BookFlagFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'buku_id' => Buku::factory(),
        ];
    }
}
