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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A website's image library, as JSON for the editor's picker (P1-26).
 *
 * `{media}` is an image uuid, looked up only in this website's library: any other
 * value, including another website's image, is a 404.
 *
 * show is the owner's view of one image while its conversions wait in the queue (P2-03):
 * the requested size once it exists, else the original, streamed from the private disk
 * to the signed-in owner only, never cached by a shared cache.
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

        return (new WebsiteImageResource($image->refresh()))->response()->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * ?size= is thumb, md or lg (md by default).
     */
    public function show(Request $request, Website $website, string $media): RedirectResponse|StreamedResponse
    {
        Gate::authorize('view', $website);

        $image = $website->libraryImages()->where('uuid', $media)->firstOrFail();
        $size = $request->string('size')->toString();
        $size = array_key_exists($size, Website::IMAGE_WIDTHS) ? $size : 'md';

        if ($image->hasGeneratedConversion($size)) {
            return redirect()->away($image->getUrl($size));
        }

        return Storage::disk($image->disk)->response($image->getPathRelativeToRoot(), 'file.'.$image->extension, [
            'Content-Type' => (string) $image->mime_type,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ], 'inline');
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
