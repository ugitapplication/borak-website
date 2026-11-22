"use client";

import React, { useCallback, useEffect, useRef, useState } from "react";
import Link from "next/link";
import {
  ArrowLeft,
  Plus,
  Layers,
  Undo2,
  Redo2,
  Monitor,
  Tablet,
  Smartphone,
  Eye,
  Pencil,
  History,
  Image as ImageIcon,
  Save,
  ExternalLink,
  PanelRight,
  Check,
  Loader2,
  Sparkles,
  X,
} from "lucide-react";
import {
  BLOCK_CATALOG,
  createBlock,
  duplicateBlockById,
  findBlockById,
  generateBlockId,
  insertBlocksAtTarget,
  isDescendant,
  moveBlockRelative,
  removeBlockById,
  updateBlockById,
  type BlockStyles,
  type BlockType,
  type DropTarget,
  type PageBlock,
  type PageSettings,
  type PatternTemplate,
} from "@/lib/blocks";
import { BlockList, type EditorCallbacks } from "@/components/blocks/BlockRenderer";
import { BlockInserterSidebar } from "@/components/editor/BlockInserterSidebar";
import {
  StyleInspectorSidebar,
  type PageMetaState,
} from "@/components/editor/StyleInspectorSidebar";
import { MediaLibraryModal } from "@/components/editor/MediaLibraryModal";
import { RevisionHistoryModal } from "@/components/editor/RevisionHistoryModal";

export interface InitialEditorPage {
  id: number;
  title: string;
  slug: string;
  status: "draft" | "published";
  excerpt: string;
  seoTitle: string;
  seoDescription: string;
  featuredImage: string;
  blocks: PageBlock[];
  pageSettings: PageSettings;
}

export function VisualPageEditor({ initialPage }: { initialPage: InitialEditorPage }) {
  const [blocks, setBlocks] = useState<PageBlock[]>(initialPage.blocks || []);
  const [past, setPast] = useState<PageBlock[][]>([]);
  const [future, setFuture] = useState<PageBlock[][]>([]);

  const [pageMeta, setPageMeta] = useState<PageMetaState>({
    title: initialPage.title,
    slug: initialPage.slug,
    status: initialPage.status,
    excerpt: initialPage.excerpt,
    seoTitle: initialPage.seoTitle,
    seoDescription: initialPage.seoDescription,
    featuredImage: initialPage.featuredImage,
  });
  const [pageSettings, setPageSettings] = useState<PageSettings>(
    initialPage.pageSettings
  );

  const [selectedBlockId, setSelectedBlockId] = useState<string | null>(null);
  const [leftOpen, setLeftOpen] = useState(true);
  const [rightOpen, setRightOpen] = useState(true);
  const [leftTab, setLeftTab] = useState<"blocks" | "patterns" | "layers">("blocks");
  const [inspectorMode, setInspectorMode] = useState<"block" | "page">("block");
  const [viewport, setViewport] = useState<"desktop" | "tablet" | "mobile">("desktop");
  const [previewMode, setPreviewMode] = useState(false);

  const [dirty, setDirty] = useState(false);
  const [saving, setSaving] = useState(false);
  const [toast, setToast] = useState<{ text: string; tone: "ok" | "err" } | null>(null);

  const [activeDropKey, setActiveDropKey] = useState<string | null>(null);
  const [quickAddTarget, setQuickAddTarget] = useState<DropTarget | null>(null);

  const [mediaOpen, setMediaOpen] = useState(false);
  const mediaCallbackRef = useRef<((asset: { url: string; altText: string }) => void) | null>(
    null
  );
  const [revisionsOpen, setRevisionsOpen] = useState(false);

  const showToast = useCallback((text: string, tone: "ok" | "err" = "ok") => {
    setToast({ text, tone });
    setTimeout(() => {
      setToast((curr) => (curr?.text === text ? null : curr));
    }, 3000);
  }, []);

  // Push history on structural mutations
  const commitBlocks = useCallback(
    (next: PageBlock[] | ((prev: PageBlock[]) => PageBlock[]), recordHistory = true) => {
      setBlocks((prev) => {
        const resolved = typeof next === "function" ? next(prev) : next;
        if (recordHistory) {
          setPast((p) => [...p.slice(-49), prev]);
          setFuture([]);
        }
        return resolved;
      });
      setDirty(true);
    },
    []
  );

  const undo = useCallback(() => {
    setPast((p) => {
      if (p.length === 0) return p;
      const previous = p[p.length - 1];
      setFuture((f) => [blocks, ...f.slice(0, 49)]);
      setBlocks(previous);
      setDirty(true);
      return p.slice(0, -1);
    });
  }, [blocks]);

  const redo = useCallback(() => {
    setFuture((f) => {
      if (f.length === 0) return f;
      const next = f[0];
      setPast((p) => [...p.slice(-49), blocks]);
      setBlocks(next);
      setDirty(true);
      return f.slice(1);
    });
  }, [blocks]);

  const savePage = useCallback(
    async (opts?: { status?: "draft" | "published"; saveRevision?: boolean; note?: string }) => {
      setSaving(true);
      try {
        const nextStatus = opts?.status ?? pageMeta.status;
        const res = await fetch(`/api/pages/${initialPage.id}`, {
          method: "PATCH",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({
            ...pageMeta,
            status: nextStatus,
            blocks,
            pageSettings,
            saveRevision: opts?.saveRevision ?? true,
            revisionNote: opts?.note,
          }),
        });
        const data = await res.json();
        if (!res.ok) {
          showToast(data.error || "Could not save page", "err");
          return;
        }
        setPageMeta((m) => ({
          ...m,
          slug: data.page.slug,
          status: data.page.status,
        }));
        setDirty(false);
        showToast(
          nextStatus === "published"
            ? "Published live to /p/" + data.page.slug
            : "Draft saved & revision recorded"
        );
      } catch {
        showToast("Network error while saving", "err");
      } finally {
        setSaving(false);
      }
    },
    [blocks, initialPage.id, pageMeta, pageSettings, showToast]
  );

  // Global editor keyboard shortcuts
  useEffect(() => {
    const onKeyDown = (e: KeyboardEvent) => {
      const target = e.target as HTMLElement | null;
      const isEditingText =
        target?.tagName === "INPUT" ||
        target?.tagName === "TEXTAREA" ||
        target?.isContentEditable;

      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "s") {
        e.preventDefault();
        savePage({ saveRevision: true, note: "Manual save" });
        return;
      }
      if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "z" && !isEditingText) {
        e.preventDefault();
        if (e.shiftKey) redo();
        else undo();
        return;
      }
      if (
        (e.key === "Delete" || e.key === "Backspace") &&
        selectedBlockId &&
        !isEditingText
      ) {
        e.preventDefault();
        commitBlocks((prev) => removeBlockById(prev, selectedBlockId).blocks);
        setSelectedBlockId(null);
      }
    };
    window.addEventListener("keydown", onKeyDown);
    return () => window.removeEventListener("keydown", onKeyDown);
  }, [commitBlocks, redo, savePage, selectedBlockId, undo]);

  const selectedBlock = selectedBlockId ? findBlockById(blocks, selectedBlockId) : null;

  const handleSelectBlock = useCallback((id: string) => {
    setSelectedBlockId(id);
    setInspectorMode("block");
  }, []);

  const handleInsertBlock = useCallback(
    (type: BlockType, target?: DropTarget) => {
      const created = createBlock(type);
      commitBlocks((prev) => {
        if (target) return insertBlocksAtTarget(prev, [created], target);
        if (selectedBlockId) {
          const idx = prev.findIndex((b) => b.id === selectedBlockId);
          if (idx !== -1) {
            const copy = [...prev];
            copy.splice(idx + 1, 0, created);
            return copy;
          }
        }
        return [...prev, created];
      });
      setSelectedBlockId(created.id);
      setInspectorMode("block");
      setQuickAddTarget(null);
    },
    [commitBlocks, selectedBlockId]
  );

  const handleInsertPattern = useCallback(
    (pattern: PatternTemplate) => {
      const built = pattern.build();
      commitBlocks((prev) => [...prev, ...built]);
      if (built[0]) {
        setSelectedBlockId(built[0].id);
        setInspectorMode("block");
      }
      showToast(`Inserted "${pattern.name}" pattern`);
    },
    [commitBlocks, showToast]
  );

  const handleUpdateBlockProps = useCallback(
    (id: string, patch: Record<string, unknown>) => {
      commitBlocks(
        (prev) =>
          updateBlockById(prev, id, (b) => ({
            ...b,
            props: { ...b.props, ...patch },
          })),
        false
      );
    },
    [commitBlocks]
  );

  const handleUpdateBlockStyles = useCallback(
    (id: string, patch: Partial<BlockStyles>) => {
      commitBlocks((prev) =>
        updateBlockById(prev, id, (b) => ({
          ...b,
          styles: { ...b.styles, ...patch },
        }))
      );
    },
    [commitBlocks]
  );

  const handleUpdateColumnsCount = useCallback(
    (id: string, count: number) => {
      commitBlocks((prev) =>
        updateBlockById(prev, id, (b) => {
          const existing = b.columns || [];
          const nextCols = [...existing];
          while (nextCols.length < count) {
            nextCols.push({ id: generateBlockId("col"), blocks: [] });
          }
          if (nextCols.length > count) {
            nextCols.length = count;
          }
          return {
            ...b,
            props: { ...b.props, columnCount: count },
            columns: nextCols,
          };
        })
      );
    },
    [commitBlocks]
  );

  const handleDragStartNewBlock = useCallback((type: BlockType, e: React.DragEvent) => {
    e.dataTransfer.setData("application/x-lumina-new-block", type);
    e.dataTransfer.effectAllowed = "copy";
  }, []);

  const handleStartDragExistingBlock = useCallback((blockId: string, e: React.DragEvent) => {
    e.dataTransfer.setData("application/x-lumina-move-block", blockId);
    e.dataTransfer.effectAllowed = "move";
  }, []);

  const handleDropAtTarget = useCallback(
    (target: DropTarget, e: React.DragEvent) => {
      const newType = e.dataTransfer.getData("application/x-lumina-new-block") as BlockType;
      if (newType) {
        handleInsertBlock(newType, target);
        return;
      }

      const moveId = e.dataTransfer.getData("application/x-lumina-move-block");
      if (moveId) {
        commitBlocks((prev) => {
          if (target.kind === "section" && isDescendant(prev, moveId, target.sectionId)) {
            return prev;
          }
          if (target.kind === "column" && isDescendant(prev, moveId, target.columnsBlockId)) {
            return prev;
          }
          const { blocks: without, removed } = removeBlockById(prev, moveId);
          if (!removed) return prev;
          return insertBlocksAtTarget(without, [removed], target);
        });
        setSelectedBlockId(moveId);
      }
    },
    [commitBlocks, handleInsertBlock]
  );

  const openMediaPicker = useCallback(
    (cb: (asset: { url: string; altText: string }) => void) => {
      mediaCallbackRef.current = cb;
      setMediaOpen(true);
    },
    []
  );

  const editorCallbacks: EditorCallbacks = {
    selectedBlockId,
    viewport,
    onSelect: handleSelectBlock,
    onUpdateProps: handleUpdateBlockProps,
    onMove: (id, dir) => commitBlocks((prev) => moveBlockRelative(prev, id, dir)),
    onDuplicate: (id) => {
      commitBlocks((prev) => {
        const res = duplicateBlockById(prev, id);
        if (res.newId) setSelectedBlockId(res.newId);
        return res.blocks;
      });
    },
    onDelete: (id) => {
      commitBlocks((prev) => removeBlockById(prev, id).blocks);
      if (selectedBlockId === id) setSelectedBlockId(null);
    },
    onOpenMediaPicker: openMediaPicker,
    onDropAtTarget: handleDropAtTarget,
    onQuickAddAtTarget: (target) => setQuickAddTarget(target),
    onStartDragBlock: handleStartDragExistingBlock,
    activeDropKey,
    setActiveDropKey,
  };

  const canvasWidthClass =
    viewport === "mobile"
      ? "w-[390px]"
      : viewport === "tablet"
      ? "w-[768px]"
      : "w-full max-w-[1320px]";

  return (
    <div className="h-screen w-screen overflow-hidden flex flex-col bg-[#F4F4F2]">
      {/* TOP EDITOR CHROME BAR */}
      <header className="h-14 shrink-0 bg-white border-b border-slate-200/90 px-3 flex items-center justify-between gap-3 z-30">
        {/* Left Controls */}
        <div className="flex items-center gap-1.5">
          <Link
            href="/"
            title="Back to CMS Dashboard"
            className="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-100 transition-colors"
          >
            <span className="w-6 h-6 rounded-md bg-slate-900 text-white flex items-center justify-center">
              <ArrowLeft className="w-3.5 h-3.5" />
            </span>
            <span className="hidden lg:inline">Pages</span>
          </Link>

          <div className="w-px h-5 bg-slate-200 mx-1" />

          <button
            type="button"
            onClick={() => {
              if (leftOpen && leftTab === "blocks") setLeftOpen(false);
              else {
                setLeftTab("blocks");
                setLeftOpen(true);
              }
            }}
            title="Toggle Block Inserter"
            className={`inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-semibold transition-all ${
              leftOpen && leftTab === "blocks" && !previewMode
                ? "bg-blue-600 text-white shadow-xs"
                : "bg-slate-100 text-slate-800 hover:bg-slate-200"
            }`}
          >
            <Plus className="w-4 h-4" />
            <span className="hidden sm:inline">Blocks</span>
          </button>

          <button
            type="button"
            onClick={() => {
              if (leftOpen && leftTab === "layers") setLeftOpen(false);
              else {
                setLeftTab("layers");
                setLeftOpen(true);
              }
            }}
            title="Document Outline / Layers"
            className={`p-2 rounded-lg transition-colors ${
              leftOpen && leftTab === "layers" && !previewMode
                ? "bg-slate-900 text-white"
                : "text-slate-600 hover:bg-slate-100"
            }`}
          >
            <Layers className="w-4 h-4" />
          </button>

          <div className="w-px h-5 bg-slate-200 mx-0.5" />

          <button
            type="button"
            disabled={past.length === 0}
            onClick={undo}
            title="Undo (Ctrl/Cmd+Z)"
            className="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed"
          >
            <Undo2 className="w-4 h-4" />
          </button>
          <button
            type="button"
            disabled={future.length === 0}
            onClick={redo}
            title="Redo (Ctrl/Cmd+Shift+Z)"
            className="p-2 rounded-lg text-slate-600 hover:bg-slate-100 disabled:opacity-30 disabled:cursor-not-allowed"
          >
            <Redo2 className="w-4 h-4" />
          </button>
        </div>

        {/* Center: Page Title + Responsive Viewport Switcher */}
        <div className="flex items-center gap-3 min-w-0">
          <div className="hidden md:flex items-center gap-2 px-3 py-1 rounded-lg bg-slate-50 border border-slate-200/80 max-w-[260px]">
            <input
              type="text"
              value={pageMeta.title}
              onChange={(e) => {
                setPageMeta((m) => ({ ...m, title: e.target.value }));
                setDirty(true);
              }}
              className="text-xs font-semibold text-slate-900 bg-transparent focus:outline-none truncate w-full"
              aria-label="Page Title"
            />
            <span
              className={`shrink-0 w-2 h-2 rounded-full ${
                pageMeta.status === "published" ? "bg-emerald-500" : "bg-amber-400"
              }`}
              title={pageMeta.status}
            />
          </div>

          <div className="flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/70">
            {(
              [
                { id: "desktop", Icon: Monitor, label: "Desktop" },
                { id: "tablet", Icon: Tablet, label: "Tablet (768px)" },
                { id: "mobile", Icon: Smartphone, label: "Mobile (390px)" },
              ] as const
            ).map(({ id, Icon, label }) => (
              <button
                key={id}
                type="button"
                title={label}
                onClick={() => setViewport(id)}
                className={`p-1.5 rounded-md transition-all ${
                  viewport === id
                    ? "bg-white text-slate-900 shadow-2xs"
                    : "text-slate-500 hover:text-slate-800"
                }`}
              >
                <Icon className="w-3.5 h-3.5" />
              </button>
            ))}
          </div>

          <button
            type="button"
            onClick={() => setPreviewMode((p) => !p)}
            title="Toggle Live Canvas Preview"
            className={`inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-medium border transition-colors ${
              previewMode
                ? "bg-slate-900 text-white border-slate-900"
                : "bg-white text-slate-700 border-slate-200 hover:bg-slate-50"
            }`}
          >
            {previewMode ? (
              <>
                <Pencil className="w-3.5 h-3.5" /> Edit
              </>
            ) : (
              <>
                <Eye className="w-3.5 h-3.5" /> Preview
              </>
            )}
          </button>
        </div>

        {/* Right Controls */}
        <div className="flex items-center gap-1.5">
          <button
            type="button"
            title="Media Library"
            onClick={() => openMediaPicker(() => {})}
            className="hidden sm:inline-flex p-2 rounded-lg text-slate-600 hover:bg-slate-100"
          >
            <ImageIcon className="w-4 h-4" />
          </button>
          <button
            type="button"
            title="Revision History"
            onClick={() => setRevisionsOpen(true)}
            className="p-2 rounded-lg text-slate-600 hover:bg-slate-100"
          >
            <History className="w-4 h-4" />
          </button>

          <span className="hidden xl:inline text-[11px] text-slate-400 px-1.5">
            {saving ? "Saving..." : dirty ? "Unsaved changes" : "Saved"}
          </span>

          <button
            type="button"
            disabled={saving}
            onClick={() => savePage({ status: "draft", saveRevision: true, note: "Saved draft" })}
            className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-50"
          >
            {saving ? <Loader2 className="w-3.5 h-3.5 animate-spin" /> : <Save className="w-3.5 h-3.5" />}
            <span className="hidden sm:inline">Save</span>
          </button>

          <button
            type="button"
            disabled={saving}
            onClick={() =>
              savePage({
                status: "published",
                saveRevision: true,
                note: "Published live",
              })
            }
            className="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 shadow-xs disabled:opacity-50"
          >
            <Check className="w-3.5 h-3.5" />
            {pageMeta.status === "published" ? "Update Live" : "Publish"}
          </button>

          <Link
            href={`/p/${pageMeta.slug}`}
            target="_blank"
            title="Open Live Published Page"
            className="p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-blue-600 hover:border-blue-300"
          >
            <ExternalLink className="w-3.5 h-3.5" />
          </Link>

          <button
            type="button"
            onClick={() => setRightOpen((r) => !r)}
            title="Toggle Style Inspector"
            className={`p-2 rounded-lg transition-colors ${
              rightOpen && !previewMode
                ? "bg-slate-100 text-slate-900"
                : "text-slate-500 hover:bg-slate-100"
            }`}
          >
            <PanelRight className="w-4 h-4" />
          </button>
        </div>
      </header>

      {/* MAIN THREE-PANE WORKSPACE */}
      <div className="flex-1 flex overflow-hidden relative">
        {/* Left Sidebar */}
        {leftOpen && !previewMode && (
          <BlockInserterSidebar
            activeTab={leftTab}
            setActiveTab={setLeftTab}
            blocks={blocks}
            selectedBlockId={selectedBlockId}
            onInsertBlock={(type) => handleInsertBlock(type)}
            onInsertPattern={handleInsertPattern}
            onSelectBlock={handleSelectBlock}
            onDuplicateBlock={editorCallbacks.onDuplicate}
            onDeleteBlock={editorCallbacks.onDelete}
            onDragStartNewBlock={handleDragStartNewBlock}
          />
        )}

        {/* Center Canvas Stage */}
        <main
          onClick={() => {
            setSelectedBlockId(null);
            setQuickAddTarget(null);
          }}
          className="flex-1 overflow-y-auto editor-backdrop-grid p-4 sm:p-6 lg:p-8 flex flex-col items-center"
        >
          {/* Responsive Canvas Frame */}
          <div
            className={`${canvasWidthClass} min-h-[82vh] transition-all duration-300 rounded-xl shadow-[0_12px_40px_-10px_rgba(15,23,42,0.14)] border border-slate-200/80 overflow-visible`}
            style={{
              backgroundColor: pageSettings.backgroundColor || "#FFFFFF",
              color: pageSettings.textColor || "#111827",
              fontFamily: pageSettings.fontFamily,
            }}
          >
            {pageSettings.customCss && <style>{pageSettings.customCss}</style>}

            <div className="rounded-xl">
              <BlockList
                blocks={blocks}
                pageSettings={pageSettings}
                mode={previewMode ? "live" : "edit"}
                editor={previewMode ? undefined : editorCallbacks}
                containerTarget={{ kind: "root" }}
              />
            </div>

            {/* Bottom inline "+ Add Block" Strip */}
            {!previewMode && (
              <div
                onClick={(e) => e.stopPropagation()}
                className="p-6 flex items-center justify-center border-t border-dashed border-slate-200/80 bg-slate-50/40 rounded-b-xl"
              >
                <button
                  type="button"
                  onClick={() => setQuickAddTarget({ kind: "root", index: blocks.length })}
                  className="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-xs font-semibold bg-white border border-slate-200 text-slate-700 hover:border-blue-500 hover:text-blue-600 shadow-2xs transition-all"
                >
                  <Plus className="w-4 h-4 text-blue-600" />
                  Add Block to Canvas
                </button>
              </div>
            )}
          </div>

          <div className="h-16 shrink-0" />
        </main>

        {/* Right Style Inspector */}
        {rightOpen && !previewMode && (
          <StyleInspectorSidebar
            selectedBlock={selectedBlock}
            inspectorMode={inspectorMode}
            setInspectorMode={setInspectorMode}
            pageMeta={pageMeta}
            onUpdatePageMeta={(patch) => {
              setPageMeta((m) => ({ ...m, ...patch }));
              setDirty(true);
            }}
            pageSettings={pageSettings}
            onUpdatePageSettings={(patch) => {
              setPageSettings((s) => ({ ...s, ...patch }));
              setDirty(true);
            }}
            onUpdateBlockProps={handleUpdateBlockProps}
            onUpdateBlockStyles={handleUpdateBlockStyles}
            onUpdateBlockColumnsCount={handleUpdateColumnsCount}
            onOpenMediaPicker={openMediaPicker}
          />
        )}
      </div>

      {/* QUICK BLOCK INSERT MODAL (when clicking "+ Add Block" inside empty column/section/canvas) */}
      {quickAddTarget && (
        <div
          onClick={() => setQuickAddTarget(null)}
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/35 backdrop-blur-xs p-4"
        >
          <div
            onClick={(e) => e.stopPropagation()}
            className="w-full max-w-lg bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden"
          >
            <div className="flex items-center justify-between px-4 py-3 border-b border-slate-100">
              <div className="flex items-center gap-2 text-xs font-semibold text-slate-900">
                <Sparkles className="w-4 h-4 text-blue-600" /> Insert a Block
              </div>
              <button
                type="button"
                onClick={() => setQuickAddTarget(null)}
                className="p-1 rounded hover:bg-slate-100 text-slate-400"
              >
                <X className="w-4 h-4" />
              </button>
            </div>
            <div className="p-3 grid grid-cols-3 gap-2 max-h-[60vh] overflow-y-auto">
              {BLOCK_CATALOG.map((item) => (
                <button
                  key={item.type}
                  type="button"
                  onClick={() => handleInsertBlock(item.type, quickAddTarget)}
                  className="p-2.5 rounded-xl border border-slate-200 hover:border-blue-500 hover:bg-blue-50/40 text-left transition-all"
                >
                  <div className="text-xs font-semibold text-slate-900">{item.label}</div>
                  <div className="text-[10px] text-slate-500 line-clamp-1 mt-0.5">
                    {item.category}
                  </div>
                </button>
              ))}
            </div>
          </div>
        </div>
      )}

      {/* MEDIA LIBRARY MODAL */}
      <MediaLibraryModal
        open={mediaOpen}
        onClose={() => setMediaOpen(false)}
        onSelect={(asset) => {
          mediaCallbackRef.current?.(asset);
        }}
      />

      {/* REVISION HISTORY MODAL */}
      <RevisionHistoryModal
        open={revisionsOpen}
        pageId={initialPage.id}
        onClose={() => setRevisionsOpen(false)}
        onRestored={(restored) => {
          commitBlocks(restored.blocks);
          setPageMeta((m) => ({ ...m, title: restored.title }));
          setPageSettings(restored.pageSettings);
          setDirty(false);
          showToast("Revision restored cleanly");
        }}
      />

      {/* TOAST FEEDBACK */}
      {toast && (
        <div
          className={`fixed bottom-5 left-1/2 -translate-x-1/2 z-50 px-4 py-2.5 rounded-xl shadow-xl text-xs font-semibold flex items-center gap-2 border ${
            toast.tone === "err"
              ? "bg-red-600 text-white border-red-500"
              : "bg-slate-900 text-white border-slate-700"
          }`}
        >
          <Check className="w-3.5 h-3.5 text-emerald-400" />
          {toast.text}
        </div>
      )}
    </div>
  );
}
