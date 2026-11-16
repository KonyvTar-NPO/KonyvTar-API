<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNotificationRequest;
use App\Http\Resources\NotificationResource;
use App\Models\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $actor = $request->user();

        $query = Notification::query()
            ->with(['borrowing.user', 'borrowing.library', 'borrowing.bookCopy.book']);

        if ($actor->isLibrarian()) {
            $libraryIds = $actor->managedLibraries()->pluck('id');
            $query->whereHas('borrowing', fn (Builder $query) => $query->whereIn('library_id', $libraryIds));
        } elseif (! $actor->isAdmin()) {
            $query->whereHas('borrowing', fn (Builder $query) => $query->where('user_id', $actor->id));
        }

        $query->when($request->filled('status'), fn (Builder $query) => $query->where('status', (string) $request->string('status')));
        $query->when($request->filled('type'), fn (Builder $query) => $query->where('type', (string) $request->string('type')));
        $query->when($request->filled('channel'), fn (Builder $query) => $query->where('channel', (string) $request->string('channel')));
        $query->when($request->filled('borrowing_id'), fn (Builder $query) => $query->where('borrowing_id', (string) $request->string('borrowing_id')));

        return NotificationResource::collection(
            $query->orderByDesc('scheduled_at')->paginate($this->perPage($request))->withQueryString(),
        );
    }

    public function show(Notification $notification): NotificationResource
    {
        $this->authorize('view', $notification->borrowing);

        return new NotificationResource(
            $notification->load(['borrowing.user', 'borrowing.library', 'borrowing.bookCopy.book']),
        );
    }

    public function update(UpdateNotificationRequest $request, Notification $notification): NotificationResource
    {
        $this->authorize('update', $notification->borrowing);

        $notification->update($request->validated());

        return new NotificationResource(
            $notification->fresh(['borrowing.user', 'borrowing.library', 'borrowing.bookCopy.book']),
        );
    }

    public function own(Request $request): AnonymousResourceCollection
    {
        $query = Notification::query()
            ->whereHas('borrowing', fn (Builder $query) => $query->where('user_id', $request->user()->id))
            ->with(['borrowing.user', 'borrowing.library', 'borrowing.bookCopy.book']);

        $query->when($request->filled('status'), fn (Builder $query) => $query->where('status', (string) $request->string('status')));

        return NotificationResource::collection(
            $query->orderByDesc('scheduled_at')->paginate($this->perPage($request))->withQueryString(),
        );
    }
}
