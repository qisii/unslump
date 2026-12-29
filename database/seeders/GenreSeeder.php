<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Genre;

class GenreSeeder extends Seeder
{
    private $genre;

    public function __construct(Genre $genre){
        $this->genre = $genre;
    }

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $genres = [
            [
                'name'          => 'Literary Fiction',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Historical Fiction',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Romance',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Mystery',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Thriller/Suspense',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Crime',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Fantasy',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Science Fiction',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Horror',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Adventure',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Contemporary Fiction',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Dystopian',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Humor',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Young Adult',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Graphic Novels/Comics',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Biography',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'History',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Self-Help',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'True Crime',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Science',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Philosophy',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Chinese Fantasy',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Korean Fantasy',
                'created_at'     => NOW(),
                'updated_at'    => NOW()
            ],
            [
                'name'          => 'Classics',
                'created_at'    => NOW(),
                'updated_at'    => NOW()
            ],
        ];

        $this->genre->insert($genres);
    }
}
