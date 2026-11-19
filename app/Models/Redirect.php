<?php

namespace App\Models;

use App\Enums\RedirectStatusCode;
use App\Support\Redirects\RedirectPath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * A single public URL redirect rule.
 *
 * The rule is deliberately small: one canonical source path, one optional
 * destination, one status code. Loops, unsafe destinations and duplicate
 * sources are rejected at write time so the resolver can stay a simple,
 * indexed lookup.
 */
class Redirect extends Model
{
    private const MAX_CHAIN_LENGTH = 10;

    protected $fillable = [
        'source_path',
        'target_url',
        'status_code',
        'is_active',
        'note',
        'hit_count',
        'last_hit_at',
        'created_by',
        'updated_by',
    ];

    protected $attributes = [
        'status_code' => 301,
        'is_active' => true,
        'hit_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_code' => RedirectStatusCode::class,
            'is_active' => 'boolean',
            'hit_count' => 'integer',
            'last_hit_at' => 'datetime',
            'created_by' => 'integer',
            'updated_by' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('source_path');
    }

    public function isGone(): bool
    {
        return $this->status_code === RedirectStatusCode::Gone;
    }

    /**
     * Destination for an incoming request.
     *
     * The original query string is carried over only when the configured
     * destination does not define one of its own — a configured query is an
     * explicit decision, while a bare path should not lose filters or
     * tracking parameters.
     */
    public function resolveTarget(Request $request): ?string
    {
        if ($this->isGone()) {
            return null;
        }

        $target = trim((string) $this->target_url);

        if ($target === '') {
            return null;
        }

        $query = $request->getQueryString();

        if (blank($query) || parse_url($target, PHP_URL_QUERY) !== null) {
            return $target;
        }

        return $target.'?'.$query;
    }

    /**
     * Record a served redirect without firing model events or touching
     * `updated_at`: usage volume is operational data, not an edit.
     */
    public function recordHit(): void
    {
        static::query()
            ->whereKey($this->getKey())
            ->update([
                'hit_count' => $this->getConnection()->raw('hit_count + 1'),
                'last_hit_at' => now(),
            ]);
    }

    /**
     * Whether adding this rule would create a direct or transitive loop.
     */
    public static function wouldCreateLoop(string $sourcePath, ?string $targetUrl, ?int $ignoreId = null): bool
    {
        $source = RedirectPath::normalize($sourcePath);

        if ($source === null || $targetUrl === null) {
            return false;
        }

        $current = RedirectPath::pathFromTarget($targetUrl);
        $seen = [];

        for ($hops = 0; $current !== null && $hops < self::MAX_CHAIN_LENGTH; $hops++) {
            if ($current === $source) {
                return true;
            }

            if (isset($seen[$current])) {
                return true;
            }

            $seen[$current] = true;

            $next = static::query()
                ->where('source_path', $current)
                ->when($ignoreId !== null, fn (Builder $query): Builder => $query->whereKeyNot($ignoreId))
                ->value('target_url');

            $current = is_string($next) ? RedirectPath::pathFromTarget($next) : null;
        }

        return $current !== null;
    }

    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $source = RedirectPath::normalize((string) $redirect->source_path);

            if ($source === null || $source === '/') {
                throw ValidationException::withMessages([
                    'data.source_path' => 'Enter a valid path such as /about-us. The site root cannot be redirected.',
                ]);
            }

            $redirect->source_path = $source;
            $redirect->note = filled($redirect->note) ? trim((string) $redirect->note) : null;

            // Redirects are de-duplicated on the canonical source path. The
            // unique index is the backstop; this produces a readable error.
            $exists = static::query()
                ->where('source_path', $source)
                ->when($redirect->getKey() !== null, fn (Builder $query): Builder => $query->whereKeyNot($redirect->getKey()))
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'data.source_path' => 'Another redirect already uses this source path.',
                ]);
            }

            $status = $redirect->status_code instanceof RedirectStatusCode
                ? $redirect->status_code
                : RedirectStatusCode::fromInput($redirect->status_code, RedirectStatusCode::PermanentlyMoved);

            $redirect->status_code = $status?->value ?? RedirectStatusCode::PermanentlyMoved->value;

            if ($status?->isGone() === true) {
                $redirect->target_url = null;

                return;
            }

            $target = trim((string) $redirect->target_url);

            if (! RedirectPath::isSafeTarget($target)) {
                throw ValidationException::withMessages([
                    'data.target_url' => 'Enter a site path (/example) or a full http(s) address. Other schemes and protocol-relative URLs are not allowed.',
                ]);
            }

            $redirect->target_url = $target;

            if (RedirectPath::pathFromTarget($target) === $source) {
                throw ValidationException::withMessages([
                    'data.target_url' => 'A redirect cannot point at its own source path.',
                ]);
            }

            if (self::wouldCreateLoop($source, $target, $redirect->getKey())) {
                throw ValidationException::withMessages([
                    'data.target_url' => 'This destination would create a redirect loop.',
                ]);
            }
        });
    }
}
