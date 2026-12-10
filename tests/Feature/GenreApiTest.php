<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Genre;
use Database\Seeders\GenreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_genres_can_be_listed_and_books_filtered_by_genre_id(): void
    {
        $genre = Genre::factory()->create(['genre' => 'Regény']);
        $book = Book::factory()->create();
        $book->genres()->sync([$genre->id]);
        Book::factory()->create();

        $this->getJson('/api/v1/genres')
            ->assertOk()
            ->assertJsonFragment(['id' => $genre->id, 'genre' => 'Regény', 'books_count' => 1]);

        $this->getJson('/api/v1/books?genre_id='.$genre->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isbn', $book->isbn)
            ->assertJsonPath('data.0.genres.0.id', $genre->id)
            ->assertJsonPath('data.0.genres.0.genre', 'Regény')
            ->assertJsonMissingPath('data.0.genre');
    }

    public function test_default_genres_are_seeded_without_creating_books(): void
    {
        $this->seed(GenreSeeder::class);

        $this->assertDatabaseCount('genres', 6);
        $this->assertDatabaseCount('books', 0);
    }
}
