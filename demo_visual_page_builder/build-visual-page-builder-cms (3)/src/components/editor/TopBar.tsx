"use client";

import {
  ArrowLeft,
  Check,
  ChevronLeft,
  ChevronRight,
  Eye,
  History,
  Loader2,
  Monitor,
  PanelLeft,
  PanelRight,
  Redo2,
  Rocket,
  Save,
  Smartphone,
  Tablet,
  Undo2,
} from "lucide-react";
import Link from "next/link";
import { useEditor } from "./context";

function ToolButton({
  onClick,
  title,
  disabled,
  active,
  children,
}: {
  onClick: () => void;
  title: string;
  disabled?: boolean;
  active?: boolean;
  children: React.ReactNode;
}) {
  return (
    <button
      type="button"
      title={title}
      aria-label={title}
      disabled={disabled}
      onClick={onClick}
      className={`grid h-8 w-8 place-items-center rounded-lg transition ${
        active ? "bg-accent/20 text-accent" : "text-muted hover:bg-panel3 hover:text-white"
      } ${disabled ? "cursor-not-allowed opacity-30 hover:bg-transparent" : ""}`}
    >
      {children}
    </button>
  );
}

export default function TopBar() {
  const ed = useEditor();
  const devices = [
    { id: "desktop", icon: Monitor, label: "Desktop" },
    { id: "tablet", icon: Tablet, label: "Tablet" },
    { id: "mobile", icon: Smartphone, label: "Mobile" },
  ] as const;

  return (
    <header className="z-50 flex h-14 shrink-0 items-center gap-3 border-b border-line bg-panel px-3">
      <Link
        href="/admin"
        className="grid h-8 w-8 place-items-center rounded-lg text-muted transition hover:bg-panel3 hover:text-white"
        title="Back to dashboard"
      >
        <ArrowLeft size={16} />
      </Link>

      <div className="flex min-w-0 items-center gap-2">
        <input
          value={ed.title}
          onChange={(e) => ed.setTitle(e.target.value)}
          className="font-display w-44 truncate rounded-lg border border-transparent bg-transparent px-2 py-1 text-[14px] font-semibold text-white outline-none transition hover:border-line focus:border-accent/70 focus:bg-[#0e1116] md:w-64"
          placeholder="Untitled page"
        />
        <span
          className={`rounded-full px-2 py-0.5 text-[10px] font-bold tracking-[0.1em] uppercase ${
            ed.status === "published" ? "bg-emerald-500/15 text-emerald-400" : "bg-amber-500/15 text-amber-400"
          }`}
        >
          {ed.status}
        </span>
      </div>

      <div className="mx-1 h-6 w-px bg-line" />

      <div className="flex items-center rounded-lg bg-[#0e1116] p-0.5">
        {devices.map((d) => {
          const Icon = d.icon;
          return (
            <button
              key={d.id}
              title={d.label}
              onClick={() => ed.setDevice(d.id)}
              className={`grid h-7 w-8 place-items-center rounded-md transition ${
                ed.device === d.id ? "bg-panel3 text-accent" : "text-muted hover:text-white"
              }`}
            >
              <Icon size={15} />
            </button>
          );
        })}
      </div>

      <div className="hidden items-center gap-1 rounded-lg bg-[#0e1116] px-1 py-0.5 lg:flex">
        <button onClick={() => ed.setZoom(Math.max(0.4, Math.round((ed.zoom - 0.1) * 10) / 10))} className="grid h-7 w-7 place-items-center rounded-md text-muted transition hover:text-white">
          <ChevronLeft size={14} className="rotate-[-90deg]" />
        </button>
        <button onClick={() => ed.setZoom(1)} className="w-12 rounded-md py-1 text-[11.5px] font-semibold text-[#cfd4dc] transition hover:text-accent">
          {Math.round(ed.zoom * 100)}%
        </button>
        <button onClick={() => ed.setZoom(Math.min(1.6, Math.round((ed.zoom + 0.1) * 10) / 10))} className="grid h-7 w-7 place-items-center rounded-md text-muted transition hover:text-white">
          <ChevronRight size={14} className="rotate-90" />
        </button>
      </div>

      <div className="ml-auto flex items-center gap-1">
        <span className="mr-2 hidden items-center gap-1.5 text-[11.5px] md:flex">
          {ed.saving ? (
            <>
              <Loader2 size={13} className="animate-spin text-accent" /> <span className="text-muted">Saving…</span>
            </>
          ) : ed.dirty ? (
            <>
              <span className="h-1.5 w-1.5 rounded-full bg-amber-400" /> <span className="text-muted">Unsaved changes</span>
            </>
          ) : (
            <>
              <Check size={13} className="text-emerald-400" />
              <span className="text-muted">
                Saved{ed.savedAt ? ` · ${new Date(ed.savedAt).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })}` : ""}
              </span>
            </>
          )}
        </span>

        <ToolButton onClick={ed.undo} title="Undo (⌘Z)" disabled={!ed.canUndo}>
          <Undo2 size={15} />
        </ToolButton>
        <ToolButton onClick={ed.redo} title="Redo (⇧⌘Z)" disabled={!ed.canRedo}>
          <Redo2 size={15} />
        </ToolButton>
        <span className="mx-1 h-6 w-px bg-line" />
        <ToolButton onClick={() => ed.setLeftOpen(!ed.leftOpen)} title="Toggle block panel" active={ed.leftOpen}>
          <PanelLeft size={15} />
        </ToolButton>
        <ToolButton onClick={() => ed.setRightOpen(!ed.rightOpen)} title="Toggle inspector" active={ed.rightOpen}>
          <PanelRight size={15} />
        </ToolButton>
        <ToolButton
          onClick={() => {
            ed.loadRevisions();
            ed.setRevisionsOpen(true);
          }}
          title="Revision history"
        >
          <History size={15} />
        </ToolButton>
        <ToolButton onClick={() => window.open(`/preview/${ed.pageId}`, "_blank")} title="Preview page">
          <Eye size={15} />
        </ToolButton>

        <button
          onClick={() => ed.save({})}
          className="ml-1 flex items-center gap-1.5 rounded-lg border border-line bg-panel2 px-3 py-2 text-[12.5px] font-semibold text-[#dfe3e9] transition hover:border-muted hover:text-white"
        >
          <Save size={14} /> Save draft
        </button>
        <button
          onClick={() => ed.save({ publish: true })}
          className="flex items-center gap-1.5 rounded-lg bg-accent px-3.5 py-2 text-[12.5px] font-bold text-[#17181c] transition hover:brightness-110"
        >
          <Rocket size={14} /> {ed.status === "published" ? "Update" : "Publish"}
        </button>
      </div>
    </header>
  );
}
