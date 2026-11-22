"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { ExternalLink, Loader2, Mail, Pencil, Phone, Plus, Star, Trash2, X } from "lucide-react";
import type { Agent } from "@/lib/types";
import ImagePicker from "./ImagePicker";
import { TagsField } from "@/components/editor/EntityPicker";

const input =
  "w-full rounded-lg border border-line bg-[#0e1116] px-3 py-2.5 text-[13px] text-white outline-none transition placeholder:text-[#5c6470] focus:border-accent/70";
const lbl = "mb-1.5 block text-[10.5px] font-bold tracking-[0.09em] text-muted uppercase";

const SPECIALTIES = [
  "First-time buyers",
  "Luxury homes",
  "New developments",
  "Investment",
  "Rentals",
  "Relocation",
  "Waterfront",
  "Commercial",
  "Land",
  "Property management",
];

type Draft = {
  id?: number;
  name: string;
  slug: string;
  role: string;
  photo: string;
  email: string;
  phone: string;
  license: string;
  bio: string;
  specialties: string[];
  featured: boolean;
  published: boolean;
  sortOrder: number;
};

const blank: Draft = {
  name: "",
  slug: "",
  role: "Property Consultant",
  photo: "",
  email: "",
  phone: "",
  license: "",
  bio: "",
  specialties: [],
  featured: false,
  published: true,
  sortOrder: 0,
};

export default function AgentsManager({ agents, counts }: { agents: Agent[]; counts: Record<string, number> }) {
  const router = useRouter();
  const [draft, setDraft] = useState<Draft | null>(null);
  const [saving, setSaving] = useState(false);

  const set = <K extends keyof Draft>(k: K, v: Draft[K]) => setDraft((d) => (d ? { ...d, [k]: v } : d));

  function edit(a: Agent) {
    setDraft({
      id: a.id,
      name: a.name,
      slug: a.slug,
      role: a.role,
      photo: a.photo ?? "",
      email: a.email ?? "",
      phone: a.phone ?? "",
      license: a.license ?? "",
      bio: a.bio ?? "",
      specialties: a.specialties ?? [],
      featured: a.featured,
      published: a.published,
      sortOrder: 0,
    });
  }

  async function save() {
    if (!draft) return;
    setSaving(true);
    const res = draft.id
      ? await fetch(`/api/agents/${draft.id}`, { method: "PATCH", headers: { "content-type": "application/json" }, body: JSON.stringify(draft) })
      : await fetch("/api/agents", { method: "POST", headers: { "content-type": "application/json" }, body: JSON.stringify(draft) });
    setSaving(false);
    if (res.ok) {
      setDraft(null);
      router.refresh();
    }
  }

  async function toggleFeatured(a: Agent) {
    await fetch(`/api/agents/${a.id}`, {
      method: "PATCH",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ featured: !a.featured }),
    });
    router.refresh();
  }

  async function remove(a: Agent) {
    if (!confirm(`Remove ${a.name}? Their listings will be unassigned.`)) return;
    await fetch(`/api/agents/${a.id}`, { method: "DELETE" });
    router.refresh();
  }

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setDraft(null);
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, []);

  return (
    <div>
      <div className="mb-5 flex flex-wrap items-center gap-3">
        <p className="text-[13px] text-muted">
          {agents.length} agent{agents.length === 1 ? "" : "s"} · they appear in agent blocks and on every listing they represent.
        </p>
        <button
          onClick={() => setDraft({ ...blank })}
          className="ml-auto flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[13px] font-bold text-[#17181c] transition hover:brightness-110"
        >
          <Plus size={15} /> Add agent
        </button>
      </div>

      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {agents.map((a) => (
          <article key={a.id} className="flex gap-4 rounded-2xl border border-line bg-panel p-4">
            <div className="h-24 w-20 shrink-0 overflow-hidden rounded-xl border border-line bg-[#0e1116]">
              {a.photo && (
                // eslint-disable-next-line @next/next/no-img-element
                <img src={a.photo} alt={a.name} className="h-full w-full object-cover" />
              )}
            </div>
            <div className="min-w-0 flex-1">
              <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1">
                  <h3 className="truncate text-[14px] font-bold text-white">{a.name}</h3>
                  <p className="truncate text-[11.5px] text-accent">{a.role}</p>
                </div>
                <button onClick={() => toggleFeatured(a)} title="Featured" className={`grid h-7 w-7 place-items-center rounded-md border transition ${a.featured ? "border-accent bg-accent/15 text-accent" : "border-line text-muted hover:text-white"}`}>
                  <Star size={13} fill={a.featured ? "currentColor" : "none"} />
                </button>
              </div>
              <div className="mt-2 grid gap-1 text-[11.5px] text-muted">
                {a.phone && (
                  <span className="flex items-center gap-1.5 truncate">
                    <Phone size={11} /> {a.phone}
                  </span>
                )}
                {a.email && (
                  <span className="flex items-center gap-1.5 truncate">
                    <Mail size={11} /> {a.email}
                  </span>
                )}
                <span className="text-[11px]">{counts[String(a.id)] ?? 0} active listings</span>
              </div>
              <div className="mt-3 flex items-center gap-1.5">
                <button onClick={() => edit(a)} className="flex items-center gap-1.5 rounded-lg bg-panel3 px-2.5 py-1.5 text-[11.5px] font-semibold text-white transition hover:bg-line">
                  <Pencil size={12} /> Edit
                </button>
                <a
                  href={`/agents/${a.slug}`}
                  target="_blank"
                  rel="noreferrer"
                  className="flex items-center gap-1.5 rounded-lg border border-line px-2.5 py-1.5 text-[11.5px] font-semibold text-[#cfd4dc] transition hover:border-accent/60"
                >
                  <ExternalLink size={12} /> Profile
                </a>
                <button onClick={() => remove(a)} className="grid h-[30px] w-[30px] place-items-center rounded-lg border border-line text-muted transition hover:border-red-500/60 hover:text-red-400">
                  <Trash2 size={12} />
                </button>
              </div>
            </div>
          </article>
        ))}
        {!agents.length && (
          <div className="col-span-full rounded-2xl border border-dashed border-line p-16 text-center text-[13px] text-muted">
            No agents yet — add your team so listings can show who to contact.
          </div>
        )}
      </div>

      {draft && (
        <div className="fixed inset-0 z-[120] flex justify-end bg-black/70 backdrop-blur-sm" onClick={() => setDraft(null)}>
          <div className="pop-in flex h-full w-full max-w-xl flex-col border-l border-line bg-panel" onClick={(e) => e.stopPropagation()}>
            <div className="flex items-center gap-3 border-b border-line px-5 py-4">
              <h3 className="font-display flex-1 text-[15px] font-bold text-white">{draft.id ? "Edit agent" : "New agent"}</h3>
              <button onClick={() => setDraft(null)} className="grid h-8 w-8 place-items-center rounded-lg text-muted hover:bg-panel3 hover:text-white">
                <X size={16} />
              </button>
            </div>
            <div className="flex-1 overflow-y-auto p-5">
              <div className="grid gap-4">
                <div className="grid gap-4 sm:grid-cols-2">
                  <div>
                    <label className={lbl}>Name</label>
                    <input className={input} value={draft.name} onChange={(e) => set("name", e.target.value)} placeholder="Jordan Reyes" />
                  </div>
                  <div>
                    <label className={lbl}>Role</label>
                    <input className={input} value={draft.role} onChange={(e) => set("role", e.target.value)} placeholder="Senior Consultant" />
                  </div>
                </div>
                <div>
                  <label className={lbl}>Photo</label>
                  <ImagePicker value={draft.photo} onChange={(v) => set("photo", v)} label="photo" ratio="aspect-4/5" />
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                  <div>
                    <label className={lbl}>Phone</label>
                    <input className={input} value={draft.phone} onChange={(e) => set("phone", e.target.value)} />
                  </div>
                  <div>
                    <label className={lbl}>Email</label>
                    <input className={input} value={draft.email} onChange={(e) => set("email", e.target.value)} />
                  </div>
                </div>
                <div className="grid gap-4 sm:grid-cols-2">
                  <div>
                    <label className={lbl}>License no.</label>
                    <input className={input} value={draft.license} onChange={(e) => set("license", e.target.value)} />
                  </div>
                  <div>
                    <label className={lbl}>Slug</label>
                    <input className={input} value={draft.slug} onChange={(e) => set("slug", e.target.value.toLowerCase().replace(/[^a-z0-9-]/g, "-"))} placeholder="auto" />
                  </div>
                </div>
                <div>
                  <label className={lbl}>Bio</label>
                  <textarea className={`${input} resize-y`} rows={4} value={draft.bio} onChange={(e) => set("bio", e.target.value)} />
                </div>
                <div>
                  <label className={lbl}>Specialties</label>
                  <TagsField value={draft.specialties} onChange={(v) => set("specialties", v)} suggestions={SPECIALTIES} />
                </div>
                <div className="flex flex-wrap gap-4">
                  <label className="flex items-center gap-2 text-[12.5px] text-[#cfd4dc]">
                    <input type="checkbox" checked={draft.featured} onChange={(e) => set("featured", e.target.checked)} className="h-4 w-4 accent-[#ff6b3d]" />
                    Featured agent
                  </label>
                  <label className="flex items-center gap-2 text-[12.5px] text-[#cfd4dc]">
                    <input type="checkbox" checked={draft.published} onChange={(e) => set("published", e.target.checked)} className="h-4 w-4 accent-[#ff6b3d]" />
                    Visible on site
                  </label>
                </div>
              </div>
            </div>
            <div className="flex justify-end gap-2 border-t border-line px-5 py-4">
              <button onClick={() => setDraft(null)} className="rounded-xl border border-line px-4 py-2.5 text-[12.5px] font-semibold text-[#cfd4dc] hover:text-white">
                Cancel
              </button>
              <button onClick={save} disabled={saving || !draft.name.trim()} className="flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[12.5px] font-bold text-[#17181c] disabled:opacity-50">
                {saving ? <Loader2 size={14} className="animate-spin" /> : null}
                {draft.id ? "Save changes" : "Create agent"}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
