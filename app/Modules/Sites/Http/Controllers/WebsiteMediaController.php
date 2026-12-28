<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sites\Actions\DeleteWebsiteImage;
use App\Modules\Sites\Actions\UploadWebsiteImage;
use App\Modules\Sites\Exceptions\ImageInUse;
use App\Modules\Sites\Exceptions\StorageLimitReached;
use App\Modules\Sites\Http\Requests\StoreWebsiteImageRequest;
use App\Modules\Sites\Http\Resources\WebsiteImageResource;
use App\Modules\Sites\Models\Website;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * A website's image library, as JSON for the editor's picker (P1-26).
 *
 * `{media}` is an image uuid, looked up only in this website's library: any other
 * value, including another website's image, is a 404.
 */
class WebsiteMediaController extends Controller
{
    public function index(Website $website): AnonymousResourceCollection
    {
        Gate::authorize('view', $website);

        return WebsiteImageResource::collection($website->libraryImages()->orderByDesc('id')->get());
    }

    public function store(StoreWebsiteImageRequest $request, Website $website, UploadWebsiteImage $upload): JsonResponse
    {
        Gate::authorize('update', $website);

        /** @var UploadedFile $file */
        $file = $request->file('file');

        try {
            $image = $upload->handle($website, $file);
        } catch (StorageLimitReached) {
            throw ValidationException::withMessages(['file' => __('media.validation.storage_full')]);
        }

        return (new WebsiteImageResource($image))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    public function destroy(Website $website, string $media, DeleteWebsiteImage $delete): Response|JsonResponse
    {
        Gate::authorize('update', $website);

        $image = $website->libraryImages()->where('uuid', $media)->firstOrFail();

        try {
            $delete->handle($website, $image);
        } catch (ImageInUse $exception) {
            return response()->json([
                'message' => __($exception->onlyPublished() ? 'media.in_use_published' : 'media.in_use'),
                'used_in' => $exception->usages,
            ], Response::HTTP_CONFLICT);
        }

        return response()->noContent();
    }
}
