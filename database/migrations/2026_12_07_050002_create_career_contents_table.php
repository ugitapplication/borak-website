<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admin-editable Careers copy, one row per item: Principles
     * (accordion), Benefits rows (the payslip), and FAQ answers.
     * The tables ship empty — HR writes the copy; a section stays
     * hidden on the public page until at least one active row of its
     * type exists. Nothing here is seeded with invented text.
     */
    public function up(): void
    {
        if (Schema::hasTable('career_contents')) {
            return;
        }

        Schema::create('career_contents', function (Blueprint $table) {
            $table->id();

            // principle | benefit | faq
            $table->string('type', 20);
            // Principle title, benefit line, or FAQ question.
            $table->string('title', 200);
            // Principle text, benefit detail, or FAQ answer.
            $table->longText('body')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_active', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('career_contents');
    }
};
