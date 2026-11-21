/**
 * MediaPicker — modal dialog for selecting existing Media Library images.
 *
 * Fetches authorized public image media from the Visual Editor media API
 * and lets the user pick one. Returns the selected media ID. Reuses the
 * existing Media Library — no new storage or upload infrastructure.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import type { MediaItem } from '@/lib/api';
import { fetchMedia } from '@/lib/api';

interface MediaPickerProps {
  isOpen: boolean;
  onClose: () => void;
  onSelect: (mediaId: number) => void;
  mediaUrl: string;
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
  const searchRef = useRef<string>(search);
  const searchTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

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

  if (!isOpen) {
    return null;
  }

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center">
      <div className="fixed inset-0 bg-black/40 backdrop-blur-sm" onClick={onClose} />
      <div className="relative bg-white w-full max-w-2xl max-h-[90vh] rounded-lg shadow-2xl border border-gray-200 flex flex-col">
        <div className="px-4 py-3 border-b border-gray-200 flex items-center justify-between">
          <h2 className="text-sm font-semibold text-gray-900">Select Image</h2>
          <button
            type="button"
            className="text-xs text-gray-500 hover:text-gray-900"
            onClick={onClose}
          >
            Cancel
          </button>
        </div>

        <div className="px-4 py-3 border-b border-gray-100">
          <div className="relative">
            <input
              type="text"
              value={search}
              placeholder="Search images…"
              onChange={handleSearchChange}
              className="w-full px-3 py-2 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none"
            />
            {loading && (
              <span className="absolute right-3 top-3 text-[10px] text-gray-400">
                Loading…
              </span>
            )}
          </div>
          {error && (
            <p className="mt-2 text-[10px] text-red-600">{error}</p>
          )}
        </div>

        <div className="flex-1 overflow-y-auto p-4">
          {media.length === 0 && !loading && !error && (
            <div className="h-full flex flex-col items-center justify-center text-center text-gray-400 text-sm">
              No images found.
            </div>
          )}
          {media.length > 0 && (
            <div className="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
              {media.map((item) => (
                <button
                  key={item.id}
                  type="button"
                  onClick={() => {
                    onSelect(item.id);
                    onClose();
                  }}
                  className="flex flex-col items-center justify-center aspect-square border border-gray-200 rounded-md bg-gray-50 hover:border-blue-300 hover:bg-blue-50 transition-colors p-1"
                >
                  {item.url ? (
                    <img
                      src={item.url}
                      alt={item.title ?? item.original_name ?? 'Image'}
                      className="w-full h-full object-cover rounded-sm"
                    />
                  ) : (
                    <div className="w-full h-full flex items-center justify-center bg-gray-100 rounded-sm">
                      <span className="text-[10px] text-gray-400">No preview</span>
                    </div>
                  )}
                  <span
                    className="mt-1.5 text-[10px] text-gray-600 truncate w-full text-center"
                    title={item.title ?? item.original_name ?? ''}
                  >
                    {item.title ?? item.original_name ?? `Image #${item.id}`}
                  </span>
                </button>
              ))}
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
