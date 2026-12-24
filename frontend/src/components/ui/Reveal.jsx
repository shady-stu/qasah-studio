"use client";

import { cloneElement, useEffect, useRef, useState } from "react";

/**
 * Adds a one-time entrance animation when the block enters the viewport.
 * Content stays visible by default (no-JS, reduced motion, crawlers).
 * Supports stagger via CSS custom property --stagger.
 */
export default function Reveal({ children, delay = 0, className = "", as: Tag = "div", stagger = 0 }) {
  const ref = useRef(null);
  const [revealed, setRevealed] = useState(false);

  useEffect(() => {
    const element = ref.current;
    if (!element) return;

    if (
      typeof IntersectionObserver === "undefined" ||
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    ) {
      setRevealed(true);
      return;
    }

    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setRevealed(true);
          observer.disconnect();
        }
      },
      { threshold: 0.1, rootMargin: "0px 0px -24px 0px" }
    );

    observer.observe(element);
    return () => observer.disconnect();
  }, []);

  return (
    <Tag
      ref={ref}
      className={`reveal ${revealed ? "is-revealed" : ""} ${className}`.trim()}
      style={{
        ...(delay ? { animationDelay: `${delay}ms` } : {}),
        ...(stagger ? { "--stagger": stagger } : {}),
      }}
    >
      {children}
    </Tag>
  );
}

/**
 * Wraps children in a stagger container — each direct child gets an incremental delay.
 */
export function Stagger({ children, className = "", baseDelay = 0, step = 80 }) {
  const kids = Array.isArray(children) ? children : [children];
  return (
    <div className={`stagger-enter ${className}`.trim()} style={{ "--stagger-base": baseDelay, "--stagger-step": step }}>
      {kids.map((child, index) =>
        typeof child === "object" && child !== null && child.props
          ? cloneElement(child, {
              style: {
                ...child.props.style,
                "--stagger": baseDelay + index * step,
              },
            })
          : child
      )}
    </div>
  );
}
