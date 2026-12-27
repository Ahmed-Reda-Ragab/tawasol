<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Localization\LocalizedFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

class UiKitController extends Controller
{
    private const int SAMPLE_LEADS_PER_PAGE = 5;

    /**
     * Every shared component on one page, in the current language, to check
     * states and right-to-left/left-to-right layout by eye (P0-08).
     *
     * Exists only on local machines and in tests: everywhere else it is a 404.
     */
    public function __invoke(Request $request, Factory $views): View
    {
        abort_unless(app()->environment(['local', 'testing']), 404);

        $request->session()->now('status', __('uikit.flash.success'));
        $request->session()->now('error', __('uikit.flash.error'));

        // Components read $errors from shared view data, not from the page's variables.
        $views->share('errors', $this->sampleErrors());

        return $views->make('ui-kit', [
            'leads' => $this->sampleLeads($request),
            'format' => LocalizedFormatter::current(),
            'now' => CarbonImmutable::now(),
        ]);
    }

    /**
     * Validation errors for the fields that show the error state.
     */
    private function sampleErrors(): ViewErrorBag
    {
        return (new ViewErrorBag)->put('default', new MessageBag([
            'contact_email' => __('validation.email', ['attribute' => __('validation.attributes.email')]),
            'headline.en' => __('validation.required', ['attribute' => __('uikit.fields.headline')]),
        ]));
    }

    /**
     * A page of made-up leads. Names and services are what visitors type, so they
     * mix Arabic and Latin script on purpose.
     *
     * @return LengthAwarePaginator<int, array{name: string, service: string, status: string, value: int, received_at: CarbonImmutable}>
     */
    private function sampleLeads(Request $request): LengthAwarePaginator
    {
        $names = ['منى السيد', 'Karim Adel', 'سارة محمود', 'Omar Hassan', 'نور الدين علي', 'Laila Farouk', 'أحمد سمير'];
        $services = ['استشارة قانونية', 'Website design', 'مراجعة حسابات', 'Career coaching'];
        $statuses = ['new', 'contacted', 'won', 'lost'];

        $leads = collect(range(0, 22))->map(static fn (int $index): array => [
            'name' => $names[$index % count($names)],
            'service' => $services[$index % count($services)],
            'status' => $statuses[$index % count($statuses)],
            'value' => (150 + 75 * ($index % 9)) * 100,
            'received_at' => CarbonImmutable::now()->subMinutes(7 + $index * 311),
        ]);

        $page = LengthAwarePaginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $leads->forPage($page, self::SAMPLE_LEADS_PER_PAGE)->values(),
            $leads->count(),
            self::SAMPLE_LEADS_PER_PAGE,
            $page,
            ['path' => $request->url()],
        );
    }
}
