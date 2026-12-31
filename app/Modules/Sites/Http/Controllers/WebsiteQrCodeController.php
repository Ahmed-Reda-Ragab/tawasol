<?php

declare(strict_types=1);

namespace App\Modules\Sites\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Analytics\Contracts\ProductEvents;
use App\Modules\Sites\DTOs\VisitSource;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Services\QrCodes;
use App\Modules\Sites\Services\SiteAddress;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The share kit's QR code (P2-13) as a download: ?format=svg (the default) or png. It holds
 * the website's public address, marked so its leads say they came from the code, so it exists only while the website is online; otherwise,
 * and for an unknown format, the answer is 404. Each download records share_kit_used.
 */
class WebsiteQrCodeController extends Controller
{
    /**
     * @var array<string, string> format => content type
     */
    public const array FORMATS = ['svg' => 'image/svg+xml', 'png' => 'image/png'];

    public function show(Request $request, Website $website, QrCodes $codes, ProductEvents $events): Response
    {
        Gate::authorize('view', $website);

        $format = $request->string('format', 'svg')->toString();

        abort_unless($website->isLive() && array_key_exists($format, self::FORMATS), 404);

        $url = VisitSource::mark(SiteAddress::url($website->slug), VisitSource::QR);

        $events->record(ProductEvents::SHARE_KIT_USED, ['website_id' => $website->id, 'action' => 'qr_download', 'format' => $format]);

        return response($format === 'png' ? $codes->png($url) : $codes->svg($url), 200, [
            'Content-Type' => self::FORMATS[$format],
            'Content-Disposition' => 'attachment; filename="'.$website->slug.'-qr.'.$format.'"',
            'Content-Security-Policy' => "default-src 'none'",
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
