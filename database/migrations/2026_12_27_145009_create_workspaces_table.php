<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The business container every customer record belongs to (plan §4.1, §11.3).
     */
    public function up(): void
    {
        Schema::create('workspaces', function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->foreignId('owner_id')->constrained('users');
            $table->string('name');
            $table->string('default_locale', 5)->default('ar');
            $table->string('timezone', 64)->default('Africa/Cairo');
            $table->char('country', 2)->default('EG');
            $table->char('currency', 3)->default('EGP');
            $table->json('settings')->nullable();
            $table->unsignedInteger('content_version')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workspaces');
    }
};
