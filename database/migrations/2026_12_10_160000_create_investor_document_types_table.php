<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Document types become admin-managed data, and documents gain a
     * fiscal-year range (start year + derived end) and a structured
     * period — replacing the hardcoded category enum, the single-year
     * integer and the free-text period label.
     *
     * The old columns stay for now: `year` cannot be mapped to a fiscal
     * year mechanically (a 2026 Q1 is FY 2026–27; a 2025 annual report
     * is FY 2024–25), so Finance reviews each live row once in the new
     * form before the old columns are dropped. `category` maps 1:1 to
     * the seeded type slugs, so `type_id` is backfilled here — the
     * correlated subquery runs on both MySQL and SQLite.
     */
    public function up(): void
    {
        Schema::create('investor_document_types', function (Blueprint $table): void {
            $table->id();

            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            // Which area the type belongs to: investors, governance, or
            // both. The document form groups its type select by scope.
            $table->string('scope', 20)->default('investors');

            // The public page the type's documents list on, or null when
            // the type is not listed on any public page yet. A new type
            // can be linked to an existing page from the type manager —
            // no code change, no deploy.
            $table->string('hub', 32)->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        DB::table('investor_document_types')->insert([
            ['name' => 'Audited financial statements', 'slug' => 'financials', 'description' => 'Financial statements audited by the external auditor.', 'sort_order' => 10, 'is_active' => true, 'scope' => 'investors', 'hub' => 'financials', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Annual report', 'slug' => 'annual-report', 'description' => 'The full yearly report to shareholders.', 'sort_order' => 20, 'is_active' => true, 'scope' => 'investors', 'hub' => 'annual-reports', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'AGM / EGM', 'slug' => 'agm', 'description' => 'Notices and outcomes of annual and extraordinary general meetings.', 'sort_order' => 30, 'is_active' => true, 'scope' => 'investors', 'hub' => 'agm', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Dividend', 'slug' => 'dividend', 'description' => 'Dividend declarations and payment notices.', 'sort_order' => 40, 'is_active' => true, 'scope' => 'investors', 'hub' => 'dividends', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Shareholding pattern', 'slug' => 'shareholding', 'description' => 'Shareholding pattern disclosures.', 'sort_order' => 50, 'is_active' => true, 'scope' => 'investors', 'hub' => 'shareholding', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'IPO', 'slug' => 'ipo', 'description' => 'Initial public offering documents and notices.', 'sort_order' => 60, 'is_active' => true, 'scope' => 'investors', 'hub' => 'ipo', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Disclosure', 'slug' => 'disclosure', 'description' => 'Price-sensitive and other regulatory disclosures.', 'sort_order' => 70, 'is_active' => true, 'scope' => 'investors', 'hub' => 'disclosures', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Policy', 'slug' => 'policy', 'description' => 'Board-approved company policies.', 'sort_order' => 80, 'is_active' => true, 'scope' => 'governance', 'hub' => 'policies', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Code of Conduct', 'slug' => 'code-of-conduct', 'description' => 'Codes of conduct for the board and employees.', 'sort_order' => 90, 'is_active' => true, 'scope' => 'governance', 'hub' => 'code-of-conduct', 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Notice', 'slug' => 'notice', 'description' => 'General notices to shareholders and investors.', 'sort_order' => 100, 'is_active' => true, 'scope' => 'investors', 'hub' => 'disclosures', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::table('investor_documents', function (Blueprint $table): void {
            // Fiscal year as a range: the start year names it, the end is
            // always start + 1 (Bangladesh FY is 1 July–30 June).
            $table->unsignedSmallInteger('fiscal_year_start')->nullable()->after('year');

            // Structured period: q1/q2/q3/q4, half_year, annual — derived
            // from the document type, never typed freehand again.
            $table->string('period_type', 20)->nullable()->after('fiscal_year_start');

            $table->foreignId('type_id')->nullable()->after('category')->constrained('investor_document_types')->nullOnDelete();
        });

        // The old category values are exactly the seeded type slugs, so
        // every live row finds its type. Rows with an unknown category
        // stay untyped (null) for Finance to file by hand.
        DB::statement('update investor_documents set type_id = (select id from investor_document_types where slug = investor_documents.category)');

        Schema::table('investor_documents', function (Blueprint $table): void {
            $table->index(['type_id', 'fiscal_year_start']);
            $table->dropIndex(['category', 'year']);
        });
    }

    public function down(): void
    {
        Schema::table('investor_documents', function (Blueprint $table): void {
            $table->dropIndex(['type_id', 'fiscal_year_start']);
            $table->index(['category', 'year']);
            $table->dropForeign(['type_id']);
            $table->dropColumn(['type_id', 'period_type', 'fiscal_year_start']);
        });

        Schema::dropIfExists('investor_document_types');
    }
};
