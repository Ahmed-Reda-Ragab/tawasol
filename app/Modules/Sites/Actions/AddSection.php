<?php

declare(strict_types=1);

namespace App\Modules\Sites\Actions;

use App\Enums\Locale;
use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\Models\PageSection;
use App\Modules\Sites\Models\Website;
use App\Modules\Sites\Models\WebsitePage;
use App\Modules\Sites\Services\SectionForm;
use App\Modules\Sites\Services\SectionHistory;
use App\Modules\Sites\Services\SectionOrder;
use Illuminate\Support\Facades\DB;

/**
 * Adds a section to a website's page (P1-07): the type's starting content in every
 * website language, placed right after another section or at the end. The editor can
 * undo it (SectionHistory).
 */
final class AddSection
{
    public function __construct(
        private readonly SectionOrder $order,
        private readonly SectionForm $form,
        private readonly SectionHistory $history,
    ) {}

    /**
     * @param  string  $variant  one of the type's variants (validated by the caller)
     * @param  PageSection|null  $after  a section of this website; null adds at the end of the home page
     */
    public function handle(Website $website, SectionType $type, string $variant, ?PageSection $after = null): PageSection
    {
        return DB::transaction(function () use ($website, $type, $variant, $after): PageSection {
            $pageId = $after->page_id ?? $this->homePage($website)->id;
            $ids = $this->order->ids($pageId);
            $locales = $website->languages();

            $section = new PageSection([
                'type' => $type->key(),
                'variant' => $variant,
                'schema_version' => $type->schemaVersion(),
                'content' => $this->form->sanitize($type, collect($locales)->mapWithKeys(static fn (Locale $locale): array => [
                    $locale->value => $type->defaults($locale, $website->preset_key),
                ])->all(), $locales),
                'binding' => $type->defaultBinding(),
                'is_visible' => true,
                'sort_order' => (count($ids) + 1) * SectionOrder::STEP,
            ]);
            $section->website_id = $website->id;
            $section->page_id = $pageId;
            $section->save();

            $this->order->save($this->order->insertAfter($ids, $section->id, $after?->id));
            $this->history->rememberAddition($section, $ids);

            return $section->refresh();
        });
    }

    /**
     * The page new sections go to. The MVP has one page (D9); a website without it gets it back.
     */
    private function homePage(Website $website): WebsitePage
    {
        $page = $website->pages()->first();

        if ($page !== null) {
            return $page;
        }

        return $website->pages()->create([
            'key' => WebsitePage::HOME,
            'title' => collect($website->languages())->mapWithKeys(static fn (Locale $locale): array => [
                $locale->value => __('websites.pages.home', [], $locale->value),
            ])->all(),
            'sort_order' => 0,
        ]);
    }
}
