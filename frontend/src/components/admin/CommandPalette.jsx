"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { dict } from "@/lib/dictionary";
import { Icon } from "./ui";

export default function CommandPalette({ items, locale }) {
  const d = dict(locale);
  const router = useRouter();
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");
  const [active, setActive] = useState(0);
  const inputRef = useRef(null);
  const listRef = useRef(null);

  const filtered = useMemo(() => {
    const term = query.trim().toLowerCase();
    if (!term) return items;
    return items.filter((item) =>
      `${item.label} ${item.href} ${item.section || ""}`.toLowerCase().includes(term)
    );
  }, [items, query]);

  useEffect(() => {
    setActive(0);
  }, [query, open]);

  useEffect(() => {
    function onKey(event) {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
        event.preventDefault();
        setOpen((value) => !value);
      }
    }
    function onOpen() {
      setOpen(true);
    }
    window.addEventListener("keydown", onKey);
    window.addEventListener("qs:command", onOpen);
    return () => {
      window.removeEventListener("keydown", onKey);
      window.removeEventListener("qs:command", onOpen);
      document.body.style.overflow = "";
    };
  }, []);

  useEffect(() => {
    if (!open) {
      document.body.style.overflow = "";
      return;
    }
    setQuery("");
    setActive(0);
    document.body.style.overflow = "hidden";
    const timer = window.setTimeout(() => inputRef.current?.focus(), 40);
    return () => {
      window.clearTimeout(timer);
      document.body.style.overflow = "";
    };
  }, [open]);

  useEffect(() => {
    const node = listRef.current?.querySelector('[data-active="true"]');
    node?.scrollIntoView({ block: "nearest" });
  }, [active]);

  function go(item) {
    if (!item) return;
    setOpen(false);
    router.push(item.href);
  }

  function onInputKey(event) {
    if (event.key === "ArrowDown") {
      event.preventDefault();
      setActive((index) => Math.min(index + 1, Math.max(filtered.length - 1, 0)));
    } else if (event.key === "ArrowUp") {
      event.preventDefault();
      setActive((index) => Math.max(index - 1, 0));
    } else if (event.key === "Enter") {
      event.preventDefault();
      go(filtered[active]);
    } else if (event.key === "Escape") {
      event.preventDefault();
      setOpen(false);
    }
  }

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-[70] flex items-start justify-center p-4 pt-[11vh]">
      <button
        type="button"
        className="absolute inset-0 bg-olive-950/55 backdrop-blur-sm"
        onClick={() => setOpen(false)}
        aria-label={d["common.close"]}
      />
      <div
        role="dialog"
        aria-modal="true"
        aria-label={d["admin.command.search"]}
        className="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-[#fdfaf2] shadow-lift"
      >
        <div className="flex items-center gap-2 border-b border-line px-4">
          <Icon name="search" size={16} className="text-ink-soft/60" />
          <input
            ref={inputRef}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            onKeyDown={onInputKey}
            placeholder={d["admin.command.placeholder"]}
            aria-label={d["admin.command.placeholder"]}
            className="h-12 flex-1 bg-transparent text-sm outline-none"
          />
          <button
            type="button"
            onClick={() => setOpen(false)}
            className="rounded-full p-1.5 text-ink-soft hover:bg-paper-2"
            aria-label={d["common.close"]}
          >
            <Icon name="close" size={14} />
          </button>
        </div>

        <ul
          ref={listRef}
          role="listbox"
          aria-label={d["admin.command.search"]}
          className="max-h-[55vh] overflow-y-auto p-2"
        >
          {filtered.length ? (
            filtered.map((item, index) => (
              <li key={`${item.href}-${item.label}`} role="option" aria-selected={index === active} data-active={index === active}>
                <button
                  type="button"
                  onMouseEnter={() => setActive(index)}
                  onClick={() => go(item)}
                  className={`flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-start text-sm transition ${
                    index === active ? "bg-olive-900 text-paper" : "hover:bg-paper-2"
                  }`}
                >
                  <span
                    className={`grid h-7 w-7 shrink-0 place-items-center rounded-lg ${
                      index === active ? "bg-white/10 text-gold-soft" : "bg-olive-100 text-olive-700"
                    }`}
                  >
                    <Icon name={item.icon} size={14} />
                  </span>
                  <span className="min-w-0 flex-1">
                    <span className="block truncate font-semibold">{item.label}</span>
                    <span
                      className={`block truncate text-[0.62rem] ${
                        index === active ? "text-paper/50" : "text-ink-soft/50"
                      }`}
                      dir="ltr"
                    >
                      {item.href}
                    </span>
                  </span>
                  {index === active ? <Icon name="chevron" size={14} className="opacity-60" /> : null}
                </button>
              </li>
            ))
          ) : (
            <li className="px-4 py-8 text-center text-xs text-ink-soft/60">
              {d["admin.command.empty"]}
            </li>
          )}
        </ul>

        <div className="border-t border-line px-4 py-2 text-[0.62rem] text-ink-soft/60">
          {d["admin.command.hint"]}
        </div>
      </div>
    </div>
  );
}
