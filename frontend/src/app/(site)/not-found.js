import Link from "next/link";
import { getLocale } from "@/lib/locale-server";
import { dict } from "@/lib/dictionary";

export default async function NotFound() {
  const locale = await getLocale();
  const d = dict(locale);

  return (
    <div className="paper-texture flex min-h-[70vh] items-center justify-center bg-[#f7f2e6] px-4 py-20">
      <div className="mx-auto max-w-xl text-center">
        <span className="eyebrow justify-center">{d["notFound.eyebrow"]}</span>
        <h1 className="display mt-4 text-5xl text-olive-950 sm:text-6xl">
          {d["notFound.title"]}
        </h1>
        <p className="lede mx-auto mt-4">{d["notFound.text"]}</p>
        <div className="mt-8 flex flex-wrap justify-center gap-3">
          <Link href="/" className="btn btn-primary px-6 py-3">
            {d["notFound.home"]}
          </Link>
          <Link href="/book" className="btn btn-ghost px-6 py-3">
            {d["notFound.book"]}
          </Link>
        </div>
      </div>
    </div>
  );
}
