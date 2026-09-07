<?php

namespace Database\Seeders;

use App\Models\Post;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Post::factory(1000)->create();
        Post::factory(1000)->withoutBook()->create();
        Post::factory(1000)->withSpoiler()->create();
        Post::factory(1000)->withoutBook()->withSpoiler()->create();

        
    }
}
