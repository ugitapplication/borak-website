"use client";

import { useRef, useState } from "react";
import { Image as ImageIcon, Link2, Upload, X } from "lucide-react";

type Item = { id: number; url: string; name: string };

export default function ImagePicker({
  value,
  onChange,
  label = "Image",
  ratio = "aspect-16/10",
}: {
  value?: string | null;
  onChange: (url: string) => void;
  label?: string;
  ratio?: string;
}) {
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState<Item[]>([]);
  const [url, setUrl] = useState("");
  const [busy, setBusy] = useState(false);
  const fileRef = useRef<HTMLInputElement>(null);

  async function openModal() {
    setOpen(true);
    const res = await fetch("/api/media?limit=300");
    const json = await res.json();
    setItems(json.items ?? []);
  }

  async function upload(files: FileList | null) {
    if (!files?.length) return;
    setBusy(true);
    for (const file of Array.from(files)) {
      const fd = new FormData();
      fd.append("file", file);
      const res = await fetch("/api/media", { method: "POST", body: fd });
      const json = await res.json();
      if (res.ok) {
        setItems((prev) => [json.item, ...prev]);
        onChange(json.item.url);
      }
    }
    setBusy(false);
  }

  return (
    <div>
      <div className="flex items-center gap-3">
        <div className={`relative ${ratio} w-32 shrink-0 overflow-hidden rounded-xl border border-line bg-[#0e1116]`}>
          {value ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={value} alt="" className="h-full w-full object-cover" />
          ) : (
            <span className="grid h-full w-full place-items-center text-muted">
              <ImageIcon size={16} />
            </span>
          )}
        </div>
        <div className="grid gap-1.5">
          <button type="button" onClick={openModal} className="rounded-lg border border-line bg-panel2 px-3 py-2 text-[12px] font-semibold text-[#dfe3e9] transition hover:border-accent/60">
            Choose {label.toLowerCase()}
          </button>
          {value && (
            <button type="button" onClick={() => onChange("")} className="flex items-center gap-1 text-[11.5px] text-muted transition hover:text-red-400">
              <X size={11} /> Remove
            </button>
          )}
        </div>
      </div>

      {open && (
        <div className="fixed inset-0 z-[120] grid place-items-center bg-black/70 p-6 backdrop-blur-sm" onClick={() => setOpen(false)}>
          <div className="pop-in flex h-[74vh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-line bg-panel" onClick={(e) => e.stopPropagation()}>
            <div className="flex items-center gap-3 border-b border-line px-4 py-3">
              <h3 className="flex-1 text-[14px] font-bold text-white">Choose {label.toLowerCase()}</h3>
              <input ref={fileRef} type="file" accept="image/*" multiple className="hidden" onChange={(e) => upload(e.target.files)} />
              <button type="button" onClick={() => fileRef.current?.click()} className="flex items-center gap-1.5 rounded-lg bg-accent px-3 py-2 text-[12px] font-bold text-[#17181c]">
                <Upload size={13} /> {busy ? "Uploading…" : "Upload"}
              </button>
              <button type="button" onClick={() => setOpen(false)} className="grid h-8 w-8 place-items-center rounded-lg text-muted hover:bg-panel3 hover:text-white">
                <X size={15} />
              </button>
            </div>
            <div className="flex items-center gap-2 border-b border-line px-4 py-3">
              <Link2 size={14} className="text-muted" />
              <input
                value={url}
                onChange={(e) => setUrl(e.target.value)}
                placeholder="…or paste an image URL"
                className="flex-1 bg-transparent text-[12.5px] text-white outline-none placeholder:text-[#5c6470]"
              />
              <button
                type="button"
                onClick={() => {
                  if (!url) return;
                  onChange(url);
                  setUrl("");
                  setOpen(false);
                }}
                className="rounded-lg bg-panel3 px-3 py-1.5 text-[12px] font-semibold hover:bg-line"
              >
                Use URL
              </button>
            </div>
            <div className="grid flex-1 auto-rows-min grid-cols-4 gap-2.5 overflow-y-auto p-4">
              {items.map((m) => (
                <button
                  key={m.id}
                  type="button"
                  onClick={() => {
                    onChange(m.url);
                    setOpen(false);
                  }}
                  className={`aspect-4/3 overflow-hidden rounded-lg border transition hover:border-accent ${value === m.url ? "border-accent" : "border-line"}`}
                >
                  {/* eslint-disable-next-line @next/next/no-img-element */}
                  <img src={m.url} alt={m.name} className="h-full w-full object-cover" />
                </button>
              ))}
              {!items.length && <p className="col-span-4 py-10 text-center text-[12.5px] text-muted">Library is empty — upload something.</p>}
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
