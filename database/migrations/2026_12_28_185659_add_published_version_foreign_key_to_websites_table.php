<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * websites.published_version_id points at the version the public site serves (P1-09).
 * The column exists since the websites table; this adds its foreign key.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->foreign('published_version_id')->references('id')->on('website_versions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table): void {
            $table->dropForeign(['published_version_id']);
        });
    }
};
