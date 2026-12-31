<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A project can tell its story as a case study, belong to a category and be featured (S28).
 * Everything is optional, so the projects already there look the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->json('category')->nullable()->after('role');
            $table->json('client_industry')->nullable()->after('category');
            $table->json('problem')->nullable()->after('client_industry');
            $table->json('solution')->nullable()->after('problem');
            $table->json('tools')->nullable()->after('solution');
            $table->json('result')->nullable()->after('tools');
            $table->boolean('is_featured')->default(false)->after('year');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropColumn(['category', 'client_industry', 'problem', 'solution', 'tools', 'result', 'is_featured']);
        });
    }
};
