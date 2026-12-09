<?php

namespace App\Support\Projects;

/**
 * The single rule for the "For sale" / "For rent" pill on project cards.
 *
 * Availability rows are the source of truth when any exist: the pill only
 * shows while at least one row is Available (a blank status counts as
 * available — missing data never suppresses the pill). When every row is
 * Sold or Rented, the card shows no pill even when the toggles are on.
 * With no rows at all, the is_for_sale / is_for_rent toggles decide alone.
 *
 * The same rule drives the contradiction warning in the project form.
 */
final class ProjectAvailability
{
    /**
     * Defensive read of the availability JSON: a row with no usable field
     * is dropped, exactly as the detail page reads it.
     *
     * @return list<array{floor: string, unit: string, type: string, area: string, status: string, price: string}>
     */
    public static function rows(mixed $availability): array
    {
        if (! is_array($availability)) {
            return [];
        }

        return collect($availability)
            ->filter(fn ($row) => is_array($row))
            ->map(fn (array $row) => [
                'floor' => trim((string) ($row['floor'] ?? '')),
                'unit' => trim((string) ($row['unit'] ?? '')),
                'type' => trim((string) ($row['type'] ?? '')),
                'area' => trim((string) ($row['area'] ?? '')),
                'status' => trim((string) ($row['status'] ?? '')),
                'price' => trim((string) ($row['price'] ?? '')),
            ])
            ->filter(fn (array $row) => $row['floor'] !== '' || $row['unit'] !== '' || $row['type'] !== '' || $row['area'] !== '' || $row['status'] !== '' || $row['price'] !== '')
            ->values()
            ->all();
    }

    /**
     * Whether any availability row is still open. A blank status counts as
     * open: an admin who has not set a status has not sold the space.
     */
    public static function hasAvailableRow(mixed $availability): bool
    {
        foreach (self::rows($availability) as $row) {
            if ($row['status'] === '' || mb_strtolower($row['status']) === 'available') {
                return true;
            }
        }

        return false;
    }

    /**
     * The card pill label, or null when the card shows no pill.
     */
    public static function pillLabel(mixed $availability, bool $forSale, bool $forRent): ?string
    {
        $rows = self::rows($availability);

        if ($rows !== [] && ! self::hasAvailableRow($availability)) {
            return null;
        }

        return match (true) {
            $forSale && $forRent => 'For sale & rent',
            $forSale => 'For sale',
            $forRent => 'For rent',
            default => null,
        };
    }

    /**
     * The contradiction warning for the project form, or null when the
     * rows and the toggles agree.
     */
    public static function contradiction(mixed $availability, bool $forSale, bool $forRent): ?string
    {
        $rows = self::rows($availability);

        if ($rows === []) {
            return null;
        }

        if (! self::hasAvailableRow($availability) && ($forSale || $forRent)) {
            return 'Every availability row is Sold or Rented, but the For sale / For rent toggle is on — the project card shows no availability pill. Switch the toggle off, or add an Available row.';
        }

        if (self::hasAvailableRow($availability) && ! $forSale && ! $forRent) {
            return 'An availability row is Available, but neither For sale nor For rent is on — the project card shows no availability pill. Switch one of the toggles on.';
        }

        return null;
    }
}
