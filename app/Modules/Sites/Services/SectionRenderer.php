<?php

declare(strict_types=1);

namespace App\Modules\Sites\Services;

use App\Modules\Sites\Contracts\SectionType;
use App\Modules\Sites\DTOs\RenderedSection;
use App\Modules\Sites\DTOs\SiteContext;
use App\Modules\Sites\Models\PageSection;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;

/**
 * Renders stored sections with a theme's trusted Blade views (plan §5.7):
 * (template, type, variant) → resources/views/sites/themes/{template}/sections/{type}/{variant}.blade.php.
 *
 * A section that cannot be rendered safely (unknown type or variant, content newer
 * than the code, or a theme without that view) is skipped and logged, never shown raw.
 */
final class SectionRenderer
{
    public function __construct(
        private readonly SectionRegistry $registry,
        private readonly ViewFactory $views,
    ) {}

    /**
     * The visible sections in their stored order, as one block of HTML.
     *
     * @param  iterable<PageSection>  $sections
     */
    public function renderPage(string $template, iterable $sections, SiteContext $site): HtmlString
    {
        return new HtmlString(implode('', array_map(
            static fn (RenderedSection $section): string => $section->html->toHtml(),
            $this->renderSections($template, $sections, $site),
        )));
    }

    /**
     * The visible sections in their stored order, each drawn separately so a theme
     * layout can arrange them. Sections that cannot be rendered are left out.
     *
     * @param  iterable<PageSection>  $sections
     * @return list<RenderedSection>
     */
    public function renderSections(string $template, iterable $sections, SiteContext $site): array
    {
        $rendered = [];

        foreach ($sections as $section) {
            if (! $section->is_visible) {
                continue;
            }

            $html = $this->render($template, $section, $site);

            if ($html !== null && trim($html->toHtml()) !== '') {
                $rendered[] = new RenderedSection($section->type, $section->type, $html);
            }
        }

        return $rendered;
    }

    public function render(string $template, PageSection $section, SiteContext $site): ?HtmlString
    {
        $type = $this->registry->find($section->type);

        $problem = match (true) {
            preg_match('/^[a-z0-9_-]+$/', $template) !== 1 => 'invalid template',
            ! $type instanceof SectionType => 'unknown type',
            ! in_array($section->variant, $type->variants(), true) => 'unknown variant',
            $section->schema_version > $type->schemaVersion() => 'content newer than its type',
            ! $this->views->exists($this->viewName($template, $section)) => 'template has no view',
            default => null,
        };

        if ($problem !== null) {
            Log::warning('Website section skipped: '.$problem, [
                'section_id' => $section->id,
                'website_id' => $section->website_id,
                'template' => $template,
                'type' => $section->type,
                'variant' => $section->variant,
                'schema_version' => $section->schema_version,
            ]);

            return null;
        }

        $content = $section->contentFor($site->locale->value);

        if ($section->schema_version < $type->schemaVersion()) {
            $content = $type->upgrade($content, $section->schema_version);
        }

        return new HtmlString($this->views->make($this->viewName($template, $section), [
            ...$type->viewData($content, $section->binding, $site),
            'content' => $content,
            'settings' => $section->settings ?? [],
            'anchor' => $section->type,
            'site' => $site,
        ])->render());
    }

    private function viewName(string $template, PageSection $section): string
    {
        return "sites.themes.{$template}.sections.{$section->type}.{$section->variant}";
    }
}
