"use client";

import { useMemo, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Copy, ExternalLink, Pencil, Plus, Search, Sparkles, Trash2, X } from "lucide-react";
import type { BlockNode } from "@/lib/types";
import { BLOCK_MAP } from "@/lib/blocks/registry";

export type PageSummary = {
  id: number;
  title: string;
  slug: string;
  status: string;
  updatedAt: string;
  publishedAt: string | null;
  blocks: BlockNode[];
};

const TINTS: Record<string, string> = {
  navbar: "#ff6b3d",
  footer: "#3b434f",
  section: "#5b6675",
  heading: "#c8ced7",
  text: "#8b93a0",
  image: "#7c93b5",
  columns: "#6f7f92",
  gallery: "#7c93b5",
  cta: "#ffb03a",
  form: "#59a892",
};

function BlockStrip({ blocks }: { blocks: BlockNode[] }) {
  const rows = blocks.slice(0, 9);
  return (
    <div className="flex h-full w-full flex-col justify-center gap-[5px] bg-[#14181e] px-4 py-3">
      {rows.map((b, i) => {
        const color = TINTS[b.type] ?? "#4b5563";
        const width = [92, 70, 84, 58, 76, 64, 88, 46, 80][(i * 3 + b.type.length) % 9];
        const height = b.type === "image" || b.type === "gallery" ? 12 : b.type === "section" ? 9 : 6;
        return (
          <span
            key={b.id}
            className="rounded-full"
            style={{ width: `${width}%`, height, background: color, opacity: 0.55 + (i % 3) * 0.15 }}
          />
        );
      })}
      {!rows.length && <span className="text-center text-[11px] text-muted">Empty page</span>}
    </div>
  );
}

export default function PagesManager({
  pages,
  starters,
  leadCount,
}: {
  pages: PageSummary[];
  starters: { id: string; label: string }[];
  leadCount: number;
}) {
  const router = useRouter();
  const [q, setQ] = useState("");
  const [filter, setFilter] = useState("all");
  const [creating, setCreating] = useState(false);
  const [title, setTitle] = useState("");
  const [starter, setStarter] = useState("landing");
  const [busy, setBusy] = useState(false);

  const filtered = useMemo(
    () =>
      pages.filter((p) => {
        const matchQ = !q || p.title.toLowerCase().includes(q.toLowerCase()) || p.slug.includes(q.toLowerCase());
        const matchF = filter === "all" || p.status === filter;
        return matchQ && matchF;
      }),
    [pages, q, filter],
  );

  const published = pages.filter((p) => p.status === "published").length;
  const stats = [
    { label: "Total pages", value: pages.length },
    { label: "Published", value: published },
    { label: "Drafts", value: pages.length - published },
    { label: "Form leads", value: leadCount },
  ];

  async function createPage() {
    setBusy(true);
    const res = await fetch("/api/pages", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ title: title || "Untitled page", starter }),
    });
    const json = await res.json();
    setBusy(false);
    setCreating(false);
    setTitle("");
    if (json?.page?.id) router.push(`/admin/editor/${json.page.id}`);
    else router.refresh();
  }

  async function duplicate(id: number) {
    await fetch("/api/pages", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ duplicateOf: id }),
    });
    router.refresh();
  }

  async function remove(id: number, name: string) {
    if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
    await fetch(`/api/pages/${id}`, { method: "DELETE" });
    router.refresh();
  }

  return (
    <div>
      <div className="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        {stats.map((s) => (
          <div key={s.label} className="rounded-2xl border border-line bg-panel p-4">
            <div className="font-display text-[28px] leading-none font-bold text-white">{s.value}</div>
            <div className="mt-2 text-[11.5px] tracking-[0.08em] text-muted uppercase">{s.label}</div>
          </div>
        ))}
      </div>

      <div className="mb-5 flex flex-wrap items-center gap-3">
        <div className="relative min-w-56 flex-1">
          <Search size={15} className="absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Search pages…"
            className="w-full rounded-xl border border-line bg-panel py-2.5 pr-3 pl-9 text-[13px] text-white outline-none placeholder:text-[#5c6470] focus:border-accent/70"
          />
        </div>
        <div className="flex rounded-xl border border-line bg-panel p-0.5">
          {["all", "published", "draft"].map((f) => (
            <button
              key={f}
              onClick={() => setFilter(f)}
              className={`rounded-lg px-3.5 py-2 text-[12px] font-semibold capitalize transition ${
                filter === f ? "bg-panel3 text-white" : "text-muted hover:text-white"
              }`}
            >
              {f}
            </button>
          ))}
        </div>
        <button
          onClick={() => setCreating(true)}
          className="flex items-center gap-2 rounded-xl bg-accent px-4 py-2.5 text-[13px] font-bold text-[#17181c] transition hover:brightness-110"
        >
          <Plus size={15} /> New page
        </button>
      </div>

      <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        {filtered.map((p) => (
          <article key={p.id} className="group overflow-hidden rounded-2xl border border-line bg-panel transition hover:border-accent/50">
            <Link href={`/admin/editor/${p.id}`} className="block aspect-16/9 overflow-hidden border-b border-line">
              <div className="h-full w-full transition duration-300 group-hover:scale-[1.03]">
                <BlockStrip blocks={p.blocks ?? []} />
              </div>
            </Link>
            <div className="p-4">
              <div className="flex items-start gap-2">
                <div className="min-w-0 flex-1">
                  <Link href={`/admin/editor/${p.id}`} className="block truncate text-[15px] font-bold text-white hover:text-accent">
                    {p.title}
                  </Link>
                  <div className="mt-1 flex items-center gap-2 text-[11.5px] text-muted">
                    <span className="font-mono">/{p.slug}</span>
                    <span className="h-1 w-1 rounded-full bg-line" />
                    <span>{(p.blocks ?? []).length} top blocks</span>
                  </div>
                </div>
                <span
                  className={`shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold tracking-[0.08em] uppercase ${
                    p.status === "published" ? "bg-emerald-500/15 text-emerald-400" : "bg-amber-500/15 text-amber-400"
                  }`}
                >
                  {p.status}
                </span>
              </div>

              <div className="mt-4 flex items-center gap-1.5">
                <Link
                  href={`/admin/editor/${p.id}`}
                  className="flex items-center gap-1.5 rounded-lg bg-panel3 px-3 py-2 text-[12px] font-semibold text-white transition hover:bg-line"
                >
                  <Pencil size={13} /> Edit
                </Link>
                <Link
                  href={p.status === "published" ? `/${p.slug}` : `/preview/${p.id}`}
                  target="_blank"
                  className="flex items-center gap-1.5 rounded-lg border border-line px-3 py-2 text-[12px] font-semibold text-[#cfd4dc] transition hover:border-accent/60 hover:text-white"
                >
                  <ExternalLink size={13} /> View
                </Link>
                <button
                  onClick={() => duplicate(p.id)}
                  title="Duplicate"
                  className="grid h-[34px] w-[34px] place-items-center rounded-lg border border-line text-muted transition hover:border-accent/60 hover:text-white"
                >
                  <Copy size={13} />
                </button>
                <button
                  onClick={() => remove(p.id, p.title)}
                  title="Delete"
                  className="grid h-[34px] w-[34px] place-items-center rounded-lg border border-line text-muted transition hover:border-red-500/60 hover:text-red-400"
                >
                  <Trash2 size={13} />
                </button>
              </div>
            </div>
          </article>
        ))}
      </div>

      {creating && (
        <div className="fixed inset-0 z-[100] grid place-items-center bg-black/70 p-6 backdrop-blur-sm" onClick={() => setCreating(false)}>
          <div className="pop-in w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-panel shadow-[0_40px_120px_rgba(0,0,0,0.7)]" onClick={(e) => e.stopPropagation()}>
            <div className="flex items-center justify-between border-b border-line px-5 py-4">
              <h3 className="font-display text-[15px] font-bold text-white">Create a page</h3>
              <button onClick={() => setCreating(false)} className="grid h-8 w-8 place-items-center rounded-lg text-muted hover:bg-panel3 hover:text-white">
                <X size={16} />
              </button>
            </div>
            <div className="grid gap-4 p-5">
              <div>
                <label className="mb-1.5 block text-[11px] font-semibold tracking-[0.07em] text-muted uppercase">Page title</label>
                <input
                  autoFocus
                  value={title}
                  onChange={(e) => setTitle(e.target.value)}
                  placeholder="e.g. Product launch"
                  className="w-full rounded-xl border border-line bg-[#0e1116] px-3 py-2.5 text-[13.5px] text-white outline-none placeholder:text-[#5c6470] focus:border-accent/70"
                />
              </div>
              <div>
                <label className="mb-2 block text-[11px] font-semibold tracking-[0.07em] text-muted uppercase">Start from</label>
                <div className="grid grid-cols-2 gap-2">
                  {starters.map((s) => (
                    <button
                      key={s.id}
                      onClick={() => setStarter(s.id)}
                      className={`rounded-xl border px-3 py-3 text-left text-[12.5px] font-semibold transition ${
                        starter === s.id ? "border-accent bg-accent/12 text-white" : "border-line bg-panel2 text-[#cfd4dc] hover:border-muted"
                      }`}
                    >
                      <Sparkles size={14} className={`mb-1.5 ${starter === s.id ? "text-accent" : "text-muted"}`} />
                      {s.label}
                    </button>
                  ))}
                </div>
              </div>
            </div>
            <div className="flex justify-end gap-2 border-t border-line px-5 py-4">
              <button onClick={() => setCreating(false)} className="rounded-xl border border-line px-4 py-2.5 text-[12.5px] font-semibold text-[#cfd4dc] transition hover:text-white">
                Cancel
              </button>
              <button
                onClick={createPage}
                disabled={busy}
                className="rounded-xl bg-accent px-4 py-2.5 text-[12.5px] font-bold text-[#17181c] transition hover:brightness-110 disabled:opacity-60"
              >
                {busy ? "Creating…" : "Create & open editor"}
              </button>
            </div>
          </div>
        </div>
      )}

      {!filtered.length && (
        <div className="rounded-2xl border border-dashed border-line p-14 text-center">
          <p className="text-[14px] text-muted">No pages match this filter.</p>
          <button onClick={() => setCreating(true)} className="mt-4 rounded-xl bg-accent px-4 py-2.5 text-[12.5px] font-bold text-[#17181c]">
            Create the first one
          </button>
        </div>
      )}

      <p className="mt-6 text-[11.5px] text-muted">
        Tip: block names in the editor map to {Object.keys(BLOCK_MAP).length} block types you can drag onto the canvas.
      </p>
    </div>
  );
}
