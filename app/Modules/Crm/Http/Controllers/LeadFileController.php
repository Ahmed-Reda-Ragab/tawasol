<?php

declare(strict_types=1);

namespace App\Modules\Crm\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Crm\Models\FormSubmission;
use App\Modules\Crm\Models\Lead;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads a file a visitor sent with a lead's form (S27). Only members of the workspace
 * get it, and only through the lead it came with; anything else is a 404. It is always a
 * download, never shown in the page, since a stranger made it.
 */
class LeadFileController extends Controller
{
    public function show(Lead $lead, string $file): StreamedResponse
    {
        Gate::authorize('view', $lead);

        $media = $lead->submission?->getMedia(FormSubmission::FILES)->firstWhere('uuid', $file);

        abort_if($media === null || ! Storage::disk($media->disk)->exists($media->getPathRelativeToRoot()), 404);

        return Storage::disk($media->disk)->download($media->getPathRelativeToRoot(), $media->name, [
            'Content-Type' => $media->mime_type ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
