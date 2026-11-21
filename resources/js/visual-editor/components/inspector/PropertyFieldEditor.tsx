/**
 * Individual property field editor. Renders the appropriate input control
 * based on the field type and updates the block config via onChange.
 *
 * For `media` fields, opens the MediaPicker modal so users can select
 * existing authorized Media Library images instead of typing raw IDs.
 */

import { useState } from 'react';
import type { PropertyField } from '@/types/document';
import { MediaPicker } from '../MediaPicker';

interface PropertyFieldEditorProps {
  field: PropertyField;
  value: unknown;
  onChange: (key: string, value: unknown) => void;
  mediaUrl?: string;
}

export function PropertyFieldEditor({
  field,
  value,
  onChange,
  mediaUrl,
}: PropertyFieldEditorProps) {
  const [isInvalid, setIsInvalid] = useState(false);
  const [mediaPickerOpen, setMediaPickerOpen] = useState(false);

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
        if (
          field.options &&
          !field.options.some((o) => o.value === nextValue)
        ) {
          setIsInvalid(true);
          return;
        }
        validated = nextValue;
        setIsInvalid(false);
        break;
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
                (o) => o.value === e.target.value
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
