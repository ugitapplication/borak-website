"use client";

import { useCallback, useEffect, useRef, useState, type CSSProperties } from "react";
import { Bold, Italic, Underline, Strikethrough, Link2, Link2Off, List, ListOrdered, RemoveFormatting } from "lucide-react";

type EditableProps = {
  value: string;
  onChange: (value: string) => void;
  editable?: boolean;
  as?: "div" | "span" | "p" | "h1" | "h2" | "h3" | "h4" | "h5" | "h6" | "li";
  className?: string;
  style?: CSSProperties;
  placeholder?: string;
  plain?: boolean;
  toolbar?: boolean;
  coalesceKey?: string;
};

function ToolButton({
  onClick,
  active,
  label,
  children,
}: {
  onClick: () => void;
  active?: boolean;
  label: string;
  children: React.ReactNode;
}) {
  return (
    <button
      type="button"
      title={label}
      aria-label={label}
      onMouseDown={(e) => {
        e.preventDefault();
        e.stopPropagation();
      }}
      onClick={(e) => {
        e.preventDefault();
        e.stopPropagation();
        onClick();
      }}
      className={`grid h-7 w-7 place-items-center rounded-md text-[13px] transition ${
        active ? "bg-accent text-[#16181c]" : "text-[#c7ccd4] hover:bg-[#2b313b] hover:text-white"
      }`}
    >
      {children}
    </button>
  );
}

export default function Editable({
  value,
  onChange,
  editable,
  as = "div",
  className,
  style,
  placeholder,
  plain,
  toolbar = true,
}: EditableProps) {
  const ref = useRef<HTMLElement | null>(null);
  const [focused, setFocused] = useState(false);
  const [linkOpen, setLinkOpen] = useState(false);
  const [linkValue, setLinkValue] = useState("");
  const savedRange = useRef<Range | null>(null);
  const Tag = as as any;

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    if (document.activeElement === el) return;
    if (el.innerHTML !== (value ?? "")) el.innerHTML = value ?? "";
  }, [value]);

  useEffect(() => {
    const el = ref.current;
    if (el) el.innerHTML = value ?? "";
  }, []); // eslint-disable-line react-hooks/exhaustive-deps

  const emit = useCallback(() => {
    const el = ref.current;
    if (!el) return;
    onChange(plain ? (el.textContent ?? "") : el.innerHTML);
  }, [onChange, plain]);

  if (!editable) {
    return <Tag className={className} style={style} dangerouslySetInnerHTML={{ __html: value ?? "" }} />;
  }

  const exec = (command: string, arg?: string) => {
    ref.current?.focus();
    document.execCommand(command, false, arg);
    emit();
  };

  const saveSelection = () => {
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0) savedRange.current = sel.getRangeAt(0).cloneRange();
  };

  const restoreSelection = () => {
    const sel = window.getSelection();
    if (sel && savedRange.current) {
      sel.removeAllRanges();
      sel.addRange(savedRange.current);
    }
  };

  return (
    <span className="relative block">
      {focused && toolbar && !plain && (
        <span
          className="absolute -top-11 left-0 z-40 flex items-center gap-0.5 rounded-xl border border-[#2b313b] bg-[#171a1f] p-1 shadow-[0_16px_40px_rgba(0,0,0,0.45)]"
          contentEditable={false}
        >
          <ToolButton label="Bold" onClick={() => exec("bold")}>
            <Bold size={14} />
          </ToolButton>
          <ToolButton label="Italic" onClick={() => exec("italic")}>
            <Italic size={14} />
          </ToolButton>
          <ToolButton label="Underline" onClick={() => exec("underline")}>
            <Underline size={14} />
          </ToolButton>
          <ToolButton label="Strikethrough" onClick={() => exec("strikeThrough")}>
            <Strikethrough size={14} />
          </ToolButton>
          <span className="mx-1 h-5 w-px bg-[#2b313b]" />
          <ToolButton
            label="Link"
            active={linkOpen}
            onClick={() => {
              saveSelection();
              const sel = window.getSelection()?.toString() ?? "";
              setLinkValue(sel.startsWith("http") ? sel : "");
              setLinkOpen((v) => !v);
            }}
          >
            <Link2 size={14} />
          </ToolButton>
          <ToolButton label="Remove link" onClick={() => exec("unlink")}>
            <Link2Off size={14} />
          </ToolButton>
          <span className="mx-1 h-5 w-px bg-[#2b313b]" />
          <ToolButton label="Bulleted list" onClick={() => exec("insertUnorderedList")}>
            <List size={14} />
          </ToolButton>
          <ToolButton label="Numbered list" onClick={() => exec("insertOrderedList")}>
            <ListOrdered size={14} />
          </ToolButton>
          <ToolButton label="Clear formatting" onClick={() => exec("removeFormat")}>
            <RemoveFormatting size={14} />
          </ToolButton>
          {linkOpen && (
            <span className="ml-1 flex items-center gap-1 rounded-lg bg-[#0f1116] px-2 py-1" contentEditable={false}>
              <input
                autoFocus
                value={linkValue}
                placeholder="https://…"
                onChange={(e) => setLinkValue(e.target.value)}
                onKeyDown={(e) => {
                  e.stopPropagation();
                  if (e.key === "Enter") {
                    restoreSelection();
                    exec("createLink", linkValue || "#");
                    setLinkOpen(false);
                  }
                  if (e.key === "Escape") setLinkOpen(false);
                }}
                className="w-40 bg-transparent text-xs text-white outline-none placeholder:text-[#6b7686]"
              />
              <button
                type="button"
                onMouseDown={(e) => e.preventDefault()}
                onClick={() => {
                  restoreSelection();
                  exec("createLink", linkValue || "#");
                  setLinkOpen(false);
                }}
                className="rounded-md bg-accent px-2 py-0.5 text-[11px] font-semibold text-[#16181c]"
              >
                Apply
              </button>
            </span>
          )}
        </span>
      )}
      <Tag
        ref={ref as any}
        className={`${className ?? ""} outline-none`}
        style={style}
        contentEditable
        suppressContentEditableWarning
        spellCheck={false}
        data-placeholder={placeholder}
        onFocus={() => setFocused(true)}
        onBlur={() => {
          setFocused(false);
          setLinkOpen(false);
          emit();
        }}
        onInput={emit}
        onMouseUp={saveSelection}
        onKeyUp={saveSelection}
        onKeyDown={(e: React.KeyboardEvent) => {
          e.stopPropagation();
          if (plain && e.key === "Enter") {
            e.preventDefault();
            (e.target as HTMLElement).blur();
          }
          if (e.key === "Escape") (e.target as HTMLElement).blur();
        }}
        onClick={(e: React.MouseEvent) => e.stopPropagation()}
      />
    </span>
  );
}
