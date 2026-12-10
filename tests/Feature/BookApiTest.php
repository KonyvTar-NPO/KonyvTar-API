<?php

namespace Tests\Feature;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Genre;
use App\Models\Library;
use App\Models\Publisher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_catalog_is_publicly_listed(): void
    {
        $book = Book::factory()->create(['title' => 'Egri csillagok']);

        $this->getJson('/api/v1/books')
            ->assertOk()
            ->assertJsonPath('data.0.isbn', $book->isbn)
            ->assertJsonPath('data.0.title', 'Egri csillagok')
            ->assertJsonStructure([
                'data' => [['isbn', 'title', 'authors', 'genres', 'publisher', 'copies_count', 'available_copies_count']],
                'links',
                'meta',
            ]);
    }

    public function test_books_can_be_searched_and_filtered(): void
    {
        $author = Author::factory()->create();
        $matching = Book::factory()->create(['title' => 'Abigél']);
        $matching->authors()->sync([$author->id]);
        Book::factory()->create(['title' => 'Tüskevár']);

        $this->getJson('/api/v1/books?search=Abig&author_id='.$author->id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.isbn', $matching->isbn);
    }

    public function test_a_single_book_can_be_loaded_by_isbn(): void
    {
        $copy = BookCopy::factory()->create();

        $this->getJson('/api/v1/books/'.$copy->isbn)
            ->assertOk()
            ->assertJsonPath('data.isbn', $copy->isbn)
            ->assertJsonCount(1, 'data.copies');
    }

    public function test_staff_can_create_update_and_delete_a_book(): void
    {
        Sanctum::actingAs(User::factory()->librarian()->create());

        $publisher = Publisher::factory()->create();
        $genre = Genre::factory()->create(['genre' => 'Regény']);

        $created = $this->postJson('/api/v1/books', [
            'isbn' => '9789631000019',
            'title' => 'Új könyv',
            'publisher_id' => $publisher->id,
            'publication_year' => 2024,
            'genre_ids' => [$genre->id],
        ])->assertCreated()
            ->assertJsonPath('data.title', 'Új könyv')
            ->assertJsonPath('data.genres.0.id', $genre->id)
            ->assertJsonPath('data.genres.0.genre', 'Regény')
            ->assertJsonMissingPath('data.genre');

        $this->assertDatabaseHas('books', ['isbn' => '9789631000019']);

        $this->patchJson('/api/v1/books/9789631000019', [
            'title' => 'Módosított cím',
        ])->assertOk()
            ->assertJsonPath('data.title', 'Módosított cím');

        $this->deleteJson('/api/v1/books/9789631000019')->assertNoContent();

        $this->assertDatabaseMissing('books', ['isbn' => '9789631000019']);
        $this->assertNotNull($created);
    }

    public function test_a_book_with_copies_cannot_be_deleted(): void
    {
        $copy = BookCopy::factory()->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson('/api/v1/books/'.$copy->isbn)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('book');
    }

    public function test_regular_readers_cannot_manage_the_catalog(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/v1/authors', ['name' => 'Szerző'])
            ->assertForbidden();

        $this->postJson('/api/v1/publishers', ['name' => 'Kiadó'])
            ->assertForbidden();

        $this->postJson('/api/v1/books', [
            'isbn' => '9789631000026',
            'title' => 'Tiltott könyv',
        ])->assertForbidden();
    }

    public function test_libraries_can_be_loaded_by_id(): void
    {
        $library = Library::factory()->create();

        $this->getJson('/api/v1/libraries/'.$library->id)
            ->assertOk()
            ->assertJsonPath('data.id', $library->id);
    }
}
