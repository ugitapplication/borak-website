<?php

namespace App\Support\Projects;

use App\Models\Project;

/**
 * The "At A Glance" panel for a project detail page (Phase 2, Navana
 * pattern with bti specs).
 *
 * Every row comes from a stored project field or from the admin-entered
 * specifications JSON — nothing is invented. "Unit size" and "Road size"
 * have no dedicated columns, so they are read from the specifications
 * repeater: an admin adds an item labelled exactly "Unit size" or
 * "Road size" and it appears here (see the helper text on that field in
 * ProjectForm). A row with no stored value is omitted, never guessed.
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
            'Unit Size' => self::specificationValue($specifications, 'Unit size'),
            'Floors' => $project->floor_label
                ?? ($project->floor_count !== null ? (string) $project->floor_count : null),
            'Basement' => $project->basement_count !== null
                ? ($project->basement_count === 0 ? 'None' : (string) $project->basement_count)
                : null,
            'Road Size' => self::specificationValue($specifications, 'Road size'),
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
