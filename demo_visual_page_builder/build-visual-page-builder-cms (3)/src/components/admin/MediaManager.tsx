"use client";

import { useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { Check, Link2, Search, Trash2, Upload, X } from "lucide-react";
import type { MediaItem } from "@/components/editor/context";

function formatSize(bytes?: number | null) {
  if (!bytes) return "—";
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${Math.round(bytes / 1024)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

export default function MediaManager({ items: initial }: { items: MediaItem[] }) {
  const router = useRouter();
  const [items, setItems] = useState(initial);
  const [q, setQ] = useState("");
  const [url, setUrl] = useState("");
  const [busy, setBusy] = useState(false);
  const [copied, setCopied] = useState<number | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);

  async function upload(files: FileList | null) {
    if (!files?.length) return;
    setBusy(true);
    for (const file of Array.from(files)) {
      const fd = new FormData();
      fd.append("file", file);
      const res = await fetch("/api/media", { method: "POST", body: fd });
      const json = await res.json();
      if (res.ok) setItems((prev) => [json.item, ...prev]);
    }
    setBusy(false);
    router.refresh();
  }

  async function addUrl() {
    if (!url.trim()) return;
    setBusy(true);
    const res = await fetch("/api/media", {
      method: "POST",
      headers: { "content-type": "application/json" },
      body: JSON.stringify({ url: url.trim() }),
    });
    const json = await res.json();
    if (res.ok) {
      setItems((prev) => [json.item, ...prev]);
      setUrl("");
    }
    setBusy(false);
    router.refresh();
  }

  async function remove(id: number) {
    if (!confirm("Remove this item from the library?")) return;
    await fetch(`/api/media/${id}`, { method: "DELETE" });
    setItems((prev) => prev.filter((i) => i.id !== id));
    router.refresh();
  }

  const filtered = items.filter((i) => !q || i.name.toLowerCase().includes(q.toLowerCase()));

  return (
    <div>
      <div className="mb-5 grid gap-3 lg:grid-cols-[1fr_1fr_auto]">
        <div
          onDragOver={(e) => e.preventDefault()}
          onDrop={(e) => {
            e.preventDefault();
            upload(e.dataTransfer.files);
          }}
          onClick={() => fileRef.current?.click()}
          className="flex cursor-pointer items-center justify-center gap-3 rounded-2xl border border-dashed border-line bg-panel py-6 text-[13px] font-semibold text-[#cfd4dc] transition hover:border-accent hover:text-accent"
        >
          <Upload size={16} />
          {busy ? "Uploading…" : "Drop images here or click to upload"}
          <input ref={fileRef} type="file" accept="image/*" multiple className="hidden" onChange={(e) => upload(e.target.files)} />
        </div>
        <div className="flex items-center gap-2 rounded-2xl border border-line bg-panel px-4 py-3">
          <Link2 size={15} className="text-muted" />
          <input
            value={url}
            onChange={(e) => setUrl(e.target.value)}
            onKeyDown={(e) => e.key === "Enter" && addUrl()}
            placeholder="Paste an image URL to add to the library"
            className="w-full bg-transparent text-[13px] text-white outline-none placeholder:text-[#5c6470]"
          />
          {url && (
            <button onClick={() => setUrl("")} className="text-muted hover:text-white">
              <X size={14} />
            </button>
          )}
        </div>
        <div className="relative">
          <Search size={15} className="absolute top-1/2 left-3 -translate-y-1/2 text-muted" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Search"
            className="h-full w-full min-w-44 rounded-2xl border border-line bg-panel py-3 pr-3 pl-9 text-[13px] text-white outline-none placeholder:text-[#5c6470] focus:border-accent/70"
          />
        </div>
      </div>

      <div className="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
        {filtered.map((m) => (
          <figure key={m.id} className="group overflow-hidden rounded-2xl border border-line bg-panel">
            <div className="relative aspect-4/3 overflow-hidden bg-[#0e1116]">
              {/* eslint-disable-next-line @next/next/no-img-element */}
              <img src={m.url} alt={m.name} className="h-full w-full object-cover transition duration-300 group-hover:scale-105" />
              <div className="absolute inset-0 flex items-center justify-center gap-2 bg-black/60 opacity-0 transition group-hover:opacity-100">
                <button
                  onClick={() => {
                    navigator.clipboard?.writeText(m.url.startsWith("/") ? `${window.location.origin}${m.url}` : m.url);
                    setCopied(m.id);
                    window.setTimeout(() => setCopied(null), 1400);
                  }}
                  className="flex items-center gap-1.5 rounded-lg bg-white/95 px-3 py-2 text-[11.5px] font-bold text-[#17181c]"
                >
                  {copied === m.id ? <Check size={13} /> : <Link2 size={13} />}
                  {copied === m.id ? "Copied" : "Copy URL"}
                </button>
                <button onClick={() => remove(m.id)} className="grid h-9 w-9 place-items-center rounded-lg bg-red-500/90 text-white">
                  <Trash2 size={14} />
                </button>
              </div>
            </div>
            <figcaption className="p-3">
              <div className="truncate text-[12.5px] font-semibold text-white">{m.name}</div>
              <div className="mt-0.5 text-[11px] text-muted">
                {m.source} · {formatSize(m.size)}
              </div>
            </figcaption>
          </figure>
        ))}
      </div>

      {!filtered.length && (
        <div className="rounded-2xl border border-dashed border-line p-16 text-center text-[13px] text-muted">
          Nothing in the library yet.
        </div>
      )}
    </div>
  );
}
