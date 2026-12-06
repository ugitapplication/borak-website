<?php

namespace Tests\Feature\Projects;

use App\Enums\LandAreaUnit;
use App\Enums\ProjectStatus;
use App\Enums\PublicationStatus;
use Tests\TestCase;

class ProjectEnumTest extends TestCase
{
    public function test_project_status_values_are_stable(): void
    {
        $this->assertSame(
            ['upcoming', 'ongoing', 'completed', 'on_hold'],
            array_map(fn (ProjectStatus $status): string => $status->value, ProjectStatus::cases()),
        );
    }

    public function test_publication_status_values_match_the_page_life_cycle_shape(): void
    {
        $this->assertSame(
            ['draft', 'scheduled', 'published', 'changed'],
            array_map(fn (PublicationStatus $status): string => $status->value, PublicationStatus::cases()),
        );
    }

    public function test_land_area_units_are_the_approved_three(): void
    {
        $this->assertSame(
            ['sqft', 'katha', 'acre'],
            array_map(fn (LandAreaUnit $unit): string => $unit->value, LandAreaUnit::cases()),
        );
    }

    public function test_project_status_from_input_accepts_enum_or_exact_string_or_default(): void
    {
        $this->assertSame(ProjectStatus::Ongoing, ProjectStatus::fromInput(ProjectStatus::Ongoing));
        $this->assertSame(ProjectStatus::Ongoing, ProjectStatus::fromInput('ongoing'));
        $this->assertNull(ProjectStatus::fromInput('not-a-status'));
        $this->assertNull(ProjectStatus::fromInput(123));
        $this->assertSame(ProjectStatus::Upcoming, ProjectStatus::fromInput('nope', ProjectStatus::Upcoming));
    }

    public function test_options_are_keyed_by_value(): void
    {
        $this->assertSame(
            ['upcoming' => 'Upcoming', 'ongoing' => 'Ongoing', 'completed' => 'Completed', 'on_hold' => 'On Hold'],
            ProjectStatus::options(),
        );

        $this->assertSame(
            ['draft' => 'Draft', 'scheduled' => 'Scheduled', 'published' => 'Published'],
            PublicationStatus::options(),
        );

        $this->assertSame(
            ['sqft' => 'Square feet', 'katha' => 'Katha', 'acre' => 'Acre'],
            LandAreaUnit::options(),
        );
    }
}
