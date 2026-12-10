<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use App\Exceptions\SyncConflict;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Borrowing;
use App\Models\Library;
use App\Models\SyncCommand;
use App\Models\User;
use App\Services\BorrowingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SyncController extends Controller
{
    public function __invoke(Request $request, BorrowingService $borrowings): JsonResponse
    {
        if (app()->environment('production') && ! $request->isSecure()) {
            abort(400, 'HTTPS is required for synchronization.');
        }
        if (strlen($request->getContent()) > 1_048_576) {
            return response()->json(['message' => 'The sync batch may not exceed 1 MiB.'], 413);
        }
        $input = Validator::make($request->all(), [
            'commands' => ['required', 'array', 'max:100'],
            'commands.*' => ['required', 'array'],
        ])->validate();
        $commands = array_map(static fn (array $command): array => [
            'command_id' => $command['command_id'] ?? $command['id'] ?? null,
            'type' => $command['type'] ?? null,
            'target' => $command['target'] ?? null,
            'payload' => $command['payload'] ?? $command['data'] ?? [],
            'expected_version' => $command['expected_version'] ?? null,
        ], $input['commands']);
        $validated = Validator::make(['commands' => $commands], [
            'commands' => ['required', 'array', 'max:100'],
            'commands.*.command_id' => ['required', 'uuid'],
            'commands.*.type' => ['required', 'string', 'max:40'],
            'commands.*.target' => ['nullable', 'string', 'max:50'],
            'commands.*.payload' => ['required', 'array'],
            'commands.*.expected_version' => ['nullable', 'integer', 'min:1'],
        ])->validate();
        foreach ($commands as $index => $command) {
            if (strlen(json_encode($command['payload'], JSON_THROW_ON_ERROR)) > 65_536) {
                throw ValidationException::withMessages(["commands.$index.payload" => 'The command payload may not exceed 64 KiB.']);
            }
        }

        $results = [];
        foreach ($validated['commands'] as $command) {
            $payloadHash = hash('sha256', json_encode([$command['type'], $command['target'], $command['payload'], $command['expected_version']], JSON_THROW_ON_ERROR));
            $results[] = DB::transaction(function () use ($command, $payloadHash, $request, $borrowings): array {
                User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
                $prior = SyncCommand::where('user_id', $request->user()->id)->where('command_id', $command['command_id'])->lockForUpdate()->first();
                if ($prior) {
                    return $prior->payload_hash === $payloadHash
                        ? ['command_id' => $command['command_id'], 'success' => $prior->processing_status === 'succeeded', 'status' => $prior->processing_status, 'result' => $prior->response, 'replayed' => true]
                        : ['command_id' => $command['command_id'], 'success' => false, 'status' => 'conflict', 'result' => ['error' => 'command_id_reused'], 'replayed' => false];
                }

                $record = SyncCommand::create(['user_id' => $request->user()->id, 'command_id' => $command['command_id'], 'command_type' => $command['type'], 'payload_hash' => $payloadHash, 'processing_status' => 'processing']);
                try {
                    $result = $this->apply($command, $request, $borrowings);
                    $status = 'succeeded';
                } catch (ValidationException $exception) {
                    $status = 'failed';
                    $result = ['errors' => $exception->errors()];
                } catch (SyncConflict $exception) {
                    $status = 'conflict';
                    $result = ['error' => 'stale_record', 'current_version' => $exception->currentVersion];
                } catch (AuthorizationException) {
                    $status = 'failed';
                    $result = ['error' => 'forbidden'];
                } catch (ModelNotFoundException) {
                    $status = 'conflict';
                    $result = ['error' => 'record_missing'];
                }

                $record->update(['processing_status' => $status, 'response' => $result]);

                return ['command_id' => $command['command_id'], 'success' => $status === 'succeeded', 'status' => $status, 'result' => $result, 'replayed' => false];
            }, attempts: 3);
        }

        return response()->json(['results' => $results, 'refresh' => ['GET /api/v1/books', 'GET /api/v1/book-copies', 'GET /api/v1/borrowings', 'GET /api/v1/users']]);
    }

    private function apply(array $command, Request $request, BorrowingService $borrowings): array
    {
        $data = $command['payload'];
        if (! in_array($command['type'], ['book.update', 'copy.update', 'borrowing.update', 'borrowing.return', 'borrowing.delete'], true)) {
            if ($command['type'] !== 'borrowing.create') {
                throw ValidationException::withMessages(['type' => 'The command type is not supported.']);
            }
        } else {
            $model = match ($command['type']) {
                'book.update' => Book::lockForUpdate()->findOrFail($command['target'] ?? ''),
                'copy.update' => BookCopy::lockForUpdate()->findOrFail($command['target'] ?? ''),
                default => Borrowing::lockForUpdate()->findOrFail($command['target'] ?? ''),
            };
            Gate::forUser($request->user())->authorize(match ($command['type']) {
                'book.update' => 'update',
                'copy.update' => 'update',
                'borrowing.update' => 'update',
                'borrowing.return' => 'returnBook',
                'borrowing.delete' => 'delete',
            }, $model);
            if ($command['expected_version'] === null) {
                throw ValidationException::withMessages(['expected_version' => 'The cached record version is required.']);
            }
            if ((int) $model->sync_version !== (int) $command['expected_version']) {
                throw new SyncConflict((int) $model->sync_version);
            }
        }
        $actor = $request->user();

        return match ($command['type']) {
            'book.update' => $this->updateBook($command['target'] ?? '', $data, $actor),
            'copy.update' => $this->updateCopy($command['target'] ?? '', $data, $actor),
            'borrowing.create' => $this->createBorrowing($data, $actor, $borrowings),
            'borrowing.update' => $this->updateBorrowing($command['target'] ?? '', $data, $actor),
            'borrowing.return' => $this->returnBorrowing($command['target'] ?? '', $data, $actor, $borrowings),
            'borrowing.delete' => $this->deleteBorrowing($command['target'] ?? '', $actor, $borrowings),
            default => throw ValidationException::withMessages(['type' => 'The command type is not supported.']),
        };
    }

    private function updateBook(string $isbn, array $data, User $actor): array
    {
        $book = Book::findOrFail($isbn);
        Gate::forUser($actor)->authorize('update', $book);
        $data = Validator::make($data, ['isbn' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('books')->ignore($book)], 'title' => ['sometimes', 'required', 'string', 'max:500'], 'author_id' => ['sometimes', 'nullable', 'integer', 'exists:authors,id'], 'author_ids' => ['sometimes', 'nullable', 'array'], 'author_ids.*' => ['integer', 'exists:authors,id'], 'publisher_id' => ['sometimes', 'nullable', 'integer', 'exists:publishers,id'], 'genre_id' => ['sometimes', 'nullable', 'integer', 'exists:genres,id'], 'genre_ids' => ['sometimes', 'nullable', 'array'], 'genre_ids.*' => ['integer', 'exists:genres,id'], 'publication_year' => ['sometimes', 'nullable', 'integer', 'min:1000', 'max:'.(now()->year + 1)]])->validate();
        $authors = $data['author_ids'] ?? null;
        $genres = $data['genre_ids'] ?? (array_key_exists('genre_id', $data) ? [$data['genre_id']] : null);
        unset($data['author_ids']);
        unset($data['genre_id'], $data['genre_ids']);
        if ($authors !== null) {
            $data['author_id'] = $authors[0] ?? null;
        }
        $book->update($data);
        if ($authors !== null) {
            $book->authors()->sync($authors);
        } elseif (isset($data['author_id'])) {
            $book->authors()->syncWithoutDetaching([$data['author_id']]);
        }
        if ($genres !== null) {
            $book->genres()->sync($genres);
        }

        return ['data' => $book->fresh()->load(['author', 'publisher', 'genres', 'authors'])->toArray()];
    }

    private function updateCopy(string $code, array $data, User $actor): array
    {
        $copy = BookCopy::findOrFail($code);
        Gate::forUser($actor)->authorize('update', $copy);
        $data = Validator::make($data, ['inventory_code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('book_copies')->ignore($copy)], 'isbn' => ['sometimes', 'required', 'string', 'max:20', 'exists:books,isbn'], 'library_id' => ['sometimes', 'required', 'integer', 'exists:libraries,id'], 'book_condition' => ['sometimes', 'required', Rule::enum(BookCondition::class)], 'book_status' => ['sometimes', 'required', Rule::enum(BookStatus::class)]])->validate();
        if (isset($data['library_id']) && $data['library_id'] !== $copy->library_id) {
            Gate::forUser($actor)->authorize('create', [BookCopy::class, Library::findOrFail($data['library_id'])]);
            if ($copy->borrowings()->open()->exists()) {
                throw ValidationException::withMessages(['library_id' => 'A copy with an open borrowing cannot be moved.']);
            }
        }
        if (isset($data['inventory_code']) && $data['inventory_code'] !== $copy->inventory_code && $copy->borrowings()->exists()) {
            throw ValidationException::withMessages(['inventory_code' => 'Copy with borrowing history cannot be renamed.']);
        }
        $copy->update($data);

        return ['data' => $copy->fresh()->load(['book', 'library'])->toArray()];
    }

    private function createBorrowing(array $data, User $actor, BorrowingService $service): array
    {
        $data = Validator::make($data, ['inventory_code' => ['required', 'string', 'max:50', 'exists:book_copies,inventory_code'], 'user_id' => ['nullable', 'uuid', 'exists:users,id'], 'borrowed_at' => ['nullable', 'date'], 'due_date' => ['nullable', 'date'], 'notify_by_email' => ['nullable', 'boolean']])->validate();
        $copy = BookCopy::with('library')->findOrFail($data['inventory_code']);
        if ($actor->isStaff() && ! $actor->managesLibrary($copy->library_id)) {
            throw new AuthorizationException;
        }

        return ['data' => $service->create($data, $actor)->toArray()];
    }

    private function updateBorrowing(string $id, array $data, User $actor): array
    {
        $borrowing = Borrowing::findOrFail($id);
        Gate::forUser($actor)->authorize('update', $borrowing);
        $data = Validator::make($data, ['due_date' => ['sometimes', 'required', 'date'], 'notify_by_email' => ['sometimes', 'required', 'boolean']])->validate();
        if (isset($data['due_date']) && Carbon::parse($data['due_date'])->startOfDay()->lessThan($borrowing->borrowed_at)) {
            throw ValidationException::withMessages(['due_date' => 'The due date must be after or equal to the borrowing date.']);
        }
        $borrowing->update($data);

        return ['data' => $borrowing->fresh()->toArray()];
    }

    private function returnBorrowing(string $id, array $data, User $actor, BorrowingService $service): array
    {
        $borrowing = Borrowing::findOrFail($id);
        Gate::forUser($actor)->authorize('returnBook', $borrowing);
        $data = Validator::make($data, ['returned_at' => ['nullable', 'date', 'before_or_equal:today'], 'book_condition' => ['nullable', Rule::enum(BookCondition::class)]])->validate();

        return ['data' => $service->returnBook($borrowing, $data)->toArray()];
    }

    private function deleteBorrowing(string $id, User $actor, BorrowingService $service): array
    {
        $borrowing = Borrowing::findOrFail($id);
        Gate::forUser($actor)->authorize('delete', $borrowing);
        $service->delete($borrowing);

        return ['deleted' => true];
    }
}
