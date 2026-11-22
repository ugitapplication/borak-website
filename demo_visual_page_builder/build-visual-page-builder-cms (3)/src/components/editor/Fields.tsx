"use client";

import { useRef, useState } from "react";
import { Check, ChevronDown, ChevronRight, ExternalLink, Image as ImageIcon, Plus, Trash2, Upload, X } from "lucide-react";
import type { FieldDef } from "@/lib/types";
import { GRADIENTS, SWATCHES } from "@/lib/style";
import EntityPicker, { TagsField } from "./EntityPicker";
import { useEditor } from "./context";

const EMOJIS = ["✦", "⚡", "◆", "●", "▲", "◐", "★", "✿", "❯", "☰", "⌘", "✈", "☾", "❤", "✔", "➜", "🚀", "🎯", "🧩", "🎨", "📈", "💬", "🔥", "🌿"];

export function Label({ children }: { children: React.ReactNode }) {
  return <span className="mb-1.5 block text-[11px] font-semibold tracking-[0.07em] text-muted uppercase">{children}</span>;
}

const inputCls =
  "w-full rounded-lg border border-line bg-[#0e1116] px-2.5 py-2 text-[13px] text-white outline-none transition placeholder:text-[#5c6470] focus:border-accent/70 focus:ring-2 focus:ring-accent/15";

export function TextInput({
  value,
  onChange,
  placeholder,
  mono,
}: {
  value: string;
  onChange: (v: string) => void;
  placeholder?: string;
  mono?: boolean;
}) {
  return (
    <input
      className={`${inputCls} ${mono ? "font-mono text-[12px]" : ""}`}
      value={value ?? ""}
      placeholder={placeholder}
      onChange={(e) => onChange(e.target.value)}
    />
  );
}

export function TextArea({ value, onChange, rows = 3, mono }: { value: string; onChange: (v: string) => void; rows?: number; mono?: boolean }) {
  return (
    <textarea
      className={`${inputCls} resize-y leading-relaxed ${mono ? "font-mono text-[12px]" : ""}`}
      rows={rows}
      value={value ?? ""}
      onChange={(e) => onChange(e.target.value)}
    />
  );
}

export function SelectInput({ value, onChange, options }: { value: any; onChange: (v: any) => void; options: { label: string; value: any }[] }) {
  return (
    <div className="relative">
      <select
        className={`${inputCls} appearance-none pr-8`}
        value={value ?? ""}
        onChange={(e) => onChange(e.target.value)}
      >
        {options.map((o) => (
          <option key={String(o.value)} value={o.value} className="bg-[#0e1116]">
            {o.label}
          </option>
        ))}
      </select>
      <ChevronDown size={14} className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 text-muted" />
    </div>
  );
}

export function Toggle({ value, onChange, label }: { value?: boolean; onChange: (v: boolean) => void; label?: string }) {
  return (
    <button
      type="button"
      onClick={() => onChange(!value)}
      className="flex w-full items-center justify-between gap-3 rounded-lg py-1 text-left"
    >
      {label && <span className="text-[13px] text-[#cfd4dc]">{label}</span>}
      <span
        className={`relative h-[22px] w-[38px] shrink-0 rounded-full transition ${value ? "bg-accent" : "bg-[#2b323c]"}`}
      >
        <span
          className={`absolute top-[3px] h-4 w-4 rounded-full bg-white transition-all ${value ? "left-[19px]" : "left-[3px]"}`}
        />
      </span>
    </button>
  );
}

export function NumberInput({ value, onChange, min, max, step = 1, suffix }: { value?: number; onChange: (v: number) => void; min?: number; max?: number; step?: number; suffix?: string }) {
  return (
    <div className="flex items-center gap-2">
      <input
        type="number"
        className={inputCls}
        value={value ?? ""}
        min={min}
        max={max}
        step={step}
        onChange={(e) => onChange(e.target.value === "" ? (undefined as any) : Number(e.target.value))}
      />
      {suffix && <span className="text-[11px] text-muted">{suffix}</span>}
    </div>
  );
}

export function RangeInput({ value, onChange, min = 0, max = 100, step = 1 }: { value?: number; onChange: (v: number) => void; min?: number; max?: number; step?: number }) {
  return (
    <div className="flex items-center gap-3">
      <input
        type="range"
        min={min}
        max={max}
        step={step}
        value={value ?? min}
        onChange={(e) => onChange(Number(e.target.value))}
        className="h-1.5 flex-1 cursor-pointer appearance-none rounded-full bg-[#2b323c] accent-[#ff6b3d]"
      />
      <input
        type="number"
        value={value ?? ""}
        min={min}
        max={max}
        onChange={(e) => onChange(Number(e.target.value))}
        className="w-16 rounded-md border border-line bg-[#0e1116] px-2 py-1 text-right text-[12px] text-white outline-none focus:border-accent/70"
      />
    </div>
  );
}

export function ColorField({ value, onChange, allowGradient, allowEmpty = true }: { value?: string; onChange: (v: string) => void; allowGradient?: boolean; allowEmpty?: boolean }) {
  const [open, setOpen] = useState(false);
  const hex = value && value.startsWith("#") ? value : "#ffffff";
  return (
    <div className="relative">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        className="flex w-full items-center gap-2 rounded-lg border border-line bg-[#0e1116] px-2 py-1.5 text-left"
      >
        <span
          className="h-6 w-6 shrink-0 rounded-md border border-white/15"
          style={{ background: value || "repeating-conic-gradient(#3a414c 0% 25%, #22282f 0% 50%) 50% / 8px 8px" }}
        />
        <span className="flex-1 truncate font-mono text-[11.5px] text-[#c3c9d2]">{value || "none"}</span>
        <ChevronDown size={14} className="text-muted" />
      </button>
      {open && (
        <div className="pop-in absolute z-50 mt-2 w-64 rounded-xl border border-line bg-panel2 p-3 shadow-[0_24px_60px_rgba(0,0,0,0.6)]">
          <div className="grid grid-cols-9 gap-1.5">
            {SWATCHES.map((c) => (
              <button
                key={c}
                type="button"
                onClick={() => onChange(c)}
                className={`h-6 w-6 rounded-md border transition hover:scale-110 ${value === c ? "border-accent" : "border-white/10"}`}
                style={{ background: c }}
                title={c}
              />
            ))}
          </div>
          {allowGradient && (
            <div className="mt-3 grid grid-cols-3 gap-1.5">
              {GRADIENTS.filter((g) => g.value).map((g) => (
                <button
                  key={g.value}
                  type="button"
                  onClick={() => onChange(g.value)}
                  className="h-8 rounded-md border border-white/10 text-[10px] font-semibold text-white/80 transition hover:border-accent"
                  style={{ background: g.value }}
                >
                  {g.label}
                </button>
              ))}
            </div>
          )}
          <div className="mt-3 flex items-center gap-2">
            <input
              type="color"
              value={hex}
              onChange={(e) => onChange(e.target.value)}
              className="h-8 w-10 cursor-pointer rounded border border-line bg-transparent"
            />
            <input className={inputCls} value={value ?? ""} placeholder="#hex or gradient" onChange={(e) => onChange(e.target.value)} />
          </div>
          {allowEmpty && (
            <button
              type="button"
              onClick={() => {
                onChange("");
                setOpen(false);
              }}
              className="mt-2 w-full rounded-md border border-line py-1.5 text-[11.5px] text-muted transition hover:text-white"
            >
              Clear color
            </button>
          )}
        </div>
      )}
    </div>
  );
}

export function MediaModal({ open, onClose, onPick }: { open: boolean; onClose: () => void; onPick: (url: string) => void }) {
  const ed = useEditor();
  const [url, setUrl] = useState("");
  const [tab, setTab] = useState<"library" | "url">("library");
  const [busy, setBusy] = useState(false);
  const fileRef = useRef<HTMLInputElement>(null);
  if (!open) return null;

  return (
    <div className="fixed inset-0 z-[100] flex items-center justify-center bg-black/70 p-6 backdrop-blur-sm" onClick={onClose}>
      <div
        className="pop-in flex h-[76vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-line bg-panel shadow-[0_40px_120px_rgba(0,0,0,0.7)]"
        onClick={(e) => e.stopPropagation()}
      >
        <div className="flex items-center justify-between border-b border-line px-5 py-4">
          <div className="flex items-center gap-4">
            <h3 className="font-display text-[15px] font-semibold">Media library</h3>
            <div className="flex rounded-lg bg-[#0e1116] p-0.5">
              {(["library", "url"] as const).map((t) => (
                <button
                  key={t}
                  onClick={() => setTab(t)}
                  className={`rounded-md px-3 py-1 text-[12px] font-medium capitalize transition ${tab === t ? "bg-panel3 text-white" : "text-muted"}`}
                >
                  {t === "url" ? "From URL" : "Library"}
                </button>
              ))}
            </div>
          </div>
          <div className="flex items-center gap-2">
            <input
              ref={fileRef}
              type="file"
              accept="image/*"
              multiple
              className="hidden"
              onChange={async (e) => {
                const files = Array.from(e.target.files ?? []);
                setBusy(true);
                for (const f of files) await ed.uploadMedia(f);
                setBusy(false);
                e.target.value = "";
              }}
            />
            <button
              onClick={() => fileRef.current?.click()}
              className="flex items-center gap-2 rounded-lg bg-accent px-3 py-2 text-[12.5px] font-semibold text-[#17181c] transition hover:brightness-110"
            >
              <Upload size={14} /> {busy ? "Uploading…" : "Upload"}
            </button>
            <button onClick={onClose} className="grid h-8 w-8 place-items-center rounded-lg text-muted transition hover:bg-panel3 hover:text-white">
              <X size={16} />
            </button>
          </div>
        </div>

        {tab === "library" ? (
          <div className="flex-1 overflow-y-auto p-5">
            {ed.media.length === 0 ? (
              <div className="grid h-full place-items-center text-center text-sm text-muted">
                <div>
                  <ImageIcon size={28} className="mx-auto mb-3 opacity-40" />
                  Nothing uploaded yet.
                </div>
              </div>
            ) : (
              <div className="grid grid-cols-4 gap-3 md:grid-cols-5">
                {ed.media.map((m) => (
                  <button
                    key={m.id}
                    onClick={() => {
                      onPick(m.url);
                      onClose();
                    }}
                    className="group relative aspect-4/3 overflow-hidden rounded-xl border border-line bg-[#0e1116] transition hover:border-accent"
                    title={m.name}
                  >
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src={m.url} alt={m.name} className="h-full w-full object-cover" />
                    <span className="absolute inset-x-0 bottom-0 truncate bg-gradient-to-t from-black/85 to-transparent px-2 pt-5 pb-1.5 text-left text-[10.5px] text-white/85 opacity-0 transition group-hover:opacity-100">
                      {m.name}
                    </span>
                  </button>
                ))}
              </div>
            )}
          </div>
        ) : (
          <div className="flex-1 overflow-y-auto p-5">
            <Label>Image URL</Label>
            <div className="flex gap-2">
              <input className={inputCls} value={url} placeholder="https://images.example.com/photo.jpg" onChange={(e) => setUrl(e.target.value)} />
              <button
                onClick={async () => {
                  if (!url) return;
                  await ed.addMediaByUrl(url);
                  onPick(url);
                  setUrl("");
                  onClose();
                }}
                className="rounded-lg bg-panel3 px-4 text-[13px] font-semibold transition hover:bg-line"
              >
                Add
              </button>
            </div>
            <p className="mt-3 text-[12px] text-muted">Paste any hosted image. It will be saved to your library for reuse.</p>
          </div>
        )}
      </div>
    </div>
  );
}

export function ImageField({ value, onChange, label = "Image" }: { value?: string; onChange: (v: string) => void; label?: string }) {
  const [open, setOpen] = useState(false);
  return (
    <div>
      <div className="flex items-center gap-2">
        <div className="flex h-14 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-line bg-[#0e1116]">
          {value ? (
            // eslint-disable-next-line @next/next/no-img-element
            <img src={value} alt="" className="h-full w-full object-cover" />
          ) : (
            <ImageIcon size={16} className="text-muted" />
          )}
        </div>
        <div className="flex flex-1 flex-col gap-1.5">
          <button
            type="button"
            onClick={() => setOpen(true)}
            className="rounded-lg border border-line bg-[#0e1116] px-2.5 py-1.5 text-[12px] font-medium transition hover:border-accent/60"
          >
            Choose {label.toLowerCase()}
          </button>
          {value && (
            <button
              type="button"
              onClick={() => onChange("")}
              className="flex items-center gap-1 text-[11px] text-muted transition hover:text-red-400"
            >
              <X size={11} /> Remove
            </button>
          )}
        </div>
      </div>
      <MediaModal open={open} onClose={() => setOpen(false)} onPick={onChange} />
    </div>
  );
}

export function RepeaterField({ def, value, onChange }: { def: FieldDef; value: any[]; onChange: (v: any[]) => void }) {
  const items = Array.isArray(value) ? value : [];
  const [openIdx, setOpenIdx] = useState<number | null>(items.length ? 0 : null);

  const update = (i: number, patch: Record<string, any>) => {
    const next = items.map((it, idx) => (idx === i ? { ...it, ...patch } : it));
    onChange(next);
  };

  return (
    <div className="rounded-xl border border-line bg-[#0e1116]/60">
      {items.map((item, i) => {
        const open = openIdx === i;
        const summary = item?.label || item?.text || item?.title || item?.name || item?.question || item?.value || (item?.src ? "Image" : `Item ${i + 1}`);
        return (
          <div key={i} className="border-b border-line/70 last:border-0">
            <div className="flex items-center gap-1 px-2 py-1.5">
              <button type="button" onClick={() => setOpenIdx(open ? null : i)} className="flex flex-1 items-center gap-2 text-left">
                {open ? <ChevronDown size={13} className="text-muted" /> : <ChevronRight size={13} className="text-muted" />}
                <span className="truncate text-[12.5px] text-[#d5dae1]">{String(summary).slice(0, 40)}</span>
              </button>
              <IconBtn
                title="Move up"
                onClick={() => {
                  if (i === 0) return;
                  const next = [...items];
                  [next[i - 1], next[i]] = [next[i], next[i - 1]];
                  onChange(next);
                  setOpenIdx(i - 1);
                }}
              >
                <ChevronRight size={13} className="-rotate-90" />
              </IconBtn>
              <IconBtn
                title="Move down"
                onClick={() => {
                  if (i === items.length - 1) return;
                  const next = [...items];
                  [next[i + 1], next[i]] = [next[i], next[i + 1]];
                  onChange(next);
                  setOpenIdx(i + 1);
                }}
              >
                <ChevronRight size={13} className="rotate-90" />
              </IconBtn>
              <IconBtn
                title="Remove"
                onClick={() => {
                  onChange(items.filter((_, idx) => idx !== i));
                  setOpenIdx(null);
                }}
              >
                <Trash2 size={13} />
              </IconBtn>
            </div>
            {open && (
              <div className="grid gap-3 px-3 pb-3">
                {(def.itemFields ?? []).map((f) => (
                  <div key={f.name}>
                    <Label>{f.label}</Label>
                    <FieldControl def={f} value={item?.[f.name]} onChange={(v) => update(i, { [f.name]: v })} />
                  </div>
                ))}
              </div>
            )}
          </div>
        );
      })}
      <button
        type="button"
        onClick={() => {
          const blank: Record<string, any> = {};
          (def.itemFields ?? []).forEach((f) => {
            blank[f.name] = f.type === "toggle" ? false : f.type === "repeater" ? [] : "";
          });
          onChange([...items, blank]);
          setOpenIdx(items.length);
        }}
        className="flex w-full items-center justify-center gap-1.5 rounded-b-xl py-2 text-[12px] font-medium text-muted transition hover:bg-panel3 hover:text-white"
      >
        <Plus size={13} /> Add {def.itemLabel ?? "item"}
      </button>
    </div>
  );
}

export function IconBtn({ children, onClick, title, active }: { children: React.ReactNode; onClick: () => void; title: string; active?: boolean }) {
  return (
    <button
      type="button"
      title={title}
      onClick={onClick}
      className={`grid h-6 w-6 place-items-center rounded-md transition ${active ? "bg-accent text-[#17181c]" : "text-muted hover:bg-panel3 hover:text-white"}`}
    >
      {children}
    </button>
  );
}

export function FieldControl({ def, value, onChange }: { def: FieldDef; value: any; onChange: (v: any) => void }) {
  switch (def.type) {
    case "textarea":
      return <TextArea value={value ?? ""} onChange={onChange} rows={4} />;
    case "richtext":
      return <TextArea value={value ?? ""} onChange={onChange} rows={5} />;
    case "number":
      return <NumberInput value={value} onChange={onChange} min={def.min} max={def.max} step={def.step} />;
    case "range":
      return <RangeInput value={value} onChange={onChange} min={def.min ?? 0} max={def.max ?? 100} step={def.step ?? 1} />;
    case "select":
      return <SelectInput value={value} onChange={onChange} options={def.options ?? []} />;
    case "toggle":
      return <Toggle value={!!value} onChange={onChange} />;
    case "color":
      return <ColorField value={value} onChange={onChange} />;
    case "image":
      return <ImageField value={value} onChange={onChange} />;
    case "url":
      return (
        <div className="relative">
          <input className={`${inputCls} pr-8`} value={value ?? ""} placeholder={def.placeholder ?? "https://…"} onChange={(e) => onChange(e.target.value)} />
          {value && (
            <a href={value} target="_blank" rel="noreferrer" className="absolute top-1/2 right-2.5 -translate-y-1/2 text-muted hover:text-accent">
              <ExternalLink size={13} />
            </a>
          )}
        </div>
      );
    case "icon":
      return (
        <div>
          <div className="mb-2 grid grid-cols-12 gap-1">
            {EMOJIS.map((e) => (
              <button
                key={e}
                type="button"
                onClick={() => onChange(e)}
                className={`grid h-7 place-items-center rounded-md border text-[14px] transition ${value === e ? "border-accent bg-accent/15" : "border-line hover:border-muted"}`}
              >
                {e}
              </button>
            ))}
          </div>
          <TextInput value={value ?? ""} onChange={onChange} placeholder="Or paste any emoji" />
        </div>
      );
    case "code":
      return <TextArea value={value ?? ""} onChange={onChange} rows={7} mono />;
    case "repeater":
      return <RepeaterField def={def} value={value} onChange={onChange} />;
    case "property":
      return <EntityPicker kind="property" value={value ?? null} onChange={onChange} />;
    case "agent":
      return <EntityPicker kind="agent" value={value ?? null} onChange={onChange} />;
    case "tags":
      return <TagsField value={value} onChange={onChange} suggestions={(def.options ?? []).map((o) => String(o.value))} />;
    default:
      return <TextInput value={value ?? ""} onChange={onChange} placeholder={def.placeholder} />;
  }
}

export function FieldRow({ def, value, onChange }: { def: FieldDef; value: any; onChange: (v: any) => void }) {
  return (
    <div>
      <Label>{def.label}</Label>
      <FieldControl def={def} value={value} onChange={onChange} />
      {def.help && <p className="mt-1 text-[11px] text-muted">{def.help}</p>}
    </div>
  );
}

export function SpacingControl({
  values,
  onChange,
}: {
  values: { top?: number; right?: number; bottom?: number; left?: number };
  onChange: (patch: Record<string, number>) => void;
}) {
  const Cell = ({ k, label }: { k: "top" | "right" | "bottom" | "left"; label: string }) => (
    <div className="flex items-center gap-1">
      <span className="w-3 text-[10px] text-muted">{label}</span>
      <input
        type="number"
        value={values[k] ?? ""}
        placeholder="–"
        onChange={(e) => onChange({ [`padding${k[0].toUpperCase()}${k.slice(1)}`]: Number(e.target.value) })}
        className="w-full rounded-md border border-line bg-[#0e1116] px-1.5 py-1 text-center text-[11.5px] outline-none focus:border-accent/70"
      />
    </div>
  );
  return (
    <div className="grid grid-cols-2 gap-1.5 rounded-xl border border-line bg-[#0e1116]/50 p-2">
      <Cell k="top" label="T" />
      <Cell k="right" label="R" />
      <Cell k="bottom" label="B" />
      <Cell k="left" label="L" />
    </div>
  );
}

export function CheckPill({ active, children, onClick }: { active?: boolean; children: React.ReactNode; onClick: () => void }) {
  return (
    <button
      type="button"
      onClick={onClick}
      className={`flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-[12px] font-medium transition ${
        active ? "border-accent bg-accent/15 text-accent" : "border-line text-[#c3c9d2] hover:border-muted"
      }`}
    >
      {active && <Check size={12} />}
      {children}
    </button>
  );
}
