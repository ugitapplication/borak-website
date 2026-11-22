"use client";

import React, { useEffect, useRef, useState } from "react";
import {
  Bold,
  Italic,
  Underline,
  Strikethrough,
  Link2,
  List,
  ListOrdered,
  Highlighter,
  RemoveFormatting,
} from "lucide-react";

interface EditableTextProps {
  value: string;
  onChange: (next: string) => void;
  editable: boolean;
  rich?: boolean;
  tag?: "div" | "p" | "span" | "h1" | "h2" | "h3" | "h4" | "h5" | "h6";
  className?: string;
  style?: React.CSSProperties;
  placeholder?: string;
}

export function EditableText({
  value,
  onChange,
  editable,
  rich = false,
  tag = "div",
  className = "",
  style,
  placeholder = "Click to edit...",
}: EditableTextProps) {
  const ref = useRef<HTMLElement | null>(null);
  const [focused, setFocused] = useState(false);

  useEffect(() => {
    const el = ref.current;
    if (!el) return;
    if (document.activeElement === el) return;
    if (rich) {
      if (el.innerHTML !== value) el.innerHTML = value || "";
    } else {
      if (el.textContent !== value) el.textContent = value || "";
    }
  }, [value, rich]);

  const exec = (cmd: string, arg?: string) => {
    document.execCommand(cmd, false, arg);
    if (ref.current) {
      onChange(rich ? ref.current.innerHTML : ref.current.textContent || "");
    }
  };

  const handleLink = () => {
    const url = window.prompt("Enter link URL (https://... or #anchor):", "https://");
    if (url) {
      exec("createLink", url);
    }
  };

  if (!editable) {
    const Tag = tag;
    if (rich) {
      return (
        <Tag
          className={`cms-prose ${className}`}
          style={style}
          dangerouslySetInnerHTML={{ __html: value || "" }}
        />
      );
    }
    return (
      <Tag className={className} style={style}>
        {value}
      </Tag>
    );
  }

  const Tag = tag;

  return (
    <div className="relative group/editable">
      {rich && focused && (
        <div
          onMouseDown={(e) => e.preventDefault()}
          className="absolute -top-11 left-0 z-40 flex items-center gap-0.5 rounded-lg border border-slate-200 bg-white px-1.5 py-1 shadow-lg text-slate-700"
        >
          <button
            type="button"
            title="Bold"
            onClick={() => exec("bold")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Bold className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Italic"
            onClick={() => exec("italic")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Italic className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Underline"
            onClick={() => exec("underline")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Underline className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Strikethrough"
            onClick={() => exec("strikeThrough")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Strikethrough className="w-3.5 h-3.5" />
          </button>
          <div className="w-px h-4 bg-slate-200 mx-0.5" />
          <button
            type="button"
            title="Insert Link"
            onClick={handleLink}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Link2 className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Highlight"
            onClick={() => exec("hiliteColor", "#FEF08A")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <Highlighter className="w-3.5 h-3.5" />
          </button>
          <div className="w-px h-4 bg-slate-200 mx-0.5" />
          <button
            type="button"
            title="Bullet List"
            onClick={() => exec("insertUnorderedList")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <List className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Numbered List"
            onClick={() => exec("insertOrderedList")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <ListOrdered className="w-3.5 h-3.5" />
          </button>
          <button
            type="button"
            title="Clear Formatting"
            onClick={() => exec("removeFormat")}
            className="p-1.5 rounded hover:bg-slate-100 hover:text-slate-950"
          >
            <RemoveFormatting className="w-3.5 h-3.5" />
          </button>
        </div>
      )}
      <Tag
        ref={ref as React.RefObject<never>}
        contentEditable
        suppressContentEditableWarning
        data-placeholder={placeholder}
        onFocus={() => setFocused(true)}
        onBlur={(e) => {
          setFocused(false);
          const next = rich ? e.currentTarget.innerHTML : e.currentTarget.textContent || "";
          if (next !== value) onChange(next);
        }}
        onInput={(e) => {
          const next = rich ? e.currentTarget.innerHTML : e.currentTarget.textContent || "";
          onChange(next);
        }}
        className={`cms-prose cursor-text rounded transition-shadow ${
          focused ? "ring-1 ring-blue-500/40 bg-blue-50/10" : ""
        } ${className}`}
        style={style}
        {...(rich
          ? { dangerouslySetInnerHTML: { __html: value || "" } }
          : { children: value })}
      />
    </div>
  );
}
