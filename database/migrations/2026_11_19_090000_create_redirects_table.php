<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();

            // Normalised, root-relative request path (leading slash, no
            // query string, no trailing slash except the root).
            $table->string('source_path', 255)->unique();
            $table->string('target_url', 2048)->nullable();

            // 301 permanent, 302 temporary, 410 gone.
            $table->unsignedSmallInteger('status_code')->default(301);

            $table->boolean('is_active')->default(true);
            $table->string('note', 255)->nullable();

            // Operational visibility only — this is not an audit trail of
            // individual requests, just volume and recency.
            $table->unsignedBigInteger('hit_count')->default(0);
            $table->timestamp('last_hit_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['is_active', 'status_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
