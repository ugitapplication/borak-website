<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->enum('status', ['draft', 'scheduled', 'published'])
                ->default('draft')
                ->change();
        });
    }

    public function down(): void
    {
        DB::table('pages')
            ->where('status', 'scheduled')
            ->update(['status' => 'draft', 'published_at' => null]);

        Schema::table('pages', function (Blueprint $table): void {
            $table->enum('status', ['draft', 'published'])
                ->default('draft')
                ->change();
        });
    }
};
