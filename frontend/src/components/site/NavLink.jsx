"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";

export default function NavLink({ href, className = "", children, onNavigate, target, rel }) {
  const pathname = usePathname();
  const active = href === "/" ? pathname === "/" : pathname.startsWith(href);

  return (
    <Link
      href={href}
      className={`${className} nav-link`.trim()}
      aria-current={active ? "page" : undefined}
      onClick={onNavigate}
      target={target}
      rel={rel}
    >
      {children}
    </Link>
  );
}
