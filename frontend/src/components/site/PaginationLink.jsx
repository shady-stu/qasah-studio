import Link from "next/link";

/** A disabled pagination control must not remain keyboard-navigable. */
export default function PaginationLink({ href, disabled = false, className = "", children }) {
  if (disabled) {
    return (
      <span className={`${className} opacity-40`} aria-disabled="true">
        {children}
      </span>
    );
  }

  return (
    <Link href={href} className={className} scroll={false}>
      {children}
    </Link>
  );
}
