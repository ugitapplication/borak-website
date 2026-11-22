/**
 * Individual property field editor. Renders the appropriate input control
 * based on the field type and updates the block config via onChange.
 *
 * For `media` fields, opens the MediaPicker modal so users can select
 * existing authorized Media Library images instead of typing raw IDs.
 */

import { useCallback, useEffect, useRef, useState } from 'react';
import type { PropertyField } from '@/types/document';
import { MediaPicker } from '../MediaPicker';
import { fetchEntities, type EntitySearchResult } from '@/lib/api';

interface PropertyFieldEditorProps {
  field: PropertyField;
  value: unknown;
  onChange: (key: string, value: unknown) => void;
  mediaUrl?: string;
  entitiesUrl?: string;
}

export function PropertyFieldEditor({
  field,
  value,
  onChange,
  mediaUrl,
  entitiesUrl,
}: PropertyFieldEditorProps) {
  const [isInvalid, setIsInvalid] = useState(false);
  const [mediaPickerOpen, setMediaPickerOpen] = useState(false);

  // Entity picker state (only used when field.type === 'entity').
  const [entityQuery, setEntityQuery] = useState('');
  const [entityResults, setEntityResults] = useState<EntitySearchResult[]>([]);
  const [entityLoading, setEntityLoading] = useState(false);
  const [entityError, setEntityError] = useState<string | null>(null);
  const [entityOpen, setEntityOpen] = useState(false);
  const entitySearchTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);

  const loadEntities = useCallback(
    async (query: string) => {
      if (!entitiesUrl || !field.entityType) {
        return;
      }
      setEntityLoading(true);
      setEntityError(null);
      try {
        const items = await fetchEntities(entitiesUrl, field.entityType, query || undefined);
        setEntityResults(items);
      } catch (err) {
        setEntityError(err instanceof Error ? err.message : 'Failed to search.');
      } finally {
        setEntityLoading(false);
      }
    },
    [entitiesUrl, field.entityType]
  );

  // Load the first page of searchable records when an entity field mounts,
  // so already-selected ids can show their labels when possible.
  useEffect(() => {
    if (field.type !== 'entity') {
      return;
    }
    loadEntities('');
    return () => {
      if (entitySearchTimerRef.current) {
        clearTimeout(entitySearchTimerRef.current);
      }
    };
  }, [field.type, loadEntities]);

  const handleEntitySearchChange = (query: string) => {
    setEntityQuery(query);
    if (entitySearchTimerRef.current) {
      clearTimeout(entitySearchTimerRef.current);
    }
    entitySearchTimerRef.current = setTimeout(() => {
      loadEntities(query);
    }, 300);
  };

  const handleChange = (nextValue: unknown) => {
    // Basic type validation: never silently convert invalid values.
    let validated = nextValue;

    switch (field.type) {
      case 'number':
        if (nextValue === '' || nextValue === null) {
          validated = null;
        } else {
          const n = Number(nextValue);
          if (!Number.isFinite(n)) {
            setIsInvalid(true);
            return;
          }
          if (field.min !== undefined && n < field.min) {
            setIsInvalid(true);
            return;
          }
          if (field.max !== undefined && n > field.max) {
            setIsInvalid(true);
            return;
          }
          validated = n;
        }
        setIsInvalid(false);
        break;
      case 'text':
      case 'textarea':
        if (typeof nextValue !== 'string') {
          setIsInvalid(true);
          return;
        }
        if (field.maxLength !== undefined && nextValue.length > field.maxLength) {
          setIsInvalid(true);
          return;
        }
        if (field.required && nextValue.trim() === '') {
          setIsInvalid(true);
          return;
        }
        validated = nextValue;
        setIsInvalid(false);
        break;
      case 'toggle':
        validated = !!nextValue;
        setIsInvalid(false);
        break;
      case 'select':
        // Compare as strings: option values may be numbers while the
        // incoming value (e.g. from a <select>) is always a string.
        // Preserve the option's original value type on store.
        if (
          field.options &&
          !field.options.some((o) => String(o.value) === String(nextValue))
        ) {
          setIsInvalid(true);
          return;
        }
        validated =
          field.options?.find((o) => String(o.value) === String(nextValue))
            ?.value ?? nextValue;
        setIsInvalid(false);
        break;
      case 'entity': {
        if (field.multiple) {
          if (!Array.isArray(nextValue)) {
            setIsInvalid(true);
            return;
          }
          const ids = [
            ...new Set(
              nextValue.filter(
                (v): v is number => typeof v === 'number' && Number.isFinite(v)
              )
            ),
          ];
          if (field.max !== undefined && ids.length > field.max) {
            setIsInvalid(true);
            return;
          }
          if (field.required && ids.length === 0) {
            setIsInvalid(true);
            return;
          }
          validated = ids;
        } else {
          if (nextValue === '' || nextValue === null || nextValue === undefined) {
            if (field.required) {
              setIsInvalid(true);
              return;
            }
            validated = null;
          } else {
            const n = Number(nextValue);
            if (!Number.isFinite(n)) {
              setIsInvalid(true);
              return;
            }
            validated = n;
          }
        }
        setIsInvalid(false);
        break;
      }
      case 'media':
        if (nextValue === '' || nextValue === null) {
          validated = null;
        } else {
          const n = Number(nextValue);
          if (!Number.isFinite(n) || n < 1) {
            setIsInvalid(true);
            return;
          }
          validated = n;
        }
        setIsInvalid(false);
        break;
      default:
        validated = nextValue;
        setIsInvalid(false);
    }

    onChange(field.key, validated);
  };

  const currentValue =
    value === null || value === undefined ? '' : String(value);

  const isRequired = field.required ? ' (required)' : '';

  const handleMediaSelect = (mediaId: number) => {
    handleChange(mediaId);
    setMediaPickerOpen(false);
  };

  // Entity picker helpers: the stored value is an id (single) or an array
  // of ids (multiple). Labels come from the current search results; an id
  // outside the loaded page falls back to a plain "#id" label.
  const selectedEntityIds: number[] =
    field.type === 'entity'
      ? field.multiple
        ? Array.isArray(value)
          ? value.filter((v): v is number => typeof v === 'number')
          : []
        : typeof value === 'number'
          ? [value]
          : []
      : [];

  const entityLabelFor = (id: number): string => {
    const hit = entityResults.find((r) => r.id === id);
    if (hit) {
      return hit.label;
    }
    return `${field.entityType === 'person' ? 'Person' : 'Project'} #${id}`;
  };

  const handleEntityPick = (id: number) => {
    if (field.multiple) {
      if (selectedEntityIds.includes(id)) {
        return;
      }
      if (field.max !== undefined && selectedEntityIds.length >= field.max) {
        return;
      }
      handleChange([...selectedEntityIds, id]);
    } else {
      handleChange(id);
      setEntityOpen(false);
    }
  };

  const handleEntityRemove = (id: number) => {
    if (field.multiple) {
      handleChange(selectedEntityIds.filter((v) => v !== id));
    } else {
      handleChange(null);
    }
  };

  return (
    <div className="space-y-1">
      <label
        className="text-xs font-medium text-gray-600 block"
        title={field.description}
      >
        {field.label}{isRequired}
        {field.description && (
          <span className="text-[10px] text-gray-400 font-normal ml-1">
            {field.description}
          </span>
        )}
      </label>
      <div className="relative">
        {field.type === 'toggle' ? (
          <button
            type="button"
            role="switch"
            aria-checked={value === true}
            className={`relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 ${
              value === true
                ? 'bg-blue-600 border-blue-600'
                : 'bg-gray-200 border-gray-300'
            }`}
            onClick={() => handleChange(!value)}
            onKeyDown={(e) => {
              if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                handleChange(!value);
              }
            }}
          >
            <span
              className={`block h-3 w-3 rounded-full bg-white shadow ring-0 transition-transform ${
                value === true ? 'translate-x-6' : 'translate-x-1'
              }`}
            />
          </button>
        ) : field.type === 'select' ? (
          <select
            value={String(currentValue)}
            className="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none disabled:bg-gray-50"
            onChange={(e) => {
              const selected = field.options?.find(
                (o) => String(o.value) === e.target.value
              );
              handleChange(selected ? selected.value : e.target.value);
            }}
          >
            <option value="" disabled>
              Select…
            </option>
            {field.options?.map((option) => (
              <option
                key={String(option.value)}
                value={String(option.value)}
              >
                {option.label}
              </option>
            ))}
          </select>
        ) : field.type === 'textarea' ? (
          <textarea
            value={currentValue}
            className="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none disabled:bg-gray-50"
            rows={field.rows ?? 3}
            onChange={(e) => handleChange(e.target.value)}
          />
        ) : field.type === 'media' ? (
          <div className="flex items-center gap-2">
            <input
              type="number"
              value={currentValue}
              className="flex-1 px-2 py-1.5 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 outline-none disabled:bg-gray-50 ${
                isInvalid
                  ? 'border-red-500 focus:ring-red-500 focus:border-red-500'
                  : 'border-gray-300 focus:ring-blue-500 focus:border-blue-500'
              }"
              placeholder={field.placeholder}
              onChange={(e) => handleChange(e.target.value)}
              onBlur={() => setIsInvalid(false)}
            />
            <button
              type="button"
              onClick={() => setMediaPickerOpen(true)}
              disabled={!mediaUrl}
              className={`px-2.5 py-1.5 text-xs border rounded-md ${
                mediaUrl
                  ? 'bg-white border-gray-300 text-gray-700 hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed'
                  : 'bg-gray-100 border-gray-200 text-gray-400'
              }`}
              title="Select from Media Library"
            >
              Pick
            </button>
          </div>
        ) : field.type === 'entity' ? (
          <div className="space-y-1.5">
            <div className="flex flex-wrap gap-1">
              {selectedEntityIds.map((id) => (
                <span
                  key={id}
                  className="inline-flex items-center gap-1 px-2 py-0.5 text-[11px] bg-blue-50 border border-blue-200 text-blue-800 rounded-full"
                >
                  {entityLabelFor(id)}
                  <button
                    type="button"
                    onClick={() => handleEntityRemove(id)}
                    aria-label={`Remove ${entityLabelFor(id)}`}
                    className="text-blue-500 hover:text-blue-800"
                  >
                    ×
                  </button>
                </span>
              ))}
              {selectedEntityIds.length === 0 && (
                <span className="text-[11px] text-gray-400">None selected.</span>
              )}
            </div>
            {entitiesUrl ? (
              <>
                <input
                  type="text"
                  value={entityQuery}
                  placeholder={`Search ${field.entityType === 'person' ? 'people' : 'projects'}…`}
                  onChange={(e) => handleEntitySearchChange(e.target.value)}
                  onFocus={() => setEntityOpen(true)}
                  className="w-full px-2 py-1.5 text-xs border border-gray-300 rounded-md bg-white focus:ring-1 focus:ring-blue-500 focus:border-blue-500 outline-none disabled:bg-gray-50"
                />
                {entityOpen && (
                  <div className="border border-gray-200 rounded-md bg-white max-h-40 overflow-y-auto">
                    {entityLoading && (
                      <p className="px-2 py-1.5 text-[11px] text-gray-400">
                        Searching…
                      </p>
                    )}
                    {entityError && (
                      <p className="px-2 py-1.5 text-[11px] text-red-600">
                        {entityError}
                      </p>
                    )}
                    {!entityLoading &&
                      !entityError &&
                      entityResults.length === 0 && (
                        <p className="px-2 py-1.5 text-[11px] text-gray-400">
                          No results.
                        </p>
                      )}
                    {entityResults
                      .filter((r) =>
                        field.multiple ? !selectedEntityIds.includes(r.id) : true
                      )
                      .map((r) => (
                        <button
                          key={r.id}
                          type="button"
                          onClick={() => handleEntityPick(r.id)}
                          className="w-full text-left px-2 py-1.5 hover:bg-gray-50"
                        >
                          <span className="block text-xs text-gray-900">
                            {r.label}
                          </span>
                          {r.subtitle && (
                            <span className="block text-[10px] text-gray-400 truncate">
                              {r.subtitle}
                            </span>
                          )}
                        </button>
                      ))}
                  </div>
                )}
              </>
            ) : (
              <p className="text-[10px] text-gray-400">
                Entity search is unavailable — no entities URL is configured.
              </p>
            )}
          </div>
        ) : (
          <input
            type={
              field.type === 'number' ? 'number' : 'text'
            }
            value={currentValue}
            className={`w-full px-2 py-1.5 text-xs border rounded-md bg-white focus:ring-1 outline-none disabled:bg-gray-50 ${
              isInvalid
                ? 'border-red-500 focus:ring-red-500 focus:border-red-500'
                : 'border-gray-300 focus:ring-blue-500 focus:border-blue-500'
            }`}
            placeholder={field.placeholder}
            onChange={(e) => handleChange(e.target.value)}
            onBlur={() => setIsInvalid(false)}
          />
        )}
      </div>
      {isInvalid && (
        <p className="text-[10px] text-red-600">
          Invalid value for {field.label}.
        </p>
      )}
      {field.type === 'media' && mediaUrl && (
        <MediaPicker
          isOpen={mediaPickerOpen}
          onClose={() => setMediaPickerOpen(false)}
          onSelect={handleMediaSelect}
          mediaUrl={mediaUrl}
        />
      )}
    </div>
  );
}
