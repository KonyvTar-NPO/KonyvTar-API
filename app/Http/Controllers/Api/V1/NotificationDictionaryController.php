<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateNotificationDictionaryRequest;
use App\Http\Resources\NotificationDictionaryResource;
use App\Models\NotificationDictionary;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationDictionaryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return NotificationDictionaryResource::collection(
            NotificationDictionary::query()->withCount('notifications')->orderBy('type')->get(),
        );
    }

    public function show(NotificationDictionary $dictionary): JsonResource
    {
        return new NotificationDictionaryResource($dictionary->loadCount('notifications'));
    }

    public function update(UpdateNotificationDictionaryRequest $request, NotificationDictionary $dictionary): NotificationDictionaryResource
    {
        $dictionary->update($request->validated());

        return new NotificationDictionaryResource($dictionary->fresh()->loadCount('notifications'));
    }
}
