"use client";

import React, { useEffect, useState } from "react";
import { X, History, RotateCcw, Clock, Loader2 } from "lucide-react";
import type { PageBlock, PageSettings } from "@/lib/blocks";

interface RevisionItem {
  id: number;
  pageId: number;
  title: string;
  blocks: PageBlock[];
  pageSettings: PageSettings;
  note: string;
  createdAt: string;
}

interface RevisionHistoryModalProps {
  open: boolean;
  pageId: number;
  onClose: () => void;
  onRestored: (data: { title: string; blocks: PageBlock[]; pageSettings: PageSettings }) => void;
}

export function RevisionHistoryModal({
  open,
  pageId,
  onClose,
  onRestored,
}: RevisionHistoryModalProps) {
  const [revisions, setRevisions] = useState<RevisionItem[]>([]);
  const [loading, setLoading] = useState(false);
  const [restoringId, setRestoringId] = useState<number | null>(null);

  useEffect(() => {
    if (!open) return;
    setLoading(true);
    fetch(`/api/pages/${pageId}/revisions`)
      .then((r) => r.json())
      .then((d) => setRevisions(d.revisions || []))
      .finally(() => setLoading(false));
  }, [open, pageId]);

  if (!open) return null;

  const handleRestore = async (rev: RevisionItem) => {
    setRestoringId(rev.id);
    try {
      const res = await fetch(`/api/pages/${pageId}/revisions`, {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ revisionId: rev.id }),
      });
      const data = await res.json();
      if (res.ok && data.page) {
        onRestored({
          title: data.page.title,
          blocks: data.page.blocks,
          pageSettings: data.page.pageSettings,
        });
        onClose();
      }
    } finally {
      setRestoringId(null);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4">
      <div className="w-full max-w-xl max-h-[78vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        <div className="flex items-center justify-between px-5 py-4 border-b border-slate-200">
          <div className="flex items-center gap-2.5">
            <div className="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center">
              <History className="w-4 h-4" />
            </div>
            <div>
              <h2 className="text-sm font-semibold text-slate-900">Revision History</h2>
              <p className="text-xs text-slate-500">Restore any previous saved or published version</p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-4 space-y-2.5">
          {loading ? (
            <div className="py-12 flex items-center justify-center text-slate-400 gap-2 text-xs">
              <Loader2 className="w-4 h-4 animate-spin" /> Loading revisions...
            </div>
          ) : revisions.length === 0 ? (
            <p className="py-12 text-center text-xs text-slate-400">
              No saved revisions yet. Click Save Draft or Publish to create a snapshot.
            </p>
          ) : (
            revisions.map((rev, idx) => (
              <div
                key={rev.id}
                className="flex items-center justify-between gap-4 p-3.5 rounded-xl border border-slate-200 hover:border-slate-300 bg-slate-50/50"
              >
                <div className="min-w-0">
                  <div className="flex items-center gap-2">
                    <span className="text-xs font-semibold text-slate-900 truncate">
                      {rev.note}
                    </span>
                    {idx === 0 && (
                      <span className="px-1.5 py-0.5 rounded text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Latest
                      </span>
                    )}
                  </div>
                  <div className="flex items-center gap-3 text-[11px] text-slate-500 mt-1">
                    <span className="inline-flex items-center gap-1">
                      <Clock className="w-3 h-3" />
                      {new Date(rev.createdAt).toLocaleString()}
                    </span>
                    <span>• {rev.blocks?.length || 0} blocks</span>
                  </div>
                </div>
                <button
                  type="button"
                  disabled={restoringId !== null}
                  onClick={() => handleRestore(rev)}
                  className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-white border border-slate-200 text-slate-700 hover:border-blue-500 hover:text-blue-600 disabled:opacity-50 shrink-0"
                >
                  {restoringId === rev.id ? (
                    <Loader2 className="w-3.5 h-3.5 animate-spin" />
                  ) : (
                    <RotateCcw className="w-3.5 h-3.5" />
                  )}
                  Restore
                </button>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
}
