"use client";

import { Fragment } from "react";
import { ArrowDown, ArrowUp, Copy, GripVertical, Plus, Settings2, Trash2 } from "lucide-react";
import type { BlockNode } from "@/lib/types";
import BlockView from "@/components/blocks/BlockView";
import { PageContext } from "@/components/page-context";
import { BLOCK_MAP, isBand } from "@/lib/blocks/registry";
import { backgroundLayerStyle, hideClasses, overlayColor, styleToCss, wrapperCss } from "@/lib/style";
import { useEditor } from "./context";

function BlockToolbar({ node }: { node: BlockNode }) {
  const ed = useEditor();
  const def = BLOCK_MAP[node.type];
  const btn = "grid h-6 w-6 place-items-center rounded-md text-[#cfd4dc] transition hover:bg-white/10 hover:text-white";
  return (
    <div
      className="fade-up absolute top-1.5 left-1.5 z-40 flex items-center gap-0.5 rounded-xl border border-white/10 bg-[#12151a]/95 px-1 py-1 shadow-[0_10px_30px_rgba(0,0,0,0.45)] backdrop-blur"
      onMouseDown={(e) => e.stopPropagation()}
      onClick={(e) => e.stopPropagation()}
      contentEditable={false}
    >
      <span
        className="grid h-6 w-6 cursor-grab place-items-center rounded-md text-muted active:cursor-grabbing"
        title="Drag to move"
      >
        <GripVertical size={14} />
      </span>
      <span className="mx-1 max-w-28 truncate text-[11px] font-semibold tracking-wide text-white/85 uppercase">
        {def?.label ?? node.type}
      </span>
      <span className="mx-0.5 h-4 w-px bg-white/10" />
      <button className={btn} title="Move up" onClick={() => ed.nudge(node.id, -1)}>
        <ArrowUp size={13} />
      </button>
      <button className={btn} title="Move down" onClick={() => ed.nudge(node.id, 1)}>
        <ArrowDown size={13} />
      </button>
      {def?.container && (
        <button
          className={btn}
          title="Add block inside"
          onClick={() => ed.insertBlock("text", node.id, (node.children ?? []).length)}
        >
          <Plus size={13} />
        </button>
      )}
      <button className={btn} title="Duplicate" onClick={() => ed.duplicateBlock(node.id)}>
        <Copy size={13} />
      </button>
      <button className={btn} title="Block settings" onClick={() => { ed.select(node.id); ed.setInspectorTab("style"); }}>
        <Settings2 size={13} />
      </button>
      <button className={`${btn} hover:!bg-red-500/20 hover:!text-red-300`} title="Delete" onClick={() => ed.removeBlock(node.id)}>
        <Trash2 size={13} />
      </button>
    </div>
  );
}

export function NodeView({
  node,
  parentId,
  index,
  axis = "y",
}: {
  node: BlockNode;
  parentId: string | null;
  index: number;
  axis?: "x" | "y";
}) {
  const ed = useEditor();
  const def = BLOCK_MAP[node.type];
  const s = node.styles ?? {};
  const selected = ed.selectedId === node.id;
  const hovered = ed.hoveredId === node.id && !selected;
  const band = isBand(node.type);
  const base = band ? { ...styleToCss(s), width: "100%" } : wrapperCss(s);
  const overlay = overlayColor(s);

  return (
    <div
      data-block-id={node.id}
      className={`cms-block ${hideClasses(s)} ${s.customClass ?? ""} ${selected ? "cms-outline" : hovered ? "cms-outline-hover" : ""} ${
        ed.drag?.kind === "move" && ed.drag.payload === node.id ? "dragging-source" : ""
      }`}
      style={{ ...base, ...backgroundLayerStyle(s), position: "relative" }}
      id={s.anchorId || undefined}
      draggable
      onDragStart={(e) => {
        const active = document.activeElement as HTMLElement | null;
        if (active?.isContentEditable && e.currentTarget.contains(active)) {
          e.preventDefault();
          return;
        }
        e.stopPropagation();
        e.dataTransfer.effectAllowed = "move";
        e.dataTransfer.setData("text/plain", node.id);
        ed.setDrag({ kind: "move", payload: node.id, target: null });
      }}
      onDragEnd={(e) => {
        e.stopPropagation();
        ed.setDrag(null);
      }}
      onDragOver={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        e.stopPropagation();
        const rect = e.currentTarget.getBoundingClientRect();
        const horizontal = axis === "x";
        const pos = horizontal ? e.clientX - rect.left : e.clientY - rect.top;
        const size = horizontal ? rect.width : rect.height;
        ed.setDragTarget({ parentId, index: index + (pos > size / 2 ? 1 : 0) });
      }}
      onDrop={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        e.stopPropagation();
        ed.handleDrop();
      }}
      onClick={(e) => {
        e.stopPropagation();
        ed.select(node.id);
      }}
      onMouseEnter={(e) => {
        e.stopPropagation();
        ed.hover(node.id);
      }}
      onMouseLeave={() => {
        if (ed.hoveredId === node.id) ed.hover(null);
      }}
    >
      {overlay && <span aria-hidden className="pointer-events-none absolute inset-0" style={{ background: overlay }} />}
      {selected && <BlockToolbar node={node} />}
      {!selected && hovered && def && (
        <>
          <span
            className="pointer-events-none absolute top-1 left-1 z-30 rounded-md bg-[#2563eb] px-1.5 py-0.5 text-[10px] font-semibold text-white"
            contentEditable={false}
          >
            {def.label}
          </span>
          <button
            type="button"
            title="Insert a text block after this one"
            onClick={(e) => {
              e.stopPropagation();
              ed.insertBlock("text", parentId, index + 1);
            }}
            className="absolute top-1/2 left-1 z-40 grid h-6 w-6 -translate-y-1/2 place-items-center rounded-full bg-accent text-[#17181c] shadow-[0_6px_16px_rgba(0,0,0,0.35)] transition hover:scale-110"
          >
            <Plus size={13} />
          </button>
        </>
      )}
      <BlockView
        node={node}
        editable
        onChange={(patch) => ed.setProps(node.id, patch, `props:${node.id}`)}
        renderChildren={(kids) =>
          def?.container ? <ChildrenZone nodes={kids} parentId={node.id} axis={node.type === "columns" ? "x" : "y"} /> : null
        }
      />
    </div>
  );
}

export function ChildrenZone({
  nodes,
  parentId,
  axis = "y",
  root = false,
}: {
  nodes: BlockNode[];
  parentId: string | null;
  axis?: "x" | "y";
  root?: boolean;
}) {
  const ed = useEditor();
  const target = ed.drag?.target;
  const activeHere = !!ed.drag && target?.parentId === parentId;
  const line = (i: number) =>
    activeHere && target?.index === i ? (
      <div key={`drop-${i}`} className={`cms-drop-line ${axis === "x" ? "cms-drop-line-v" : ""}`} />
    ) : null;

  if (!nodes.length) {
    return (
      <div
        className={root ? "" : "w-full"}
        onDragOver={(e) => {
          if (!ed.drag) return;
          e.preventDefault();
          e.stopPropagation();
          ed.setDragTarget({ parentId, index: 0 });
        }}
        onDrop={(e) => {
          if (!ed.drag) return;
          e.preventDefault();
          e.stopPropagation();
          ed.handleDrop();
        }}
      >
        <div
          className={`cms-empty-zone ${activeHere ? "!border-accent !bg-accent/10" : ""} ${root ? "min-h-[62vh]" : ""}`}
        >
          {root ? "Drag a block or a pattern here to start building" : "Drop a block into this container"}
        </div>
      </div>
    );
  }

  return (
    <div
      className="contents"
      onDragOver={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        e.stopPropagation();
        ed.setDragTarget({ parentId, index: nodes.length });
      }}
      onDrop={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        e.stopPropagation();
        ed.handleDrop();
      }}
    >
      {nodes.map((n, i) => (
        <Fragment key={n.id}>
          {line(i)}
          <NodeView node={n} parentId={parentId} index={i} axis={axis} />
        </Fragment>
      ))}
      {line(nodes.length)}
    </div>
  );
}

export default function Canvas() {
  const ed = useEditor();
  const frameWidth = ed.device === "desktop" ? "100%" : ed.device === "tablet" ? "834px" : "390px";

  return (
    <div
      className="relative flex-1 overflow-auto bg-[#e9e6e0]"
      onClick={() => ed.select(null)}
      onDragOver={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        ed.setDragTarget({ parentId: null, index: ed.blocks.length });
      }}
      onDrop={(e) => {
        if (!ed.drag) return;
        e.preventDefault();
        ed.handleDrop();
      }}
    >
      <div className="mx-auto min-h-full p-5 transition-all duration-300" style={{ width: frameWidth, maxWidth: "100%" }}>
        <div className="mb-3 flex items-center gap-2 rounded-t-xl border border-b-0 border-black/10 bg-[#dcd8d1] px-3 py-2">
          <span className="h-2.5 w-2.5 rounded-full bg-[#c2bcb2]" />
          <span className="h-2.5 w-2.5 rounded-full bg-[#c2bcb2]" />
          <span className="h-2.5 w-2.5 rounded-full bg-[#c2bcb2]" />
          <span className="ml-3 flex-1 truncate rounded-md bg-white/70 px-3 py-1 font-mono text-[11px] text-black/50">
            {`yoursite.com/${ed.slug}`}
          </span>
          <span className="rounded-md bg-black/10 px-2 py-1 text-[10.5px] font-semibold tracking-wide text-black/50 uppercase">
            {ed.device}
          </span>
        </div>
        <div
          className="cms-root overflow-hidden rounded-b-xl border border-black/10 bg-white shadow-[0_20px_60px_rgba(0,0,0,0.18)]"
          style={{
            background: ed.settings.bodyBackground || "#ffffff",
            fontFamily: ed.settings.fontFamily || "'Inter', system-ui, sans-serif",
            zoom: ed.zoom,
            minHeight: 400,
          }}
        >
          <PageContext.Provider value={{ settings: ed.settings, slug: ed.slug, pageId: ed.pageId, title: ed.title }}>
            <ChildrenZone nodes={ed.blocks} parentId={null} axis="y" root />
          </PageContext.Provider>
        </div>
        {ed.settings.customCss && <style dangerouslySetInnerHTML={{ __html: ed.settings.customCss }} />}
      </div>
    </div>
  );
}
