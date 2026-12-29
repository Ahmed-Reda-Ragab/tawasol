<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Site analytics v0 (P3-11, plan §16): one row per website, day (UTC), page and language,
 * with its page views (visits) and the visitors seen there first that day. Counted on the
 * server without cookies; no IP or user agent is ever stored, only these two counters.
 * The unique key is the upsert target, so the same statement works on SQLite and MySQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_daily_stats', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('website_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('page_key', 40);
            $table->string('locale', 5);
            $table->unsignedInteger('visits')->default(0);
            $table->unsignedInteger('unique_visitors')->default(0);

            $table->unique(['website_id', 'date', 'page_key', 'locale']);
            $table->index(['workspace_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_daily_stats');
    }
};
