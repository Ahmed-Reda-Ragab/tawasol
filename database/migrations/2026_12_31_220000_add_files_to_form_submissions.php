<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Files sent with a form (S27) are media of the submission; files_issue says why some of
 * them were not kept. The index serves the leads' form filter and the export of one form.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->string('files_issue', 20)->nullable()->after('answers');
            $table->index(['workspace_id', 'section_id']);
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $table): void {
            $table->dropIndex(['workspace_id', 'section_id']);
            $table->dropColumn('files_issue');
        });
    }
};
