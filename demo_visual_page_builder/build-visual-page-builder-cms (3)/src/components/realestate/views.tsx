import type { CSSProperties, ReactNode } from "react";
import { ArrowRight, Bath, BedDouble, CalendarDays, Car, Eye, Mail, MapPin, Maximize, Phone, Ruler, Star } from "lucide-react";
import type { Agent, Property } from "@/lib/types";
import {
  AMENITY_ICONS,
  formatArea,
  formatPrice,
  label,
  LISTING_TYPES,
  PROPERTY_STATUSES,
  PROPERTY_TYPES,
  shortAddress,
} from "@/lib/realestate-shared";

export const STATUS_COLORS: Record<string, { bg: string; fg: string }> = {
  available: { bg: "#10B981", fg: "#ffffff" },
  "under-offer": { bg: "#FFB03A", fg: "#1b1d21" },
  sold: { bg: "#E23E57", fg: "#ffffff" },
  rented: { bg: "#6B7686", fg: "#ffffff" },
  draft: { bg: "#98A2B3", fg: "#1b1d21" },
};

export function StatusBadge({ status, small }: { status?: string | null; small?: boolean }) {
  const c = STATUS_COLORS[status ?? "available"] ?? STATUS_COLORS.available;
  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full font-bold tracking-[0.06em] uppercase ${small ? "px-2 py-0.5 text-[9.5px]" : "px-2.5 py-1 text-[10.5px]"}`}
      style={{ background: c.bg, color: c.fg }}
    >
      <span className="h-1.5 w-1.5 rounded-full" style={{ background: c.fg, opacity: 0.75 }} />
      {label(PROPERTY_STATUSES, status)}
    </span>
  );
}

export function Chip({ children, tone = "light" }: { children: ReactNode; tone?: "light" | "dark" }) {
  return (
    <span
      className={`inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ${
        tone === "dark" ? "bg-black/55 text-white backdrop-blur" : "bg-black/5 text-[#2c333d]"
      }`}
    >
      {children}
    </span>
  );
}

export function SpecRow({ property, compact }: { property: Property; compact?: boolean }) {
  const items = [
    { icon: BedDouble, value: property.bedrooms, suffix: property.bedrooms === 1 ? "bed" : "beds" },
    { icon: Bath, value: property.bathrooms, suffix: property.bathrooms === 1 ? "bath" : "baths" },
    { icon: Maximize, value: formatArea(property), suffix: "" },
    ...(property.garage ? [{ icon: Car, value: property.garage, suffix: property.garage === 1 ? "garage" : "cars" }] : []),
  ];
  return (
    <div className={`flex flex-wrap items-center gap-x-4 gap-y-2 ${compact ? "text-[12.5px]" : "text-[13.5px]"}`}>
      {items.map((it, i) => {
        const Icon = it.icon;
        return (
          <span key={i} className="flex items-center gap-1.5 font-medium opacity-80">
            <Icon size={compact ? 14 : 15} strokeWidth={1.9} />
            {it.value}
            {it.suffix && <span className="opacity-60">{it.suffix}</span>}
          </span>
        );
      })}
    </div>
  );
}

export function PropertyCardView({
  property,
  accent = "#FF6B3D",
  variant = "modern",
  href,
  onClick,
}: {
  property: Property;
  accent?: string;
  variant?: "modern" | "compact" | "wide";
  href?: string;
  onClick?: (e: React.MouseEvent) => void;
}) {
  const image = property.coverImage || property.images?.[0]?.url || "";
  const price = formatPrice(property);
  const target = href ?? `/properties/${property.slug}`;

  const shell: CSSProperties = {
    background: "#ffffff",
    borderRadius: variant === "compact" ? 14 : 18,
    overflow: "hidden",
    border: "1px solid rgba(16,20,26,0.08)",
    boxShadow: "0 8px 24px rgba(15,20,30,0.07)",
    display: "flex",
    flexDirection: variant === "wide" ? "row" : "column",
    height: "100%",
    textDecoration: "none",
    color: "inherit",
    transition: "transform .25s ease, box-shadow .25s ease",
  };

  const media = (
    <div
      className="relative shrink-0 overflow-hidden"
      style={{
        aspectRatio: variant === "wide" ? undefined : variant === "compact" ? "4 / 3" : "16 / 11",
        width: variant === "wide" ? "42%" : "100%",
        minHeight: variant === "wide" ? 220 : undefined,
        background: "#e8eaee",
      }}
    >
      {image ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={image}
          alt={property.title}
          loading="lazy"
          className="h-full w-full object-cover transition duration-700 group-hover:scale-[1.06]"
        />
      ) : (
        <div className="grid h-full w-full place-items-center text-sm opacity-40">No photo</div>
      )}
      <div className="pointer-events-none absolute inset-x-0 top-0 flex items-start justify-between gap-2 p-3">
        <StatusBadge status={property.status} />
        {property.featured && (
          <span
            className="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10.5px] font-bold tracking-[0.06em] uppercase"
            style={{ background: accent, color: "#fff" }}
          >
            <Star size={11} fill="#fff" /> Featured
          </span>
        )}
      </div>
      <div className="pointer-events-none absolute inset-x-0 bottom-0 flex items-end justify-between gap-2 bg-gradient-to-t from-black/70 to-transparent p-3">
        <span className="text-[19px] font-extrabold tracking-[-0.02em] text-white">{price}</span>
        <span className="rounded-full bg-white/90 px-2 py-0.5 text-[10.5px] font-bold text-[#1b1d21]">
          {label(LISTING_TYPES, property.listingType)}
        </span>
      </div>
    </div>
  );

  const body = (
    <div className="flex min-w-0 flex-1 flex-col p-4">
      <div className="flex items-center gap-1.5 text-[11.5px] font-semibold tracking-[0.06em] uppercase" style={{ color: accent }}>
        {label(PROPERTY_TYPES, property.propertyType)}
        {property.yearBuilt ? <span className="opacity-50">· {property.yearBuilt}</span> : null}
      </div>
      <h3
        className={`mt-1.5 font-bold tracking-[-0.015em] text-[#14181f] ${variant === "compact" ? "text-[15px] leading-snug" : "text-[17.5px] leading-snug"}`}
        style={{ display: "-webkit-box", WebkitLineClamp: 2, WebkitBoxOrient: "vertical", overflow: "hidden" }}
      >
        {property.title}
      </h3>
      <p className="mt-1.5 flex items-start gap-1.5 text-[13px] text-[#5d6673]">
        <MapPin size={14} className="mt-0.5 shrink-0" />
        <span className="truncate">{shortAddress(property)}</span>
      </p>
      <div className="mt-3.5 border-t border-black/8 pt-3.5">
        <SpecRow property={property} compact={variant === "compact"} />
      </div>
      {property.agent && (
        <div className="mt-3.5 flex items-center gap-2.5 border-t border-black/8 pt-3.5">
          {property.agent.photo ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={property.agent.photo} alt={property.agent.name} className="h-8 w-8 rounded-full object-cover" />
          ) : (
            <span className="grid h-8 w-8 place-items-center rounded-full bg-black/6 text-[12px] font-bold">
              {property.agent.name?.slice(0, 1)}
            </span>
          )}
          <div className="min-w-0 flex-1">
            <div className="truncate text-[12.5px] font-semibold">{property.agent.name}</div>
            <div className="truncate text-[11px] text-[#7b8494]">{property.agent.role}</div>
          </div>
          <span className="grid h-7 w-7 place-items-center rounded-full" style={{ background: `${accent}1a`, color: accent }}>
            <ArrowRight size={14} />
          </span>
        </div>
      )}
    </div>
  );

  return (
    <a href={target} onClick={onClick} className="group block h-full" style={{ textDecoration: "none", color: "inherit" }}>
      <div
        className="group h-full"
        style={shell}
        onMouseEnter={(e) => {
          e.currentTarget.style.transform = "translateY(-4px)";
          e.currentTarget.style.boxShadow = "0 22px 48px rgba(15,20,30,0.16)";
        }}
        onMouseLeave={(e) => {
          e.currentTarget.style.transform = "none";
          e.currentTarget.style.boxShadow = "0 8px 24px rgba(15,20,30,0.07)";
        }}
      >
        {media}
        {body}
      </div>
    </a>
  );
}

export function AgentCardView({
  agent,
  accent = "#FF6B3D",
  href,
  onClick,
}: {
  agent: Agent;
  accent?: string;
  href?: string;
  onClick?: (e: React.MouseEvent) => void;
}) {
  const target = href ?? `/agents/${agent.slug}`;
  return (
    <a href={target} onClick={onClick} className="group block" style={{ textDecoration: "none", color: "inherit" }}>
      <div
        className="flex h-full flex-col overflow-hidden rounded-2xl bg-white transition duration-300"
        style={{ border: "1px solid rgba(16,20,26,0.08)", boxShadow: "0 8px 24px rgba(15,20,30,0.07)" }}
      >
        <div className="relative aspect-4/5 overflow-hidden bg-[#e8eaee]">
          {agent.photo ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={agent.photo} alt={agent.name} loading="lazy" className="h-full w-full object-cover transition duration-700 group-hover:scale-105" />
          ) : (
            <div className="grid h-full place-items-center text-2xl font-bold opacity-30">{agent.name?.slice(0, 1)}</div>
          )}
          {agent.featured && (
            <span className="absolute top-3 left-3 rounded-full px-2.5 py-1 text-[10px] font-bold tracking-[0.08em] text-white uppercase" style={{ background: accent }}>
              Top agent
            </span>
          )}
        </div>
        <div className="flex flex-1 flex-col p-4">
          <div className="text-[16px] font-bold tracking-[-0.01em]">{agent.name}</div>
          <div className="mt-0.5 text-[12px] font-semibold" style={{ color: accent }}>
            {agent.role}
          </div>
          {agent.bio && (
            <p className="mt-2.5 line-clamp-3 text-[13px] leading-relaxed text-[#5d6673]">{agent.bio}</p>
          )}
          <div className="mt-auto grid gap-1.5 pt-4 text-[12.5px] text-[#3d4551]">
            {agent.phone && (
              <span className="flex items-center gap-2">
                <Phone size={13} style={{ color: accent }} /> {agent.phone}
              </span>
            )}
            {agent.email && (
              <span className="flex items-center gap-2 truncate">
                <Mail size={13} style={{ color: accent }} /> {agent.email}
              </span>
            )}
          </div>
        </div>
      </div>
    </a>
  );
}

export function AmenitiesView({
  items,
  columns = 3,
  variant = "grid",
  accent = "#FF6B3D",
}: {
  items: string[];
  columns?: number;
  variant?: "grid" | "chips";
  accent?: string;
}) {
  if (!items?.length) return null;
  if (variant === "chips") {
    return (
      <div className="flex flex-wrap gap-2">
        {items.map((a) => (
          <span
            key={a}
            className="inline-flex items-center gap-2 rounded-full border px-3.5 py-2 text-[13px] font-medium"
            style={{ borderColor: `${accent}33`, background: `${accent}0f` }}
          >
            <span aria-hidden>{AMENITY_ICONS[a] ?? "✓"}</span>
            {a}
          </span>
        ))}
      </div>
    );
  }
  return (
    <div className="grid gap-2.5" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))` }}>
      {items.map((a) => (
        <div
          key={a}
          className="flex items-center gap-3 rounded-xl border border-black/8 bg-white px-3.5 py-3 text-[13.5px] font-medium"
        >
          <span className="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-[15px]" style={{ background: `${accent}14` }}>
            {AMENITY_ICONS[a] ?? "✓"}
          </span>
          {a}
        </div>
      ))}
    </div>
  );
}

export function FactsView({
  facts,
  columns = 4,
  accent = "#FF6B3D",
}: {
  facts: { icon?: string; label: string; value: ReactNode }[];
  columns?: number;
  accent?: string;
}) {
  return (
    <div className="grid gap-3" style={{ gridTemplateColumns: `repeat(${columns}, minmax(0,1fr))` }}>
      {facts.map((f, i) => (
        <div key={i} className="rounded-xl border border-black/8 bg-white p-4">
          <div className="text-[11px] font-bold tracking-[0.1em] text-[#7b8494] uppercase">{f.label}</div>
          <div className="mt-1.5 flex items-center gap-2 text-[16px] font-bold tracking-[-0.01em]">
            {f.icon ? <span style={{ color: accent }}>{f.icon}</span> : null}
            {f.value}
          </div>
        </div>
      ))}
    </div>
  );
}

export function propertyFacts(property: Property) {
  return [
    { icon: "🛏", label: "Bedrooms", value: property.bedrooms || "—" },
    { icon: "🛁", label: "Bathrooms", value: property.bathrooms || "—" },
    { icon: "📐", label: "Living area", value: formatArea(property) },
    { icon: "🚗", label: "Garage", value: property.garage ? `${property.garage} cars` : "—" },
    { icon: "🌳", label: "Lot size", value: property.lotSize ? `${property.lotSize.toLocaleString()} sqft` : "—" },
    { icon: "📅", label: "Year built", value: property.yearBuilt ?? "—" },
    { icon: "🏠", label: "Property type", value: label(PROPERTY_TYPES, property.propertyType) },
    { icon: "👁", label: "Views", value: property.views ?? 0 },
  ];
}

export function MiniStat({ icon, label: l, value }: { icon: ReactNode; label: string; value: ReactNode }) {
  return (
    <div className="flex items-center gap-3">
      <span className="grid h-10 w-10 place-items-center rounded-xl bg-black/5">{icon}</span>
      <div>
        <div className="text-[18px] leading-none font-bold">{value}</div>
        <div className="mt-1 text-[11.5px] tracking-wide text-[#7b8494] uppercase">{l}</div>
      </div>
    </div>
  );
}

export const RE_ICONS = { ArrowRight, Bath, BedDouble, CalendarDays, Car, Eye, Mail, MapPin, Maximize, Phone, Ruler, Star };
