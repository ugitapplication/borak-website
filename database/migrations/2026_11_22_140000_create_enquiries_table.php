<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The enquiry inbox (Phase 2).
     *
     * Every public enquiry — from a project page or the contact page — is
     * stored here first. The admin inbox is the source of truth: an email
     * notification is a best-effort copy, never the record itself. If the
     * email fails, the enquiry is still stored and the failure is recorded
     * in `email_error` so it can be followed up from admin.
     *
     * No prices, project specs or statuses are stored here — only what the
     * visitor typed, plus the project and page the enquiry came from.
     */
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 100);
            $table->string('phone', 30);
            $table->string('email', 255)->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('purpose', 20)->default('enquire');
            $table->text('message');
            $table->string('source_page', 255)->nullable();
            $table->string('status', 20)->default('new');
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->text('email_error')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index('project_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};
