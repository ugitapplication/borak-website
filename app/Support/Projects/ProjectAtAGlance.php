<?php

namespace App\Support\Projects;

use App\Models\Project;

/**
 * The "At A Glance" panel for a project detail page (Phase 2, Navana
 * pattern with bti specs).
 *
 * Every row comes from a stored project field or from the admin-entered
 * specifications JSON — nothing is invented. "Unit size", "Space Size"
 * and "Road size" have dedicated columns now; the specifications
 * repeater is only read as a fallback, so projects entered before the
 * dedicated fields keep showing their values (an admin adds an item
 * labelled exactly "Unit size", "Space size" or "Road size" and it
 * appears here).
 *
 * Land area in katha is a conversion of the stored land area
 * (1 katha = 720 sq ft; 1 acre = 60.5 katha, approximate) and is labelled
 * as approximate when the stored unit is not already katha.
 */
final class ProjectAtAGlance
{
    /**
     * @return list<array{label: string, value: string}>
     */
    public static function forProject(Project $project): array
    {
        $specifications = ProjectSpecifications::forDisplay($project->specifications);

        $rows = [
            'Type' => $project->category?->name,
            'Present Status' => $project->project_status->label(),
            'Total units' => $project->total_units !== null ? (string) $project->total_units : null,
            'Unit Size' => self::unitSize($project)
                ?? self::specificationValue($specifications, 'Unit size'),
            'Space Size' => self::spaceSize($project)
                ?? self::specificationValue($specifications, 'Space size'),
            'Floors' => $project->floor_label
                ?? ($project->floor_count !== null ? (string) $project->floor_count : null),
            'Basement' => $project->basement_count !== null
                ? ($project->basement_count === 0 ? 'None' : (string) $project->basement_count)
                : null,
            'Road Size' => self::roadSize($project)
                ?? self::specificationValue($specifications, 'Road size'),
            'Land Size' => $project->land_area_value !== null && $project->land_area_unit !== null
                ? trim((string) $project->land_area_value).' '.$project->land_area_unit->label()
                : null,
            'Land Area in Katha' => self::landAreaInKatha($project),
            'RAJUK Approval' => $project->rajuk_approval_ref,
        ];

        $result = [];

        foreach ($rows as $label => $value) {
            if (filled($value)) {
                $result[] = ['label' => $label, 'value' => (string) $value];
            }
        }

        return $result;
    }

    /**
     * Specification labels superseded by this project's dedicated columns.
     * A same-labelled item left in the specifications JSON is stale: the
     * canonical row renders from At-a-Glance, so the public page drops
     * the stored item (stored data is untouched; the admin infolist
     * still shows it).
     *
     * @return list<string> Lowercased labels.
     */
    public static function supersededSpecLabels(Project $project): array
    {
        $labels = [];

        if ($project->unit_size_value !== null) {
            $labels[] = 'unit size';
        }

        if ($project->space_size_min_value !== null) {
            $labels[] = 'space size';
        }

        if ($project->road_size_value !== null) {
            $labels[] = 'road size';
        }

        return $labels;
    }

    /**
     * Dedicated Space Size range ("3,000 – 3,500 sq ft"), or null
     * when unset. The model formats it and hides it for land
     * projects, whose size is the Land area.
     */
    private static function spaceSize(Project $project): ?string
    {
        return $project->spaceSizeLabel();
    }

    /**
     * Dedicated Unit size column ("1,450 sq ft"), or null when unset.
     */
    private static function unitSize(Project $project): ?string
    {
        if ($project->unit_size_value === null) {
            return null;
        }

        $unit = match ($project->unit_size_unit) {
            'sqm' => 'sq m',
            default => 'sq ft',
        };

        return trim((string) $project->unit_size_value).' '.$unit;
    }

    /**
     * Dedicated Road size column ("40 ft"), or null when unset.
     */
    private static function roadSize(Project $project): ?string
    {
        if ($project->road_size_value === null) {
            return null;
        }

        $unit = match ($project->road_size_unit) {
            'm' => 'm',
            default => 'ft',
        };

        return trim((string) $project->road_size_value).' '.$unit;
    }

    /**
     * @param  list<array{group: string, items: list<array{label: string, value: string}>}>  $specifications
     */
    private static function specificationValue(array $specifications, string $label): ?string
    {
        foreach ($specifications as $group) {
            foreach ($group['items'] as $item) {
                if (mb_strtolower($item['label']) === mb_strtolower($label)) {
                    return $item['value'];
                }
            }
        }

        return null;
    }

    private static function landAreaInKatha(Project $project): ?string
    {
        if ($project->land_area_value === null || $project->land_area_unit === null) {
            return null;
        }

        if ($project->land_area_unit->value === 'katha') {
            return null;
        }

        $value = (float) $project->land_area_value;

        $katha = match ($project->land_area_unit->value) {
            'katha' => $value,
            'sqft' => $value / 720,
            'acre' => $value * 60.5,
            default => null,
        };

        if ($katha === null) {
            return null;
        }

        $formatted = rtrim(rtrim(number_format($katha, 2), '0'), '.');

        return $project->land_area_unit->value === 'katha'
            ? $formatted.' Katha'
            : $formatted.' katha (approx.)';
    }
}
