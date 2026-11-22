"use client";

import React, { useEffect, useState, useRef } from "react";
import {
  X,
  Upload,
  Search,
  Link2,
  Check,
  Trash2,
  Image as ImageIcon,
  Loader2,
} from "lucide-react";

export interface MediaAsset {
  id: number;
  filename: string;
  url: string;
  altText: string;
  mimeType: string;
  sizeBytes: number;
  width: number;
  height: number;
  createdAt: string;
}

interface MediaLibraryModalProps {
  open: boolean;
  onClose: () => void;
  onSelect: (asset: { url: string; altText: string }) => void;
  title?: string;
}

export function MediaLibraryModal({
  open,
  onClose,
  onSelect,
  title = "Select or Upload Media",
}: MediaLibraryModalProps) {
  const [assets, setAssets] = useState<MediaAsset[]>([]);
  const [loading, setLoading] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [search, setSearch] = useState("");
  const [selected, setSelected] = useState<MediaAsset | null>(null);
  const [externalUrl, setExternalUrl] = useState("");
  const [externalAlt, setExternalAlt] = useState("");
  const [error, setError] = useState<string | null>(null);
  const [tab, setTab] = useState<"library" | "upload" | "url">("library");
  const fileInputRef = useRef<HTMLInputElement>(null);

  const loadAssets = async () => {
    setLoading(true);
    try {
      const res = await fetch("/api/media");
      const data = await res.json();
      if (res.ok) setAssets(data.assets || []);
    } catch {
      setError("Could not load media library.");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (open) {
      loadAssets();
      setSelected(null);
      setError(null);
    }
  }, [open]);

  if (!open) return null;

  const filtered = assets.filter(
    (a) =>
      a.filename.toLowerCase().includes(search.toLowerCase()) ||
      a.altText.toLowerCase().includes(search.toLowerCase())
  );

  const handleFileUpload = async (file: File) => {
    setError(null);
    setUploading(true);
    try {
      const fd = new FormData();
      fd.append("file", file);
      const res = await fetch("/api/media/upload", { method: "POST", body: fd });
      const data = await res.json();
      if (!res.ok) {
        setError(data.error || "Upload failed");
      } else {
        setAssets((prev) => [data.asset, ...prev]);
        setSelected(data.asset);
        setTab("library");
      }
    } catch {
      setError("Network error while uploading image.");
    } finally {
      setUploading(false);
    }
  };

  const handleAddExternalUrl = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!externalUrl.trim()) return;
    setError(null);
    setUploading(true);
    try {
      const res = await fetch("/api/media", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          url: externalUrl.trim(),
          altText: externalAlt.trim() || "External image",
        }),
      });
      const data = await res.json();
      if (!res.ok) {
        setError(data.error || "Could not add URL");
      } else {
        setAssets((prev) => [data.asset, ...prev]);
        setSelected(data.asset);
        setExternalUrl("");
        setExternalAlt("");
        setTab("library");
      }
    } catch {
      setError("Network error while saving URL.");
    } finally {
      setUploading(false);
    }
  };

  const handleDelete = async (asset: MediaAsset) => {
    try {
      const res = await fetch(`/api/media/${asset.id}`, { method: "DELETE" });
      if (res.ok) {
        setAssets((prev) => prev.filter((a) => a.id !== asset.id));
        if (selected?.id === asset.id) setSelected(null);
      }
    } catch {
      setError("Failed to delete asset");
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4">
      <div className="w-full max-w-4xl h-[82vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        {/* Header */}
        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-200">
          <div className="flex items-center gap-3">
            <div className="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center">
              <ImageIcon className="w-4 h-4" />
            </div>
            <div>
              <h2 className="text-base font-semibold text-slate-900">{title}</h2>
              <p className="text-xs text-slate-500">
                Choose from your CMS library, upload a local image, or paste a URL
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
          >
            <X className="w-4 h-4" />
          </button>
        </div>

        {/* Tabs */}
        <div className="flex items-center justify-between px-6 pt-3 border-b border-slate-200 bg-slate-50/70">
          <div className="flex items-center gap-1">
            {(
              [
                { id: "library", label: `Media Library (${assets.length})` },
                { id: "upload", label: "Upload Image" },
                { id: "url", label: "Insert from URL" },
              ] as const
            ).map((t) => (
              <button
                key={t.id}
                type="button"
                onClick={() => setTab(t.id)}
                className={`px-3.5 py-2 text-xs font-medium rounded-t-lg border-b-2 transition-colors ${
                  tab === t.id
                    ? "border-blue-600 text-blue-600 bg-white"
                    : "border-transparent text-slate-600 hover:text-slate-900"
                }`}
              >
                {t.label}
              </button>
            ))}
          </div>

          {tab === "library" && (
            <div className="relative pb-2">
              <Search className="w-3.5 h-3.5 text-slate-400 absolute left-2.5 top-2" />
              <input
                type="text"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder="Search media..."
                className="pl-8 pr-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 w-52"
              />
            </div>
          )}
        </div>

        {error && (
          <div className="mx-6 mt-3 px-3 py-2 text-xs bg-red-50 text-red-700 border border-red-200 rounded-lg">
            {error}
          </div>
        )}

        {/* Body */}
        <div className="flex-1 overflow-hidden flex">
          {tab === "library" && (
            <>
              <div className="flex-1 overflow-y-auto p-5">
                {loading ? (
                  <div className="h-full flex items-center justify-center text-slate-400 gap-2 text-sm">
                    <Loader2 className="w-4 h-4 animate-spin" /> Loading assets...
                  </div>
                ) : filtered.length === 0 ? (
                  <div className="h-full flex flex-col items-center justify-center text-slate-400 gap-2">
                    <ImageIcon className="w-10 h-10 opacity-40" />
                    <p className="text-sm font-medium text-slate-600">No media files found</p>
                    <button
                      type="button"
                      onClick={() => setTab("upload")}
                      className="mt-1 px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800"
                    >
                      Upload your first image
                    </button>
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                    {filtered.map((asset) => {
                      const isSel = selected?.id === asset.id;
                      return (
                        <button
                          key={asset.id}
                          type="button"
                          onClick={() => setSelected(asset)}
                          onDoubleClick={() => {
                            onSelect({ url: asset.url, altText: asset.altText });
                            onClose();
                          }}
                          className={`group relative rounded-xl overflow-hidden border text-left transition-all ${
                            isSel
                              ? "border-blue-600 ring-2 ring-blue-600/25 shadow-md"
                              : "border-slate-200 hover:border-slate-400"
                          }`}
                        >
                          <div className="aspect-[4/3] bg-slate-100 overflow-hidden">
                            <img
                              src={asset.url}
                              alt={asset.altText}
                              className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                            />
                          </div>
                          {isSel && (
                            <div className="absolute top-2 right-2 w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center shadow">
                              <Check className="w-3.5 h-3.5" />
                            </div>
                          )}
                          <div className="px-2.5 py-2 bg-white">
                            <p className="text-[11px] font-medium text-slate-800 truncate">
                              {asset.filename}
                            </p>
                            <p className="text-[10px] text-slate-400 truncate">
                              {asset.altText || "No alt text"}
                            </p>
                          </div>
                        </button>
                      );
                    })}
                  </div>
                )}
              </div>

              {/* Detail sidebar */}
              <div className="w-64 border-l border-slate-200 bg-slate-50/60 p-4 flex flex-col justify-between overflow-y-auto">
                {selected ? (
                  <div className="space-y-3">
                    <div className="aspect-[4/3] rounded-lg overflow-hidden border border-slate-200 bg-white">
                      <img
                        src={selected.url}
                        alt={selected.altText}
                        className="w-full h-full object-cover"
                      />
                    </div>
                    <div>
                      <p className="text-xs font-semibold text-slate-900 break-all">
                        {selected.filename}
                      </p>
                      <p className="text-[11px] text-slate-500 mt-0.5">
                        {selected.mimeType}
                        {selected.sizeBytes > 0
                          ? ` • ${Math.round(selected.sizeBytes / 1024)} KB`
                          : ""}
                      </p>
                    </div>
                    <div>
                      <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Alt Text
                      </label>
                      <p className="text-xs text-slate-700 bg-white p-2 rounded border border-slate-200">
                        {selected.altText || "—"}
                      </p>
                    </div>
                    <button
                      type="button"
                      onClick={() => handleDelete(selected)}
                      className="inline-flex items-center gap-1.5 text-xs text-red-600 hover:text-red-700 font-medium pt-1"
                    >
                      <Trash2 className="w-3.5 h-3.5" /> Delete asset
                    </button>
                  </div>
                ) : (
                  <div className="text-xs text-slate-400 my-auto text-center px-3">
                    Select an image to inspect details or double-click to insert immediately.
                  </div>
                )}

                <div className="pt-4 border-t border-slate-200 flex flex-col gap-2">
                  <button
                    type="button"
                    disabled={!selected}
                    onClick={() => {
                      if (!selected) return;
                      onSelect({ url: selected.url, altText: selected.altText });
                      onClose();
                    }}
                    className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                  >
                    Insert Selected Image
                  </button>
                </div>
              </div>
            </>
          )}

          {tab === "upload" && (
            <div className="flex-1 flex items-center justify-center p-8">
              <div
                onDragOver={(e) => e.preventDefault()}
                onDrop={(e) => {
                  e.preventDefault();
                  const f = e.dataTransfer.files?.[0];
                  if (f) handleFileUpload(f);
                }}
                className="w-full max-w-lg border-2 border-dashed border-slate-300 rounded-2xl p-10 text-center bg-slate-50/70 hover:border-blue-500 hover:bg-blue-50/30 transition-colors"
              >
                <div className="w-12 h-12 rounded-xl bg-blue-600/10 text-blue-600 flex items-center justify-center mx-auto mb-3">
                  {uploading ? (
                    <Loader2 className="w-6 h-6 animate-spin" />
                  ) : (
                    <Upload className="w-6 h-6" />
                  )}
                </div>
                <p className="text-sm font-semibold text-slate-900">
                  {uploading ? "Uploading to Media Library..." : "Drop an image here or browse"}
                </p>
                <p className="text-xs text-slate-500 mt-1">
                  Supports JPG, PNG, WebP, GIF, SVG up to 10MB
                </p>
                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/*"
                  className="hidden"
                  onChange={(e) => {
                    const f = e.target.files?.[0];
                    if (f) handleFileUpload(f);
                  }}
                />
                <button
                  type="button"
                  disabled={uploading}
                  onClick={() => fileInputRef.current?.click()}
                  className="mt-5 px-4 py-2 text-xs font-semibold bg-slate-900 text-white rounded-lg hover:bg-slate-800 disabled:opacity-50"
                >
                  Choose Image File
                </button>
              </div>
            </div>
          )}

          {tab === "url" && (
            <div className="flex-1 flex items-center justify-center p-8">
              <form
                onSubmit={handleAddExternalUrl}
                className="w-full max-w-md space-y-4 bg-slate-50 p-6 rounded-2xl border border-slate-200"
              >
                <div className="flex items-center gap-2 text-slate-900 font-semibold text-sm">
                  <Link2 className="w-4 h-4 text-blue-600" /> Add Image from External URL
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    Image URL
                  </label>
                  <input
                    type="text"
                    required
                    value={externalUrl}
                    onChange={(e) => setExternalUrl(e.target.value)}
                    placeholder="https://images.unsplash.com/..."
                    className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                  />
                </div>
                <div>
                  <label className="block text-xs font-medium text-slate-700 mb-1">
                    Alt Text (Accessibility & SEO)
                  </label>
                  <input
                    type="text"
                    value={externalAlt}
                    onChange={(e) => setExternalAlt(e.target.value)}
                    placeholder="Describe this image..."
                    className="w-full px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
                  />
                </div>
                <button
                  type="submit"
                  disabled={uploading}
                  className="w-full py-2.5 text-xs font-semibold bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50"
                >
                  {uploading ? "Saving..." : "Add to Media Library"}
                </button>
              </form>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
