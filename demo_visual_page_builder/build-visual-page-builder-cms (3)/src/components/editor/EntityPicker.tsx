"use client";

import { useEffect, useMemo, useState } from "react";
import { Check, ChevronDown, Search, X } from "lucide-react";

type Item = { id: number; title: string; sub: string; image?: string | null; price?: string };

export default function EntityPicker({
  kind,
  value,
  onChange,
}: {
  kind: "property" | "agent";
  value?: number | null;
  onChange: (v: number | null) => void;
}) {
  const [open, setOpen] = useState(false);
  const [q, setQ] = useState("");
  const [items, setItems] = useState<Item[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let live = true;
    const url = kind === "property" ? "/api/properties?limit=300&admin=1" : "/api/agents?limit=200&admin=1";
    fetch(url)
      .then((r) => r.json())
      .then((j) => {
        if (!live) return;
        if (kind === "property") {
          setItems(
            (j.properties ?? []).map((p: any) => ({
              id: p.id,
              title: p.title,
              sub: [p.city, p.bedrooms ? `${p.bedrooms} bd` : null, p.status].filter(Boolean).join(" · "),
              image: p.coverImage || p.images?.[0]?.url,
              price: p.priceLabel,
            })),
          );
        } else {
          setItems(
            (j.agents ?? []).map((a: any) => ({
              id: a.id,
              title: a.name,
              sub: a.role,
              image: a.photo,
            })),
          );
        }
        setLoading(false);
      })
      .catch(() => live && setLoading(false));
    return () => {
      live = false;
    };
  }, [kind]);

  const selected = useMemo(() => items.find((i) => i.id === value) ?? null, [items, value]);
  const filtered = useMemo(
    () => items.filter((i) => !q || i.title.toLowerCase().includes(q.toLowerCase()) || i.sub.toLowerCase().includes(q.toLowerCase())),
    [items, q],
  );

  return (
    <div className="relative">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        className="flex w-full items-center gap-2 rounded-lg border border-line bg-[#0e1116] px-2 py-1.5 text-left transition hover:border-accent/60"
      >
        <span className="h-8 w-10 shrink-0 overflow-hidden rounded-md bg-panel3">
          {selected?.image ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={selected.image} alt="" className="h-full w-full object-cover" />
          ) : (
            <span className="grid h-full w-full place-items-center text-[10px] text-muted">{kind === "property" ? "No listing" : "No agent"}</span>
          )}
        </span>
        <span className="min-w-0 flex-1">
          <span className="block truncate text-[12.5px] font-medium text-white">{selected ? selected.title : `Choose ${kind}…`}</span>
          {selected && <span className="block truncate text-[10.5px] text-muted">{selected.sub}</span>}
        </span>
        {selected ? (
          <X
            size={13}
            className="text-muted hover:text-red-400"
            onClick={(e) => {
              e.stopPropagation();
              onChange(null);
            }}
          />
        ) : (
          <ChevronDown size={14} className="text-muted" />
        )}
      </button>

      {open && (
        <div className="pop-in absolute z-[60] mt-1.5 max-h-80 w-full overflow-hidden rounded-xl border border-line bg-panel2 shadow-[0_24px_60px_rgba(0,0,0,0.6)]">
          <div className="flex items-center gap-2 border-b border-line px-2.5 py-2">
            <Search size={13} className="text-muted" />
            <input
              autoFocus
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder={`Search ${kind === "property" ? "listings" : "agents"}…`}
              className="w-full bg-transparent text-[12.5px] text-white outline-none placeholder:text-[#5c6470]"
            />
          </div>
          <div className="max-h-60 overflow-y-auto p-1">
            {loading && <p className="px-2 py-4 text-center text-[12px] text-muted">Loading…</p>}
            {!loading && !filtered.length && <p className="px-2 py-4 text-center text-[12px] text-muted">Nothing found.</p>}
            {filtered.map((it) => (
              <button
                key={it.id}
                type="button"
                onClick={() => {
                  onChange(it.id);
                  setOpen(false);
                }}
                className={`flex w-full items-center gap-2 rounded-lg px-2 py-1.5 text-left transition hover:bg-panel3 ${value === it.id ? "bg-accent/12" : ""}`}
              >
                <span className="h-8 w-10 shrink-0 overflow-hidden rounded-md bg-[#0e1116]">
                  {it.image && (
                    // eslint-disable-next-line @next/next/no-img-element
                    <img src={it.image} alt="" className="h-full w-full object-cover" />
                  )}
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-[12.5px] text-white">{it.title}</span>
                  <span className="block truncate text-[10.5px] text-muted">
                    {it.sub}
                    {it.price ? ` · ${it.price}` : ""}
                  </span>
                </span>
                {value === it.id && <Check size={13} className="text-accent" />}
              </button>
            ))}
          </div>
          <button
            type="button"
            onClick={() => {
              onChange(null);
              setOpen(false);
            }}
            className="w-full border-t border-line py-2 text-[11.5px] font-medium text-muted transition hover:text-white"
          >
            Clear selection
          </button>
        </div>
      )}
    </div>
  );
}

export function TagsField({
  value,
  onChange,
  suggestions = [],
}: {
  value?: string[];
  onChange: (v: string[]) => void;
  suggestions?: string[];
}) {
  const [q, setQ] = useState("");
  const list = Array.isArray(value) ? value : [];
  const add = (tag: string) => {
    const clean = tag.trim();
    if (!clean || list.includes(clean)) return;
    onChange([...list, clean]);
    setQ("");
  };
  const remaining = suggestions.filter((s) => !list.includes(s) && (!q || s.toLowerCase().includes(q.toLowerCase()))).slice(0, 18);

  return (
    <div>
      {!!list.length && (
        <div className="mb-2 flex flex-wrap gap-1.5">
          {list.map((t) => (
            <span key={t} className="inline-flex items-center gap-1.5 rounded-full border border-accent/40 bg-accent/12 px-2.5 py-1 text-[11.5px] font-medium text-accent">
              {t}
              <button type="button" onClick={() => onChange(list.filter((x) => x !== t))} className="opacity-70 hover:opacity-100">
                <X size={11} />
              </button>
            </span>
          ))}
        </div>
      )}
      <div className="flex gap-1.5">
        <input
          value={q}
          onChange={(e) => setQ(e.target.value)}
          onKeyDown={(e) => {
            if (e.key === "Enter") {
              e.preventDefault();
              add(q);
            }
          }}
          placeholder="Add and press Enter"
          className="w-full rounded-lg border border-line bg-[#0e1116] px-2.5 py-2 text-[12.5px] text-white outline-none placeholder:text-[#5c6470] focus:border-accent/70"
        />
        <button type="button" onClick={() => add(q)} className="rounded-lg bg-panel3 px-3 text-[12px] font-semibold text-white transition hover:bg-line">
          Add
        </button>
      </div>
      {!!remaining.length && (
        <div className="mt-2 flex flex-wrap gap-1.5">
          {remaining.map((s) => (
            <button
              key={s}
              type="button"
              onClick={() => add(s)}
              className="rounded-full border border-line px-2.5 py-1 text-[11px] text-muted transition hover:border-accent/60 hover:text-white"
            >
              + {s}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
