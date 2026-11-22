/**
 * MediaPicker — "Select or Upload Media" modal for the Visual Editor.
 *
 * Follows the Demo 2 (EstateCraft) media library modal: a library tab
 * with search + thumbnail grid and a detail panel, an upload tab
 * (browse + drag-and-drop) and an insert-from-URL tab. Uploads and URL
 * imports go through the Visual Editor media API and land in the CMS
 * Media Library as public images; a freshly added image is prepended to
 * the grid and selected. Returns the selected media ID.
 *
 * Deletion is deliberately absent here — it belongs in the Media Library
 * admin, not the picker.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import type { MediaItem } from '@/lib/api';
import { fetchMedia, importMediaFromUrl, uploadMedia } from '@/lib/api';
import { Icon } from './BlockIcon';

interface MediaPickerProps {
  isOpen: boolean;
  onClose: () => void;
  onSelect: (mediaId: number) => void;
  mediaUrl: string;
}

type Tab = 'library' | 'upload' | 'url';

function formatSize(bytes: number): string {
  if (bytes < 1024) {
    return `${bytes} B`;
  }
  if (bytes < 1024 * 1024) {
    return `${Math.round(bytes / 1024)} KB`;
  }
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function formatDimensions(item: MediaItem): string | null {
  if (item.width && item.height) {
    return `${item.width} × ${item.height}`;
  }
  return null;
}

export function MediaPicker({
  isOpen,
  onClose,
  onSelect,
  mediaUrl,
}: MediaPickerProps) {
  const [media, setMedia] = useState<MediaItem[]>([]);
  const [search, setSearch] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [selected, setSelected] = useState<MediaItem | null>(null);
  const [tab, setTab] = useState<Tab>('library');
  const [uploading, setUploading] = useState(false);
  const [externalUrl, setExternalUrl] = useState('');
  const [externalAlt, setExternalAlt] = useState('');
  const [dragOver, setDragOver] = useState(false);
  const searchRef = useRef<string>(search);
  const searchTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);

  useEffect(() => {
    return () => {
      if (searchTimerRef.current) {
        clearTimeout(searchTimerRef.current);
      }
    };
  }, []);

  const loadMedia = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const items = await fetchMedia(mediaUrl, searchRef.current || undefined);
      setMedia(items);
    } catch (err: any) {
      setError(err.message ?? 'Failed to load media.');
    } finally {
      setLoading(false);
    }
  }, [mediaUrl]);

  useEffect(() => {
    if (!isOpen) return;
    searchRef.current = '';
    setSearch('');
    setSelected(null);
    setError(null);
    setTab('library');
    loadMedia();
  }, [isOpen, loadMedia]);

  const handleSearchChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    searchRef.current = e.target.value;
    setSearch(e.target.value);
    // Debounce search.
    if (searchTimerRef.current) {
      clearTimeout(searchTimerRef.current);
    }
    searchTimerRef.current = setTimeout(() => {
      loadMedia();
    }, 300);
  };

  const insertSelected = useCallback(() => {
    if (!selected) return;
    onSelect(selected.id);
    onClose();
  }, [selected, onSelect, onClose]);

  const handleFileUpload = useCallback(
    async (file: File) => {
      setError(null);
      setUploading(true);
      try {
        const item = await uploadMedia(mediaUrl, file);
        // Clear the search so the new image is visible in the grid.
        searchRef.current = '';
        setSearch('');
        setMedia((prev) => [item, ...prev]);
        setSelected(item);
        setTab('library');
      } catch (err: any) {
        setError(err.message ?? 'Upload failed.');
      } finally {
        setUploading(false);
        if (fileInputRef.current) {
          fileInputRef.current.value = '';
        }
      }
    },
    [mediaUrl],
  );

  const handleAddExternalUrl = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!externalUrl.trim()) return;
    setError(null);
    setUploading(true);
    try {
      const item = await importMediaFromUrl(
        mediaUrl,
        externalUrl.trim(),
        externalAlt.trim() || undefined,
      );
      searchRef.current = '';
      setSearch('');
      setMedia((prev) => [item, ...prev]);
      setSelected(item);
      setExternalUrl('');
      setExternalAlt('');
      setTab('library');
    } catch (err: any) {
      setError(err.message ?? 'Could not add URL.');
    } finally {
      setUploading(false);
    }
  };

  if (!isOpen) {
    return null;
  }

  const dimensions = selected ? formatDimensions(selected) : null;

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 backdrop-blur-xs p-4">
      <div className="fixed inset-0" onClick={onClose} />
      <div className="relative w-full max-w-4xl h-[82vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        {/* Header */}
        <div className="flex items-center justify-between px-6 py-4 border-b border-slate-200">
          <div className="flex items-center gap-3">
            <div className="w-8 h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center">
              <Icon name="image" className="w-4 h-4" />
            </div>
            <div>
              <h2 className="text-base font-semibold text-slate-900">
                Select or Upload Media
              </h2>
              <p className="text-xs text-slate-500">
                Choose from your CMS library, upload a local image, or paste a URL
              </p>
            </div>
          </div>
          <button
            type="button"
            onClick={onClose}
            className="p-2 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100"
            aria-label="Close"
          >
            <Icon name="x" className="w-4 h-4" />
          </button>
        </div>

        {/* Tabs */}
        <div className="flex items-center justify-between px-6 pt-3 border-b border-slate-200 bg-slate-50/70">
          <div className="flex items-center gap-1">
            {(
              [
                { id: 'library', label: `Media Library (${media.length})` },
                { id: 'upload', label: 'Upload Image' },
                { id: 'url', label: 'Insert from URL' },
              ] as const
            ).map((t) => (
              <button
                key={t.id}
                type="button"
                onClick={() => setTab(t.id)}
                className={`px-3.5 py-2 text-xs font-medium rounded-t-lg border-b-2 transition-colors ${
                  tab === t.id
                    ? 'border-blue-600 text-blue-600 bg-white'
                    : 'border-transparent text-slate-600 hover:text-slate-900'
                }`}
              >
                {t.label}
              </button>
            ))}
          </div>

          {tab === 'library' && (
            <div className="relative pb-2">
              <span className="absolute left-2.5 top-2 text-slate-400">
                <Icon name="search" className="w-3.5 h-3.5" />
              </span>
              <input
                type="text"
                value={search}
                onChange={handleSearchChange}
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
          {tab === 'library' && (
            <>
              <div className="flex-1 overflow-y-auto p-5">
                {loading ? (
                  <div className="h-full flex items-center justify-center text-slate-400 gap-2 text-sm">
                    <span className="w-4 h-4 rounded-full border-2 border-slate-300 border-t-blue-600 animate-spin" />
                    Loading media...
                  </div>
                ) : media.length === 0 ? (
                  <div className="h-full flex flex-col items-center justify-center text-slate-400 gap-2">
                    <Icon name="image" className="w-10 h-10 opacity-40" />
                    <p className="text-sm font-medium text-slate-600">
                      No media files found
                    </p>
                    <button
                      type="button"
                      onClick={() => setTab('upload')}
                      className="mt-1 px-3 py-1.5 text-xs font-medium bg-slate-900 text-white rounded-lg hover:bg-slate-800"
                    >
                      Upload your first image
                    </button>
                  </div>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3.5">
                    {media.map((item) => {
                      const isSel = selected?.id === item.id;
                      return (
                        <button
                          key={item.id}
                          type="button"
                          onClick={() => setSelected(item)}
                          onDoubleClick={() => {
                            onSelect(item.id);
                            onClose();
                          }}
                          className={`group relative rounded-xl overflow-hidden border text-left transition-all ${
                            isSel
                              ? 'border-blue-600 ring-2 ring-blue-600/25 shadow-md'
                              : 'border-slate-200 hover:border-slate-400'
                          }`}
                        >
                          <div className="aspect-[4/3] bg-slate-100 overflow-hidden">
                            {item.url ? (
                              <img
                                src={item.url}
                                alt={item.alt_text ?? item.title ?? item.original_name ?? 'Image'}
                                className="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                              />
                            ) : (
                              <div className="w-full h-full flex items-center justify-center">
                                <span className="text-[10px] text-slate-400">No preview</span>
                              </div>
                            )}
                          </div>
                          {isSel && (
                            <div className="absolute top-2 right-2 w-6 h-6 rounded-full bg-blue-600 text-white flex items-center justify-center shadow">
                              <Icon name="check" className="w-3.5 h-3.5" />
                            </div>
                          )}
                          <div className="px-2.5 py-2 bg-white">
                            <p className="text-[11px] font-medium text-slate-800 truncate">
                              {item.original_name ?? item.title ?? `Image #${item.id}`}
                            </p>
                            <p className="text-[10px] text-slate-400 truncate">
                              {item.alt_text || item.title || 'No alt text'}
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
                      {selected.url ? (
                        <img
                          src={selected.url}
                          alt={selected.alt_text ?? selected.title ?? selected.original_name ?? 'Image'}
                          className="w-full h-full object-cover"
                        />
                      ) : (
                        <div className="w-full h-full flex items-center justify-center">
                          <span className="text-[10px] text-slate-400">No preview</span>
                        </div>
                      )}
                    </div>
                    <div>
                      <p className="text-xs font-semibold text-slate-900 break-all">
                        {selected.original_name ?? selected.title ?? `Image #${selected.id}`}
                      </p>
                      <p className="text-[11px] text-slate-500 mt-0.5">
                        {selected.mime_type ?? 'Image'}
                        {selected.size > 0 ? ` • ${formatSize(selected.size)}` : ''}
                        {dimensions ? ` • ${dimensions}` : ''}
                      </p>
                    </div>
                    <div>
                      <label className="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                        Alt Text
                      </label>
                      <p className="text-xs text-slate-700 bg-white p-2 rounded border border-slate-200">
                        {selected.alt_text || '—'}
                      </p>
                    </div>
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
                    onClick={insertSelected}
                    className="w-full py-2 px-3 rounded-lg text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed transition-colors"
                  >
                    Insert Selected Image
                  </button>
                </div>
              </div>
            </>
          )}

          {tab === 'upload' && (
            <div className="flex-1 flex items-center justify-center p-8">
              <div
                onDragOver={(e) => {
                  e.preventDefault();
                  setDragOver(true);
                }}
                onDragLeave={() => setDragOver(false)}
                onDrop={(e) => {
                  e.preventDefault();
                  setDragOver(false);
                  const f = e.dataTransfer.files?.[0];
                  if (f) handleFileUpload(f);
                }}
                className={`w-full max-w-lg border-2 border-dashed rounded-2xl p-10 text-center transition-colors ${
                  dragOver
                    ? 'border-blue-500 bg-blue-50/30'
                    : 'border-slate-300 bg-slate-50/70 hover:border-blue-500 hover:bg-blue-50/30'
                }`}
              >
                <div className="w-12 h-12 rounded-xl bg-blue-600/10 text-blue-600 flex items-center justify-center mx-auto mb-3">
                  {uploading ? (
                    <span className="w-6 h-6 rounded-full border-2 border-blue-200 border-t-blue-600 animate-spin" />
                  ) : (
                    <Icon name="upload" className="w-6 h-6" />
                  )}
                </div>
                <p className="text-sm font-semibold text-slate-900">
                  {uploading ? 'Uploading to Media Library...' : 'Drop an image here or browse'}
                </p>
                <p className="text-xs text-slate-500 mt-1">
                  Supports JPG, PNG, WebP and GIF up to 10 MB
                </p>
                <input
                  ref={fileInputRef}
                  type="file"
                  accept="image/jpeg,image/png,image/webp,image/gif"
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

          {tab === 'url' && (
            <div className="flex-1 flex items-center justify-center p-8">
              <form
                onSubmit={handleAddExternalUrl}
                className="w-full max-w-md space-y-4 bg-slate-50 p-6 rounded-2xl border border-slate-200"
              >
                <div className="flex items-center gap-2 text-slate-900 font-semibold text-sm">
                  <Icon name="link" className="w-4 h-4 text-blue-600" /> Add Image from External URL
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
                    Alt Text (Accessibility &amp; SEO)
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
                  {uploading ? 'Saving...' : 'Add to Media Library'}
                </button>
              </form>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
