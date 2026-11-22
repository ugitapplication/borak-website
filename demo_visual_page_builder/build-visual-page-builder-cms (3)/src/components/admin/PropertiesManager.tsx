"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ExternalLink, Eye, Pencil, Plus, Search, Star, Trash2 } from "lucide-react";
import type { Property } from "@/lib/types";
import { PROPERTY_STATUSES, PROPERTY_TYPES, formatPrice, label, shortAddress } from "@/lib/realestate-shared";
import { StatusBadge } from "@/components/realestate/views";

export default function PropertiesManager({
  properties,
  cities,
  agents,
}: {
  properties: Property[];
  cities: string[];
  agents: { id: number; name: string }[];
}) {
  const router = useRouter();
  const [q, setQ] = useState("");
  const [status, setStatus] = useState("");
  const [city, setCity] = useState("");
  const [type, setType] = useState("");
  const [listingType, setListingType] = useState("");
  const [busyId, setBusyId] = useState<number | null>(null);

  const filtered = useMemo(
    () =>
      properties.filter((p) => {
        const term = q.trim().toLowerCase();
        const matchQ = !term || `${p.title} ${p.address ?? ""} ${p.city ?? ""}`.toLowerCase().includes(term);
        return (
          matchQ &&
          (!status || p.status === status) &&
          (!city || p.city === city) &&
          (!type || p.propertyType === type) &&
          (!listingType || p.listingType === listingType)
        );
      }),
    [properties, q, status, city, type, listingType],
  );

  async function patch(id: number, body: Record<string, any>) {
    setBusyId(id);
    await fetch(`/api/properties/${id}`, { method: "PATCH", headers: { "content-type": "application/json" }, body: JSON.stringify(body) });
    setBusyId(null);
    router.refresh();
  }

  async function remove(p: Property) {
    if (!confirm(`Delete "${p.title}"? This removes the listing permanently.`)) return;
    await fetch(`/api/properties/${p.id}`, { method: "DELETE" });
    router.refresh();
  }

  const sel = "rounded-lg border border-line bg-panel px-2.5 py-2 text-[12px] text-[#dfe3e9] outline-none focus:border-accent/70";
  const live = properties.filter((p) => p.published).length;
  const featured = properties.filter((p) => p.featured).length;
  const forSale = properties.filter((p) => p.listingType === "sale").length;

  return (
    <div>
      <div className="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        {[
          { label: "Listings", value: properties.length },
          { label: "Live on site", value: live },
          { label: "Featured", value: featured },
          { label: "For sale", value: forSale },
        ].map((s) => (
          <div key={s.label} className="rounded-2xl border border-line bg-panel p-4">
            <div className="font-display text-[28px] leading-none font-bold text-white">{s.value}</div>
            <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">{s.label}</div>
          </div>
        ))}
      </div>

      <div className="mb-4 flex flex-wrap items-center gap-2">
        <div className="relative min-w-52 flex-1">
          <Search size={14} className="absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Search listings by title, street or city…"
            className="w-full rounded-xl border border-line bg-panel py-2.5 pr-3 pl-9 text-[13px] text-white outline-none placeholder:text-[#5c6470] focus:border-accent/70"
          />
        </div>
        <select className={sel} value={listingType} onChange={(e) => setListingType(e.target.value)}>
          <option value="">Buy & rent</option>
          <option value="sale">For sale</option>
          <option value="rent">For rent</option>
        </select>
        <select className={sel} value={status} onChange={(e) => setStatus(e.target.value)}>
          <option value="">Any status</option>
          {PROPERTY_STATUSES.map((s) => (
            <option key={s.value} value={s.value}>
              {s.label}
            </option>
          ))}
        </select>
        <select className={sel} value={type} onChange={(e) => setType(e.target.value)}>
          <option value="">Any type</option>
          {PROPERTY_TYPES.map((t) => (
            <option key={t.value} value={t.value}>
              {t.label}
            </option>
          ))}
        </select>
        <select className={sel} value={city} onChange={(e) => setCity(e.target.value)}>
          <option value="">Any area</option>
          {cities.map((c) => (
            <option key={c} value={c}>
              {c}
            </option>
          ))}
        </select>
        <Link href="/admin/properties/new" className="flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[13px] font-bold text-[#17181c] transition hover:brightness-110">
          <Plus size={15} /> New listing
        </Link>
      </div>

      <div className="overflow-hidden rounded-2xl border border-line bg-panel">
        <table className="w-full border-collapse text-left">
          <thead>
            <tr className="border-b border-line text-[10.5px] tracking-[0.1em] text-muted uppercase">
              <th className="px-4 py-3 font-bold">Listing</th>
              <th className="px-3 py-3 font-bold">Price</th>
              <th className="hidden px-3 py-3 font-bold lg:table-cell">Specs</th>
              <th className="px-3 py-3 font-bold">Status</th>
              <th className="hidden px-3 py-3 font-bold md:table-cell">Agent</th>
              <th className="px-3 py-3 text-right font-bold">Actions</th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((p) => (
              <tr key={p.id} className="border-b border-line/60 transition last:border-0 hover:bg-panel2">
                <td className="px-4 py-3">
                  <div className="flex items-center gap-3">
                    <div className="h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-line bg-[#0e1116]">
                      {(p.coverImage || p.images?.[0]?.url) && (
                        // eslint-disable-next-line @next/next/no-img-element
                        <img src={p.coverImage || p.images[0].url} alt="" className="h-full w-full object-cover" />
                      )}
                    </div>
                    <div className="min-w-0">
                      <Link href={`/admin/properties/${p.id}`} className="block truncate text-[13.5px] font-semibold text-white hover:text-accent">
                        {p.title}
                      </Link>
                      <div className="truncate text-[11.5px] text-muted">
                        {shortAddress(p) || "No address"} · {label(PROPERTY_TYPES, p.propertyType)}
                        {!p.published && <span className="ml-1.5 text-amber-400">· hidden</span>}
                      </div>
                    </div>
                  </div>
                </td>
                <td className="px-3 py-3">
                  <div className="text-[13.5px] font-bold text-white">{formatPrice(p)}</div>
                  <div className="text-[11px] text-muted">{p.listingType === "rent" ? "rental" : "sale"}</div>
                </td>
                <td className="hidden px-3 py-3 text-[12px] text-[#c3c9d2] lg:table-cell">
                  {p.bedrooms} bd · {p.bathrooms} ba · {p.area ? `${p.area.toLocaleString()} ${p.areaUnit}` : "—"}
                </td>
                <td className="px-3 py-3">
                  <div className="flex items-center gap-2">
                    <StatusBadge status={p.status} small />
                    <select
                      value={p.status}
                      disabled={busyId === p.id}
                      onChange={(e) => patch(p.id, { status: e.target.value })}
                      className="rounded-md border border-line bg-[#0e1116] px-1.5 py-1 text-[10.5px] text-muted outline-none hover:text-white"
                    >
                      {PROPERTY_STATUSES.map((s) => (
                        <option key={s.value} value={s.value}>
                          {s.label}
                        </option>
                      ))}
                    </select>
                  </div>
                </td>
                <td className="hidden px-3 py-3 text-[12px] text-[#c3c9d2] md:table-cell">
                  <div className="flex items-center gap-2">
                    <select
                      value={p.agentId ?? ""}
                      disabled={busyId === p.id}
                      onChange={(e) => patch(p.id, { agentId: e.target.value ? Number(e.target.value) : null })}
                      className="max-w-32 rounded-md border border-line bg-[#0e1116] px-1.5 py-1 text-[11px] text-[#c3c9d2] outline-none"
                    >
                      <option value="">Unassigned</option>
                      {agents.map((a) => (
                        <option key={a.id} value={a.id}>
                          {a.name}
                        </option>
                      ))}
                    </select>
                    <button
                      title={p.featured ? "Remove from featured" : "Mark as featured"}
                      onClick={() => patch(p.id, { featured: !p.featured })}
                      className={`grid h-7 w-7 place-items-center rounded-md border transition ${
                        p.featured ? "border-accent bg-accent/15 text-accent" : "border-line text-muted hover:text-white"
                      }`}
                    >
                      <Star size={13} fill={p.featured ? "currentColor" : "none"} />
                    </button>
                  </div>
                </td>
                <td className="px-3 py-3">
                  <div className="flex items-center justify-end gap-1">
                    <span className="mr-1 hidden items-center gap-1 text-[11px] text-muted xl:flex">
                      <Eye size={12} /> {p.views}
                    </span>
                    <Link title="Edit" href={`/admin/properties/${p.id}`} className="grid h-8 w-8 place-items-center rounded-lg border border-line text-muted transition hover:border-accent/60 hover:text-white">
                      <Pencil size={13} />
                    </Link>
                    <Link
                      title="View on site"
                      href={`/properties/${p.slug}`}
                      target="_blank"
                      className="grid h-8 w-8 place-items-center rounded-lg border border-line text-muted transition hover:border-accent/60 hover:text-white"
                    >
                      <ExternalLink size={13} />
                    </Link>
                    <button title="Delete" onClick={() => remove(p)} className="grid h-8 w-8 place-items-center rounded-lg border border-line text-muted transition hover:border-red-500/60 hover:text-red-400">
                      <Trash2 size={13} />
                    </button>
                  </div>
                </td>
              </tr>
            ))}
            {!filtered.length && (
              <tr>
                <td colSpan={6} className="px-4 py-16 text-center text-[13px] text-muted">
                  No listings match these filters.{" "}
                  <Link href="/admin/properties/new" className="text-accent underline">
                    Add the first one
                  </Link>
                </td>
              </tr>
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
