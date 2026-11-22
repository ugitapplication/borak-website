"use client";

import { useEffect, useMemo, useState } from "react";
import { ArrowLeft, ArrowRight, Bath, BedDouble, Check, Eye, Loader2, MapPin, Maximize, Phone, Search, Send, Star, X } from "lucide-react";
import type { Agent, BlockNode, Property } from "@/lib/types";
import { CURRENCIES, ENQUIRY_TYPES, formatArea, formatPrice, label, LISTING_TYPES, PROPERTY_TYPES, shortAddress } from "@/lib/realestate-shared";
import { usePageRuntime } from "@/components/page-context";
import { readableOn } from "@/components/blocks/Interactive";
import { AgentCardView, AmenitiesView, FactsView, PropertyCardView, StatusBadge, propertyFacts } from "./views";

/* --------------------------------- fetching -------------------------------- */

function useFetch<T>(url: string | null): { data: T | null; loading: boolean } {
  const [data, setData] = useState<T | null>(null);
  const [loading, setLoading] = useState(!!url);
  useEffect(() => {
    if (!url) return;
    let live = true;
    setLoading(true);
    fetch(url)
      .then((r) => r.json())
      .then((j) => {
        if (!live) return;
        setData(j as T);
        setLoading(false);
      })
      .catch(() => live && setLoading(false));
    return () => {
      live = false;
    };
  }, [url]);
  return { data, loading };
}

export function useProperty(propertyId?: number | null, embedded?: Property | null): Property | null {
  const [local, setLocal] = useState<Property | null>(embedded ?? null);
  const key = propertyId ? String(propertyId) : "";
  useEffect(() => {
    if (embedded) {
      setLocal(embedded);
      return;
    }
    if (!key) return;
    let live = true;
    fetch(`/api/properties/${key}`)
      .then((r) => r.json())
      .then((j) => live && j.property && setLocal(j.property))
      .catch(() => undefined);
    return () => {
      live = false;
    };
  }, [key, embedded]);
  return local;
}

export function useAgent(agentId?: number | null, embedded?: Agent | null): Agent | null {
  const [local, setLocal] = useState<Agent | null>(embedded ?? null);
  const key = agentId ? String(agentId) : "";
  useEffect(() => {
    if (embedded) {
      setLocal(embedded);
      return;
    }
    if (!key) return;
    let live = true;
    fetch(`/api/agents/${key}`)
      .then((r) => r.json())
      .then((j) => live && j.agent && setLocal(j.agent))
      .catch(() => undefined);
    return () => {
      live = false;
    };
  }, [key, embedded]);
  return local;
}

/* ------------------------------- skeletons -------------------------------- */

function CardSkeleton() {
  return (
    <div className="overflow-hidden rounded-2xl border border-black/8 bg-white">
      <div className="aspect-16/11 animate-pulse bg-black/6" />
      <div className="grid gap-2 p-4">
        <div className="h-3 w-1/3 animate-pulse rounded bg-black/6" />
        <div className="h-4 w-4/5 animate-pulse rounded bg-black/6" />
        <div className="h-3 w-2/3 animate-pulse rounded bg-black/6" />
      </div>
    </div>
  );
}

/* ------------------------------ listing grid ------------------------------ */

export function ListingGrid({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const ids = (p.manual ?? []).map((m: any) => m?.propertyId).filter(Boolean);
  const url = useMemo(() => {
    const q = new URLSearchParams();
    if (p.source === "manual") {
      if (!ids.length) return null;
      q.set("ids", ids.join(","));
      q.set("limit", String(ids.length));
    } else {
      if (p.source === "featured") q.set("featured", "1");
      q.set("limit", String(p.limit ?? 6));
      if (p.listingType) q.set("listingType", String(p.listingType));
      if (p.propertyType) q.set("propertyType", String(p.propertyType));
      if (p.city) q.set("city", String(p.city));
      if (p.beds) q.set("beds", String(p.beds));
      if (p.minPrice) q.set("minPrice", String(p.minPrice));
      if (p.maxPrice) q.set("maxPrice", String(p.maxPrice));
      if (p.sort) q.set("sort", String(p.sort));
    }
    return `/api/properties?${q.toString()}`;
  }, [JSON.stringify({ p, ids })]); // eslint-disable-line react-hooks/exhaustive-deps

  const embedded: Property[] | null = Array.isArray(p.properties) && p.properties.length ? p.properties : null;
  const { data, loading } = useFetch<{ properties: Property[] }>(embedded ? null : url);
  const list = embedded ?? data?.properties ?? [];
  const columns = p.columns ?? 3;

  return (
    <div>
      {(p.heading || p.subheading) && (
        <div className="mb-8 flex flex-wrap items-end justify-between gap-4">
          <div className="max-w-2xl">
            {p.heading && <h2 className="text-[clamp(26px,3.4vw,38px)] leading-[1.1] font-bold tracking-[-0.025em]">{p.heading}</h2>}
            {p.subheading && <p className="mt-2.5 text-[15.5px] leading-relaxed opacity-65">{p.subheading}</p>}
          </div>
          {p.showViewAll && (
            <a
              href={editable ? undefined : p.viewAllHref || "/properties"}
              onClick={editable ? (e) => e.preventDefault() : undefined}
              className="group inline-flex items-center gap-2 rounded-full border px-4 py-2.5 text-[13px] font-semibold transition"
              style={{ borderColor: `${accent}55`, color: accent }}
            >
              {p.viewAllLabel || "View all listings"}
              <ArrowRight size={15} className="transition group-hover:translate-x-0.5" />
            </a>
          )}
        </div>
      )}

      {loading && (
        <div className="grid gap-6" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))` }}>
          {Array.from({ length: Math.min(columns * 2, p.limit ?? 6) }).map((_, i) => (
            <CardSkeleton key={i} />
          ))}
        </div>
      )}

      {!loading && !list.length && (
        <div className="rounded-2xl border border-dashed border-black/15 p-10 text-center text-[14px] opacity-60">
          No listings match these filters yet. Add properties from the CMS dashboard.
        </div>
      )}

      {!loading && !!list.length && (
        <div className="grid gap-6" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))` }}>
          {list.map((property) => (
            <PropertyCardView
              key={property.id}
              property={property}
              accent={accent}
              variant={p.cardStyle ?? "modern"}
              onClick={editable ? (e) => e.preventDefault() : undefined}
            />
          ))}
        </div>
      )}
    </div>
  );
}

/* ------------------------------ search block ------------------------------ */

export function SearchBar({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const { data } = useFetch<{ cities: string[] }>("/api/properties?limit=1&facets=1");
  const cities = Array.isArray(p.cities) && p.cities.length ? p.cities : data?.cities ?? [];
  const [form, setForm] = useState({
    q: "",
    listingType: "",
    propertyType: "",
    city: "",
    beds: "",
    maxPrice: "",
    ...(p.initial ?? {}),
  });
  const set = (k: string) => (e: any) => setForm((f: Record<string, string>) => ({ ...f, [k]: e.target.value }));

  const field = "w-full rounded-xl border border-black/12 bg-white px-3.5 py-3 text-[13.5px] outline-none transition focus:border-current";

  function submit(e: React.FormEvent) {
    e.preventDefault();
    if (editable) return;
    const q = new URLSearchParams();
    Object.entries(form).forEach(([k, v]) => v && q.set(k, String(v)));
    window.location.href = `${p.action || "/properties"}?${q.toString()}`;
  }

  return (
    <div>
      {p.title && <h2 className="text-center text-[clamp(26px,4vw,44px)] leading-[1.08] font-bold tracking-[-0.03em]">{p.title}</h2>}
      {p.subtitle && <p className="mx-auto mt-3 max-w-xl text-center text-[16px] opacity-70">{p.subtitle}</p>}
      <form onSubmit={submit} className={`mt-7 grid gap-3 ${p.title || p.subtitle ? "" : ""}`} style={{ gridTemplateColumns: "repeat(auto-fit, minmax(150px, 1fr))" }}>
        {p.keyword && (
          <div className="relative" style={{ gridColumn: "span 2" }}>
            <Search size={15} className="absolute top-1/2 left-3.5 -translate-y-1/2 opacity-40" />
            <input className={field} style={{ paddingLeft: 38 }} placeholder="Search by address, city or keyword" value={form.q} onChange={set("q")} />
          </div>
        )}
        {p.listingType && (
          <select className={field} value={form.listingType} onChange={set("listingType")}>
            <option value="">Buy or rent</option>
            {LISTING_TYPES.map((t) => (
              <option key={t.value} value={t.value}>
                {t.label}
              </option>
            ))}
          </select>
        )}
        {p.propertyType && (
          <select className={field} value={form.propertyType} onChange={set("propertyType")}>
            <option value="">Property type</option>
            {PROPERTY_TYPES.map((t) => (
              <option key={t.value} value={t.value}>
                {t.label}
              </option>
            ))}
          </select>
        )}
        {p.city && (
          <select className={field} value={form.city} onChange={set("city")}>
            <option value="">Any area</option>
            {cities.map((c) => (
              <option key={c} value={c}>
                {c}
              </option>
            ))}
          </select>
        )}
        {p.beds && (
          <select className={field} value={form.beds} onChange={set("beds")}>
            <option value="">Bedrooms</option>
            {[1, 2, 3, 4, 5].map((n) => (
              <option key={n} value={n}>
                {n}+ beds
              </option>
            ))}
          </select>
        )}
        {p.maxPrice && (
          <select className={field} value={form.maxPrice} onChange={set("maxPrice")}>
            <option value="">Max price</option>
            {[300000, 500000, 750000, 1000000, 1500000, 2500000, 5000000].map((n) => (
              <option key={n} value={n}>
                {CURRENCIES[p.currency ?? "USD"] ?? "$"}
                {(n / 1000000).toFixed(n % 1000000 === 0 ? 0 : 2)}M
              </option>
            ))}
          </select>
        )}
        <button
          type="submit"
          className="cms-button inline-flex items-center justify-center gap-2 rounded-xl px-6 py-3 text-[14px] font-bold transition"
          style={{ background: accent, color: readableOn(accent) }}
        >
          <Search size={16} /> {p.submitLabel || "Search"}
        </button>
      </form>
    </div>
  );
}

/* -------------------------------- gallery --------------------------------- */

export function Gallery({
  images,
  layout = "hero",
  columns = 4,
  gap = 10,
  radius = 20,
  title = "Photo",
}: {
  images: { url: string; caption?: string }[];
  layout?: "hero" | "grid";
  columns?: number;
  gap?: number;
  radius?: number;
  title?: string;
}) {
  const [open, setOpen] = useState<number | null>(null);
  const list = images.filter((i) => i?.url);
  if (!list.length)
    return (
      <div className="grid aspect-16/10 place-items-center rounded-2xl border border-dashed border-black/15 text-[14px] opacity-50">
        No photos added yet
      </div>
    );

  const close = () => setOpen(null);
  const step = (dir: number) => setOpen((i) => (i === null ? null : (i + dir + list.length) % list.length));

  useEffect(() => {
    if (open === null) return;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") close();
      if (e.key === "ArrowRight") step(1);
      if (e.key === "ArrowLeft") step(-1);
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  });

  return (
    <>
      {layout === "hero" ? (
        <div className="grid gap-2.5" style={{ gridTemplateColumns: "2fr 1fr", gap }}>
          <button
            type="button"
            onClick={() => setOpen(0)}
            className="relative overflow-hidden text-left"
            style={{ borderRadius: radius, aspectRatio: "16 / 10", gridColumn: "1", gridRow: "1 / span 2" }}
          >
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={list[0].url} alt={list[0].caption ?? title} className="h-full w-full object-cover transition duration-700 hover:scale-[1.03]" />
            <span className="absolute right-3 bottom-3 rounded-full bg-black/65 px-3 py-1.5 text-[11.5px] font-semibold text-white backdrop-blur">
              View all {list.length} photos
            </span>
          </button>
          {list.slice(1, 3).map((im, i) => (
            <button
              key={i}
              type="button"
              onClick={() => setOpen(i + 1)}
              className="overflow-hidden"
              style={{ borderRadius: radius, aspectRatio: "16 / 8", gridColumn: "2", gridRow: String(i + 1) }}
            >
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={im.url} alt={im.caption ?? title} className="h-full w-full object-cover transition duration-700 hover:scale-[1.05]" />
            </button>
          ))}
        </div>
      ) : (
        <div className="grid" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))`, gap }}>
          {list.map((im, i) => (
            <button key={i} type="button" onClick={() => setOpen(i)} className="overflow-hidden" style={{ borderRadius: radius - 6, aspectRatio: "4 / 3" }}>
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={im.url} alt={im.caption ?? title} className="h-full w-full object-cover transition duration-700 hover:scale-[1.06]" />
            </button>
          ))}
        </div>
      )}

      {open !== null && (
        <div className="fixed inset-0 z-[200] flex items-center justify-center bg-black/92 p-6" onClick={close}>
          <button type="button" onClick={close} className="absolute top-5 right-5 grid h-10 w-10 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20">
            <X size={18} />
          </button>
          <button type="button" onClick={(e) => { e.stopPropagation(); step(-1); }} className="absolute left-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20">
            <ArrowLeft size={18} />
          </button>
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src={list[open].url} alt={list[open].caption ?? title} className="max-h-[82vh] max-w-[88vw] rounded-xl object-contain" onClick={(e) => e.stopPropagation()} />
          <button type="button" onClick={(e) => { e.stopPropagation(); step(1); }} className="absolute right-4 grid h-11 w-11 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20">
            <ArrowRight size={18} />
          </button>
          <div className="absolute bottom-6 left-1/2 -translate-x-1/2 text-center text-white">
            <div className="text-[13px] font-semibold">{list[open].caption ?? title}</div>
            <div className="mt-1 text-[11.5px] opacity-60">
              {open + 1} / {list.length}
            </div>
          </div>
        </div>
      )}
    </>
  );
}

export function GalleryBlock({ node, accent }: { node: BlockNode; accent: string }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const images = property && !p.images?.length
    ? [{ url: property.coverImage ?? "", caption: property.title }, ...(property.images ?? [])].filter((i) => i.url)
    : (p.images ?? []).filter((i: any) => i?.url);
  return (
    <Gallery
      images={images}
      layout={p.layout ?? "hero"}
      columns={p.columns ?? 4}
      gap={p.gap ?? 10}
      radius={node.styles?.radius ?? 20}
      title={property?.title ?? "Photo"}
    />
  );
}

/* ------------------------------ property hero ----------------------------- */

export function PropertyHero({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  if (!property)
    return (
      <div className="rounded-2xl border border-dashed border-black/15 p-8 text-[14px] opacity-60">
        Link a listing in the inspector to build this header.
      </div>
    );

  const btn = (href: string, txt: string, primary: boolean) => (
    <a
      key={txt}
      href={editable ? undefined : href}
      onClick={editable ? (e) => e.preventDefault() : undefined}
      className="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-[14px] font-bold transition"
      style={
        primary
          ? { background: accent, color: readableOn(accent), boxShadow: `0 10px 24px ${accent}40` }
          : { border: `1.5px solid ${accent}55`, color: accent }
      }
    >
      {txt}
    </a>
  );

  return (
    <div>
      <div className="flex flex-wrap items-start justify-between gap-5">
        <div className="min-w-0 flex-1">
          <div className="flex flex-wrap items-center gap-2.5">
            <StatusBadge status={property.status} />
            <span className="rounded-full bg-black/6 px-2.5 py-1 text-[10.5px] font-bold tracking-[0.06em] uppercase">
              {label(LISTING_TYPES, property.listingType)}
            </span>
            <span className="rounded-full bg-black/6 px-2.5 py-1 text-[10.5px] font-bold tracking-[0.06em] uppercase">
              {label(PROPERTY_TYPES, property.propertyType)}
            </span>
            {property.featured && (
              <span className="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10.5px] font-bold tracking-[0.06em] uppercase" style={{ background: `${accent}1a`, color: accent }}>
                <Star size={11} fill={accent} /> Featured
              </span>
            )}
          </div>
          <h1 className="mt-3 text-[clamp(28px,4vw,44px)] leading-[1.06] font-bold tracking-[-0.03em]">{property.title}</h1>
          <p className="mt-2.5 flex items-center gap-2 text-[15px] opacity-70">
            <MapPin size={16} style={{ color: accent }} />
            {shortAddress(property)}
          </p>
        </div>
        <div className="text-right">
          <div className="text-[11px] font-bold tracking-[0.12em] uppercase opacity-50">
            {property.listingType === "rent" ? "Monthly rent" : "Asking price"}
          </div>
          <div className="mt-1 text-[clamp(28px,4vw,42px)] leading-none font-black tracking-[-0.03em]" style={{ color: accent }}>
            {formatPrice(property)}
          </div>
          <div className="mt-2 text-[12.5px] opacity-55">
            {property.area ? `${Math.round(property.price / property.area).toLocaleString()} per sqft` : "Ref " + String(property.id).padStart(5, "0")}
          </div>
        </div>
      </div>

      <div className="mt-6 flex flex-wrap items-center gap-x-7 gap-y-3 border-y border-black/10 py-4 text-[14px] font-medium">
        <span className="flex items-center gap-2">
          <BedDouble size={17} style={{ color: accent }} /> {property.bedrooms} beds
        </span>
        <span className="flex items-center gap-2">
          <Bath size={17} style={{ color: accent }} /> {property.bathrooms} baths
        </span>
        <span className="flex items-center gap-2">
          <Maximize size={17} style={{ color: accent }} /> {formatArea(property)}
        </span>
        {property.garage ? (
          <span className="flex items-center gap-2 opacity-75">🚗 {property.garage} garage</span>
        ) : null}
        {property.yearBuilt ? <span className="opacity-75">Built {property.yearBuilt}</span> : null}
        <span className="flex items-center gap-2 opacity-55">
          <Eye size={15} /> {property.views} views
        </span>
        {p.showActions && (
          <span className="ml-auto flex flex-wrap gap-2.5">
            {p.viewingLabel && btn(p.viewingHref || "#enquiry", p.viewingLabel, true)}
            {property.videoTour && p.tourLabel && btn(property.videoTour, p.tourLabel, false)}
          </span>
        )}
      </div>
    </div>
  );
}

/* ------------------------------ facts & amenities ------------------------- */

export function FactsBlock({ node, accent }: { node: BlockNode; accent: string }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const extra = (p.items ?? []).filter((i: any) => i?.label);
  const facts = [
    ...(property ? propertyFacts(property) : []),
    ...extra.map((e: any) => ({ icon: e.icon, label: e.label, value: e.value })),
  ];
  if (!facts.length) return <div className="rounded-xl border border-dashed border-black/15 p-6 text-[13.5px] opacity-60">Link a listing or add facts manually.</div>;
  return <FactsView facts={facts} columns={p.columns ?? 4} accent={accent} />;
}

export function AmenitiesBlock({ node, accent }: { node: BlockNode; accent: string }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const items: string[] = property && !p.items?.length ? property.amenities ?? [] : p.items ?? [];
  return (
    <div>
      {p.title && <h3 className="mb-4 text-[20px] font-bold tracking-[-0.015em]">{p.title}</h3>}
      {items.length ? (
        <AmenitiesView items={items} columns={p.columns ?? 3} variant={p.style ?? "grid"} accent={accent} />
      ) : (
        <p className="text-[13.5px] opacity-60">No amenities listed.</p>
      )}
    </div>
  );
}

/* -------------------------------- floor plans ----------------------------- */

export function FloorPlansBlock({ node, accent }: { node: BlockNode; accent: string }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const plans = (property && !p.plans?.length ? property.floorPlans : p.plans) ?? [];
  const [active, setActive] = useState(0);
  if (!plans.length) return <div className="rounded-xl border border-dashed border-black/15 p-6 text-[13.5px] opacity-60">No floor plans added.</div>;
  const plan = plans[Math.min(active, plans.length - 1)];
  return (
    <div>
      {p.title && <h3 className="mb-4 text-[20px] font-bold tracking-[-0.015em]">{p.title}</h3>}
      <div className="flex flex-wrap gap-2">
        {plans.map((pl: any, i: number) => (
          <button
            key={i}
            type="button"
            onClick={() => setActive(i)}
            className="rounded-lg px-4 py-2 text-[13px] font-semibold transition"
            style={i === active ? { background: accent, color: readableOn(accent) } : { background: "rgba(0,0,0,0.05)" }}
          >
            {pl?.name || `Plan ${i + 1}`}
          </button>
        ))}
      </div>
      <div className="mt-4 grid gap-4 md:grid-cols-[1.4fr_1fr]">
        <div className="overflow-hidden rounded-2xl border border-black/8 bg-white">
          {plan?.url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={plan.url} alt={plan.name ?? "Floor plan"} className="h-full w-full object-contain" />
          ) : (
            <div className="grid aspect-4/3 place-items-center text-[13px] opacity-50">Upload a plan image</div>
          )}
        </div>
        <div className="grid content-start gap-3">
          {[
            { l: "Area", v: plan?.area ? `${Number(plan.area).toLocaleString()} sqft` : "—" },
            { l: "Bedrooms", v: plan?.beds ?? "—" },
            { l: "Bathrooms", v: plan?.baths ?? "—" },
          ].map((r) => (
            <div key={r.l} className="flex items-center justify-between rounded-xl border border-black/8 bg-white px-4 py-3">
              <span className="text-[12px] font-bold tracking-[0.08em] uppercase opacity-55">{r.l}</span>
              <span className="text-[15px] font-bold">{r.v}</span>
            </div>
          ))}
        </div>
      </div>
    </div>
  );
}

/* ----------------------------- mortgage calc ------------------------------ */

export function MortgageCalc({ node, accent }: { node: BlockNode; accent: string }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const [price, setPrice] = useState<number>(p.price ?? 850000);
  const [down, setDown] = useState<number>(p.downPayment ?? 20);
  const [rate, setRate] = useState<number>(p.rate ?? 5.4);
  const [years, setYears] = useState<number>(Number(p.years ?? 30));

  useEffect(() => {
    if (property?.price) setPrice(property.price);
  }, [property?.price]);
  useEffect(() => {
    setPrice(p.price ?? 850000);
    setDown(p.downPayment ?? 20);
    setRate(p.rate ?? 5.4);
    setYears(Number(p.years ?? 30));
  }, [node.id]); // eslint-disable-line react-hooks/exhaustive-deps

  const symbol = CURRENCIES[p.currency ?? "USD"] ?? "$";
  const principal = Math.max(0, price * (1 - down / 100));
  const r = rate / 100 / 12;
  const n = years * 12;
  const monthly = r === 0 ? principal / Math.max(n, 1) : (principal * r) / (1 - Math.pow(1 + r, -n));
  const total = monthly * n;
  const interest = Math.max(0, total - principal);
  const fmt = (v: number) => `${symbol}${Math.round(v).toLocaleString()}`;

  const input = "w-full rounded-xl border border-black/12 bg-white px-3 py-2.5 text-[13.5px] outline-none focus:border-current";

  return (
    <div>
      <h3 className="text-[19px] font-bold tracking-[-0.015em]">{p.title || "Mortgage calculator"}</h3>
      {property && (
        <p className="mt-1 text-[12.5px] opacity-60">
          Prefilled from <span className="font-semibold">{property.title}</span>
        </p>
      )}

      <div className="mt-5 grid gap-4 sm:grid-cols-2">
        <label className="block">
          <span className="mb-1.5 block text-[11px] font-bold tracking-[0.08em] uppercase opacity-55">Property price</span>
          <input type="number" className={input} value={price} min={0} step={5000} onChange={(e) => setPrice(Number(e.target.value))} />
        </label>
        <label className="block">
          <span className="mb-1.5 block text-[11px] font-bold tracking-[0.08em] uppercase opacity-55">Down payment · {down}%</span>
          <input type="range" min={0} max={80} value={down} onChange={(e) => setDown(Number(e.target.value))} className="mt-3 w-full accent-current" style={{ color: accent }} />
        </label>
        <label className="block">
          <span className="mb-1.5 block text-[11px] font-bold tracking-[0.08em] uppercase opacity-55">Interest rate · {rate}%</span>
          <input type="number" className={input} value={rate} min={0} max={30} step={0.1} onChange={(e) => setRate(Number(e.target.value))} />
        </label>
        <label className="block">
          <span className="mb-1.5 block text-[11px] font-bold tracking-[0.08em] uppercase opacity-55">Term</span>
          <select className={input} value={years} onChange={(e) => setYears(Number(e.target.value))}>
            {[10, 15, 20, 25, 30, 40].map((y) => (
              <option key={y} value={y}>
                {y} years
              </option>
            ))}
          </select>
        </label>
      </div>

      <div className="mt-5 rounded-2xl p-5" style={{ background: `${accent}12`, border: `1px solid ${accent}33` }}>
        <div className="text-[11px] font-bold tracking-[0.1em] uppercase opacity-60">Estimated monthly payment</div>
        <div className="mt-1 text-[36px] leading-none font-black tracking-[-0.03em]" style={{ color: accent }}>
          {fmt(monthly)}
        </div>
        <div className="mt-4 grid grid-cols-3 gap-3 text-[12.5px]">
          <div>
            <div className="opacity-55">Loan amount</div>
            <div className="mt-0.5 font-bold">{fmt(principal)}</div>
          </div>
          <div>
            <div className="opacity-55">Total interest</div>
            <div className="mt-0.5 font-bold">{fmt(interest)}</div>
          </div>
          <div>
            <div className="opacity-55">Total paid</div>
            <div className="mt-0.5 font-bold">{fmt(total)}</div>
          </div>
        </div>
      </div>
      {p.note && <p className="mt-3 text-[11.5px] leading-relaxed opacity-55">{p.note}</p>}
    </div>
  );
}

/* ------------------------------- enquiry form ----------------------------- */

export function EnquiryForm({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const property = useProperty(p.propertyId, p.property ?? null);
  const agent = useAgent(p.agentId, p.agent ?? null);
  const { slug, pageId } = usePageRuntime();
  const [sent, setSent] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [type, setType] = useState(ENQUIRY_TYPES[0].value);

  const input = "w-full rounded-xl border border-black/12 bg-white px-3.5 py-3 text-[14px] outline-none transition focus:border-current";

  async function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    if (editable) return;
    setBusy(true);
    setError("");
    const data = Object.fromEntries(new FormData(e.currentTarget).entries()) as Record<string, string>;
    try {
      const res = await fetch("/api/leads", {
        method: "POST",
        headers: { "content-type": "application/json" },
        body: JSON.stringify({
          pageId,
          pageSlug: slug,
          propertyId: property?.id ?? p.propertyId ?? null,
          propertyTitle: property?.title ?? null,
          agentId: agent?.id ?? p.agentId ?? null,
          enquiryType: type,
          formName: p.title || "Property enquiry",
          data,
        }),
      });
      if (!res.ok) throw new Error("bad");
      setSent(true);
    } catch {
      setError("Could not send your enquiry. Please call us instead.");
    } finally {
      setBusy(false);
    }
  }

  if (sent)
    return (
      <div className="rounded-2xl p-6" style={{ background: `${accent}12`, border: `1px solid ${accent}44` }}>
        <span className="grid h-10 w-10 place-items-center rounded-full" style={{ background: accent, color: readableOn(accent) }}>
          <Check size={18} />
        </span>
        <p className="mt-3 text-[16px] font-bold">{p.successMessage || "Thanks — we'll be in touch."}</p>
        {property && <p className="mt-1 text-[13.5px] opacity-70">About: {property.title}</p>}
      </div>
    );

  return (
    <div>
      <h3 className="text-[19px] font-bold tracking-[-0.015em]">{p.title || "Arrange a viewing"}</h3>
      {p.subtitle && <p className="mt-1.5 text-[13.5px] leading-relaxed opacity-65">{p.subtitle}</p>}

      {property && (
        <div className="mt-4 flex items-center gap-3 rounded-xl border border-black/8 bg-black/3 p-2.5">
          {property.coverImage || property.images?.[0]?.url ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={property.coverImage || property.images[0].url} alt="" className="h-12 w-16 rounded-lg object-cover" />
          ) : null}
          <div className="min-w-0">
            <div className="truncate text-[13px] font-bold">{property.title}</div>
            <div className="text-[12px] font-semibold" style={{ color: accent }}>
              {formatPrice(property)}
            </div>
          </div>
        </div>
      )}

      {agent && (
        <div className="mt-3 flex items-center gap-3">
          {agent.photo && (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={agent.photo} alt={agent.name} className="h-11 w-11 rounded-full object-cover" />
          )}
          <div>
            <div className="text-[13.5px] font-bold">{agent.name}</div>
            <div className="text-[12px] opacity-60">
              {agent.role}
              {agent.phone ? ` · ${agent.phone}` : ""}
            </div>
          </div>
        </div>
      )}

      <form onSubmit={submit} className="mt-4 grid gap-3">
        {p.enquiryTypes && (
          <div className="flex flex-wrap gap-1.5">
            {ENQUIRY_TYPES.map((t) => (
              <button
                key={t.value}
                type="button"
                onClick={() => setType(t.value)}
                className="rounded-full border px-3 py-1.5 text-[12px] font-semibold transition"
                style={type === t.value ? { background: accent, borderColor: accent, color: readableOn(accent) } : { borderColor: "rgba(0,0,0,0.14)" }}
              >
                {t.label}
              </button>
            ))}
          </div>
        )}
        <input name="name" required placeholder="Full name" className={input} />
        <div className="grid gap-3 sm:grid-cols-2">
          <input name="email" type="email" required placeholder="Email" className={input} />
          {p.phone ? <input name="phone" placeholder="Phone" className={input} /> : <input name="phone" type="hidden" />}
        </div>
        <textarea name="message" rows={4} placeholder={property ? `I'd like to view ${property.title}…` : "Your message"} className={input} />
        {error && <p className="text-[12.5px] text-red-600">{error}</p>}
        <button
          type="submit"
          disabled={busy}
          className="cms-button inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-[14.5px] font-bold transition disabled:opacity-60"
          style={{ background: accent, color: readableOn(accent), boxShadow: `0 10px 24px ${accent}40` }}
        >
          {busy ? <Loader2 size={16} className="animate-spin" /> : <Send size={16} />}
          {busy ? "Sending…" : p.submitLabel || "Send enquiry"}
        </button>
        {(agent?.phone || agent?.email) && (
          <p className="text-center text-[12.5px] opacity-60">
            Prefer to talk?{" "}
            {agent.phone && (
              <a href={`tel:${agent.phone}`} className="font-semibold" style={{ color: accent }}>
                <Phone size={12} className="mr-1 inline" />
                {agent.phone}
              </a>
            )}
          </p>
        )}
      </form>
    </div>
  );
}

/* ---------------------------------- agents -------------------------------- */

export function AgentList({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const url = useMemo(() => {
    const q = new URLSearchParams({ limit: String(p.limit ?? 4) });
    if (p.source === "featured") q.set("featured", "1");
    return `/api/agents?${q.toString()}`;
  }, [JSON.stringify(p)]); // eslint-disable-line react-hooks/exhaustive-deps
  const embeddedAgents: Agent[] | null = Array.isArray(p.agents) && p.agents.length ? p.agents : null;
  const { data, loading } = useFetch<{ agents: Agent[] }>(embeddedAgents ? null : url);
  const list = embeddedAgents ?? data?.agents ?? [];

  return (
    <div>
      {(p.heading || p.subheading) && (
        <div className="mb-8 text-center">
          {p.heading && <h2 className="text-[clamp(26px,3.4vw,38px)] leading-[1.1] font-bold tracking-[-0.025em]">{p.heading}</h2>}
          {p.subheading && <p className="mx-auto mt-2.5 max-w-xl text-[15.5px] opacity-65">{p.subheading}</p>}
        </div>
      )}
      {loading ? (
        <div className="grid gap-5" style={{ gridTemplateColumns: `repeat(${p.columns ?? 4}, minmax(0,1fr))` }}>
          {Array.from({ length: p.columns ?? 4 }).map((_, i) => (
            <CardSkeleton key={i} />
          ))}
        </div>
      ) : (
        <div className="grid gap-5" style={{ gridTemplateColumns: `repeat(${p.columns ?? 4}, minmax(0,1fr))` }}>
          {list.map((a) => (
            <AgentCardView key={a.id} agent={a} accent={accent} onClick={editable ? (e) => e.preventDefault() : undefined} />
          ))}
        </div>
      )}
    </div>
  );
}

export function AgentCardBlock({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const linked = useAgent(p.agentId);
  const agent: Agent =
    linked ??
    ({
      id: 0,
      name: p.name ?? "Agent name",
      slug: "#",
      role: p.role ?? "",
      photo: p.photo,
      email: p.email,
      phone: p.phone,
      bio: p.bio ?? "",
      specialties: [],
      socials: {},
      featured: false,
      published: true,
    } as Agent);
  return (
    <AgentCardView
      agent={agent}
      accent={accent}
      href={editable ? undefined : p.href || (p.agentId ? `/agents/${agent.slug}` : undefined)}
      onClick={editable ? (e) => e.preventDefault() : undefined}
    />
  );
}

export function PropertyCardBlock({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const linked = useProperty(p.propertyId);
  if (linked)
    return (
      <PropertyCardView
        property={linked}
        accent={accent}
        variant={p.cardStyle ?? "modern"}
        onClick={editable ? (e) => e.preventDefault() : undefined}
      />
    );

  const manual = {
    id: 0,
    title: p.title ?? "Listing title",
    slug: "#",
    description: "",
    price: 0,
    currency: "USD",
    priceOnRequest: true,
    listingType: "sale",
    status: "available",
    propertyType: "house",
    bedrooms: Number(p.beds ?? 0),
    bathrooms: Number(p.baths ?? 0),
    area: 0,
    areaUnit: "sqft",
    garage: 0,
    address: p.address ?? "",
    country: "",
    coverImage: p.image ?? "",
    images: [],
    amenities: [],
    floorPlans: [],
    featured: false,
    published: true,
    views: 0,
  } as unknown as Property;

  return (
    <div className="group h-full">
      <a href={editable ? undefined : p.href || "#"} onClick={editable ? (e) => e.preventDefault() : undefined} style={{ textDecoration: "none", color: "inherit" }}>
        <div className="flex h-full flex-col overflow-hidden rounded-2xl bg-white" style={{ border: "1px solid rgba(16,20,26,0.08)", boxShadow: "0 8px 24px rgba(15,20,30,0.07)" }}>
          <div className="relative aspect-16/11 overflow-hidden bg-[#e8eaee]">
            {manual.coverImage && (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={manual.coverImage} alt={manual.title} className="h-full w-full object-cover transition duration-700 group-hover:scale-105" />
            )}
            <div className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 bg-gradient-to-t from-black/70 to-transparent p-3">
              <span className="text-[19px] font-extrabold text-white">{p.price}</span>
              {p.badge && <span className="rounded-full bg-white/90 px-2 py-0.5 text-[10.5px] font-bold">{p.badge}</span>}
            </div>
          </div>
          <div className="flex flex-1 flex-col p-4">
            <h3 className="text-[17px] leading-snug font-bold">{p.title}</h3>
            <p className="mt-1.5 flex items-center gap-1.5 text-[13px] opacity-60">
              <MapPin size={14} /> {p.address}
            </p>
            <div className="mt-3.5 border-t border-black/8 pt-3.5 text-[13.5px] font-medium opacity-80">
              {p.beds} beds · {p.baths} baths · {p.area}
            </div>
          </div>
        </div>
      </a>
    </div>
  );
}

export function LiveCount({ accent, fallback }: { accent: string; fallback?: string }) {
  const { data } = useFetch<{ total: number }>("/api/properties?limit=1&count=1");
  return <>{data?.total ? data.total.toLocaleString() : fallback ?? "—"}</>;
}

export function AreaGuide({ node, accent, editable }: { node: BlockNode; accent: string; editable?: boolean }) {
  const p = node.props ?? {};
  const areas = p.areas ?? [];
  return (
    <div>
      {(p.title || p.subtitle) && (
        <div className="mb-8 max-w-2xl">
          {p.title && <h2 className="text-[clamp(26px,3.4vw,38px)] leading-[1.1] font-bold tracking-[-0.025em]">{p.title}</h2>}
          {p.subtitle && <p className="mt-2.5 text-[15.5px] opacity-65">{p.subtitle}</p>}
        </div>
      )}
      <div className="grid gap-5" style={{ gridTemplateColumns: `repeat(${p.columns ?? 3}, minmax(0,1fr))` }}>
        {areas.map((a: any, i: number) => (
          <a
            key={i}
            href={editable ? undefined : a?.href || `/properties?city=${encodeURIComponent(a?.name ?? "")}`}
            onClick={editable ? (e) => e.preventDefault() : undefined}
            className="group relative block overflow-hidden rounded-2xl"
            style={{ aspectRatio: "4 / 5", textDecoration: "none", color: "#fff" }}
          >
            {a?.image ? (
              // eslint-disable-next-line @next/next/no-img-element
              <img src={a.image} alt={a?.name} className="absolute inset-0 h-full w-full object-cover transition duration-700 group-hover:scale-108" />
            ) : (
              <span className="absolute inset-0" style={{ background: "linear-gradient(135deg,#2A3340,#101317)" }} />
            )}
            <span className="absolute inset-0 bg-gradient-to-t from-black/80 via-black/20 to-transparent" />
            <span className="absolute inset-x-0 bottom-0 p-5">
              <span className="block text-[20px] font-bold tracking-[-0.02em]">{a?.name}</span>
              <span className="mt-1 block text-[13px] opacity-80">{a?.blurb}</span>
              {a?.count && (
                <span className="mt-3 inline-block rounded-full px-2.5 py-1 text-[11px] font-bold" style={{ background: accent, color: readableOn(accent) }}>
                  {a.count}
                </span>
              )}
            </span>
          </a>
        ))}
      </div>
    </div>
  );
}
