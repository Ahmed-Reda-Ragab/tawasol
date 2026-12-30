<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Invite a colleague": each workspace's link, who joined through it, and the plan days
 * Billing owes a workspace. A colleague's row outlives the inviter's workspace, so the
 * colleague keeps their own reward. The waitlist remembers the link's code until its
 * person is let in.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invite_links', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('code', 12)->unique();
            $table->timestamps();
        });

        Schema::create('invited_colleagues', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('inviter_workspace_id')->nullable()->constrained('workspaces')->nullOnDelete();
            $table->foreignUlid('joined_workspace_id')->unique()->constrained('workspaces')->cascadeOnDelete();
            $table->timestamp('rewarded_at')->nullable();
            $table->timestamp('inviter_rewarded_at')->nullable();
            $table->timestamps();

            $table->index(['inviter_workspace_id', 'inviter_rewarded_at'], 'invited_colleagues_inviter_index');
        });

        Schema::create('plan_credits', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('days');
            $table->string('source', 40);
            $table->string('source_key', 64);
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'source', 'source_key']);
            $table->index(['applied_at', 'workspace_id']);
        });

        Schema::table('waitlist_entries', function (Blueprint $table): void {
            $table->string('colleague_code', 12)->nullable()->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('waitlist_entries', function (Blueprint $table): void {
            $table->dropColumn('colleague_code');
        });

        Schema::dropIfExists('plan_credits');
        Schema::dropIfExists('invited_colleagues');
        Schema::dropIfExists('invite_links');
    }
};
