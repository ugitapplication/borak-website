<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The Price Sensitive Information type exists before Borak lists,
     * so Finance only uploads when the time comes — no code change
     * then. The row is inserted here (not only in the seeder) so
     * existing databases get it from `php artisan migrate`; fresh
     * databases get it from InvestorDocumentTypeSeeder, which holds
     * the same row. Re-running the migration is a no-op: the slug is
     * unique and the insert is guarded.
     */
    public function up(): void
    {
        if (DB::table('investor_document_types')->where('slug', 'price-sensitive-information')->exists()) {
            return;
        }

        DB::table('investor_document_types')->insert([
            'name' => 'Price Sensitive Information',
            'slug' => 'price-sensitive-information',
            'description' => 'Price-sensitive information notices published by BORAK.',
            'sort_order' => 65,
            'is_active' => true,
            'scope' => 'investors',
            'hub' => 'price-sensitive',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Remove the type again only when nothing points at it.
     */
    public function down(): void
    {
        $type = DB::table('investor_document_types')->where('slug', 'price-sensitive-information')->first();

        if ($type === null) {
            return;
        }

        if (DB::table('investor_documents')->where('type_id', $type->id)->exists()) {
            return;
        }

        DB::table('investor_document_types')->where('id', $type->id)->delete();
    }
};
