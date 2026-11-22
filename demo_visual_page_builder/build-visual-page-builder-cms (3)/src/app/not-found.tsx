import Link from "next/link";

export default function NotFound() {
  return (
    <main className="grid min-h-screen place-items-center bg-ink px-6">
      <div className="w-full max-w-md text-center">
        <div className="font-display text-[76px] leading-none font-black tracking-[-0.04em] text-accent">404</div>
        <h1 className="font-display mt-3 text-[22px] font-bold text-white">This page isn't published</h1>
        <p className="mt-3 text-[14px] leading-relaxed text-muted">
          The slug you requested has no live page. Publish it from the editor, or head back to the dashboard.
        </p>
        <div className="mt-7 flex justify-center gap-2">
          <Link
            href="/admin"
            className="rounded-xl bg-accent px-5 py-3 text-[13px] font-bold text-[#17181c] transition hover:brightness-110"
          >
            Dashboard
          </Link>
          <Link
            href="/"
            className="rounded-xl border border-line bg-panel px-5 py-3 text-[13px] font-semibold text-[#dfe3e9] transition hover:border-accent/60"
          >
            Home page
          </Link>
        </div>
      </div>
    </main>
  );
}
