<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extend the review audit trail so self-approval decisions are
     * attributable and accountable: whether the reviewer was also the
     * revision's author, and under which authority (combined create/approve
     * permissions or Super Admin) the self-approval was permitted.
     */
    public function up(): void
    {
        Schema::table('content_reviews', function (Blueprint $table): void {
            $table->boolean('self_approval')->default(false)->after('decision');
            $table->string('approval_authority')->nullable()->after('self_approval');
        });
    }

    public function down(): void
    {
        Schema::table('content_reviews', function (Blueprint $table): void {
            $table->dropColumn(['self_approval', 'approval_authority']);
        });
    }
};
