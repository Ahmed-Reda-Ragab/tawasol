<?php

declare(strict_types=1);

namespace App\Modules\Content\Providers;

use App\Modules\Content\Contracts\HelpPages;
use App\Modules\Content\Services\HelpCenter;
use App\Modules\Content\Services\MarkdownPages;
use Illuminate\Support\ServiceProvider;

/**
 * Content module: Tawasol's own public content, written in Markdown under resources/content:
 * the help center (P4-12) and the legal pages (P4-11).
 */
class ContentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MarkdownPages::class, static fn (): MarkdownPages => new MarkdownPages(resource_path('content')));
        $this->app->bind(HelpPages::class, HelpCenter::class);
    }
}
