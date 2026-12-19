<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The reply history for an enquiry (P0 inbox work).
     *
     * A reply is written here first, then emailed to the visitor: the row
     * is the record of what the sales team said, when, and by whom, so the
     * conversation survives whatever happens to the mail. `sent_at` is set
     * only when the mail was accepted; `email_error` records a failure so
     * the reply can be retried from the conversation instead of being
     * retyped. There is no inbound side: visitor replies arrive in the
     * sales mailbox (the reply mail carries the enquiry inbox as its
     * reply-to), not back into this table.
     */
    public function up(): void
    {
        Schema::create('enquiry_replies', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('enquiry_id')->constrained('enquiries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 255);
            $table->text('body');
            $table->timestamp('sent_at')->nullable();
            $table->text('email_error')->nullable();

            $table->timestamps();

            $table->index('enquiry_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_replies');
    }
};
