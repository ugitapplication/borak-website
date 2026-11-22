"use client";

import React, { useEffect, useState } from "react";
import {
  Search,
  BedDouble,
  Bath,
  Maximize2,
  MapPin,
  Check,
  Calendar,
  Video,
  Home,
  Phone,
  Mail,
  Award,
  Footprints,
  Ruler,
  CheckCircle2,
  Building2,
  SlidersHorizontal,
  Sparkles,
  Loader2,
} from "lucide-react";
import type {
  AgentCardItem,
  FloorPlanLevel,
  NeighborhoodItem,
  PageBlock,
  PageSettings,
  PropertyCardItem,
} from "@/lib/blocks";
import { EditableText } from "@/components/editor/EditableText";

interface RealEstateBlockProps {
  block: PageBlock;
  pageSettings: PageSettings;
  isEdit: boolean;
  isMobilePreview: boolean;
  isTabletPreview: boolean;
  headingFont: string;
  accent: string;
  update: (patch: Record<string, unknown>) => void;
  onOpenMediaPicker?: (cb: (asset: { url: string; altText: string }) => void) => void;
}

interface SearchFilterPayload {
  status: string;
  query: string;
  propertyType: string;
  minBeds: number;
  maxPrice: number;
}

export function RealEstateBlockRenderer(props: RealEstateBlockProps) {
  switch (props.block.type) {
    case "property-search":
      return <PropertySearchBlock {...props} />;
    case "property-grid":
      return <PropertyGridBlock {...props} />;
    case "featured-property":
      return <FeaturedPropertyBlock {...props} />;
    case "mortgage-calculator":
      return <MortgageCalculatorBlock {...props} />;
    case "agent-grid":
      return <AgentGridBlock {...props} />;
    case "neighborhood-guide":
      return <NeighborhoodGuideBlock {...props} />;
    case "floorplan-specs":
      return <FloorPlanSpecsBlock {...props} />;
    case "tour-booking":
      return <TourBookingBlock {...props} />;
    default:
      return null;
  }
}

/* ============================================================
   1. MLS PROPERTY SEARCH BAR
   ============================================================ */
function PropertySearchBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const [statusTab, setStatusTab] = useState<string>(String(p.defaultTab || "For Sale"));
  const [query, setQuery] = useState("");
  const [propertyType, setPropertyType] = useState("All");
  const [minBeds, setMinBeds] = useState(0);
  const [maxPrice, setMaxPrice] = useState(0);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    if (isEdit) return;
    const payload: SearchFilterPayload = {
      status: statusTab,
      query,
      propertyType,
      minBeds,
      maxPrice,
    };
    window.dispatchEvent(new CustomEvent("estatecraft:property-search", { detail: payload }));
    const targetId = String(p.targetSectionId || "listings");
    const el = document.getElementById(targetId);
    if (el) el.scrollIntoView({ behavior: "smooth", block: "start" });
  };

  return (
    <div className="mx-auto" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="rounded-2xl bg-white border border-slate-200/90 shadow-xl p-5 sm:p-6 space-y-4 text-slate-900">
        <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
          <div>
            <EditableText
              editable={isEdit}
              tag="h3"
              value={String(p.heading || "Find Your Home")}
              onChange={(v) => update({ heading: v })}
              className="text-lg font-bold tracking-tight text-slate-950"
              style={{ fontFamily: headingFont }}
            />
            {Boolean(p.subheading) && (
              <EditableText
                editable={isEdit}
                tag="p"
                value={String(p.subheading)}
                onChange={(v) => update({ subheading: v })}
                className="text-xs text-slate-500 mt-0.5"
              />
            )}
          </div>

          <div className="inline-flex bg-slate-100 p-1 rounded-xl self-start">
            {["All", "For Sale", "For Rent", "Sold"].map((tab) => (
              <button
                key={tab}
                type="button"
                onClick={() => setStatusTab(tab)}
                className={`px-3.5 py-1.5 rounded-lg text-xs font-semibold transition-all ${
                  statusTab === tab
                    ? "bg-slate-900 text-white shadow-xs"
                    : "text-slate-600 hover:text-slate-950"
                }`}
              >
                {tab === "For Sale" ? "Buy" : tab === "For Rent" ? "Rent" : tab}
              </button>
            ))}
          </div>
        </div>

        <form
          onSubmit={handleSearch}
          className={`grid gap-3 ${
            isMobilePreview ? "grid-cols-1" : "grid-cols-1 md:grid-cols-12"
          }`}
        >
          <div className={isMobilePreview ? "" : "md:col-span-4 relative"}>
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-3" />
            <input
              type="text"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder={String(p.placeholder || "City, neighborhood, or ZIP...")}
              className="w-full pl-10 pr-3 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:bg-white focus:border-blue-500"
            />
          </div>

          <div className={isMobilePreview ? "" : "md:col-span-2"}>
            <select
              value={propertyType}
              onChange={(e) => setPropertyType(e.target.value)}
              className="w-full px-3 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:bg-white"
            >
              <option value="All">All Types</option>
              <option value="Villa">Villa</option>
              <option value="Penthouse">Penthouse</option>
              <option value="Single Family">Single Family</option>
              <option value="Estate">Estate</option>
              <option value="Condo">Condo</option>
            </select>
          </div>

          <div className={isMobilePreview ? "" : "md:col-span-2"}>
            <select
              value={minBeds}
              onChange={(e) => setMinBeds(Number(e.target.value))}
              className="w-full px-3 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:bg-white"
            >
              <option value={0}>Any Beds</option>
              <option value={2}>2+ Beds</option>
              <option value={3}>3+ Beds</option>
              <option value={4}>4+ Beds</option>
              <option value={5}>5+ Beds</option>
            </select>
          </div>

          <div className={isMobilePreview ? "" : "md:col-span-2"}>
            <select
              value={maxPrice}
              onChange={(e) => setMaxPrice(Number(e.target.value))}
              className="w-full px-3 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:outline-none focus:bg-white"
            >
              <option value={0}>Any Price</option>
              <option value={2500000}>Up to $2.5M</option>
              <option value={5000000}>Up to $5M</option>
              <option value={7500000}>Up to $7.5M</option>
              <option value={10000000}>Up to $10M</option>
            </select>
          </div>

          <div className={isMobilePreview ? "" : "md:col-span-2"}>
            <button
              type="submit"
              className="w-full h-full py-2.5 px-4 rounded-xl text-sm font-semibold text-white shadow-sm hover:opacity-95 transition-opacity flex items-center justify-center gap-1.5"
              style={{ backgroundColor: accent }}
            >
              <Search className="w-4 h-4" />
              {String(p.ctaText || "Search")}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}

/* ============================================================
   2. LIVE PROPERTY LISTINGS GRID
   ============================================================ */
interface LivePropertyDto {
  id: number;
  title: string;
  status: string;
  propertyType: string;
  price: number;
  priceLabel: string;
  bedrooms: number;
  bathrooms: number;
  sqft: number;
  city: string;
  neighborhood: string;
  featuredImage: string;
  featured: boolean;
}

function PropertyGridBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  isTabletPreview,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const syncWithCms = p.syncWithCms !== false;
  const [cmsItems, setCmsItems] = useState<LivePropertyDto[]>([]);
  const [activeStatus, setActiveStatus] = useState<string>(String(p.statusFilter || "All"));
  const [searchQuery, setSearchQuery] = useState("");
  const [typeFilter, setTypeFilter] = useState("All");
  const [minBeds, setMinBeds] = useState(0);
  const [maxPrice, setMaxPrice] = useState(0);

  useEffect(() => {
    setActiveStatus(String(p.statusFilter || "All"));
  }, [p.statusFilter]);

  useEffect(() => {
    if (!syncWithCms) return;
    let cancelled = false;
    fetch("/api/properties")
      .then((r) => r.json())
      .then((d) => {
        if (!cancelled && Array.isArray(d.properties)) {
          setCmsItems(d.properties);
        }
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [syncWithCms]);

  useEffect(() => {
    const handler = (ev: Event) => {
      const detail = (ev as CustomEvent<SearchFilterPayload>).detail;
      if (!detail) return;
      setActiveStatus(detail.status || "All");
      setSearchQuery(detail.query || "");
      setTypeFilter(detail.propertyType || "All");
      setMinBeds(detail.minBeds || 0);
      setMaxPrice(detail.maxPrice || 0);
    };
    window.addEventListener("estatecraft:property-search", handler);
    return () => window.removeEventListener("estatecraft:property-search", handler);
  }, []);

  const rawItems: (PropertyCardItem & { price?: number; featured?: boolean })[] =
    syncWithCms && cmsItems.length > 0
      ? cmsItems.map((c) => ({
          id: String(c.id),
          title: c.title,
          status: c.status,
          propertyType: c.propertyType,
          priceLabel: c.priceLabel,
          price: c.price,
          bedrooms: c.bedrooms,
          bathrooms: c.bathrooms,
          sqft: c.sqft,
          city: c.city,
          neighborhood: c.neighborhood,
          featuredImage: c.featuredImage,
          featured: c.featured,
        }))
      : ((p.customItems as PropertyCardItem[]) || []);

  const filtered = rawItems
    .filter((item) => {
      if (p.featuredOnly && item.featured === false) return false;
      if (activeStatus !== "All" && item.status.toLowerCase() !== activeStatus.toLowerCase()) {
        return false;
      }
      if (typeFilter !== "All" && item.propertyType.toLowerCase() !== typeFilter.toLowerCase()) {
        return false;
      }
      if (minBeds > 0 && item.bedrooms < minBeds) return false;
      if (maxPrice > 0 && item.price && item.price > maxPrice && item.status !== "For Rent") {
        return false;
      }
      if (searchQuery.trim()) {
        const q = searchQuery.toLowerCase();
        const hay = `${item.title} ${item.city} ${item.neighborhood} ${item.propertyType}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    })
    .slice(0, Number(p.maxItems || 6));

  const cols = Number(p.columns || 3);
  const gridClass = isMobilePreview
    ? "grid-cols-1"
    : isTabletPreview
    ? "grid-cols-2"
    : cols === 2
    ? "grid-cols-1 md:grid-cols-2"
    : "grid-cols-1 md:grid-cols-2 lg:grid-cols-3";

  const statusBadgeColor = (status: string) => {
    switch (status) {
      case "For Sale":
        return "bg-emerald-600 text-white";
      case "For Rent":
        return "bg-blue-600 text-white";
      case "Pending":
        return "bg-amber-500 text-slate-950";
      case "Sold":
        return "bg-slate-900 text-white";
      default:
        return "bg-slate-800 text-white";
    }
  };

  return (
    <div className="mx-auto space-y-8" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div className="space-y-2 max-w-2xl">
          {Boolean(p.eyebrow) && (
            <div className="flex items-center gap-2">
              <EditableText
                editable={isEdit}
                tag="span"
                value={String(p.eyebrow)}
                onChange={(v) => update({ eyebrow: v })}
                className="text-xs font-semibold tracking-[0.18em] uppercase"
                style={{ color: accent }}
              />
              {isEdit && syncWithCms && (
                <span className="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">
                  Live CMS Sync
                </span>
              )}
            </div>
          )}
          <EditableText
            editable={isEdit}
            tag="h2"
            value={String(p.heading || "Featured Properties")}
            onChange={(v) => update({ heading: v })}
            className="text-3xl md:text-4xl font-bold tracking-tight"
            style={{ fontFamily: headingFont }}
          />
          {Boolean(p.subheading) && (
            <EditableText
              editable={isEdit}
              tag="p"
              value={String(p.subheading)}
              onChange={(v) => update({ subheading: v })}
              className="text-sm md:text-base opacity-75"
            />
          )}
        </div>

        {Boolean(p.showFilterBar) && (
          <div className="flex flex-wrap items-center gap-1.5">
            {["All", "For Sale", "For Rent", "Pending", "Sold"].map((st) => (
              <button
                key={st}
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  setActiveStatus(st);
                  setSearchQuery("");
                  setTypeFilter("All");
                  setMinBeds(0);
                  setMaxPrice(0);
                }}
                className={`px-3 py-1.5 rounded-full text-xs font-semibold border transition-all ${
                  activeStatus === st
                    ? "bg-slate-900 text-white border-slate-900"
                    : "bg-white text-slate-600 border-slate-200 hover:border-slate-400"
                }`}
              >
                {st}
              </button>
            ))}
          </div>
        )}
      </div>

      {filtered.length === 0 ? (
        <div className="rounded-2xl border border-dashed border-slate-300 bg-white p-12 text-center space-y-2 text-slate-500">
          <Building2 className="w-8 h-8 mx-auto opacity-40" />
          <p className="text-sm font-semibold text-slate-800">No properties match the active filter</p>
          <button
            type="button"
            onClick={() => {
              setActiveStatus("All");
              setSearchQuery("");
              setTypeFilter("All");
              setMinBeds(0);
              setMaxPrice(0);
            }}
            className="text-xs font-semibold text-blue-600 hover:underline"
          >
            Reset search filters
          </button>
        </div>
      ) : (
        <div className={`grid gap-6 ${gridClass}`}>
          {filtered.map((prop) => (
            <article
              key={prop.id}
              className="group bg-white rounded-2xl border border-slate-200/90 overflow-hidden shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between text-slate-900"
            >
              <div>
                <div className="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                  <img
                    src={prop.featuredImage}
                    alt={prop.title}
                    className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                  />
                  <div className="absolute top-3 left-3 flex items-center gap-1.5">
                    <span
                      className={`px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider shadow-sm ${statusBadgeColor(
                        prop.status
                      )}`}
                    >
                      {prop.status}
                    </span>
                    <span className="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-white/90 text-slate-800 backdrop-blur-xs">
                      {prop.propertyType}
                    </span>
                  </div>
                  <div className="absolute bottom-3 left-3 px-3 py-1.5 rounded-lg bg-slate-950/85 text-white text-base font-bold backdrop-blur-xs">
                    {prop.priceLabel}
                  </div>
                </div>

                <div className="p-5 space-y-2.5">
                  <div className="flex items-center gap-1 text-xs text-slate-500">
                    <MapPin className="w-3.5 h-3.5 shrink-0" style={{ color: accent }} />
                    <span className="truncate">
                      {prop.neighborhood}, {prop.city}
                    </span>
                  </div>
                  <h3
                    className="text-lg font-bold text-slate-950 leading-snug line-clamp-1"
                    style={{ fontFamily: headingFont }}
                  >
                    {prop.title}
                  </h3>
                  <div className="pt-2 border-t border-slate-100 flex items-center justify-between text-xs font-medium text-slate-600">
                    <span className="inline-flex items-center gap-1.5">
                      <BedDouble className="w-4 h-4 text-slate-400" />
                      {prop.bedrooms} Beds
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                      <Bath className="w-4 h-4 text-slate-400" />
                      {prop.bathrooms} Baths
                    </span>
                    <span className="inline-flex items-center gap-1.5">
                      <Maximize2 className="w-3.5 h-3.5 text-slate-400" />
                      {Number(prop.sqft).toLocaleString()} sq ft
                    </span>
                  </div>
                </div>
              </div>

              <div className="px-5 py-3 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between">
                <a
                  href={isEdit ? undefined : "#tour"}
                  onClick={(e) => {
                    if (isEdit) {
                      e.preventDefault();
                      return;
                    }
                    window.dispatchEvent(
                      new CustomEvent("estatecraft:select-tour-property", {
                        detail: prop.title,
                      })
                    );
                  }}
                  className="text-xs font-semibold hover:underline"
                  style={{ color: accent }}
                >
                  Request Private Tour →
                </a>
                <a
                  href={isEdit ? undefined : "#mortgage"}
                  onClick={(e) => isEdit && e.preventDefault()}
                  className="text-[11px] font-medium text-slate-500 hover:text-slate-900"
                >
                  Est. Payment
                </a>
              </div>
            </article>
          ))}
        </div>
      )}
    </div>
  );
}

/* ============================================================
   3. FEATURED PROPERTY SPOTLIGHT
   ============================================================ */
function FeaturedPropertyBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  headingFont,
  accent,
  update,
  onOpenMediaPicker,
}: RealEstateBlockProps) {
  const p = block.props;
  const images = (p.images as string[]) || [];
  const amenities = (p.amenities as string[]) || [];
  const [activeImgIdx, setActiveImgIdx] = useState(0);
  const currentImg = images[activeImgIdx] || images[0] || "/media/re-luxury-villa.jpg";

  return (
    <div
      className={`mx-auto grid gap-10 items-start ${
        isMobilePreview ? "grid-cols-1" : "grid-cols-1 lg:grid-cols-12"
      }`}
      style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
    >
      {/* Left Interactive Gallery */}
      <div className={isMobilePreview ? "space-y-3" : "lg:col-span-7 space-y-3"}>
        <div className="relative aspect-[16/10] rounded-2xl overflow-hidden shadow-xl bg-slate-100 group/spot">
          <img
            src={currentImg}
            alt={String(p.title || "Featured Property")}
            className="w-full h-full object-cover"
          />
          <div className="absolute top-4 left-4 flex items-center gap-2">
            <span
              className="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider text-white shadow"
              style={{ backgroundColor: accent }}
            >
              {String(p.badge || "SIGNATURE LISTING")}
            </span>
            <span className="px-3 py-1 rounded-full text-[11px] font-semibold bg-emerald-600 text-white shadow">
              {String(p.status || "For Sale")}
            </span>
          </div>
          {isEdit && onOpenMediaPicker && (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                onOpenMediaPicker((asset) => {
                  const next = [...images];
                  next[activeImgIdx] = asset.url;
                  update({ images: next });
                });
              }}
              className="opacity-0 group-hover/spot:opacity-100 transition-opacity absolute bottom-3 right-3 px-3 py-1.5 rounded-lg bg-slate-900/90 text-white text-xs font-medium"
            >
              Replace Active Photo
            </button>
          )}
        </div>

        {images.length > 1 && (
          <div className="grid grid-cols-4 gap-2.5">
            {images.map((url, idx) => (
              <button
                key={idx}
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  setActiveImgIdx(idx);
                }}
                className={`aspect-[16/10] rounded-xl overflow-hidden border-2 transition-all ${
                  idx === activeImgIdx
                    ? "border-blue-600 ring-2 ring-blue-600/20"
                    : "border-transparent opacity-70 hover:opacity-100"
                }`}
              >
                <img src={url} alt="" className="w-full h-full object-cover" />
              </button>
            ))}
          </div>
        )}
      </div>

      {/* Right Specs & Details */}
      <div className={isMobilePreview ? "space-y-5" : "lg:col-span-5 space-y-5"}>
        <div className="space-y-2">
          <div className="flex items-center gap-1.5 text-xs font-medium text-slate-500">
            <MapPin className="w-3.5 h-3.5" style={{ color: accent }} />
            <EditableText
              editable={isEdit}
              tag="span"
              value={String(p.address || "")}
              onChange={(v) => update({ address: v })}
            />
          </div>
          <EditableText
            editable={isEdit}
            tag="h2"
            value={String(p.title || "")}
            onChange={(v) => update({ title: v })}
            className="text-2xl md:text-3xl font-bold tracking-tight leading-tight"
            style={{ fontFamily: headingFont }}
          />
          <EditableText
            editable={isEdit}
            tag="div"
            value={String(p.priceLabel || "$6,450,000")}
            onChange={(v) => update({ priceLabel: v })}
            className="text-3xl font-bold tracking-tight"
            style={{ color: accent }}
          />
        </div>

        {/* Key Specs Grid */}
        <div className="grid grid-cols-3 gap-2.5">
          {[
            { label: "Bedrooms", val: String(p.bedrooms ?? 5) },
            { label: "Bathrooms", val: String(p.bathrooms ?? 6) },
            { label: "Living Area", val: String(p.sqft || "6,200 sq ft") },
            { label: "Lot Size", val: String(p.lotSize || "0.68 Acres") },
            { label: "Year Built", val: String(p.yearBuilt || "2025") },
            { label: "Parking", val: String(p.garage || "4-Car") },
          ].map((spec) => (
            <div
              key={spec.label}
              className="p-3 rounded-xl bg-slate-50 border border-slate-200/80"
            >
              <div className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                {spec.label}
              </div>
              <div className="text-sm font-bold text-slate-900 mt-0.5">{spec.val}</div>
            </div>
          ))}
        </div>

        <EditableText
          editable={isEdit}
          rich
          tag="div"
          value={String(p.description || "")}
          onChange={(v) => update({ description: v })}
          className="text-sm opacity-80 leading-relaxed"
        />

        {/* Amenities Checklist */}
        {amenities.length > 0 && (
          <div className="space-y-2">
            <div className="text-xs font-bold uppercase tracking-wider text-slate-500">
              Signature Amenities
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 gap-1.5">
              {amenities.map((am, idx) => (
                <div key={idx} className="flex items-center gap-2 text-xs text-slate-700">
                  <Check className="w-3.5 h-3.5 shrink-0" style={{ color: accent }} />
                  <span>{am}</span>
                </div>
              ))}
            </div>
          </div>
        )}

        <div className="flex flex-wrap gap-3 pt-2">
          <a
            href={isEdit ? undefined : String(p.primaryCtaUrl || "#tour")}
            onClick={(e) => isEdit && e.preventDefault()}
            className="flex-1 text-center py-3 px-5 rounded-xl text-sm font-semibold text-white shadow-md hover:opacity-95 transition-opacity"
            style={{ backgroundColor: accent }}
          >
            {String(p.primaryCtaText || "Schedule Private Tour")}
          </a>
          <a
            href={isEdit ? undefined : String(p.secondaryCtaUrl || "#mortgage")}
            onClick={(e) => isEdit && e.preventDefault()}
            className="py-3 px-5 rounded-xl text-sm font-semibold border border-slate-300 text-slate-800 hover:bg-slate-50 transition-colors"
          >
            {String(p.secondaryCtaText || "Mortgage Est.")}
          </a>
        </div>
      </div>
    </div>
  );
}

/* ============================================================
   4. INTERACTIVE MORTGAGE CALCULATOR
   ============================================================ */
function MortgageCalculatorBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const [homePrice, setHomePrice] = useState(Number(p.defaultHomePrice || 1850000));
  const [downPercent, setDownPercent] = useState(Number(p.defaultDownPaymentPercent || 20));
  const [interestRate, setInterestRate] = useState(Number(p.defaultInterestRate || 6.25));
  const [loanTerm, setLoanTerm] = useState(Number(p.defaultLoanTerm || 30));

  useEffect(() => {
    setHomePrice(Number(p.defaultHomePrice || 1850000));
  }, [p.defaultHomePrice]);

  const downPayment = Math.round((homePrice * downPercent) / 100);
  const loanAmount = Math.max(0, homePrice - downPayment);
  const monthlyRate = interestRate / 100 / 12;
  const numPayments = loanTerm * 12;

  const principalAndInterest =
    monthlyRate === 0
      ? loanAmount / numPayments
      : (loanAmount * (monthlyRate * Math.pow(1 + monthlyRate, numPayments))) /
        (Math.pow(1 + monthlyRate, numPayments) - 1);

  const annualTaxRate = Number(p.annualTaxRate ?? 1.15);
  const monthlyTax = (homePrice * (annualTaxRate / 100)) / 12;
  const monthlyHoa = Number(p.monthlyHoa ?? 450);
  const totalMonthly = Math.round(principalAndInterest + monthlyTax + monthlyHoa);

  const piPct = totalMonthly > 0 ? Math.round((principalAndInterest / totalMonthly) * 100) : 70;
  const taxPct = totalMonthly > 0 ? Math.round((monthlyTax / totalMonthly) * 100) : 20;
  const hoaPct = Math.max(0, 100 - piPct - taxPct);

  const fmt = (n: number) =>
    new Intl.NumberFormat("en-US", {
      style: "currency",
      currency: "USD",
      maximumFractionDigits: 0,
    }).format(Math.round(n));

  return (
    <div className="mx-auto space-y-8" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="max-w-2xl space-y-2">
        {Boolean(p.eyebrow) && (
          <EditableText
            editable={isEdit}
            tag="div"
            value={String(p.eyebrow)}
            onChange={(v) => update({ eyebrow: v })}
            className="text-xs font-semibold tracking-[0.18em] uppercase"
            style={{ color: accent }}
          />
        )}
        <EditableText
          editable={isEdit}
          tag="h2"
          value={String(p.heading || "Mortgage Calculator")}
          onChange={(v) => update({ heading: v })}
          className="text-3xl font-bold tracking-tight"
          style={{ fontFamily: headingFont }}
        />
        {Boolean(p.subheading) && (
          <EditableText
            editable={isEdit}
            tag="p"
            value={String(p.subheading)}
            onChange={(v) => update({ subheading: v })}
            className="text-sm opacity-75"
          />
        )}
      </div>

      <div
        className={`grid gap-6 bg-white rounded-2xl border border-slate-200 shadow-lg p-6 sm:p-8 text-slate-900 ${
          isMobilePreview ? "grid-cols-1" : "grid-cols-1 lg:grid-cols-12"
        }`}
      >
        {/* Sliders */}
        <div className={isMobilePreview ? "space-y-5" : "lg:col-span-7 space-y-6"}>
          <div>
            <div className="flex justify-between text-xs font-semibold mb-2">
              <span className="text-slate-600">Purchase Price</span>
              <span className="text-slate-950 font-mono text-sm">{fmt(homePrice)}</span>
            </div>
            <input
              type="range"
              min={250000}
              max={12000000}
              step={50000}
              value={homePrice}
              onClick={(e) => e.stopPropagation()}
              onChange={(e) => setHomePrice(Number(e.target.value))}
              className="w-full accent-blue-600"
            />
          </div>

          <div>
            <div className="flex justify-between text-xs font-semibold mb-2">
              <span className="text-slate-600">Down Payment ({downPercent}%)</span>
              <span className="text-slate-950 font-mono text-sm">{fmt(downPayment)}</span>
            </div>
            <input
              type="range"
              min={5}
              max={60}
              step={5}
              value={downPercent}
              onClick={(e) => e.stopPropagation()}
              onChange={(e) => setDownPercent(Number(e.target.value))}
              className="w-full accent-blue-600"
            />
          </div>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-5">
            <div>
              <div className="flex justify-between text-xs font-semibold mb-2">
                <span className="text-slate-600">Interest Rate</span>
                <span className="text-slate-950 font-mono text-sm">{interestRate.toFixed(2)}%</span>
              </div>
              <input
                type="range"
                min={3.0}
                max={9.5}
                step={0.125}
                value={interestRate}
                onClick={(e) => e.stopPropagation()}
                onChange={(e) => setInterestRate(Number(e.target.value))}
                className="w-full accent-blue-600"
              />
            </div>

            <div>
              <div className="text-xs font-semibold text-slate-600 mb-2">Loan Term</div>
              <div className="grid grid-cols-3 gap-1.5">
                {[15, 20, 30].map((term) => (
                  <button
                    key={term}
                    type="button"
                    onClick={(e) => {
                      e.stopPropagation();
                      setLoanTerm(term);
                    }}
                    className={`py-2 rounded-lg text-xs font-semibold border transition-colors ${
                      loanTerm === term
                        ? "bg-slate-900 text-white border-slate-900"
                        : "bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100"
                    }`}
                  >
                    {term} Yr
                  </button>
                ))}
              </div>
            </div>
          </div>

          <div className="pt-2 flex flex-wrap gap-4 text-xs text-slate-500">
            <span>Loan Amount: <strong className="text-slate-800">{fmt(loanAmount)}</strong></span>
            <span>•</span>
            <span>Property Tax Est: <strong className="text-slate-800">{annualTaxRate}%/yr</strong></span>
            <span>•</span>
            <span>HOA: <strong className="text-slate-800">{fmt(monthlyHoa)}/mo</strong></span>
          </div>
        </div>

        {/* Visual Monthly Summary */}
        <div
          className={`${
            isMobilePreview ? "" : "lg:col-span-5"
          } rounded-2xl bg-slate-950 text-white p-6 flex flex-col justify-between space-y-6`}
        >
          <div>
            <div className="text-xs font-mono uppercase tracking-wider text-slate-400">
              Estimated Monthly Payment
            </div>
            <div className="text-4xl font-bold tracking-tight mt-1">
              {fmt(totalMonthly)}
              <span className="text-sm font-normal text-slate-400"> / mo</span>
            </div>

            {/* Stacked Visual Breakdown Bar */}
            <div className="mt-5 h-3 w-full rounded-full overflow-hidden flex bg-slate-800">
              <div style={{ width: `${piPct}%`, backgroundColor: "#3B82F6" }} />
              <div style={{ width: `${taxPct}%`, backgroundColor: "#10B981" }} />
              <div style={{ width: `${hoaPct}%`, backgroundColor: "#F59E0B" }} />
            </div>

            <div className="mt-5 space-y-2.5 text-xs">
              <div className="flex items-center justify-between">
                <span className="flex items-center gap-2 text-slate-300">
                  <span className="w-2.5 h-2.5 rounded-full bg-blue-500" />
                  Principal & Interest
                </span>
                <span className="font-mono font-semibold">{fmt(principalAndInterest)}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="flex items-center gap-2 text-slate-300">
                  <span className="w-2.5 h-2.5 rounded-full bg-emerald-500" />
                  Property Taxes
                </span>
                <span className="font-mono font-semibold">{fmt(monthlyTax)}</span>
              </div>
              <div className="flex items-center justify-between">
                <span className="flex items-center gap-2 text-slate-300">
                  <span className="w-2.5 h-2.5 rounded-full bg-amber-500" />
                  HOA & Maintenance
                </span>
                <span className="font-mono font-semibold">{fmt(monthlyHoa)}</span>
              </div>
            </div>
          </div>

          <a
            href={isEdit ? undefined : String(p.ctaUrl || "#tour")}
            onClick={(e) => isEdit && e.preventDefault()}
            className="block w-full py-3 px-4 rounded-xl text-center text-xs font-semibold text-white hover:opacity-95 transition-opacity"
            style={{ backgroundColor: accent }}
          >
            {String(p.ctaText || "Get Pre-Approved")}
          </a>
        </div>
      </div>
    </div>
  );
}

/* ============================================================
   5. REAL ESTATE AGENTS TEAM GRID
   ============================================================ */
function AgentGridBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  isTabletPreview,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const syncWithCms = p.syncWithCms !== false;
  const [cmsAgents, setCmsAgents] = useState<AgentCardItem[]>([]);

  useEffect(() => {
    if (!syncWithCms) return;
    let cancelled = false;
    fetch("/api/agents")
      .then((r) => r.json())
      .then((d) => {
        if (!cancelled && Array.isArray(d.agents)) {
          setCmsAgents(
            d.agents.map((a: Record<string, unknown>) => ({
              id: String(a.id),
              name: String(a.name || ""),
              role: String(a.role || ""),
              phone: String(a.phone || ""),
              email: String(a.email || ""),
              photoUrl: String(a.photoUrl || ""),
              licenseNumber: String(a.licenseNumber || ""),
              salesVolume: String(a.salesVolume || ""),
              specialties: String(a.specialties || ""),
            }))
          );
        }
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [syncWithCms]);

  const list: AgentCardItem[] =
    syncWithCms && cmsAgents.length > 0
      ? cmsAgents
      : ((p.agents as AgentCardItem[]) || []);

  const gridClass = isMobilePreview
    ? "grid-cols-1"
    : isTabletPreview
    ? "grid-cols-2"
    : "grid-cols-1 md:grid-cols-3";

  return (
    <div className="mx-auto space-y-8" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="max-w-2xl space-y-2">
        {Boolean(p.eyebrow) && (
          <div className="flex items-center gap-2">
            <EditableText
              editable={isEdit}
              tag="span"
              value={String(p.eyebrow)}
              onChange={(v) => update({ eyebrow: v })}
              className="text-xs font-semibold tracking-[0.18em] uppercase"
              style={{ color: accent }}
            />
            {isEdit && syncWithCms && (
              <span className="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-800">
                Live CMS Sync
              </span>
            )}
          </div>
        )}
        <EditableText
          editable={isEdit}
          tag="h2"
          value={String(p.heading || "Our Real Estate Advisors")}
          onChange={(v) => update({ heading: v })}
          className="text-3xl font-bold tracking-tight"
          style={{ fontFamily: headingFont }}
        />
        {Boolean(p.subheading) && (
          <EditableText
            editable={isEdit}
            tag="p"
            value={String(p.subheading)}
            onChange={(v) => update({ subheading: v })}
            className="text-sm opacity-75"
          />
        )}
      </div>

      <div className={`grid gap-6 ${gridClass}`}>
        {list.map((agent) => (
          <div
            key={agent.id}
            className="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs hover:shadow-lg transition-all text-slate-900"
          >
            <div className="relative aspect-[4/3] bg-slate-100 overflow-hidden">
              <img
                src={agent.photoUrl}
                alt={agent.name}
                className="w-full h-full object-cover object-top"
              />
              {agent.salesVolume && (
                <span className="absolute bottom-3 left-3 inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-950/85 text-white text-[11px] font-semibold backdrop-blur-xs">
                  <Award className="w-3.5 h-3.5 text-amber-400" />
                  {agent.salesVolume}
                </span>
              )}
            </div>
            <div className="p-5 space-y-3">
              <div>
                <h3 className="text-lg font-bold text-slate-950" style={{ fontFamily: headingFont }}>
                  {agent.name}
                </h3>
                <p className="text-xs font-medium text-slate-500">{agent.role}</p>
                {agent.licenseNumber && (
                  <p className="text-[10px] font-mono text-slate-400 mt-0.5">
                    {agent.licenseNumber}
                  </p>
                )}
              </div>
              {agent.specialties && (
                <p className="text-xs text-slate-600 leading-relaxed">
                  {agent.specialties}
                </p>
              )}
              <div className="pt-3 border-t border-slate-100 flex items-center gap-2">
                {agent.phone && (
                  <a
                    href={isEdit ? undefined : `tel:${agent.phone}`}
                    onClick={(e) => isEdit && e.preventDefault()}
                    className="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-800"
                  >
                    <Phone className="w-3.5 h-3.5" /> Call
                  </a>
                )}
                {agent.email && (
                  <a
                    href={isEdit ? undefined : `mailto:${agent.email}`}
                    onClick={(e) => isEdit && e.preventDefault()}
                    className="flex-1 inline-flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg text-xs font-semibold text-white hover:opacity-90"
                    style={{ backgroundColor: accent }}
                  >
                    <Mail className="w-3.5 h-3.5" /> Email
                  </a>
                )}
              </div>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

/* ============================================================
   6. NEIGHBORHOOD & AREA GUIDE CARDS
   ============================================================ */
function NeighborhoodGuideBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  isTabletPreview,
  headingFont,
  accent,
  update,
  onOpenMediaPicker,
}: RealEstateBlockProps) {
  const p = block.props;
  const items = (p.items as NeighborhoodItem[]) || [];
  const gridClass = isMobilePreview
    ? "grid-cols-1"
    : isTabletPreview
    ? "grid-cols-2"
    : "grid-cols-1 md:grid-cols-3";

  return (
    <div className="mx-auto space-y-8" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="max-w-2xl space-y-2">
        {Boolean(p.eyebrow) && (
          <EditableText
            editable={isEdit}
            tag="div"
            value={String(p.eyebrow)}
            onChange={(v) => update({ eyebrow: v })}
            className="text-xs font-semibold tracking-[0.18em] uppercase"
            style={{ color: accent }}
          />
        )}
        <EditableText
          editable={isEdit}
          tag="h2"
          value={String(p.heading || "Premier Neighborhoods")}
          onChange={(v) => update({ heading: v })}
          className="text-3xl font-bold tracking-tight"
          style={{ fontFamily: headingFont }}
        />
        {Boolean(p.subheading) && (
          <EditableText
            editable={isEdit}
            tag="p"
            value={String(p.subheading)}
            onChange={(v) => update({ subheading: v })}
            className="text-sm opacity-75"
          />
        )}
      </div>

      <div className={`grid gap-6 ${gridClass}`}>
        {items.map((area, idx) => (
          <div
            key={area.id}
            className="group relative rounded-2xl overflow-hidden bg-slate-900 text-white shadow-lg min-h-[340px] flex flex-col justify-end"
          >
            <img
              src={area.imageUrl}
              alt={area.name}
              className="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-700"
            />
            <div className="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/35 to-transparent" />

            <div className="absolute top-3.5 left-3.5 right-3.5 flex items-center justify-between gap-2 z-10">
              <span className="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 text-slate-950 backdrop-blur-xs">
                {area.avgPrice}
              </span>
              <span className="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-950/75 text-white backdrop-blur-xs">
                <Footprints className="w-3 h-3 text-emerald-400" />
                Walk {area.walkScore}
              </span>
            </div>

            {isEdit && onOpenMediaPicker && (
              <button
                type="button"
                onClick={(e) => {
                  e.stopPropagation();
                  onOpenMediaPicker((asset) => {
                    const next = items.map((it, i) =>
                      i === idx ? { ...it, imageUrl: asset.url } : it
                    );
                    update({ items: next });
                  });
                }}
                className="opacity-0 group-hover:opacity-100 transition-opacity absolute top-14 right-3.5 z-20 px-2.5 py-1 rounded bg-slate-900/90 text-white text-[10px] font-semibold"
              >
                Swap Photo
              </button>
            )}

            <div className="relative z-10 p-5 space-y-1.5">
              <div className="text-[11px] font-mono uppercase tracking-wider text-blue-300">
                {area.city} • {area.listingsCount} Active Homes
              </div>
              <h3 className="text-xl font-bold" style={{ fontFamily: headingFont }}>
                {area.name}
              </h3>
              <p className="text-xs text-slate-200/90 leading-relaxed line-clamp-2">
                {area.description}
              </p>
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}

/* ============================================================
   7. FLOOR PLAN & ARCHITECTURAL SPECS TABS
   ============================================================ */
function FloorPlanSpecsBlock({
  block,
  pageSettings,
  isEdit,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const levels = (p.levels as FloorPlanLevel[]) || [];
  const [activeIdx, setActiveIdx] = useState(0);
  const activeLevel = levels[activeIdx] || levels[0];

  return (
    <div className="mx-auto space-y-8" style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}>
      <div className="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div className="space-y-2 max-w-2xl">
          {Boolean(p.eyebrow) && (
            <EditableText
              editable={isEdit}
              tag="div"
              value={String(p.eyebrow)}
              onChange={(v) => update({ eyebrow: v })}
              className="text-xs font-semibold tracking-[0.18em] uppercase"
              style={{ color: accent }}
            />
          )}
          <EditableText
            editable={isEdit}
            tag="h2"
            value={String(p.heading || "Floor Plans & Dimensions")}
            onChange={(v) => update({ heading: v })}
            className="text-3xl font-bold tracking-tight"
            style={{ fontFamily: headingFont }}
          />
          {Boolean(p.subheading) && (
            <EditableText
              editable={isEdit}
              tag="p"
              value={String(p.subheading)}
              onChange={(v) => update({ subheading: v })}
              className="text-sm opacity-75"
            />
          )}
        </div>

        <div className="flex flex-wrap gap-1.5">
          {levels.map((lvl, idx) => (
            <button
              key={lvl.id}
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setActiveIdx(idx);
              }}
              className={`px-4 py-2 rounded-xl text-xs font-semibold border transition-all ${
                idx === activeIdx
                  ? "bg-slate-900 text-white border-slate-900 shadow-xs"
                  : "bg-white text-slate-700 border-slate-200 hover:border-slate-400"
              }`}
            >
              {lvl.levelName}
            </button>
          ))}
        </div>
      </div>

      {activeLevel && (
        <div className="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-slate-900 space-y-6">
          <div className="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-slate-100">
            <div>
              <div className="inline-flex items-center gap-2 text-xs font-mono uppercase tracking-wider text-slate-400">
                <Ruler className="w-3.5 h-3.5" style={{ color: accent }} />
                Architectural Level Breakdown
              </div>
              <h3 className="text-xl font-bold text-slate-950 mt-1" style={{ fontFamily: headingFont }}>
                {activeLevel.levelName}
              </h3>
            </div>
            <div className="px-4 py-2 rounded-xl bg-slate-100 text-sm font-bold font-mono text-slate-900">
              {activeLevel.totalSqft}
            </div>
          </div>

          <p className="text-sm text-slate-600 leading-relaxed">{activeLevel.highlights}</p>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
            {activeLevel.rooms.map((rm, rIdx) => (
              <div
                key={rIdx}
                className="flex items-center justify-between px-4 py-3 rounded-xl bg-slate-50 border border-slate-200/80"
              >
                <span className="text-sm font-medium text-slate-800">{rm.name}</span>
                <span className="text-xs font-mono font-bold text-slate-600 bg-white px-2.5 py-1 rounded-lg border border-slate-200">
                  {rm.dimensions}
                </span>
              </div>
            ))}
          </div>

          {Boolean(p.ctaText) && (
            <div className="pt-2">
              <a
                href={isEdit ? undefined : String(p.ctaUrl || "#tour")}
                onClick={(e) => isEdit && e.preventDefault()}
                className="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-semibold text-white hover:opacity-95"
                style={{ backgroundColor: accent }}
              >
                <SlidersHorizontal className="w-3.5 h-3.5" />
                {String(p.ctaText)}
              </a>
            </div>
          )}
        </div>
      )}
    </div>
  );
}

/* ============================================================
   8. SCHEDULE A PRIVATE VIEWING / TOUR BOOKING FORM
   ============================================================ */
function TourBookingBlock({
  block,
  pageSettings,
  isEdit,
  isMobilePreview,
  headingFont,
  accent,
  update,
}: RealEstateBlockProps) {
  const p = block.props;
  const [tourMode, setTourMode] = useState<"In-Person" | "Virtual Video">("In-Person");
  const [propertyTitle, setPropertyTitle] = useState(
    String(p.defaultPropertyTitle || "Signature Residence")
  );
  const [preferredDate, setPreferredDate] = useState("This Weekend • 2:00 PM");
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [phone, setPhone] = useState("");
  const [message, setMessage] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [submitted, setSubmitted] = useState(false);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    const handler = (ev: Event) => {
      const title = (ev as CustomEvent<string>).detail;
      if (title) setPropertyTitle(title);
    };
    window.addEventListener("estatecraft:select-tour-property", handler);
    return () => window.removeEventListener("estatecraft:select-tour-property", handler);
  }, []);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (isEdit) return;
    setError(null);
    setSubmitting(true);
    try {
      const res = await fetch("/api/inquiries", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          name,
          email,
          phone,
          inquiryType: String(p.inquiryType || "Schedule Tour"),
          tourMode,
          propertyTitle,
          preferredDate,
          message,
          pageSlug: typeof window !== "undefined" ? window.location.pathname : "",
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        setError(data.error || "Could not send request.");
      } else {
        setSubmitted(true);
      }
    } catch {
      setError("Network error while booking tour.");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      className={`mx-auto grid gap-10 items-center ${
        isMobilePreview ? "grid-cols-1" : "grid-cols-1 lg:grid-cols-12"
      }`}
      style={{ maxWidth: `${pageSettings.contentMaxWidth}px` }}
    >
      {/* Left Intro & Listing Advisor Card */}
      <div className={isMobilePreview ? "space-y-5" : "lg:col-span-5 space-y-6"}>
        <div className="space-y-3">
          {Boolean(p.eyebrow) && (
            <EditableText
              editable={isEdit}
              tag="div"
              value={String(p.eyebrow)}
              onChange={(v) => update({ eyebrow: v })}
              className="text-xs font-semibold tracking-[0.2em] uppercase text-blue-400"
            />
          )}
          <EditableText
            editable={isEdit}
            tag="h2"
            value={String(p.heading || "Schedule a Private Viewing")}
            onChange={(v) => update({ heading: v })}
            className="text-3xl md:text-4xl font-bold tracking-tight leading-tight"
            style={{ fontFamily: headingFont }}
          />
          {Boolean(p.subheading) && (
            <EditableText
              editable={isEdit}
              tag="p"
              value={String(p.subheading)}
              onChange={(v) => update({ subheading: v })}
              className="text-sm opacity-80 leading-relaxed"
            />
          )}
        </div>

        <div className="p-4 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 flex items-center gap-4">
          {Boolean(p.agentPhotoUrl) && (
            <img
              src={String(p.agentPhotoUrl)}
              alt={String(p.agentName || "Advisor")}
              className="w-14 h-14 rounded-full object-cover border-2 border-white/40 shrink-0"
            />
          )}
          <div>
            <div className="text-sm font-bold">{String(p.agentName || "Senior Advisor")}</div>
            <div className="text-xs opacity-75">{String(p.agentRole || "")}</div>
            {Boolean(p.agentPhone) && (
              <div className="text-xs font-mono text-blue-300 mt-1">
                {String(p.agentPhone)}
              </div>
            )}
          </div>
        </div>
      </div>

      {/* Right Interactive Booking Form */}
      <div className={isMobilePreview ? "" : "lg:col-span-7"}>
        <div className="bg-white text-slate-900 rounded-2xl p-6 sm:p-7 shadow-2xl border border-slate-200">
          {submitted && !isEdit ? (
            <div className="py-10 text-center space-y-3">
              <div className="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto">
                <CheckCircle2 className="w-6 h-6" />
              </div>
              <h3 className="text-lg font-bold text-slate-950">Tour Request Confirmed</h3>
              <p className="text-sm text-slate-600 max-w-md mx-auto">
                {String(p.successMessage || "Thank you! Our advisor will confirm shortly.")}
              </p>
              <button
                type="button"
                onClick={() => setSubmitted(false)}
                className="text-xs font-semibold text-blue-600 hover:underline pt-2"
              >
                Book another viewing
              </button>
            </div>
          ) : (
            <form onSubmit={handleSubmit} className="space-y-4">
              {/* Tour Mode Toggle */}
              <div className="grid grid-cols-2 gap-2 p-1 rounded-xl bg-slate-100">
                <button
                  type="button"
                  onClick={() => setTourMode("In-Person")}
                  className={`py-2 px-3 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-all ${
                    tourMode === "In-Person"
                      ? "bg-white text-slate-950 shadow-xs"
                      : "text-slate-500 hover:text-slate-800"
                  }`}
                >
                  <Home className="w-3.5 h-3.5" /> In-Person Tour
                </button>
                <button
                  type="button"
                  onClick={() => setTourMode("Virtual Video")}
                  className={`py-2 px-3 rounded-lg text-xs font-semibold flex items-center justify-center gap-1.5 transition-all ${
                    tourMode === "Virtual Video"
                      ? "bg-white text-slate-950 shadow-xs"
                      : "text-slate-500 hover:text-slate-800"
                  }`}
                >
                  <Video className="w-3.5 h-3.5" /> Live Video Tour
                </button>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Property of Interest
                  </label>
                  <input
                    type="text"
                    value={propertyTitle}
                    onChange={(e) => setPropertyTitle(e.target.value)}
                    className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Preferred Date & Time
                  </label>
                  <div className="relative">
                    <Calendar className="w-3.5 h-3.5 text-slate-400 absolute left-3 top-2.5" />
                    <input
                      type="text"
                      value={preferredDate}
                      onChange={(e) => setPreferredDate(e.target.value)}
                      placeholder="e.g. Saturday 2:00 PM"
                      className="w-full pl-8 pr-3 py-2 text-xs rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:border-blue-500"
                    />
                  </div>
                </div>
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Full Name *
                  </label>
                  <input
                    type="text"
                    required={!isEdit}
                    value={name}
                    onChange={(e) => setName(e.target.value)}
                    placeholder="Alex Morgan"
                    className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Email Address *
                  </label>
                  <input
                    type="email"
                    required={!isEdit}
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    placeholder="alex@domain.com"
                    className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1">
                    Phone Number
                  </label>
                  <input
                    type="tel"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    placeholder="(310) 555-0100"
                    className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-blue-500"
                  />
                </div>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">
                  Notes or Questions (Optional)
                </label>
                <textarea
                  rows={2}
                  value={message}
                  onChange={(e) => setMessage(e.target.value)}
                  placeholder="Share financing status, timing, or specific questions..."
                  className="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-blue-500"
                />
              </div>

              {error && (
                <p className="text-xs text-red-600 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                  {error}
                </p>
              )}

              <button
                type="submit"
                disabled={submitting}
                className="w-full py-3 px-4 rounded-xl text-sm font-semibold text-white hover:opacity-95 transition-opacity flex items-center justify-center gap-2 disabled:opacity-50"
                style={{ backgroundColor: accent }}
              >
                {submitting ? (
                  <Loader2 className="w-4 h-4 animate-spin" />
                ) : (
                  <Sparkles className="w-4 h-4" />
                )}
                {String(p.buttonText || "Confirm Tour Request")}
              </button>
            </form>
          )}
        </div>
      </div>
    </div>
  );
}
