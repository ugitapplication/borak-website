<?php

namespace App\Support\Revisions;

/**
 * Deterministic SHA-256 fingerprint of a revision snapshot.
 *
 * Keys are sorted recursively so two snapshots with identical content but
 * different key order produce the same hash. List order is preserved
 * (block and media ordering is meaningful).
 */
final class ContentFingerprint
{
    public static function of(mixed $snapshot): string
    {
        $canonical = self::canonicalize($snapshot);

        return hash('sha256', json_encode(
            $canonical,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $out = [];

        foreach ($value as $key => $item) {
            $out[$key] = self::canonicalize($item);
        }

        if (! array_is_list($value)) {
            ksort($out);
        }

        return $out;
    }
}
