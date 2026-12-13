<?php

namespace App\Models;

use Database\Factories\InvestorDocumentTypeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * A document type (Audited financial statements, Annual report, …).
 *
 * Types are admin-managed data, not code: an editor can rename a type,
 * reorder it, deactivate it, link it to a public page, or add a new
 * one without a deploy. The public pages are fixed; a type's `hub`
 * says which page lists its documents, or null when it lists nowhere
 * yet.
 */
class InvestorDocumentType extends Model
{
    /** @use HasFactory<InvestorDocumentTypeFactory> */
    use HasFactory, SoftDeletes;

    public const SCOPE_INVESTORS = 'investors';

    public const SCOPE_GOVERNANCE = 'governance';

    public const SCOPE_BOTH = 'both';

    public const HUB_FINANCIALS = 'financials';

    public const HUB_ANNUAL_REPORTS = 'annual-reports';

    public const HUB_AGM = 'agm';

    public const HUB_DIVIDENDS = 'dividends';

    public const HUB_SHAREHOLDING = 'shareholding';

    public const HUB_IPO = 'ipo';

    public const HUB_DISCLOSURES = 'disclosures';

    public const HUB_PRICE_SENSITIVE = 'price-sensitive';

    public const HUB_POLICIES = 'policies';

    public const HUB_CODE_OF_CONDUCT = 'code-of-conduct';

    /**
     * Hub key => public route name. The hub is the only mapping between
     * a type and the public site: new types become visible by picking a
     * hub in the type manager, never by editing code.
     *
     * @var array<string, string>
     */
    public const HUB_ROUTES = [
        self::HUB_FINANCIALS => 'investors.financials',
        self::HUB_ANNUAL_REPORTS => 'investors.annual-reports',
        self::HUB_AGM => 'investors.agm',
        self::HUB_DIVIDENDS => 'investors.dividends',
        self::HUB_SHAREHOLDING => 'investors.shareholding',
        self::HUB_IPO => 'investors.ipo',
        self::HUB_DISCLOSURES => 'investors.disclosures',
        self::HUB_PRICE_SENSITIVE => 'investors.price-sensitive',
        self::HUB_POLICIES => 'governance.policies',
        self::HUB_CODE_OF_CONDUCT => 'governance.code-of-conduct',
    ];

    /**
     * Hubs rendered with the Template A document library (fiscal-year
     * sidebar, grouped by fiscal-year range). The other hubs keep their
     * flat document list.
     *
     * @var array<int, string>
     */
    public const LIBRARY_HUBS = [
        self::HUB_FINANCIALS,
        self::HUB_ANNUAL_REPORTS,
        self::HUB_IPO,
        self::HUB_DISCLOSURES,
    ];

    /**
     * Hubs rendered with the Template A document library grouped by
     * calendar year instead of fiscal-year range. Price-sensitive
     * notices are dated announcements, not fiscal-year statements, so
     * they list under the year they were published.
     *
     * @var array<int, string>
     */
    public const YEAR_GROUPED_HUBS = [
        self::HUB_PRICE_SENSITIVE,
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'sort_order',
        'is_active',
        'scope',
        'hub',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InvestorDocument::class, 'type_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeForScope(Builder $query, string $scope): Builder
    {
        return $query->whereIn('scope', [$scope, self::SCOPE_BOTH]);
    }

    /**
     * @return array<string, string>
     */
    public static function scopeOptions(): array
    {
        return [
            self::SCOPE_INVESTORS => 'Investors',
            self::SCOPE_GOVERNANCE => 'Governance',
            self::SCOPE_BOTH => 'Investors & Governance',
        ];
    }

    public function scopeLabel(): string
    {
        return self::scopeOptions()[$this->scope] ?? 'Investors';
    }

    /**
     * @return array<string, string>
     */
    public static function hubOptions(): array
    {
        return [
            self::HUB_FINANCIALS => 'Financial Results',
            self::HUB_ANNUAL_REPORTS => 'Annual Reports',
            self::HUB_AGM => 'Annual General Meetings',
            self::HUB_DIVIDENDS => 'Dividends',
            self::HUB_SHAREHOLDING => 'Shareholding',
            self::HUB_IPO => 'IPO',
            self::HUB_DISCLOSURES => 'Disclosures & Notices',
            self::HUB_PRICE_SENSITIVE => 'Price Sensitive Information',
            self::HUB_POLICIES => 'Governance — Policies',
            self::HUB_CODE_OF_CONDUCT => 'Governance — Code of Conduct document',
        ];
    }

    public function hubLabel(): ?string
    {
        return $this->hub === null ? null : (self::hubOptions()[$this->hub] ?? $this->hub);
    }

    public function hubRouteName(): ?string
    {
        return $this->hub === null ? null : (self::HUB_ROUTES[$this->hub] ?? null);
    }

    public function usesDocumentLibrary(): bool
    {
        return $this->hub !== null && in_array($this->hub, self::LIBRARY_HUBS, true);
    }

    /**
     * Quarterly statements are the financials hub: only documents of a
     * type linked there carry a quarter. Every other type's period is
     * derived from the type itself (Annual for annual reports, none
     * otherwise).
     */
    public function isQuarterly(): bool
    {
        return $this->hub === self::HUB_FINANCIALS;
    }

    /**
     * A type may only be removed when nothing points at it — including
     * soft-deleted documents, which still hold a foreign key and would
     * break a later restore.
     */
    public function isDeletable(): bool
    {
        return ! InvestorDocument::query()
            ->withTrashed()
            ->where('type_id', $this->getKey())
            ->exists();
    }

    /**
     * Normalise slugs so public type lookups stay canonical even when a
     * caller bypasses the Filament form.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: static fn (?string $value): string => Str::slug((string) $value),
        );
    }
}
