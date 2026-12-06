<?php

namespace Tests\Feature;

use App\Models\Person;
use Database\Seeders\AboutPageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * The About seeder must be safe to re-run on a database that already
 * holds the two leaders under a slightly different name: the office
 * database has Salina Ali rows whose names do not exactly match the
 * seeder's "Mrs Salina Ali", so the old name-only lookup missed them
 * and the insert collided on the unique slug (MySQL 1062, duplicate
 * entry 'mrs-salina-ali-2'). Matching on the slug reuses the row.
 */
class AboutPageSeederIdempotencyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Run the About seeder with every photograph download failing, the
     * graceful path: sections seed without images instead of failing.
     */
    private function seedAboutPage(): void
    {
        Http::fake(['*' => Http::response('Not found', 404)]);

        $this->seed(AboutPageSeeder::class);
    }

    public function test_seeder_reuses_leaders_whose_names_differ_slightly(): void
    {
        // Mirrors the office database: the rows exist, but their stored
        // names carry a full stop the seeder's names do not. Their
        // slugs are the ones the seeder generates from its own names.
        Person::factory()->create(['name' => 'Mrs. Salina Ali']);
        Person::factory()->create(['name' => 'Mr. Mohd. Noor Ali']);

        $this->assertSame('mrs-salina-ali', Person::query()->where('name', 'Mrs. Salina Ali')->firstOrFail()->slug);
        $this->assertSame('mr-mohd-noor-ali', Person::query()->where('name', 'Mr. Mohd. Noor Ali')->firstOrFail()->slug);

        $this->seedAboutPage();
        $this->seedAboutPage();

        $this->assertSame(1, Person::query()->where('slug', 'mrs-salina-ali')->count());
        $this->assertSame(1, Person::query()->where('slug', 'mr-mohd-noor-ali')->count());
        $this->assertSame(2, Person::query()->whereIn('slug', ['mrs-salina-ali', 'mr-mohd-noor-ali'])->count());
    }

    public function test_seeder_is_idempotent_from_scratch(): void
    {
        $this->seedAboutPage();
        $this->seedAboutPage();

        $this->assertSame(1, Person::query()->where('slug', 'mrs-salina-ali')->count());
        $this->assertSame(1, Person::query()->where('slug', 'mr-mohd-noor-ali')->count());
    }
}
