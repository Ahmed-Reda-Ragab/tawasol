<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Services as packages (S25): what is included, one item per line in each language, the days
 * it takes, and optional add-ons with a price. A submission and its lead keep a copy of the
 * package as it was when it was asked for.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            $table->json('features')->nullable()->after('description');
            $table->unsignedSmallInteger('delivery_days')->nullable()->after('currency');
        });

        Schema::create('service_addons', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('service_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->unsignedBigInteger('price_amount');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['service_id', 'sort_order']);
        });

        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->json('package')->nullable()->after('service_id');
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->json('package')->nullable()->after('service_id');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->dropColumn('package');
        });

        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropColumn('package');
        });

        Schema::dropIfExists('service_addons');

        Schema::table('services', function (Blueprint $table): void {
            $table->dropColumn(['features', 'delivery_days']);
        });
    }
};
