<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Board committees with their members.
     *
     * Membership is a pivot to published leadership records (Person), so a
     * director's name, role and biography are never duplicated here — the
     * committee page renders the same verified Person rows as
     * /company/leadership. The chair is a single FK so the page can show
     * "Chair: …" without guessing from pivot order.
     */
    public function up(): void
    {
        Schema::create('committees', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 150);
            $table->string('slug', 150)->unique();
            $table->string('type', 32)->index();
            $table->text('charter')->nullable();
            $table->foreignId('chair_person_id')->nullable()->constrained('people')->nullOnDelete();

            $table->unsignedInteger('display_order')->default(0);
            $table->string('publication_status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // Maker-checker, as for investor documents (MakerCheckerGate).
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'published_at']);
            $table->index(['type', 'display_order']);
        });

        Schema::create('committee_person', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('committee_id')->constrained('committees')->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->cascadeOnDelete();

            $table->string('role', 32)->default('member');
            $table->unsignedInteger('display_order')->default(0);
            $table->date('started_on')->nullable();
            $table->date('ended_on')->nullable();

            $table->timestamps();

            $table->unique(['committee_id', 'person_id']);
            $table->index(['person_id', 'display_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('committee_person');
        Schema::dropIfExists('committees');
    }
};
