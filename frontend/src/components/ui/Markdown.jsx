import React from "react";

/** Inline markdown: **bold**, *em*, `code`, [text](https://…). */
function renderInline(text, keyPrefix) {
  const nodes = [];
  const pattern =
    /(\*\*[^*]+\*\*)|(\*[^*\n]+\*)|(`[^`]+`)|(\[[^\]]+\]\((?:https:\/\/|\/)[^)\s]+\))/g;
  let lastIndex = 0;
  let match;
  let index = 0;

  while ((match = pattern.exec(text)) !== null) {
    if (match.index > lastIndex) {
      nodes.push(text.slice(lastIndex, match.index));
    }

    const token = match[0];
    const key = `${keyPrefix}-i${index++}`;

    if (token.startsWith("**")) {
      nodes.push(<strong key={key}>{token.slice(2, -2)}</strong>);
    } else if (token.startsWith("`")) {
      nodes.push(
        <code
          key={key}
          className="rounded bg-paper-2 px-1.5 py-0.5 text-[0.85em] text-olive-900"
        >
          {token.slice(1, -1)}
        </code>
      );
    } else if (token.startsWith("[")) {
      const linkMatch = token.match(/^\[([^\]]+)\]\(([^)]+)\)$/);
      if (linkMatch) {
        const href = linkMatch[2];
        const external = href.startsWith("http");
        nodes.push(
          <a
            key={key}
            href={href}
            {...(external
              ? { target: "_blank", rel: "noopener noreferrer" }
              : {})}
          >
            {linkMatch[1]}
          </a>
        );
      } else {
        nodes.push(token);
      }
    } else if (token.startsWith("*")) {
      nodes.push(<em key={key}>{token.slice(1, -1)}</em>);
    } else {
      nodes.push(token);
    }

    lastIndex = pattern.lastIndex;
  }

  if (lastIndex < text.length) {
    nodes.push(text.slice(lastIndex));
  }

  return nodes.map((node, i) =>
    typeof node === "string" ? <React.Fragment key={`t${i}`}>{node}</React.Fragment> : node
  );
}

/**
 * Small, safe markdown renderer for CMS bodies.
 * Supports headings, paragraphs, lists, quotes, rules, bold and links.
 * No raw HTML is ever injected.
 */
export default function Markdown({ source, className = "" }) {
  if (!source) return null;

  const lines = String(source).replace(/\r\n/g, "\n").split("\n");
  const blocks = [];
  let paragraph = [];
  let list = null;

  const flushParagraph = () => {
    if (paragraph.length) {
      blocks.push({
        type: "p",
        text: paragraph.join(" ").trim(),
      });
      paragraph = [];
    }
  };

  const flushList = () => {
    if (list && list.items.length) {
      blocks.push(list);
    }
    list = null;
  };

  for (const rawLine of lines) {
    const line = rawLine.trimEnd();
    const trimmed = line.trim();

    if (trimmed === "") {
      flushParagraph();
      flushList();
      continue;
    }

    const heading = trimmed.match(/^(#{1,4})\s+(.*)$/);
    if (heading) {
      flushParagraph();
      flushList();
      blocks.push({
        type: "h",
        level: heading[1].length,
        text: heading[2],
      });
      continue;
    }

    if (/^---+$/.test(trimmed) || /^\*\*\*+$/.test(trimmed)) {
      flushParagraph();
      flushList();
      blocks.push({ type: "hr" });
      continue;
    }

    if (trimmed.startsWith(">")) {
      flushParagraph();
      flushList();
      blocks.push({ type: "quote", text: trimmed.replace(/^>\s?/, "") });
      continue;
    }

    const unordered = trimmed.match(/^[-*+]\s+(.*)$/);
    if (unordered) {
      flushParagraph();
      if (!list || list.type !== "ul") {
        flushList();
        list = { type: "ul", items: [] };
      }
      list.items.push(unordered[1]);
      continue;
    }

    const ordered = trimmed.match(/^\d+[.)]\s+(.*)$/);
    if (ordered) {
      flushParagraph();
      if (!list || list.type !== "ol") {
        flushList();
        list = { type: "ol", items: [] };
      }
      list.items.push(ordered[1]);
      continue;
    }

    flushList();
    paragraph.push(trimmed);
  }

  flushParagraph();
  flushList();

  return (
    <div className={`prose-qs ${className}`.trim()}>
      {blocks.map((block, index) => {
        const key = `b${index}`;
        if (block.type === "h") {
          if (block.level <= 2) return <h2 key={key}>{renderInline(block.text, key)}</h2>;
          if (block.level === 3) return <h3 key={key}>{renderInline(block.text, key)}</h3>;
          return <h4 key={key}>{renderInline(block.text, key)}</h4>;
        }
        if (block.type === "hr") return <hr key={key} />;
        if (block.type === "quote")
          return <blockquote key={key}>{renderInline(block.text, key)}</blockquote>;
        if (block.type === "ul")
          return (
            <ul key={key}>
              {block.items.map((item, i) => (
                <li key={i}>{renderInline(item, `${key}-${i}`)}</li>
              ))}
            </ul>
          );
        if (block.type === "ol")
          return (
            <ol key={key}>
              {block.items.map((item, i) => (
                <li key={i}>{renderInline(item, `${key}-${i}`)}</li>
              ))}
            </ol>
          );
        return <p key={key}>{renderInline(block.text, key)}</p>;
      })}
    </div>
  );
}
