"use client";

import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import { History, RotateCcw, X, Zap } from "lucide-react";
import type { BlockNode, PageSettings } from "@/lib/types";
import { BLOCK_MAP, createBlock } from "@/lib/blocks/registry";
import { PATTERN_MAP } from "@/lib/blocks/patterns";
import {
  countBlocks,
  duplicateNode,
  findLocation,
  findNode,
  insertNode,
  moveByOffset,
  moveNode,
  removeNode,
  updateNode,
  withNewIds,
} from "@/lib/blocks/tree";
import {
  EditorContext,
  type DragState,
  type DragTarget,
  type Device,
  type MediaItem,
  type RevisionItem,
} from "./context";
import TopBar from "./TopBar";
import Sidebar from "./Sidebar";
import Canvas from "./Canvas";
import Inspector from "./Inspector";

type Doc = {
  title: string;
  slug: string;
  status: string;
  blocks: BlockNode[];
  settings: PageSettings;
};

export type EditorPage = {
  id: number;
  title: string;
  slug: string;
  status: string;
  blocks: BlockNode[];
  settings: PageSettings;
};

export default function EditorShell({ page, initialMedia }: { page: EditorPage; initialMedia: MediaItem[] }) {
  const [doc, setDoc] = useState<Doc>({
    title: page.title,
    slug: page.slug,
    status: page.status,
    blocks: page.blocks ?? [],
    settings: page.settings ?? {},
  });
  const docRef = useRef(doc);
  docRef.current = doc;

  const past = useRef<Doc[]>([]);
  const future = useRef<Doc[]>([]);
  const lastCoalesce = useRef<{ key: string; t: number } | null>(null);
  const [, bump] = useState(0);

  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [hoveredId, setHoveredId] = useState<string | null>(null);
  const [device, setDevice] = useState<Device>("desktop");
  const [zoom, setZoom] = useState(1);
  const [panel, setPanel] = useState("blocks");
  const [inspectorTab, setInspectorTab] = useState("content");
  const [leftOpen, setLeftOpen] = useState(true);
  const [rightOpen, setRightOpen] = useState(true);
  const [saving, setSaving] = useState(false);
  const [dirty, setDirty] = useState(false);
  const [savedAt, setSavedAt] = useState<Date | null>(null);
  const [media, setMedia] = useState<MediaItem[]>(initialMedia);
  const [toast, setToast] = useState<string | null>(null);
  const [revisions, setRevisions] = useState<RevisionItem[]>([]);
  const [revisionsOpen, setRevisionsOpen] = useState(false);

  const [dragState, setDragState] = useState<DragState>(null);
  const dragRef = useRef<DragState>(null);

  const notify = useCallback((msg: string) => {
    setToast(msg);
    window.setTimeout(() => setToast((t) => (t === msg ? null : t)), 2400);
  }, []);

  /* ------------------------------ history core ----------------------------- */

  const applyDoc = useCallback((patch: Partial<Doc>, coalesce?: string) => {
    const current = docRef.current;
    const next = { ...current, ...patch };
    const now = Date.now();
    const coalescing =
      !!coalesce && !!lastCoalesce.current && lastCoalesce.current.key === coalesce && now - lastCoalesce.current.t < 1200;
    if (!coalescing) {
      past.current.push(current);
      if (past.current.length > 80) past.current.shift();
      future.current = [];
    }
    lastCoalesce.current = coalesce ? { key: coalesce, t: now } : null;
    docRef.current = next;
    setDoc(next);
    setDirty(true);
    bump((v) => v + 1);
  }, []);

  const undo = useCallback(() => {
    const prev = past.current.pop();
    if (!prev) return;
    future.current.push(docRef.current);
    docRef.current = prev;
    setDoc(prev);
    setDirty(true);
    bump((v) => v + 1);
  }, []);

  const redo = useCallback(() => {
    const next = future.current.pop();
    if (!next) return;
    past.current.push(docRef.current);
    docRef.current = next;
    setDoc(next);
    setDirty(true);
    bump((v) => v + 1);
  }, []);

  /* -------------------------------- persist -------------------------------- */

  const persist = useCallback(
    async (opts: { publish?: boolean; unpublish?: boolean; snapshot?: boolean; silent?: boolean } = {}) => {
      const d = docRef.current;
      const status = opts.publish ? "published" : opts.unpublish ? "draft" : d.status;
      setSaving(true);
      try {
        const res = await fetch(`/api/pages/${page.id}`, {
          method: "PATCH",
          headers: { "content-type": "application/json" },
          body: JSON.stringify({
            title: d.title,
            slug: d.slug,
            blocks: d.blocks,
            settings: d.settings,
            status,
            snapshot: !!opts.snapshot,
          }),
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json?.error ?? "Could not save the page");
        const merged: Doc = { ...d, slug: json.slug ?? d.slug, status: json.status ?? status };
        docRef.current = merged;
        setDoc(merged);
        setDirty(false);
        setSavedAt(new Date());
        if (!opts.silent) notify(status === "published" ? "Page is live" : "Draft saved");
      } catch (err: any) {
        notify(err?.message ?? "Save failed");
      } finally {
        setSaving(false);
      }
    },
    [page.id, notify],
  );

  // debounced autosave
  useEffect(() => {
    if (!dirty) return;
    const t = window.setTimeout(() => {
      persist({ silent: true });
    }, 1400);
    return () => window.clearTimeout(t);
  }, [dirty, doc, persist]);

  /* ------------------------------ block actions ---------------------------- */

  const endOf = (parentId: string | null) => {
    if (parentId === null) return docRef.current.blocks.length;
    const n = findNode(docRef.current.blocks, parentId);
    return n?.children?.length ?? 0;
  };

  const insertBlock = useCallback(
    (type: string, parentId: string | null = null, index?: number) => {
      const node = createBlock(type);
      const at = index ?? endOf(parentId);
      applyDoc({ blocks: insertNode(docRef.current.blocks, parentId, at, node) });
      setSelectedId(node.id);
      if (BLOCK_MAP[type]?.container) setInspectorTab("content");
    },
    [applyDoc],
  );

  const insertPattern = useCallback(
    (patternId: string, parentId: string | null = null, index?: number) => {
      const pattern = PATTERN_MAP[patternId];
      if (!pattern) return;
      const node = withNewIds(pattern.build());
      const at = index ?? endOf(parentId);
      applyDoc({ blocks: insertNode(docRef.current.blocks, parentId, at, node) });
      setSelectedId(node.id);
      notify(`${pattern.label} added`);
    },
    [applyDoc, notify],
  );

  const removeBlock = useCallback(
    (id: string) => {
      const loc = findLocation(docRef.current.blocks, id);
      applyDoc({ blocks: removeNode(docRef.current.blocks, id) });
      setSelectedId(loc?.parentId ?? null);
    },
    [applyDoc],
  );

  const duplicateBlock = useCallback(
    (id: string) => {
      const res = duplicateNode(docRef.current.blocks, id);
      applyDoc({ blocks: res.tree });
      setSelectedId(res.newId);
    },
    [applyDoc],
  );

  const moveBlock = useCallback(
    (id: string, parentId: string | null, index: number) => {
      applyDoc({ blocks: moveNode(docRef.current.blocks, id, parentId, index) });
    },
    [applyDoc],
  );

  const nudge = useCallback(
    (id: string, offset: number) => {
      applyDoc({ blocks: moveByOffset(docRef.current.blocks, id, offset) });
    },
    [applyDoc],
  );

  const wrapInSection = useCallback(
    (id: string) => {
      const blocks = docRef.current.blocks;
      const node = findNode(blocks, id);
      const loc = findLocation(blocks, id);
      if (!node || !loc) return;
      const section = createBlock("section");
      section.children = [node];
      const next = insertNode(removeNode(blocks, id), loc.parentId, loc.index, section);
      applyDoc({ blocks: next });
      setSelectedId(id);
    },
    [applyDoc],
  );

  const setProps = useCallback(
    (id: string, patch: Record<string, any>, coalesce?: string) => {
      applyDoc({ blocks: updateNode(docRef.current.blocks, id, { props: patch }) }, coalesce);
    },
    [applyDoc],
  );

  const setStyles = useCallback(
    (id: string, patch: Record<string, any>, coalesce?: string) => {
      applyDoc({ blocks: updateNode(docRef.current.blocks, id, { styles: patch }) }, coalesce ?? `style:${id}`);
    },
    [applyDoc],
  );

  const updateChildren = useCallback(
    (id: string, children: BlockNode[]) => {
      applyDoc({ blocks: updateNode(docRef.current.blocks, id, { children }) });
      setSelectedId(id);
    },
    [applyDoc],
  );

  /* --------------------------------- drag --------------------------------- */

  const setDrag = useCallback((d: DragState) => {
    dragRef.current = d;
    setDragState(d);
  }, []);

  const setDragTarget = useCallback((t: DragTarget | null) => {
    const cur = dragRef.current;
    if (!cur) return;
    if (cur.target?.parentId === t?.parentId && cur.target?.index === t?.index) return;
    const next = { ...cur, target: t };
    dragRef.current = next;
    setDragState(next);
  }, []);

  const handleDrop = useCallback(() => {
    const drag = dragRef.current;
    const target = drag?.target;
    if (!drag || !target) return;
    if (drag.kind === "move") {
      moveBlock(drag.payload, target.parentId, target.index);
      setSelectedId(drag.payload);
    } else if (drag.kind === "block") {
      insertBlock(drag.payload, target.parentId, target.index);
    } else if (drag.kind === "pattern") {
      insertPattern(drag.payload, target.parentId, target.index);
    }
    setDrag(null);
  }, [moveBlock, insertBlock, insertPattern, setDrag]);

  /* --------------------------------- media --------------------------------- */

  const uploadMedia = useCallback(
    async (file: File) => {
      const fd = new FormData();
      fd.append("file", file);
      const res = await fetch("/api/media", { method: "POST", body: fd });
      const json = await res.json();
      if (!res.ok) {
        notify(json?.error ?? "Upload failed");
        return null;
      }
      setMedia((m) => [json.item, ...m]);
      notify("Image uploaded");
      return json.item as MediaItem;
    },
    [notify],
  );

  const addMediaByUrl = useCallback(
    async (url: string, name?: string) => {
      const res = await fetch("/api/media", {
        method: "POST",
        headers: { "content-type": "application/json" },
        body: JSON.stringify({ url, name: name ?? url.split("/").pop()?.slice(0, 40) ?? "image" }),
      });
      const json = await res.json();
      if (res.ok) setMedia((m) => [json.item, ...m]);
    },
    [],
  );

  const removeMedia = useCallback(async (id: number) => {
    await fetch(`/api/media/${id}`, { method: "DELETE" });
    setMedia((m) => m.filter((x) => x.id !== id));
  }, []);

  /* ------------------------------- revisions ------------------------------- */

  const loadRevisions = useCallback(async () => {
    const res = await fetch(`/api/pages/${page.id}/revisions`);
    const json = await res.json();
    setRevisions(json.revisions ?? []);
  }, [page.id]);

  const restoreRevision = useCallback(
    (rev: RevisionItem) => {
      applyDoc({ blocks: rev.blocks, settings: rev.settings, title: rev.title });
      setRevisionsOpen(false);
      notify("Revision restored — saving…");
      window.setTimeout(() => persist({ snapshot: true, silent: true }), 60);
    },
    [applyDoc, notify, persist],
  );

  /* ------------------------------- shortcuts ------------------------------- */

  useEffect(() => {
    const onKey = (e: KeyboardEvent) => {
      const el = e.target as HTMLElement | null;
      const typing = !!el && (el.isContentEditable || ["INPUT", "TEXTAREA", "SELECT"].includes(el.tagName));
      const meta = e.metaKey || e.ctrlKey;

      if (meta && e.key.toLowerCase() === "s") {
        e.preventDefault();
        persist({ snapshot: true });
        return;
      }
      if (meta && e.key.toLowerCase() === "z" && !typing) {
        e.preventDefault();
        if (e.shiftKey) redo();
        else undo();
        return;
      }
      if (meta && e.key.toLowerCase() === "y" && !typing) {
        e.preventDefault();
        redo();
        return;
      }
      if (typing) return;
      if (meta && e.key.toLowerCase() === "d" && selectedId) {
        e.preventDefault();
        duplicateBlock(selectedId);
        return;
      }
      if ((e.key === "Delete" || e.key === "Backspace") && selectedId) {
        e.preventDefault();
        removeBlock(selectedId);
        return;
      }
      if (e.key === "Escape") {
        setSelectedId(null);
        setDrag(null);
        return;
      }
      if (e.altKey && (e.key === "ArrowUp" || e.key === "ArrowDown") && selectedId) {
        e.preventDefault();
        nudge(selectedId, e.key === "ArrowUp" ? -1 : 1);
      }
    };
    window.addEventListener("keydown", onKey);
    return () => window.removeEventListener("keydown", onKey);
  }, [selectedId, persist, redo, undo, duplicateBlock, removeBlock, nudge, setDrag]);

  // warn on unload with unsaved changes
  useEffect(() => {
    const handler = (e: BeforeUnloadEvent) => {
      if (dirty) {
        e.preventDefault();
        e.returnValue = "";
      }
    };
    window.addEventListener("beforeunload", handler);
    return () => window.removeEventListener("beforeunload", handler);
  }, [dirty]);

  const selectedNode = useMemo(
    () => (selectedId ? findNode(doc.blocks, selectedId) : null),
    [selectedId, doc.blocks],
  );

  const api = {
    pageId: page.id,
    title: doc.title,
    slug: doc.slug,
    status: doc.status,
    blocks: doc.blocks,
    settings: doc.settings,
    setTitle: (v: string) => applyDoc({ title: v }, "title"),
    setSlug: (v: string) => applyDoc({ slug: v }, "slug"),
    selectedId,
    hoveredId,
    select: setSelectedId,
    hover: setHoveredId,
    setProps,
    updateChildren,
    setStyles,
    setSettingsState: (patch: Partial<PageSettings>) =>
      applyDoc({ settings: { ...docRef.current.settings, ...patch } }, `settings:${Object.keys(patch).join(",")}`),
    insertBlock,
    insertPattern,
    removeBlock,
    duplicateBlock,
    moveBlock,
    nudge,
    wrapInSection,
    undo,
    redo,
    canUndo: past.current.length > 0,
    canRedo: future.current.length > 0,
    save: persist,
    saving,
    dirty,
    savedAt,
    device,
    setDevice,
    zoom,
    setZoom,
    drag: dragState,
    setDrag,
    setDragTarget,
    handleDrop,
    media,
    addMediaByUrl,
    uploadMedia,
    removeMedia,
    panel,
    setPanel,
    inspectorTab,
    setInspectorTab,
    leftOpen,
    setLeftOpen,
    rightOpen,
    setRightOpen,
    toast,
    notify,
    revisions,
    revisionsOpen,
    setRevisionsOpen,
    loadRevisions,
    restoreRevision,
  };

  const selectedDef = selectedNode ? BLOCK_MAP[selectedNode.type] : null;

  return (
    <EditorContext.Provider value={api}>
      <div className="flex h-screen flex-col overflow-hidden bg-ink">
        <TopBar />
        <div className="flex min-h-0 flex-1">
          {leftOpen && <Sidebar />}
          <Canvas />
          {rightOpen && <Inspector />}
        </div>

        <footer className="flex h-8 shrink-0 items-center gap-4 border-t border-line bg-panel px-3 text-[11px] text-muted">
          <span className="flex items-center gap-1.5">
            <Zap size={12} className="text-accent" /> {countBlocks(doc.blocks)} blocks
          </span>
          <span className="hidden sm:inline">
            {selectedDef ? (
              <>
                Selected: <span className="text-[#cfd4dc]">{selectedDef.label}</span>
              </>
            ) : (
              "Nothing selected — inspector is showing page settings"
            )}
          </span>
          <span className="ml-auto hidden gap-3 md:flex">
            <Key k="⌘Z" label="undo" />
            <Key k="⌘S" label="save" />
            <Key k="⌘D" label="duplicate" />
            <Key k="Del" label="remove" />
            <Key k="Alt↑↓" label="move" />
            <Key k="Esc" label="deselect" />
          </span>
        </footer>

        {toast && (
          <div className="pop-in pointer-events-none fixed bottom-12 left-1/2 z-[120] -translate-x-1/2 rounded-xl border border-line bg-panel2 px-4 py-2.5 text-[12.5px] font-medium text-white shadow-[0_20px_50px_rgba(0,0,0,0.6)]">
            {toast}
          </div>
        )}

        {revisionsOpen && (
          <div className="fixed inset-0 z-[110] flex justify-end bg-black/60 backdrop-blur-sm" onClick={() => setRevisionsOpen(false)}>
            <div className="pop-in flex h-full w-full max-w-md flex-col border-l border-line bg-panel" onClick={(e) => e.stopPropagation()}>
              <div className="flex items-center gap-2 border-b border-line px-4 py-3.5">
                <History size={16} className="text-accent" />
                <h3 className="font-display flex-1 text-[14px] font-semibold">Revision history</h3>
                <button onClick={() => setRevisionsOpen(false)} className="grid h-7 w-7 place-items-center rounded-md text-muted hover:bg-panel3 hover:text-white">
                  <X size={15} />
                </button>
              </div>
              <div className="flex-1 overflow-y-auto p-3">
                {revisions.length === 0 && (
                  <p className="px-2 py-8 text-center text-[12.5px] text-muted">
                    No snapshots yet. Press <span className="text-white">Save draft</span> or <span className="text-white">Publish</span> to create one.
                  </p>
                )}
                {revisions.map((r) => (
                  <div key={r.id} className="mb-2 flex items-center gap-3 rounded-xl border border-line bg-panel2 p-3">
                    <div className="min-w-0 flex-1">
                      <div className="truncate text-[12.5px] font-semibold text-white">{r.title}</div>
                      <div className="text-[11px] text-muted">
                        {new Date(r.createdAt).toLocaleString()} · {r.status} · {countBlocks(r.blocks ?? [])} blocks
                      </div>
                    </div>
                    <button
                      onClick={() => restoreRevision(r)}
                      className="flex items-center gap-1.5 rounded-lg border border-line px-2.5 py-1.5 text-[11.5px] font-semibold text-[#dfe3e9] transition hover:border-accent hover:text-accent"
                    >
                      <RotateCcw size={12} /> Restore
                    </button>
                  </div>
                ))}
              </div>
            </div>
          </div>
        )}
      </div>
    </EditorContext.Provider>
  );
}

function Key({ k, label }: { k: string; label: string }) {
  return (
    <span className="flex items-center gap-1">
      <kbd className="rounded border border-line bg-[#0e1116] px-1.5 py-0.5 font-mono text-[10px] text-[#cfd4dc]">{k}</kbd>
      {label}
    </span>
  );
}
