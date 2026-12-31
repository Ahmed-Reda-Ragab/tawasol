<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Where a lead came from, how urgent it is, and a ready reason for a lost one (S24).
 *
 * Leads that were already there get the source their stored data shows: the directory for a
 * quote request, manual for one added by hand, campaign when the form carried UTM parameters,
 * and the website for the rest. No other column of theirs changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table): void {
            $table->string('source', 20)->default('website')->after('origin');
            $table->string('priority', 10)->default('normal')->after('status');
            $table->string('lost_reason_code', 20)->nullable()->after('currency');

            $table->index(['workspace_id', 'source', 'created_at']);
        });

        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->string('source', 20)->nullable()->after('referrer');
        });

        DB::table('leads')
            ->whereIn('submission_id', static fn (Builder $query): Builder => $query
                ->select('id')
                ->from('form_submissions')
                ->where(static fn (Builder $campaign): Builder => $campaign
                    ->whereNotNull('utm_source')
                    ->orWhereNotNull('utm_medium')
                    ->orWhereNotNull('utm_campaign')
                    ->orWhereNotNull('utm_term')
                    ->orWhereNotNull('utm_content')))
            ->update(['source' => 'campaign']);
        DB::table('leads')->where('form_type', 'quote_request')->update(['source' => 'directory']);
        DB::table('leads')->where('origin', 'manual')->update(['source' => 'manual']);
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropColumn('source');
        });

        Schema::table('leads', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'source', 'created_at']);
            $table->dropColumn(['source', 'priority', 'lost_reason_code']);
        });
    }
};
