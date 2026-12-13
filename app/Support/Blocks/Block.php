<?php

namespace App\Support\Blocks;

use App\Models\Media;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Base contract for every BORAK page-builder block.
 *
 * Fail closed everywhere: unknown keys, wrong types and unverifiable media
 * references throw on save; unknown types / unsupported schema versions /
 * invalid stored configs are skipped by the renderer, never rendered.
 * No block may execute arbitrary code, scripts or unsanitized HTML.
 */
abstract class Block
{
    public const SCHEMA_VERSION = 1;

    /** The `data.` prefix matches the Filament form state path so the message lands on the blocks field. */
    public const VALIDATION_KEY = 'data.blocks';

    public const MEDIA_REFERENCE_FIELD = 'blocks';

    abstract public function type(): string;

    abstract public function label(): string;

    abstract public function category(): string;

    abstract public function description(): string;

    public function schemaVersion(): int
    {
        return self::SCHEMA_VERSION;
    }

    public function requiresPermission(): ?string
    {
        return null;
    }

    /**
     * Runs on every save and on every render, because the renderer
     * re-validates stored configs before rendering.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    protected function sanitizeConfig(array $config): array
    {
        return $config;
    }

    public function isContainer(): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public function allowedChildTypes(): array
    {
        return [];
    }

    /** Zero means no limit. */
    public function maxChildCount(): int
    {
        return 0;
    }

    public function childWrapperView(): ?string
    {
        return null;
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedSquare3Stack3d;
    }

    /**
     * @return array<string, mixed>
     */
    abstract public function defaultConfig(): array;

    /**
     * Top-level keys not listed here are rejected outright (fail closed).
     *
     * @return array<string, mixed>
     */
    abstract public function rules(): array;

    /**
     * @return array<int, mixed>
     */
    abstract public function formSchema(): array;

    /**
     * @param  array<string, mixed>  $config
     * @return array<int, int>
     */
    public function mediaIds(array $config): array
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public function assertMediaIsUsable(array $config): void
    {
        $this->assertPublicImages($this->mediaIds($config));
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function assertSemantics(array $config): void
    {
        //
    }

    /**
     * Allows http(s), mailto, tel and single-slash relative paths; rejects
     * anything scheme-relative, protocol-relative or scriptable.
     */
    protected static function publicUrlRegex(): string
    {
        return '#^(https?://|mailto:|tel:|/(?!/))[^\s<>"\']*$#i';
    }

    public function view(): string
    {
        return 'pages.blocks.'.str_replace('_', '-', $this->type());
    }

    /**
     * @param  array<string, mixed>  $config
     */
    abstract public function summary(array $config): ?string;

    /**
     * @return array<int, string>
     */
    public function allowedKeys(): array
    {
        return array_keys($this->rules());
    }

    /**
     * Every failure is reported under a single key (VALIDATION_KEY) so the
     * editor shows one clear message instead of a bag of detached errors.
     *
     * Strict mode (default) is the completeness check: every required field
     * must be filled. Lenient mode is for draft saves — a block the author
     * has just added is usually half-filled, and a draft must be saveable
     * in that state. Lenient mode still enforces structure (supported keys,
     * types, formats, value ranges) and still refuses unusable media
     * references; it only excuses emptiness: blank values are dropped
     * before validation and `required` becomes `sometimes`. Semantic checks
     * are skipped for drafts and run again in strict mode. Completeness is
     * enforced where it matters — before anything can be submitted for
     * review or published — by PageDocumentValidator::assertBlocksPublishable().
     *
     * Lenient mode returns the merged config unchanged (empties kept), so
     * the stored draft is exactly what the editor sent.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    final public function validatedConfig(array $config, bool $strict = true): array
    {
        $merged = array_merge($this->defaultConfig(), $config);

        $unexpected = array_diff(array_keys($merged), $this->allowedKeys());

        if ($unexpected !== []) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => sprintf(
                    '%sblock contains unsupported option(s): %s.',
                    $this->errorPrefix($merged),
                    implode(', ', $unexpected),
                ),
            ]);
        }

        $rules = $this->rules();

        if (! $strict) {
            $rules = $this->lenientRules($rules);
            $checkable = $this->stripBlankLeaves($merged);

            $validator = Validator::make($checkable, $rules);

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    self::VALIDATION_KEY => sprintf(
                        '%s%s',
                        $this->errorPrefix($merged),
                        collect($validator->errors()->all())->implode(' '),
                    ),
                ]);
            }

            $this->assertMediaIsUsable($merged);

            // Semantic checks are skipped for drafts: every one of them
            // is either an emptiness check or a half-filled-pair check —
            // exactly the states a draft is legitimately in mid-edit.
            // They run again, strictly, at submit-for-review and publish,
            // so nothing incomplete can reach the public site.
            return $this->sanitizeConfig($merged);
        }

        $validator = Validator::make($merged, $rules);

        if ($validator->fails()) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => sprintf(
                    '%s%s',
                    $this->errorPrefix($merged),
                    collect($validator->errors()->all())->implode(' '),
                ),
            ]);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        $this->assertMediaIsUsable($validated);
        $this->assertSemantics($validated);

        return $this->sanitizeConfig($validated);
    }

    /**
     * @param  array<string, array<int, mixed>>  $rules
     * @return array<string, array<int, mixed>>
     */
    private function lenientRules(array $rules): array
    {
        foreach ($rules as $field => $fieldRules) {
            $rules[$field] = array_map(
                static fn (mixed $rule): mixed => $rule === 'required' ? 'sometimes' : $rule,
                $fieldRules,
            );
        }

        return $rules;
    }

    /**
     * `false` and `0` are real values and are kept.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function stripBlankLeaves(array $config): array
    {
        $kept = [];

        foreach ($config as $key => $value) {
            if (is_array($value)) {
                $value = $this->stripBlankLeaves($value);
            }

            if (blank($value)) {
                continue;
            }

            $kept[$key] = $value;
        }

        return $kept;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function errorPrefix(array $config): string
    {
        try {
            $summary = $this->summary($config);
        } catch (\Throwable) {
            $summary = null;
        }

        if ($summary !== null && mb_strlen($summary) <= 60) {
            return sprintf('%s block "%s": ', $this->label(), $summary);
        }

        return sprintf('%s block: ', $this->label());
    }

    /**
     * Rows are locked in ascending ID order to avoid deadlocks on
     * concurrent saves.
     *
     * @param  array<int, mixed>  $ids
     *
     * @throws ValidationException
     */
    protected function assertPublicImages(array $ids): void
    {
        $ids = $this->normalizeIds($ids);

        if ($ids === []) {
            return;
        }

        $found = Media::query()
            ->whereIn('id', $ids)
            ->where('category', Media::CATEGORY_IMAGE)
            ->where('visibility', Media::VISIBILITY_PUBLIC)
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        if (count($found) !== count($ids)) {
            throw ValidationException::withMessages([
                self::VALIDATION_KEY => 'A block references an image that is missing, private, not an image, or deleted.',
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    protected function normalizeIds(array $ids): array
    {
        $normalized = [];

        foreach ($ids as $id) {
            if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                if ((int) $id < 1) {
                    continue;
                }

                $normalized[(int) $id] = (int) $id;
            }
        }

        $result = array_values($normalized);
        sort($result);

        return $result;
    }
}
