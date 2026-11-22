"use client";

import React, { useState } from "react";
import {
  Search,
  Building2,
  Home,
  Calculator,
  Users,
  MapPin,
  Ruler,
  CalendarCheck,
  Type,
  AlignLeft,
  Image as ImageIcon,
  MousePointerClick,
  Minus,
  MoveVertical,
  Columns3,
  Square,
  PanelTop,
  PanelBottom,
  Sparkles,
  LayoutList,
  LayoutGrid,
  Quote,
  Info,
  Grid2x2,
  BarChart3,
  CreditCard,
  ListCollapse,
  Mail,
  PlayCircle,
  Code2,
  Layers,
  LayoutTemplate,
  Plus,
  Trash2,
  Copy,
  ChevronRight,
  ChevronDown,
  GripVertical,
} from "lucide-react";
import {
  BLOCK_CATALOG,
  SECTION_PATTERNS,
  type BlockType,
  type PageBlock,
  type PatternTemplate,
} from "@/lib/blocks";

const ICON_MAP: Record<string, React.ComponentType<{ className?: string }>> = {
  Search,
  Building2,
  Home,
  Calculator,
  Users,
  MapPin,
  Ruler,
  CalendarCheck,
  Type,
  AlignLeft,
  Image: ImageIcon,
  MousePointerClick,
  Minus,
  MoveVertical,
  Columns3,
  Square,
  PanelTop,
  PanelBottom,
  Sparkles,
  LayoutList,
  LayoutGrid,
  Quote,
  Info,
  Grid2x2,
  BarChart3,
  CreditCard,
  ListCollapse,
  Mail,
  PlayCircle,
  Code2,
};

interface BlockInserterSidebarProps {
  activeTab: "blocks" | "patterns" | "layers";
  setActiveTab: (t: "blocks" | "patterns" | "layers") => void;
  blocks: PageBlock[];
  selectedBlockId: string | null;
  onInsertBlock: (type: BlockType) => void;
  onInsertPattern: (pattern: PatternTemplate) => void;
  onSelectBlock: (id: string) => void;
  onDuplicateBlock: (id: string) => void;
  onDeleteBlock: (id: string) => void;
  onDragStartNewBlock: (type: BlockType, e: React.DragEvent) => void;
}

const CATEGORIES = ["Real Estate", "Basic", "Layout", "Editorial", "Marketing", "Interactive"] as const;

export function BlockInserterSidebar({
  activeTab,
  setActiveTab,
  blocks,
  selectedBlockId,
  onInsertBlock,
  onInsertPattern,
  onSelectBlock,
  onDuplicateBlock,
  onDeleteBlock,
  onDragStartNewBlock,
}: BlockInserterSidebarProps) {
  const [search, setSearch] = useState("");

  const filteredCatalog = BLOCK_CATALOG.filter(
    (item) =>
      item.label.toLowerCase().includes(search.toLowerCase()) ||
      item.description.toLowerCase().includes(search.toLowerCase()) ||
      item.category.toLowerCase().includes(search.toLowerCase())
  );

  return (
    <aside className="w-[288px] shrink-0 bg-white border-r border-slate-200/90 flex flex-col h-full select-none">
      {/* Top tab switcher */}
      <div className="grid grid-cols-3 border-b border-slate-200 bg-slate-50/70 p-1 gap-1">
        {(
          [
            { id: "blocks", label: "Blocks", Icon: Plus },
            { id: "patterns", label: "Patterns", Icon: LayoutTemplate },
            { id: "layers", label: "Layers", Icon: Layers },
          ] as const
        ).map((tab) => {
          const active = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              onClick={() => setActiveTab(tab.id)}
              className={`flex items-center justify-center gap-1.5 py-1.5 rounded-md text-xs font-medium transition-all ${
                active
                  ? "bg-white text-slate-900 shadow-2xs border border-slate-200/80"
                  : "text-slate-500 hover:text-slate-800"
              }`}
            >
              <tab.Icon className="w-3.5 h-3.5" />
              {tab.label}
            </button>
          );
        })}
      </div>

      {/* Blocks Tab */}
      {activeTab === "blocks" && (
        <div className="flex-1 flex flex-col overflow-hidden">
          <div className="p-3 border-b border-slate-100">
            <div className="relative">
              <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2.5" />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search 30 real estate & page blocks..."
                className="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
              />
            </div>
            <p className="text-[10px] text-slate-400 mt-2 px-0.5">
              Drag onto canvas or click to append
            </p>
          </div>

          <div className="flex-1 overflow-y-auto p-3 space-y-5">
            {CATEGORIES.map((category) => {
              const items = filteredCatalog.filter((c) => c.category === category);
              if (items.length === 0) return null;
              return (
                <div key={category}>
                  <h3 className="text-[10px] font-semibold uppercase tracking-[0.12em] text-slate-400 mb-2 px-1">
                    {category}
                  </h3>
                  <div className="grid grid-cols-2 gap-2">
                    {items.map((item) => {
                      const Icon = ICON_MAP[item.icon] || Square;
                      return (
                        <div
                          key={item.type}
                          draggable
                          onDragStart={(e) => onDragStartNewBlock(item.type, e)}
                          onClick={() => onInsertBlock(item.type)}
                          title={`${item.label} — ${item.description}`}
                          className="group relative flex flex-col items-start gap-1.5 p-2.5 rounded-xl border border-slate-200/90 bg-white hover:border-blue-500 hover:bg-blue-50/30 hover:shadow-xs cursor-grab active:cursor-grabbing transition-all"
                        >
                          <div className="w-7 h-7 rounded-lg bg-slate-100 text-slate-700 group-hover:bg-blue-600 group-hover:text-white flex items-center justify-center transition-colors">
                            <Icon className="w-4 h-4" />
                          </div>
                          <div>
                            <div className="text-xs font-semibold text-slate-800 leading-tight">
                              {item.label}
                            </div>
                            <div className="text-[10px] text-slate-400 leading-snug line-clamp-1 mt-0.5">
                              {item.description}
                            </div>
                          </div>
                          <GripVertical className="w-3 h-3 text-slate-300 absolute top-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity" />
                        </div>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </div>
        </div>
      )}

      {/* Patterns Tab */}
      {activeTab === "patterns" && (
        <div className="flex-1 overflow-y-auto p-3 space-y-3">
          <p className="text-[11px] text-slate-500 px-1">
            Drop complete pre-styled editorial multi-block sections with one click.
          </p>
          {SECTION_PATTERNS.map((pat) => (
            <div
              key={pat.id}
              className="p-3.5 rounded-xl border border-slate-200 bg-white hover:border-blue-500 hover:shadow-sm transition-all space-y-2"
            >
              <div className="flex items-center justify-between">
                <span className="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded bg-blue-50 text-blue-700">
                  {pat.category}
                </span>
                <button
                  type="button"
                  onClick={() => onInsertPattern(pat)}
                  className="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-slate-900 text-white hover:bg-blue-600 transition-colors"
                >
                  <Plus className="w-3 h-3" /> Insert
                </button>
              </div>
              <h4 className="text-xs font-semibold text-slate-900">{pat.name}</h4>
              <p className="text-[11px] text-slate-500 leading-relaxed">
                {pat.description}
              </p>
            </div>
          ))}
        </div>
      )}

      {/* Layers / Document Outline Tab */}
      {activeTab === "layers" && (
        <div className="flex-1 overflow-y-auto p-2.5">
          <div className="flex items-center justify-between px-1.5 pb-2 mb-1 border-b border-slate-100">
            <span className="text-[10px] font-semibold uppercase tracking-wider text-slate-400">
              Document Outline
            </span>
            <span className="text-[10px] font-mono text-slate-400">
              {blocks.length} top-level
            </span>
          </div>
          {blocks.length === 0 ? (
            <p className="text-xs text-slate-400 text-center py-8 px-4">
              Your page is empty. Switch to Blocks to drag elements onto the canvas.
            </p>
          ) : (
            <div className="space-y-0.5">
              {blocks.map((b) => (
                <LayerNode
                  key={b.id}
                  block={b}
                  depth={0}
                  selectedBlockId={selectedBlockId}
                  onSelect={onSelectBlock}
                  onDuplicate={onDuplicateBlock}
                  onDelete={onDeleteBlock}
                />
              ))}
            </div>
          )}
        </div>
      )}
    </aside>
  );
}

function LayerNode({
  block,
  depth,
  selectedBlockId,
  onSelect,
  onDuplicate,
  onDelete,
}: {
  block: PageBlock;
  depth: number;
  selectedBlockId: string | null;
  onSelect: (id: string) => void;
  onDuplicate: (id: string) => void;
  onDelete: (id: string) => void;
}) {
  const [expanded, setExpanded] = useState(true);
  const hasChildren =
    (block.children && block.children.length > 0) ||
    (block.columns && block.columns.some((c) => c.blocks.length > 0));
  const isSelected = selectedBlockId === block.id;
  const meta = BLOCK_CATALOG.find((c) => c.type === block.type);
  const Icon = meta ? ICON_MAP[meta.icon] || Square : Square;

  const previewLabel =
    typeof block.props.text === "string"
      ? block.props.text
      : typeof block.props.headline === "string"
      ? block.props.headline
      : typeof block.props.heading === "string"
      ? block.props.heading
      : meta?.label || block.type;

  return (
    <div>
      <div
        onClick={() => onSelect(block.id)}
        style={{ paddingLeft: `${depth * 14 + 6}px` }}
        className={`group flex items-center justify-between gap-1 pr-1.5 py-1.5 rounded-lg cursor-pointer text-xs transition-colors ${
          isSelected
            ? "bg-blue-50 text-blue-700 font-medium"
            : "text-slate-700 hover:bg-slate-100"
        }`}
      >
        <div className="flex items-center gap-1.5 min-w-0">
          {hasChildren ? (
            <button
              type="button"
              onClick={(e) => {
                e.stopPropagation();
                setExpanded(!expanded);
              }}
              className="p-0.5 text-slate-400 hover:text-slate-700"
            >
              {expanded ? (
                <ChevronDown className="w-3 h-3" />
              ) : (
                <ChevronRight className="w-3 h-3" />
              )}
            </button>
          ) : (
            <span className="w-4" />
          )}
          <Icon className={`w-3.5 h-3.5 shrink-0 ${isSelected ? "text-blue-600" : "text-slate-400"}`} />
          <span className="truncate">{previewLabel}</span>
        </div>

        <div className="opacity-0 group-hover:opacity-100 flex items-center gap-0.5 shrink-0">
          <button
            type="button"
            title="Duplicate"
            onClick={(e) => {
              e.stopPropagation();
              onDuplicate(block.id);
            }}
            className="p-1 rounded hover:bg-white text-slate-400 hover:text-slate-800"
          >
            <Copy className="w-3 h-3" />
          </button>
          <button
            type="button"
            title="Delete"
            onClick={(e) => {
              e.stopPropagation();
              onDelete(block.id);
            }}
            className="p-1 rounded hover:bg-red-50 text-slate-400 hover:text-red-600"
          >
            <Trash2 className="w-3 h-3" />
          </button>
        </div>
      </div>

      {hasChildren && expanded && (
        <div>
          {block.children?.map((child) => (
            <LayerNode
              key={child.id}
              block={child}
              depth={depth + 1}
              selectedBlockId={selectedBlockId}
              onSelect={onSelect}
              onDuplicate={onDuplicate}
              onDelete={onDelete}
            />
          ))}
          {block.columns?.map((col, idx) => (
            <div key={col.id}>
              <div
                style={{ paddingLeft: `${(depth + 1) * 14 + 10}px` }}
                className="text-[10px] font-mono uppercase tracking-wider text-slate-400 py-1"
              >
                Column {idx + 1}
              </div>
              {col.blocks.map((cb) => (
                <LayerNode
                  key={cb.id}
                  block={cb}
                  depth={depth + 2}
                  selectedBlockId={selectedBlockId}
                  onSelect={onSelect}
                  onDuplicate={onDuplicate}
                  onDelete={onDelete}
                />
              ))}
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
