"use client";

import { createContext, useContext } from "react";
import type { BlockNode, PageSettings } from "@/lib/types";

export type Device = "desktop" | "tablet" | "mobile";

export type DragTarget = { parentId: string | null; index: number };

export type DragState = {
  kind: "block" | "pattern" | "move";
  payload: string;
  target: DragTarget | null;
} | null;

export type MediaItem = {
  id: number;
  url: string;
  name: string;
  mime?: string | null;
  size?: number | null;
  width?: number | null;
  height?: number | null;
  source: string;
};

export type RevisionItem = {
  id: number;
  title: string;
  status: string;
  createdAt: string;
  blocks: BlockNode[];
  settings: PageSettings;
};

export type EditorApi = {
  pageId: number;
  title: string;
  slug: string;
  status: string;
  blocks: BlockNode[];
  settings: PageSettings;
  setTitle: (v: string) => void;
  setSlug: (v: string) => void;
  selectedId: string | null;
  hoveredId: string | null;
  select: (id: string | null) => void;
  hover: (id: string | null) => void;
  setProps: (id: string, patch: Record<string, any>, coalesce?: string) => void;
  updateChildren: (id: string, children: BlockNode[]) => void;
  setStyles: (id: string, patch: Record<string, any>, coalesce?: string) => void;
  setSettingsState: (patch: Partial<PageSettings>) => void;
  insertBlock: (type: string, parentId?: string | null, index?: number) => void;
  insertPattern: (patternId: string, parentId?: string | null, index?: number) => void;
  removeBlock: (id: string) => void;
  duplicateBlock: (id: string) => void;
  moveBlock: (id: string, parentId: string | null, index: number) => void;
  nudge: (id: string, offset: number) => void;
  wrapInSection: (id: string) => void;
  undo: () => void;
  redo: () => void;
  canUndo: boolean;
  canRedo: boolean;
  save: (opts?: { publish?: boolean; unpublish?: boolean; snapshot?: boolean; silent?: boolean }) => Promise<void>;
  saving: boolean;
  dirty: boolean;
  savedAt: Date | null;
  device: Device;
  setDevice: (d: Device) => void;
  zoom: number;
  setZoom: (z: number) => void;
  drag: DragState;
  setDrag: (d: DragState) => void;
  setDragTarget: (t: DragTarget | null) => void;
  handleDrop: () => void;
  media: MediaItem[];
  addMediaByUrl: (url: string, name?: string) => Promise<void>;
  uploadMedia: (file: File) => Promise<MediaItem | null>;
  removeMedia: (id: number) => Promise<void>;
  panel: string;
  setPanel: (p: string) => void;
  inspectorTab: string;
  setInspectorTab: (t: string) => void;
  leftOpen: boolean;
  setLeftOpen: (v: boolean) => void;
  rightOpen: boolean;
  setRightOpen: (v: boolean) => void;
  toast: string | null;
  notify: (msg: string) => void;
  revisions: RevisionItem[];
  revisionsOpen: boolean;
  setRevisionsOpen: (v: boolean) => void;
  loadRevisions: () => Promise<void>;
  restoreRevision: (rev: RevisionItem) => void;
};

export const EditorContext = createContext<EditorApi | null>(null);

export function useEditor(): EditorApi {
  const ctx = useContext(EditorContext);
  if (!ctx) throw new Error("useEditor must be used inside EditorContext");
  return ctx;
}
