"use client";

import { useState } from "react";
import { Columns3, Copy, Globe, Layers, Paintbrush, Plus, Settings2, SlidersHorizontal, Trash2, WrapText } from "lucide-react";
import { BLOCK_MAP, createBlock } from "@/lib/blocks/registry";
import { FONTS, SHADOWS } from "@/lib/style";
import { useEditor } from "./context";
import { BlockIcon } from "./Sidebar";
import {
  ColorField,
  FieldRow,
  ImageField,
  Label,
  NumberInput,
  RangeInput,
  SelectInput,
  SpacingControl,
  TextArea,
  TextInput,
  Toggle,
} from "./Fields";
import type { BlockNode } from "@/lib/types";

const TABS = [
  { id: "content", label: "Content", icon: SlidersHorizontal },
  { id: "style", label: "Style", icon: Paintbrush },
  { id: "advanced", label: "Advanced", icon: Settings2 },
];

function Group({ title, children, icon }: { title: string; children: React.ReactNode; icon?: React.ReactNode }) {
  const [open, setOpen] = useState(true);
  return (
    <div className="border-b border-line/70">
      <button
        onClick={() => setOpen((v) => !v)}
        className="flex w-full items-center gap-2 px-3.5 py-2.5 text-left transition hover:bg-panel2"
      >
        <span className="text-muted">{icon}</span>
        <span className="flex-1 text-[11px] font-bold tracking-[0.12em] text-[#c8ced7] uppercase">{title}</span>
        <span className={`text-muted transition ${open ? "rotate-90" : ""}`}>›</span>
      </button>
      {open && <div className="grid gap-3.5 px-3.5 pb-4">{children}</div>}
    </div>
  );
}

const COLUMN_PRESETS: { label: string; widths: number[] }[] = [
  { label: "1/2 · 1/2", widths: [50, 50] },
  { label: "1/3 · 1/3 · 1/3", widths: [33.33, 33.33, 33.34] },
  { label: "1/4 ×4", widths: [25, 25, 25, 25] },
  { label: "2/3 · 1/3", widths: [66, 34] },
  { label: "1/3 · 2/3", widths: [34, 66] },
  { label: "1/4 · 3/4", widths: [25, 75] },
];

function ColumnPresets({ node }: { node: BlockNode }) {
  const ed = useEditor();
  return (
    <div>
      <Label>Column layout</Label>
      <div className="grid grid-cols-2 gap-1.5">
        {COLUMN_PRESETS.map((p) => (
          <button
            key={p.label}
            onClick={() => {
              const existing = node.children ?? [];
              const children = p.widths.map((w, i) => {
                const prev = existing[i];
                if (prev) return { ...prev, props: { ...prev.props, width: w } };
                const col = createBlock("column", { width: w });
                col.children = [];
                return col;
              });
              ed.setProps(node.id, {}, `cols:${node.id}`);
              ed.updateChildren(node.id, children);
            }}
            className="rounded-lg border border-line bg-panel2 px-2 py-2 text-[11.5px] font-medium text-[#d3d8df] transition hover:border-accent/70 hover:text-white"
          >
            <span className="mb-1.5 flex h-4 gap-0.5">
              {p.widths.map((w, i) => (
                <span key={i} className="rounded-sm bg-accent/60" style={{ width: `${w}%` }} />
              ))}
            </span>
            {p.label}
          </button>
        ))}
      </div>
      <button
        onClick={() => {
          const col = createBlock("column", { width: 25 });
          col.children = [];
          ed.updateChildren(node.id, [...(node.children ?? []), col]);
        }}
        className="mt-2 flex w-full items-center justify-center gap-1.5 rounded-lg border border-dashed border-line py-2 text-[12px] text-muted transition hover:border-accent hover:text-accent"
      >
        <Plus size={13} /> Add column
      </button>
    </div>
  );
}

function BlockInspector({ node }: { node: BlockNode }) {
  const ed = useEditor();
  const def = BLOCK_MAP[node.type];
  const s = node.styles ?? {};
  const setStyle = (patch: Record<string, any>, coalesce?: string) => ed.setStyles(node.id, patch, coalesce);
  const setProp = (patch: Record<string, any>, coalesce?: string) => ed.setProps(node.id, patch, coalesce);

  return (
    <>
      <div className="flex items-center gap-2.5 border-b border-line px-3.5 py-3">
        <span className="grid h-8 w-8 place-items-center rounded-lg bg-accent/15 text-accent">
          <BlockIcon name={def?.icon ?? "square"} size={15} />
        </span>
        <div className="min-w-0 flex-1">
          <div className="truncate text-[13px] font-semibold text-white">{def?.label ?? node.type}</div>
          <div className="truncate font-mono text-[10.5px] text-muted">{node.id}</div>
        </div>
        <button onClick={() => ed.duplicateBlock(node.id)} title="Duplicate" className="grid h-7 w-7 place-items-center rounded-md text-muted transition hover:bg-panel3 hover:text-white">
          <Copy size={14} />
        </button>
        <button onClick={() => ed.removeBlock(node.id)} title="Delete" className="grid h-7 w-7 place-items-center rounded-md text-muted transition hover:bg-red-500/20 hover:text-red-300">
          <Trash2 size={14} />
        </button>
      </div>

      <div className="flex gap-1 border-b border-line p-2">
        {TABS.map((t) => {
          const Icon = t.icon;
          const active = ed.inspectorTab === t.id;
          return (
            <button
              key={t.id}
              onClick={() => ed.setInspectorTab(t.id)}
              className={`flex flex-1 items-center justify-center gap-1.5 rounded-lg py-1.5 text-[11.5px] font-semibold transition ${
                active ? "bg-accent text-[#17181c]" : "text-muted hover:bg-panel2 hover:text-white"
              }`}
            >
              <Icon size={13} /> {t.label}
            </button>
          );
        })}
      </div>

      <div className="flex-1 overflow-y-auto">
        {ed.inspectorTab === "content" && (
          <div className="grid gap-3.5 p-3.5">
            {(def?.fields ?? []).map((f) => {
              if (f.name === "add") return null;
              return <FieldRow key={f.name} def={f} value={node.props?.[f.name]} onChange={(v) => setProp({ [f.name]: v }, `p:${node.id}:${f.name}`)} />;
            })}
            {!def?.fields?.length && (
              <p className="rounded-xl border border-dashed border-line p-4 text-center text-[12px] text-muted">
                This is a layout container — drop blocks inside it and style it from the Style tab.
              </p>
            )}
            {node.type === "columns" && <ColumnPresets node={node} />}
            {def?.container && node.type !== "columns" && (
              <button
                onClick={() => ed.insertBlock("text", node.id, (node.children ?? []).length)}
                className="flex items-center justify-center gap-1.5 rounded-lg border border-dashed border-line py-2.5 text-[12px] text-muted transition hover:border-accent hover:text-accent"
              >
                <Plus size={13} /> Add a block inside
              </button>
            )}
          </div>
        )}

        {ed.inspectorTab === "style" && (
          <div>
            <Group title="Spacing" icon={<Layers size={13} />}>
              <div>
                <Label>Padding</Label>
                <SpacingControl
                  values={{ top: s.paddingTop, right: s.paddingRight, bottom: s.paddingBottom, left: s.paddingLeft }}
                  onChange={(patch) => setStyle(patch, `pad:${node.id}`)}
                />
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <Label>Margin top</Label>
                  <NumberInput value={s.marginTop} onChange={(v) => setStyle({ marginTop: v }, `mt:${node.id}`)} min={-200} max={400} suffix="px" />
                </div>
                <div>
                  <Label>Margin bottom</Label>
                  <NumberInput value={s.marginBottom} onChange={(v) => setStyle({ marginBottom: v }, `mb:${node.id}`)} min={-200} max={400} suffix="px" />
                </div>
              </div>
              <div className="flex flex-wrap gap-1.5">
                {[0, 16, 32, 48, 72, 96, 128].map((v) => (
                  <button
                    key={v}
                    onClick={() => setStyle({ paddingTop: v, paddingBottom: v }, `padp:${node.id}`)}
                    className="rounded-md border border-line px-2 py-1 text-[11px] text-muted transition hover:border-accent hover:text-accent"
                  >
                    {v}
                  </button>
                ))}
              </div>
            </Group>

            <Group title="Typography" icon={<WrapText size={13} />}>
              <div>
                <Label>Font family</Label>
                <SelectInput value={s.fontFamily ?? ""} onChange={(v) => setStyle({ fontFamily: v })} options={[{ label: "Inherit", value: "" }, ...FONTS]} />
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <Label>Size</Label>
                  <NumberInput value={s.fontSize} onChange={(v) => setStyle({ fontSize: v }, `fs:${node.id}`)} min={8} max={160} suffix="px" />
                </div>
                <div>
                  <Label>Weight</Label>
                  <SelectInput
                    value={String(s.fontWeight ?? "")}
                    onChange={(v) => setStyle({ fontWeight: v ? Number(v) : undefined })}
                    options={[
                      { label: "Inherit", value: "" },
                      { label: "Light 300", value: "300" },
                      { label: "Regular 400", value: "400" },
                      { label: "Medium 500", value: "500" },
                      { label: "Semibold 600", value: "600" },
                      { label: "Bold 700", value: "700" },
                      { label: "Black 800", value: "800" },
                    ]}
                  />
                </div>
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <Label>Line height</Label>
                  <NumberInput value={s.lineHeight} onChange={(v) => setStyle({ lineHeight: v }, `lh:${node.id}`)} min={0.7} max={3} step={0.05} />
                </div>
                <div>
                  <Label>Letter spacing</Label>
                  <NumberInput value={s.letterSpacing} onChange={(v) => setStyle({ letterSpacing: v }, `ls:${node.id}`)} min={-0.1} max={0.4} step={0.005} />
                </div>
              </div>
              <div>
                <Label>Align</Label>
                <div className="grid grid-cols-4 gap-1.5">
                  {(["left", "center", "right", "justify"] as const).map((a) => (
                    <button
                      key={a}
                      onClick={() => setStyle({ textAlign: a })}
                      className={`rounded-lg border py-1.5 text-[11px] font-medium capitalize transition ${
                        s.textAlign === a ? "border-accent bg-accent/15 text-accent" : "border-line text-muted hover:text-white"
                      }`}
                    >
                      {a}
                    </button>
                  ))}
                </div>
              </div>
              <div>
                <Label>Transform</Label>
                <SelectInput
                  value={s.textTransform ?? ""}
                  onChange={(v) => setStyle({ textTransform: v })}
                  options={[
                    { label: "None", value: "" },
                    { label: "UPPERCASE", value: "uppercase" },
                    { label: "lowercase", value: "lowercase" },
                    { label: "Capitalize", value: "capitalize" },
                  ]}
                />
              </div>
              <div>
                <Label>Text color</Label>
                <ColorField value={s.textColor} onChange={(v) => setStyle({ textColor: v }, `tc:${node.id}`)} />
              </div>
            </Group>

            <Group title="Background" icon={<Paintbrush size={13} />}>
              <div>
                <Label>Color or gradient</Label>
                <ColorField value={s.background} onChange={(v) => setStyle({ background: v }, `bg:${node.id}`)} allowGradient />
              </div>
              <div>
                <Label>Background image</Label>
                <ImageField value={s.backgroundImage} onChange={(v) => setStyle({ backgroundImage: v })} label="image" />
              </div>
              {s.backgroundImage && (
                <>
                  <div className="grid grid-cols-2 gap-2">
                    <div>
                      <Label>Size</Label>
                      <SelectInput
                        value={s.backgroundSize ?? "cover"}
                        onChange={(v) => setStyle({ backgroundSize: v })}
                        options={[
                          { label: "Cover", value: "cover" },
                          { label: "Contain", value: "contain" },
                          { label: "Auto", value: "auto" },
                        ]}
                      />
                    </div>
                    <div>
                      <Label>Position</Label>
                      <SelectInput
                        value={s.backgroundPosition ?? "center"}
                        onChange={(v) => setStyle({ backgroundPosition: v })}
                        options={[
                          { label: "Center", value: "center" },
                          { label: "Top", value: "top" },
                          { label: "Bottom", value: "bottom" },
                          { label: "Left", value: "left" },
                          { label: "Right", value: "right" },
                        ]}
                      />
                    </div>
                  </div>
                  <div>
                    <Label>Dark overlay {Math.round((s.overlay ?? 0) * 100)}%</Label>
                    <RangeInput value={s.overlay ?? 0} onChange={(v) => setStyle({ overlay: v }, `ov:${node.id}`)} min={0} max={0.9} step={0.05} />
                  </div>
                </>
              )}
            </Group>

            <Group title="Border & shape" icon={<Globe size={13} />}>
              <div>
                <Label>Corner radius {s.radius ?? 0}px</Label>
                <RangeInput value={s.radius ?? 0} onChange={(v) => setStyle({ radius: v }, `r:${node.id}`)} min={0} max={80} />
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <Label>Border width</Label>
                  <NumberInput value={s.borderWidth} onChange={(v) => setStyle({ borderWidth: v }, `bw:${node.id}`)} min={0} max={20} />
                </div>
                <div>
                  <Label>Style</Label>
                  <SelectInput
                    value={s.borderStyle ?? "solid"}
                    onChange={(v) => setStyle({ borderStyle: v })}
                    options={[
                      { label: "Solid", value: "solid" },
                      { label: "Dashed", value: "dashed" },
                      { label: "Dotted", value: "dotted" },
                    ]}
                  />
                </div>
              </div>
              <div>
                <Label>Border color</Label>
                <ColorField value={s.borderColor} onChange={(v) => setStyle({ borderColor: v }, `bc:${node.id}`)} />
              </div>
              <div>
                <Label>Shadow</Label>
                <SelectInput value={s.shadow ?? ""} onChange={(v) => setStyle({ shadow: v })} options={SHADOWS} />
              </div>
            </Group>

            <Group title="Size & visibility" icon={<Columns3 size={13} />}>
              <div>
                <Label>Alignment in parent</Label>
                <div className="grid grid-cols-4 gap-1.5">
                  {(["left", "center", "right", "stretch"] as const).map((a) => (
                    <button
                      key={a}
                      onClick={() => setStyle({ align: a })}
                      className={`rounded-lg border py-1.5 text-[11px] font-medium capitalize transition ${
                        (s.align ?? "stretch") === a ? "border-accent bg-accent/15 text-accent" : "border-line text-muted hover:text-white"
                      }`}
                    >
                      {a}
                    </button>
                  ))}
                </div>
              </div>
              <div className="grid grid-cols-2 gap-2">
                <div>
                  <Label>Max width</Label>
                  <NumberInput value={typeof s.maxWidth === "number" ? s.maxWidth : undefined} onChange={(v) => setStyle({ maxWidth: v }, `mw:${node.id}`)} min={100} max={1920} suffix="px" />
                </div>
                <div>
                  <Label>Width</Label>
                  <NumberInput value={typeof s.width === "number" ? s.width : undefined} onChange={(v) => setStyle({ width: v }, `w:${node.id}`)} min={20} max={1920} suffix="px" />
                </div>
              </div>
              <div>
                <Label>Opacity {Math.round((s.opacity ?? 1) * 100)}%</Label>
                <RangeInput value={s.opacity ?? 1} onChange={(v) => setStyle({ opacity: v }, `op:${node.id}`)} min={0} max={1} step={0.05} />
              </div>
              <Toggle label="Hide on mobile" value={!!s.hideMobile} onChange={(v) => setStyle({ hideMobile: v })} />
              <Toggle label="Hide on desktop" value={!!s.hideDesktop} onChange={(v) => setStyle({ hideDesktop: v })} />
            </Group>
          </div>
        )}

        {ed.inspectorTab === "advanced" && (
          <div className="grid gap-3.5 p-3.5">
            <div>
              <Label>Anchor ID</Label>
              <TextInput value={s.anchorId ?? ""} onChange={(v) => setStyle({ anchorId: v })} placeholder="contact" />
            </div>
            <div>
              <Label>CSS class</Label>
              <TextInput value={s.customClass ?? ""} onChange={(v) => setStyle({ customClass: v })} placeholder="my-block" mono />
            </div>
            <div className="grid gap-1.5">
              <button
                onClick={() => ed.wrapInSection(node.id)}
                className="flex items-center gap-2 rounded-lg border border-line bg-panel2 px-3 py-2 text-[12px] font-medium transition hover:border-accent/70"
              >
                <WrapText size={13} /> Wrap in a section
              </button>
              <button
                onClick={() => ed.duplicateBlock(node.id)}
                className="flex items-center gap-2 rounded-lg border border-line bg-panel2 px-3 py-2 text-[12px] font-medium transition hover:border-accent/70"
              >
                <Copy size={13} /> Duplicate block
              </button>
              <button
                onClick={() => ed.removeBlock(node.id)}
                className="flex items-center gap-2 rounded-lg border border-red-900/50 bg-red-950/30 px-3 py-2 text-[12px] font-medium text-red-300 transition hover:bg-red-900/40"
              >
                <Trash2 size={13} /> Delete block
              </button>
            </div>
            <div>
              <Label>Block data</Label>
              <pre className="max-h-56 overflow-auto rounded-lg border border-line bg-[#0b0e12] p-2.5 font-mono text-[10.5px] leading-relaxed text-[#9aa4b2]">
                {JSON.stringify({ type: node.type, props: node.props, styles: node.styles }, null, 2)}
              </pre>
            </div>
          </div>
        )}
      </div>
    </>
  );
}

function PageInspector() {
  const ed = useEditor();
  const st = ed.settings;
  return (
    <>
      <div className="flex items-center gap-2.5 border-b border-line px-3.5 py-3">
        <span className="grid h-8 w-8 place-items-center rounded-lg bg-accent/15 text-accent">
          <Settings2 size={15} />
        </span>
        <div>
          <div className="text-[13px] font-semibold text-white">Page settings</div>
          <div className="text-[10.5px] text-muted">Nothing selected — editing the page</div>
        </div>
      </div>
      <div className="flex-1 overflow-y-auto">
        <Group title="Details">
          <div>
            <Label>Title</Label>
            <TextInput value={ed.title} onChange={ed.setTitle} />
          </div>
          <div>
            <Label>Slug</Label>
            <div className="flex items-center gap-1 rounded-lg border border-line bg-[#0e1116] px-2.5 py-2">
              <span className="font-mono text-[12px] text-muted">/</span>
              <input
                value={ed.slug}
                onChange={(e) => ed.setSlug(e.target.value.replace(/[^a-z0-9-]/g, "-"))}
                className="w-full bg-transparent font-mono text-[12px] text-white outline-none"
              />
            </div>
          </div>
          <div>
            <Label>Status</Label>
            <SelectInput
              value={ed.status}
              onChange={(v) => ed.save({ publish: v === "published", unpublish: v === "draft" })}
              options={[
                { label: "Draft", value: "draft" },
                { label: "Published", value: "published" },
              ]}
            />
          </div>
        </Group>

        <Group title="Appearance">
          <div>
            <Label>Accent color</Label>
            <ColorField value={st.accentColor ?? "#FF6B3D"} onChange={(v) => ed.setSettingsState({ accentColor: v })} />
          </div>
          <div>
            <Label>Page background</Label>
            <ColorField value={st.bodyBackground ?? "#ffffff"} onChange={(v) => ed.setSettingsState({ bodyBackground: v })} allowGradient />
          </div>
          <div>
            <Label>Body font</Label>
            <SelectInput value={st.fontFamily ?? FONTS[1].value} onChange={(v) => ed.setSettingsState({ fontFamily: v })} options={FONTS} />
          </div>
          <div>
            <Label>Content width {st.contentWidth ?? 1200}px</Label>
            <RangeInput value={st.contentWidth ?? 1200} onChange={(v) => ed.setSettingsState({ contentWidth: v })} min={720} max={1720} step={20} />
          </div>
        </Group>

        <Group title="SEO & sharing">
          <div>
            <Label>Meta title</Label>
            <TextInput value={st.seoTitle ?? ""} onChange={(v) => ed.setSettingsState({ seoTitle: v })} placeholder={ed.title} />
          </div>
          <div>
            <Label>Meta description</Label>
            <TextArea value={st.seoDescription ?? ""} onChange={(v) => ed.setSettingsState({ seoDescription: v })} rows={3} />
            <p className="mt-1 text-[10.5px] text-muted">{(st.seoDescription ?? "").length}/160 characters</p>
          </div>
          <div>
            <Label>Social share image</Label>
            <ImageField value={st.ogImage ?? ""} onChange={(v) => ed.setSettingsState({ ogImage: v })} label="image" />
          </div>
        </Group>

        <Group title="Custom CSS">
          <TextArea value={st.customCss ?? ""} onChange={(v) => ed.setSettingsState({ customCss: v })} rows={6} mono />
          <p className="text-[10.5px] text-muted">Scoped to this page. Target blocks with their CSS class or anchor ID.</p>
        </Group>
      </div>
    </>
  );
}

export default function Inspector() {
  const ed = useEditor();
  const selected = ed.selectedId ? findBlock(ed.blocks, ed.selectedId) : null;
  return (
    <aside className="flex w-[320px] shrink-0 flex-col border-l border-line bg-panel">
      {selected ? <BlockInspector node={selected} /> : <PageInspector />}
    </aside>
  );
}

function findBlock(tree: BlockNode[], id: string): BlockNode | null {
  for (const n of tree) {
    if (n.id === id) return n;
    if (n.children) {
      const f = findBlock(n.children, id);
      if (f) return f;
    }
  }
  return null;
}
