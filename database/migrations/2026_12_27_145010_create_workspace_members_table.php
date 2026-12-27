<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who may enter a workspace. Owner only in the MVP; the table exists so
     * teams need no change to ownership logic later (plan §4.1).
     */
    public function up(): void
    {
        Schema::create('workspace_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->timestamps();

            // workspace_id lookups use this; user_id lookups use the foreign key's index.
            $table->unique(['workspace_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspace_members');
    }
};
