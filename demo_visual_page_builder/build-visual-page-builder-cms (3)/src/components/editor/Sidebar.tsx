"use client";

import { useMemo, useRef, useState } from "react";
import {
  AlignCenter,
  AlignEndHorizontal,
  AppWindow,
  ArrowDown,
  ArrowUp,
  BarChart3,
  Box,
  ChevronsUpDown,
  Code2,
  Columns3,
  CreditCard,
  FolderOpen,
  Grid2x2,
  Grid3x3,
  Heading,
  Image as ImageIcon,
  Images,
  LayoutGrid,
  LayoutPanelLeft,
  List,
  ListTree,
  Blocks as BlocksIcon,
  Mail,
  MapPin,
  Megaphone,
  Menu,
  MessageSquareQuote,
  Minus,
  MousePointerClick,
  MoveVertical,
  PanelLeft,
  PlaySquare,
  Quote,
  Share2,
  Sparkles,
  Square,
  SquareSplitHorizontal,
  Star,
  Terminal,
  Trash2,
  Type,
  Upload,
  Users,
  Wand2,
  Eye,
  EyeOff,
  Search,
  Home,
  MapPinHouse,
  Ruler,
  CheckCircle,
  FileSpreadsheet,
  Map,
  Calculator,
  UserRound,
  TrendingUp,
  Grid3x3 as Grid3,
} from "lucide-react";
import { BLOCKS, BLOCK_MAP, CATEGORIES, createBlock } from "@/lib/blocks/registry";
import { PATTERNS } from "@/lib/blocks/patterns";
import { flatten } from "@/lib/blocks/tree";
import { useEditor } from "./context";

const ICONS: Record<string, any> = {
  heading: Heading,
  type: Type,
  "square-mouse-pointer": MousePointerClick,
  "layout-grid": LayoutGrid,
  list: List,
  quote: Quote,
  minus: Minus,
  "move-vertical": MoveVertical,
  star: Star,
  image: ImageIcon,
  images: Images,
  "play-square": PlaySquare,
  "map-pin": MapPin,
  "grid-2x2": Grid2x2,
  square: Square,
  columns: Columns3,
  "panel-left": PanelLeft,
  box: Box,
  sparkles: Sparkles,
  "bar-chart-3": BarChart3,
  "message-square-quote": MessageSquareQuote,
  "credit-card": CreditCard,
  "chevrons-up-down": ChevronsUpDown,
  megaphone: Megaphone,
  mail: Mail,
  menu: Menu,
  "align-end-horizontal": AlignEndHorizontal,
  "folder-open": FolderOpen,
  "share-2": Share2,
  "code-2": Code2,
  terminal: Terminal,
  "app-window": AppWindow,
  "layout-panel-left": LayoutPanelLeft,
  "align-center": AlignCenter,
  "grid-3x3": Grid3,
  "square-split-horizontal": SquareSplitHorizontal,
  users: Users,
  search: Search,
  home: Home,
  "map-pin-house": MapPinHouse,
  ruler: Ruler,
  "check-circle": CheckCircle,
  "file-spreadsheet": FileSpreadsheet,
  map: Map,
  calculator: Calculator,
  "user-round": UserRound,
  "trending-up": TrendingUp,
};

export function BlockIcon({ name, size = 16 }: { name: string; size?: number }) {
  const C = ICONS[name] ?? Square;
  return <C size={size} />;
}

const TABS = [
  { id: "blocks", label: "Blocks", icon: BlocksIcon },
  { id: "patterns", label: "Patterns", icon: Wand2 },
  { id: "layers", label: "Layers", icon: ListTree },
  { id: "media", label: "Media", icon: ImageIcon },
];

export default function Sidebar() {
  const ed = useEditor();
  const [q, setQ] = useState("");
  const fileRef = useRef<HTMLInputElement>(null);

  const blocks = useMemo(() => {
    const term = q.trim().toLowerCase();
    return BLOCKS.filter((b) => !term || b.label.toLowerCase().includes(term) || b.type.includes(term));
  }, [q]);

  const patterns = useMemo(() => {
    const term = q.trim().toLowerCase();
    return PATTERNS.filter((p) => !term || p.label.toLowerCase().includes(term) || p.category.toLowerCase().includes(term));
  }, [q]);

  const layerList = useMemo(() => flatten(ed.blocks), [ed.blocks]);

  const startDrag = (kind: "block" | "pattern", payload: string) => (e: React.DragEvent) => {
    e.dataTransfer.effectAllowed = "copy";
    e.dataTransfer.setData("text/plain", payload);
    ed.setDrag({ kind, payload, target: null });
  };

  const insertTarget = () => ({ parentId: null as string | null, index: ed.blocks.length });

  return (
    <aside className="flex w-[290px] shrink-0 flex-col border-r border-line bg-panel">
      <div className="grid grid-cols-4 gap-1 border-b border-line p-2">
        {TABS.map((t) => {
          const Icon = t.icon;
          const active = ed.panel === t.id;
          return (
            <button
              key={t.id}
              onClick={() => ed.setPanel(t.id)}
              className={`flex flex-col items-center gap-1 rounded-lg py-2 text-[10.5px] font-semibold transition ${
                active ? "bg-accent/15 text-accent" : "text-muted hover:bg-panel2 hover:text-white"
              }`}
            >
              <Icon size={16} />
              {t.label}
            </button>
          );
        })}
      </div>

      {(ed.panel === "blocks" || ed.panel === "patterns" || ed.panel === "media") && (
        <div className="border-b border-line p-2.5">
          <div className="relative">
            <Search size={14} className="absolute top-1/2 left-2.5 -translate-y-1/2 text-muted" />
            <input
              value={q}
              onChange={(e) => setQ(e.target.value)}
              placeholder={ed.panel === "media" ? "Filter library…" : `Search ${ed.panel}…`}
              className="w-full rounded-lg border border-line bg-[#0e1116] py-2 pr-3 pl-8 text-[12.5px] outline-none placeholder:text-[#5c6470] focus:border-accent/70"
            />
          </div>
        </div>
      )}

      <div className="flex-1 overflow-y-auto p-2.5">
        {ed.panel === "blocks" &&
          CATEGORIES.map((cat) => {
            const list = blocks.filter((b) => b.category === cat.id);
            if (!list.length) return null;
            return (
              <div key={cat.id} className="mb-4">
                <div className="mb-2 px-1 text-[10.5px] font-bold tracking-[0.14em] text-muted uppercase">{cat.label}</div>
                <div className="grid grid-cols-2 gap-1.5">
                  {list.map((b) => (
                    <button
                      key={b.type}
                      draggable
                      onDragStart={startDrag("block", b.type)}
                      onDragEnd={() => ed.setDrag(null)}
                      onClick={() => ed.insertBlock(b.type, insertTarget().parentId, insertTarget().index)}
                      title={b.description ?? `Insert ${b.label}`}
                      className="group flex cursor-grab flex-col items-start gap-2 rounded-xl border border-line bg-panel2 p-2.5 text-left transition hover:-translate-y-0.5 hover:border-accent/60 hover:bg-[#1b2029] active:cursor-grabbing"
                    >
                      <span className="grid h-8 w-8 place-items-center rounded-lg bg-[#0e1116] text-[#c9d0da] transition group-hover:bg-accent group-hover:text-[#17181c]">
                        <BlockIcon name={b.icon} />
                      </span>
                      <span className="text-[12px] leading-tight font-semibold text-[#dfe3e9]">{b.label}</span>
                      {b.container && (
                        <span className="rounded bg-[#0e1116] px-1.5 py-0.5 text-[9.5px] font-semibold tracking-wide text-muted uppercase">
                          container
                        </span>
                      )}
                    </button>
                  ))}
                </div>
              </div>
            );
          })}

        {ed.panel === "patterns" && (
          <div className="grid gap-1.5">
            {Array.from(new Set(patterns.map((p) => p.category))).map((cat) => (
              <div key={cat}>
                <div className="mb-2 mt-2 px-1 text-[10.5px] font-bold tracking-[0.14em] text-muted uppercase">{cat}</div>
                <div className="grid gap-1.5">
                  {patterns
                    .filter((p) => p.category === cat)
                    .map((p) => (
                      <button
                        key={p.id}
                        draggable
                        onDragStart={startDrag("pattern", p.id)}
                        onDragEnd={() => ed.setDrag(null)}
                        onClick={() => ed.insertPattern(p.id, null, ed.blocks.length)}
                        className="group flex cursor-grab items-center gap-3 rounded-xl border border-line bg-panel2 p-2.5 text-left transition hover:-translate-y-0.5 hover:border-accent/60 active:cursor-grabbing"
                      >
                        <span className="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-[#0e1116] text-[#c9d0da] transition group-hover:bg-accent group-hover:text-[#17181c]">
                          <BlockIcon name={p.icon} />
                        </span>
                        <span className="min-w-0">
                          <span className="block truncate text-[12.5px] font-semibold text-[#dfe3e9]">{p.label}</span>
                          <span className="block truncate text-[11px] text-muted">Drag onto the canvas</span>
                        </span>
                      </button>
                    ))}
                </div>
              </div>
            ))}
          </div>
        )}

        {ed.panel === "layers" && (
          <div className="grid gap-0.5">
            {layerList.length === 0 && <p className="px-2 py-6 text-center text-[12px] text-muted">No blocks yet.</p>}
            {layerList.map(({ node, depth }) => {
              const def = BLOCK_MAP[node.type];
              const active = ed.selectedId === node.id;
              const hidden = node.styles?.hideMobile || node.styles?.hideDesktop;
              return (
                <div
                  key={node.id}
                  onClick={() => ed.select(node.id)}
                  className={`group flex cursor-pointer items-center gap-1.5 rounded-lg border px-2 py-1.5 transition ${
                    active ? "border-accent/70 bg-accent/12" : "border-transparent hover:border-line hover:bg-panel2"
                  }`}
                  style={{ marginLeft: depth * 12 }}
                >
                  <span className={active ? "text-accent" : "text-muted"}>
                    <BlockIcon name={def?.icon ?? "square"} size={14} />
                  </span>
                  <span className={`flex-1 truncate text-[12px] ${active ? "font-semibold text-white" : "text-[#c8ced7]"}`}>
                    {def?.label ?? node.type}
                    {node.props?.title || node.props?.text
                      ? ` · ${String(node.props.title ?? node.props.text).replace(/<[^>]*>/g, "").slice(0, 22)}`
                      : ""}
                  </span>
                  <button
                    title={hidden ? "Show" : "Hide"}
                    onClick={(e) => {
                      e.stopPropagation();
                      ed.setStyles(node.id, { hideMobile: !hidden, hideDesktop: !hidden });
                    }}
                    className="text-muted opacity-0 transition group-hover:opacity-100 hover:text-white"
                  >
                    {hidden ? <EyeOff size={13} /> : <Eye size={13} />}
                  </button>
                  <button
                    title="Move up"
                    onClick={(e) => {
                      e.stopPropagation();
                      ed.nudge(node.id, -1);
                    }}
                    className="text-muted opacity-0 transition group-hover:opacity-100 hover:text-white"
                  >
                    <ArrowUp size={13} />
                  </button>
                  <button
                    title="Move down"
                    onClick={(e) => {
                      e.stopPropagation();
                      ed.nudge(node.id, 1);
                    }}
                    className="text-muted opacity-0 transition group-hover:opacity-100 hover:text-white"
                  >
                    <ArrowDown size={13} />
                  </button>
                  <button
                    title="Delete"
                    onClick={(e) => {
                      e.stopPropagation();
                      ed.removeBlock(node.id);
                    }}
                    className="text-muted opacity-0 transition group-hover:opacity-100 hover:text-red-400"
                  >
                    <Trash2 size={13} />
                  </button>
                </div>
              );
            })}
          </div>
        )}

        {ed.panel === "media" && (
          <div>
            <input
              ref={fileRef}
              type="file"
              accept="image/*"
              multiple
              className="hidden"
              onChange={async (e) => {
                for (const f of Array.from(e.target.files ?? [])) await ed.uploadMedia(f);
                e.target.value = "";
              }}
            />
            <button
              onClick={() => fileRef.current?.click()}
              className="mb-3 flex w-full items-center justify-center gap-2 rounded-xl border border-dashed border-line bg-panel2 py-3 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-accent hover:text-accent"
            >
              <Upload size={14} /> Upload images
            </button>
            <div className="grid grid-cols-2 gap-2">
              {ed.media
                .filter((m) => !q || m.name.toLowerCase().includes(q.toLowerCase()))
                .map((m) => (
                  <div key={m.id} className="group relative overflow-hidden rounded-lg border border-line bg-[#0e1116]">
                    {/* eslint-disable-next-line @next/next/no-img-element */}
                    <img src={m.url} alt={m.name} className="aspect-4/3 w-full object-cover" />
                    <button
                      onClick={() => ed.removeMedia(m.id)}
                      className="absolute top-1 right-1 grid h-6 w-6 place-items-center rounded-md bg-black/70 text-white/80 opacity-0 transition group-hover:opacity-100 hover:text-red-400"
                      title="Delete from library"
                    >
                      <Trash2 size={12} />
                    </button>
                  </div>
                ))}
            </div>
          </div>
        )}
      </div>

      <div className="border-t border-line px-3 py-2 text-[10.5px] text-muted">
        Tip: drag blocks onto the canvas, or click to append.
      </div>
    </aside>
  );
}

export function makeBlock(type: string) {
  return createBlock(type);
}
