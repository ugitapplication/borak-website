"use client";

import { useEffect, useMemo, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ArrowLeft, ArrowRight, Check, ExternalLink, Loader2, Save, Star, Trash2 } from "lucide-react";
import type { Property } from "@/lib/types";
import { CURRENCIES, LISTING_TYPES, PROPERTY_STATUSES, PROPERTY_TYPES, AMENITIES } from "@/lib/realestate-shared";
import ImagePicker from "./ImagePicker";
import { TagsField } from "@/components/editor/EntityPicker";

type AgentOption = { id: number; name: string; role: string };

const input =
  "w-full rounded-lg border border-line bg-[#0e1116] px-3 py-2.5 text-[13px] text-white outline-none transition placeholder:text-[#5c6470] focus:border-accent/70";
const lbl = "mb-1.5 block text-[10.5px] font-bold tracking-[0.09em] text-muted uppercase";

function Card({ title, children, hint }: { title: string; children: React.ReactNode; hint?: string }) {
  return (
    <section className="rounded-2xl border border-line bg-panel p-5">
      <h2 className="font-display text-[14px] font-bold text-white">{title}</h2>
      {hint && <p className="mt-1 mb-4 text-[11.5px] text-muted">{hint}</p>}
      <div className={hint ? "" : "mt-4"}>{children}</div>
    </section>
  );
}

const emptyForm = {
  title: "",
  slug: "",
  description: "",
  price: 0,
  currency: "USD",
  priceOnRequest: false,
  listingType: "sale",
  status: "available",
  propertyType: "house",
  bedrooms: 0,
  bathrooms: 0,
  area: 0,
  areaUnit: "sqft",
  lotSize: null as number | null,
  yearBuilt: null as number | null,
  garage: 0,
  address: "",
  city: "",
  region: "",
  postalCode: "",
  country: "United States",
  lat: null as number | null,
  lng: null as number | null,
  coverImage: "",
  images: [] as { url: string; caption?: string }[],
  amenities: [] as string[],
  floorPlans: [] as { name: string; url?: string; area?: number; beds?: number; baths?: number }[],
  videoTour: "",
  agentId: null as number | null,
  featured: false,
  published: true,
  seoTitle: "",
  seoDescription: "",
};

type Form = typeof emptyForm;

export default function PropertyForm({ propertyId }: { propertyId: number | null }) {
  const router = useRouter();
  const [form, setForm] = useState<Form>(emptyForm);
  const [agents, setAgents] = useState<AgentOption[]>([]);
  const [loading, setLoading] = useState(!!propertyId);
  const [saving, setSaving] = useState(false);
  const [savedAt, setSavedAt] = useState<Date | null>(null);
  const [slug, setSlug] = useState<string>("");
  const [error, setError] = useState("");

  useEffect(() => {
    fetch("/api/agents?admin=1&limit=200")
      .then((r) => r.json())
      .then((j) => setAgents((j.agents ?? []).map((a: any) => ({ id: a.id, name: a.name, role: a.role }))))
      .catch(() => undefined);
  }, []);

  useEffect(() => {
    if (!propertyId) return;
    let live = true;
    fetch(`/api/properties/${propertyId}`)
      .then((r) => r.json())
      .then((j) => {
        if (!live || !j.property) return;
        const p: Property = j.property;
        setSlug(p.slug);
        setForm({
          ...emptyForm,
          title: p.title,
          slug: p.slug,
          description: p.description ?? "",
          price: p.price ?? 0,
          currency: p.currency ?? "USD",
          priceOnRequest: !!p.priceOnRequest,
          listingType: p.listingType ?? "sale",
          status: p.status ?? "available",
          propertyType: p.propertyType ?? "house",
          bedrooms: p.bedrooms ?? 0,
          bathrooms: p.bathrooms ?? 0,
          area: p.area ?? 0,
          areaUnit: p.areaUnit ?? "sqft",
          lotSize: (p.lotSize as number | null) ?? null,
          yearBuilt: (p.yearBuilt as number | null) ?? null,
          garage: p.garage ?? 0,
          address: p.address ?? "",
          city: p.city ?? "",
          region: p.region ?? "",
          postalCode: p.postalCode ?? "",
          country: p.country ?? "United States",
          lat: (p.lat as number | null) ?? null,
          lng: (p.lng as number | null) ?? null,
          coverImage: p.coverImage ?? "",
          images: p.images ?? [],
          amenities: p.amenities ?? [],
          floorPlans: (p.floorPlans ?? []) as any[],
          videoTour: p.videoTour ?? "",
          agentId: (p.agentId as number | null) ?? null,
          featured: !!p.featured,
          published: !!p.published,
          seoTitle: p.seoTitle ?? "",
          seoDescription: p.seoDescription ?? "",
        });
        setLoading(false);
      })
      .catch(() => live && setLoading(false));
    return () => {
      live = false;
    };
  }, [propertyId]);

  const set = <K extends keyof Form>(k: K, v: Form[K]) => setForm((f) => ({ ...f, [k]: v }));
  const num = (v: string) => (v === "" ? null : Number(v));

  async function save(opts: { publish?: boolean; hide?: boolean } = {}) {
    setSaving(true);
    setError("");
    const payload: any = { ...form };
    if (opts.publish !== undefined) payload.published = opts.publish;
    if (opts.hide !== undefined) payload.published = !opts.hide;
    try {
      const res = propertyId
        ? await fetch(`/api/properties/${propertyId}`, { method: "PATCH", headers: { "content-type": "application/json" }, body: JSON.stringify(payload) })
        : await fetch("/api/properties", { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify(payload) });
      const json = await res.json();
      if (!res.ok) throw new Error(json?.error ?? "Could not save the listing");
      const saved = json.property;
      setSlug(saved.slug);
      setForm((f) => ({ ...f, slug: saved.slug, published: saved.published }));
      setSavedAt(new Date());
      if (!propertyId && saved?.id) {
        router.replace(`/admin/properties/${saved.id}`);
        router.refresh();
      } else {
        router.refresh();
      }
    } catch (e: any) {
      setError(e?.message ?? "Save failed");
    } finally {
      setSaving(false);
    }
  }

  async function remove() {
    if (!propertyId) return;
    if (!confirm("Delete this listing permanently?")) return;
    await fetch(`/api/properties/${propertyId}`, { method: "DELETE" });
    router.push("/admin/properties");
    router.refresh();
  }

  const mapSrc = useMemo(() => {
    const place = [form.address, form.city, form.region].filter(Boolean).join(", ");
    return place ? `https://www.google.com/maps?q=${encodeURIComponent(place)}&z=14&output=embed` : null;
  }, [form.address, form.city, form.region]);

  if (loading)
    return (
      <div className="grid place-items-center py-32 text-muted">
        <Loader2 className="animate-spin" size={22} />
      </div>
    );

  return (
    <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
      <div className="grid gap-5">
        <Card title="Listing details">
          <div className="grid gap-4">
            <div>
              <label className={lbl}>Title</label>
              <input className={input} value={form.title} onChange={(e) => set("title", e.target.value)} placeholder="Sunlit 4-bed family home" />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className={lbl}>Slug</label>
                <div className="flex items-center gap-1 rounded-lg border border-line bg-[#0e1116] px-3 py-2.5">
                  <span className="font-mono text-[12px] text-muted">/properties/</span>
                  <input
                    className="w-full bg-transparent font-mono text-[12px] text-white outline-none"
                    value={form.slug}
                    onChange={(e) => set("slug", e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, "-"))}
                    placeholder="auto-generated"
                  />
                </div>
              </div>
              <div>
                <label className={lbl}>Listing type</label>
                <select className={input} value={form.listingType} onChange={(e) => set("listingType", e.target.value)}>
                  {LISTING_TYPES.map((t) => (
                    <option key={t.value} value={t.value}>
                      {t.label}
                    </option>
                  ))}
                </select>
              </div>
            </div>
            <div>
              <label className={lbl}>Description</label>
              <textarea
                className={`${input} min-h-40 resize-y leading-relaxed`}
                value={form.description}
                onChange={(e) => set("description", e.target.value)}
                placeholder={"Separate paragraphs with a blank line.\n\nThey render as styled paragraphs on the listing page."}
              />
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
              <div>
                <label className={lbl}>Property type</label>
                <select className={input} value={form.propertyType} onChange={(e) => set("propertyType", e.target.value)}>
                  {PROPERTY_TYPES.map((t) => (
                    <option key={t.value} value={t.value}>
                      {t.label}
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className={lbl}>Marketing status</label>
                <select className={input} value={form.status} onChange={(e) => set("status", e.target.value)}>
                  {PROPERTY_STATUSES.map((s) => (
                    <option key={s.value} value={s.value}>
                      {s.label}
                    </option>
                  ))}
                </select>
              </div>
            </div>
          </div>
        </Card>

        <Card title="Specifications">
          <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
              <label className={lbl}>Bedrooms</label>
              <input type="number" className={input} value={form.bedrooms} onChange={(e) => set("bedrooms", Number(e.target.value))} />
            </div>
            <div>
              <label className={lbl}>Bathrooms</label>
              <input type="number" className={input} value={form.bathrooms} onChange={(e) => set("bathrooms", Number(e.target.value))} />
            </div>
            <div>
              <label className={lbl}>Living area</label>
              <input type="number" className={input} value={form.area} onChange={(e) => set("area", Number(e.target.value))} />
            </div>
            <div>
              <label className={lbl}>Area unit</label>
              <select className={input} value={form.areaUnit} onChange={(e) => set("areaUnit", e.target.value)}>
                <option value="sqft">sqft</option>
                <option value="sqm">sqm</option>
                <option value="acres">acres</option>
              </select>
            </div>
            <div>
              <label className={lbl}>Lot size (sqft)</label>
              <input type="number" className={input} value={form.lotSize ?? ""} onChange={(e) => set("lotSize", num(e.target.value) as any)} />
            </div>
            <div>
              <label className={lbl}>Year built</label>
              <input type="number" className={input} value={form.yearBuilt ?? ""} onChange={(e) => set("yearBuilt", num(e.target.value) as any)} />
            </div>
            <div>
              <label className={lbl}>Garage spaces</label>
              <input type="number" className={input} value={form.garage} onChange={(e) => set("garage", Number(e.target.value))} />
            </div>
            <div>
              <label className={lbl}>Video tour URL</label>
              <input className={input} value={form.videoTour} onChange={(e) => set("videoTour", e.target.value)} placeholder="YouTube / Vimeo / mp4" />
            </div>
          </div>
        </Card>

        <Card title="Location" hint="Used for the map block, area filters and search.">
          <div className="grid gap-4 sm:grid-cols-2">
            <div className="sm:col-span-2">
              <label className={lbl}>Street address</label>
              <input className={input} value={form.address} onChange={(e) => set("address", e.target.value)} placeholder="18 Maple Grove" />
            </div>
            <div>
              <label className={lbl}>City / area</label>
              <input className={input} value={form.city} onChange={(e) => set("city", e.target.value)} placeholder="Austin" />
            </div>
            <div>
              <label className={lbl}>State / region</label>
              <input className={input} value={form.region} onChange={(e) => set("region", e.target.value)} placeholder="TX" />
            </div>
            <div>
              <label className={lbl}>Postal code</label>
              <input className={input} value={form.postalCode} onChange={(e) => set("postalCode", e.target.value)} />
            </div>
            <div>
              <label className={lbl}>Country</label>
              <input className={input} value={form.country} onChange={(e) => set("country", e.target.value)} />
            </div>
            <div>
              <label className={lbl}>Latitude</label>
              <input className={input} value={form.lat ?? ""} onChange={(e) => set("lat", num(e.target.value) as any)} placeholder="30.2672" />
            </div>
            <div>
              <label className={lbl}>Longitude</label>
              <input className={input} value={form.lng ?? ""} onChange={(e) => set("lng", num(e.target.value) as any)} placeholder="-97.7431" />
            </div>
          </div>
          {mapSrc && (
            <div className="mt-4 overflow-hidden rounded-xl border border-line">
              <iframe title="Location preview" src={mapSrc} className="h-56 w-full" style={{ border: 0 }} loading="lazy" />
            </div>
          )}
        </Card>

        <Card title="Photos" hint="The first photo is the cover unless you pick one explicitly.">
          <div className="mb-4">
            <label className={lbl}>Cover image</label>
            <ImagePicker value={form.coverImage} onChange={(v) => set("coverImage", v)} label="cover" />
          </div>
          <label className={lbl}>Gallery ({form.images.length})</label>
          <div className="grid grid-cols-3 gap-2.5 sm:grid-cols-4">
            {form.images.map((im, i) => (
              <div key={i} className="group relative aspect-4/3 overflow-hidden rounded-xl border border-line bg-[#0e1116]">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={im.url} alt={im.caption ?? ""} className="h-full w-full object-cover" />
                <div className="absolute inset-x-0 bottom-0 flex items-center justify-between gap-1 bg-black/70 px-1 py-1">
                  <button
                    type="button"
                    onClick={() => {
                      const next = [...form.images];
                      if (i === 0) return;
                      [next[i - 1], next[i]] = [next[i], next[i - 1]];
                      set("images", next);
                    }}
                    className="grid h-6 w-6 place-items-center rounded text-white/80 hover:bg-white/20"
                    title="Move left"
                  >
                    <ArrowLeft size={12} />
                  </button>
                  <button
                    type="button"
                    onClick={() => set("images", form.images.filter((_, idx) => idx !== i))}
                    className="grid h-6 w-6 place-items-center rounded text-white/80 hover:bg-red-500/60"
                    title="Remove"
                  >
                    <Trash2 size={12} />
                  </button>
                  <button
                    type="button"
                    onClick={() => {
                      const next = [...form.images];
                      if (i === next.length - 1) return;
                      [next[i + 1], next[i]] = [next[i], next[i + 1]];
                      set("images", next);
                    }}
                    className="grid h-6 w-6 place-items-center rounded text-white/80 hover:bg-white/20"
                    title="Move right"
                  >
                    <ArrowRight size={12} />
                  </button>
                </div>
              </div>
            ))}
            <ImagePicker
              value=""
              ratio="aspect-4/3"
              label="photo"
              onChange={(url) => url && set("images", [...form.images, { url, caption: "" }])}
            />
          </div>
        </Card>

        <Card title="Features & amenities" hint="Shown as an icon grid on the listing page.">
          <TagsField value={form.amenities} onChange={(v) => set("amenities", v)} suggestions={AMENITIES} />
        </Card>

        <Card title="Floor plans">
          <div className="grid gap-3">
            {form.floorPlans.map((fp, i) => (
              <div key={i} className="rounded-xl border border-line bg-[#0e1116] p-3">
                <div className="grid gap-3 sm:grid-cols-[1.2fr_1fr]">
                  <div className="grid gap-3">
                    <input className={input} value={fp.name ?? ""} placeholder="Ground floor" onChange={(e) => {
                      const next = [...form.floorPlans];
                      next[i] = { ...next[i], name: e.target.value };
                      set("floorPlans", next);
                    }} />
                    <div className="grid grid-cols-3 gap-2">
                      {(["area", "beds", "baths"] as const).map((k) => (
                        <input
                          key={k}
                          type="number"
                          className={input}
                          placeholder={k}
                          value={(fp as any)[k] ?? ""}
                          onChange={(e) => {
                            const next = [...form.floorPlans];
                            next[i] = { ...next[i], [k]: e.target.value === "" ? undefined : Number(e.target.value) } as any;
                            set("floorPlans", next);
                          }}
                        />
                      ))}
                    </div>
                    <button type="button" onClick={() => set("floorPlans", form.floorPlans.filter((_, idx) => idx !== i))} className="flex items-center gap-1 text-[11.5px] text-muted hover:text-red-400">
                      <Trash2 size={12} /> Remove plan
                    </button>
                  </div>
                  <ImagePicker
                    value={fp.url ?? ""}
                    label="plan"
                    ratio="aspect-4/3"
                    onChange={(url) => {
                      const next = [...form.floorPlans];
                      next[i] = { ...next[i], url };
                      set("floorPlans", next);
                    }}
                  />
                </div>
              </div>
            ))}
            <button
              type="button"
              onClick={() => set("floorPlans", [...form.floorPlans, { name: "", url: "", area: undefined, beds: undefined, baths: undefined }])}
              className="rounded-xl border border-dashed border-line py-3 text-[12.5px] font-semibold text-muted transition hover:border-accent hover:text-accent"
            >
              + Add floor plan
            </button>
          </div>
        </Card>
      </div>

      <div className="grid content-start gap-5 xl:sticky xl:top-6">
        <Card title="Publish">
          <div className="grid gap-3">
            <div className="flex items-center justify-between rounded-xl border border-line bg-[#0e1116] px-3 py-2.5">
              <div>
                <div className="text-[12.5px] font-semibold text-white">{form.published ? "Visible on site" : "Hidden (draft)"}</div>
                <div className="text-[11px] text-muted">{form.published ? `/properties/${slug || "…"}` : "Not indexed"}</div>
              </div>
              <button
                type="button"
                onClick={() => set("published", !form.published)}
                className={`relative h-[22px] w-[38px] rounded-full transition ${form.published ? "bg-accent" : "bg-[#2b323c]"}`}
              >
                <span className={`absolute top-[3px] h-4 w-4 rounded-full bg-white transition-all ${form.published ? "left-[19px]" : "left-[3px]"}`} />
              </button>
            </div>
            <button onClick={() => save({})} disabled={saving} className="flex items-center justify-center gap-2 rounded-xl bg-accent px-4 py-3 text-[13px] font-bold text-[#17181c] transition hover:brightness-110 disabled:opacity-60">
              {saving ? <Loader2 size={15} className="animate-spin" /> : <Save size={15} />}
              {propertyId ? "Save listing" : "Create listing"}
            </button>
            <button onClick={() => save({ publish: true })} disabled={saving} className="rounded-xl border border-line px-4 py-2.5 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent/60">
              Save & publish
            </button>
            {slug && (
              <Link href={`/properties/${slug}`} target="_blank" className="flex items-center justify-center gap-2 rounded-xl border border-line px-4 py-2.5 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent/60">
                <ExternalLink size={14} /> View live page
              </Link>
            )}
            {savedAt && !saving && (
              <p className="flex items-center gap-1.5 text-[11.5px] text-emerald-400">
                <Check size={12} /> Saved at {savedAt.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })}
              </p>
            )}
            {error && <p className="text-[11.5px] text-red-400">{error}</p>}
            {propertyId && (
              <button onClick={remove} className="mt-1 flex items-center justify-center gap-2 rounded-xl border border-red-900/60 bg-red-950/30 px-4 py-2.5 text-[12.5px] font-semibold text-red-300 transition hover:bg-red-900/40">
                <Trash2 size={14} /> Delete listing
              </button>
            )}
          </div>
        </Card>

        <Card title="Price">
          <div className="grid gap-3">
            <div>
              <label className={lbl}>{form.listingType === "rent" ? "Monthly rent" : "Asking price"}</label>
              <input type="number" className={input} value={form.price} onChange={(e) => set("price", Number(e.target.value))} />
            </div>
            <div>
              <label className={lbl}>Currency</label>
              <select className={input} value={form.currency} onChange={(e) => set("currency", e.target.value)}>
                {Object.keys(CURRENCIES).map((c) => (
                  <option key={c} value={c}>
                    {c} ({CURRENCIES[c]})
                  </option>
                ))}
              </select>
            </div>
            <label className="flex items-center gap-2 text-[12.5px] text-[#cfd4dc]">
              <input type="checkbox" checked={form.priceOnRequest} onChange={(e) => set("priceOnRequest", e.target.checked)} className="h-4 w-4 accent-[#ff6b3d]" />
              Show “Price on request”
            </label>
            <button
              type="button"
              onClick={() => set("featured", !form.featured)}
              className={`flex items-center justify-center gap-2 rounded-xl border px-4 py-2.5 text-[12.5px] font-semibold transition ${
                form.featured ? "border-accent bg-accent/15 text-accent" : "border-line text-[#dfe3e9] hover:border-accent/60"
              }`}
            >
              <Star size={14} fill={form.featured ? "currentColor" : "none"} />
              {form.featured ? "Featured listing" : "Mark as featured"}
            </button>
          </div>
        </Card>

        <Card title="Assigned agent">
          <select className={input} value={form.agentId ?? ""} onChange={(e) => set("agentId", e.target.value ? Number(e.target.value) : null)}>
            <option value="">Unassigned</option>
            {agents.map((a) => (
              <option key={a.id} value={a.id}>
                {a.name} — {a.role}
              </option>
            ))}
          </select>
          <Link href="/admin/agents" className="mt-2 inline-block text-[11.5px] text-accent hover:underline">
            Manage agents →
          </Link>
        </Card>

        <Card title="SEO">
          <div className="grid gap-3">
            <div>
              <label className={lbl}>Meta title</label>
              <input className={input} value={form.seoTitle} onChange={(e) => set("seoTitle", e.target.value)} placeholder={form.title} />
            </div>
            <div>
              <label className={lbl}>Meta description</label>
              <textarea className={`${input} resize-y`} rows={3} value={form.seoDescription} onChange={(e) => set("seoDescription", e.target.value)} />
              <p className="mt-1 text-[10.5px] text-muted">{form.seoDescription.length}/160</p>
            </div>
          </div>
        </Card>
      </div>
    </div>
  );
}
