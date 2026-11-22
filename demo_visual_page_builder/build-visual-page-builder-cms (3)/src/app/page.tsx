import Link from "next/link";
import { desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import PageRenderer from "@/components/PageRenderer";
import { ensureSeed } from "@/lib/seed";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  await ensureSeed();

  const all = await db.select().from(pages).where(eq(pages.status, "published")).orderBy(desc(pages.updatedAt));
  const home = all.find((p) => p.slug === "home") ?? all[0];

  if (!home) {
    return (
      <main className="grid min-h-screen place-items-center bg-ink px-6">
        <div className="w-full max-w-lg rounded-3xl border border-line bg-panel p-10 text-center">
          <p className="text-[11px] font-bold tracking-[0.2em] text-accent uppercase">Atelier CMS</p>
          <h1 className="font-display mt-4 text-3xl font-bold text-white">No published pages yet</h1>
          <p className="mt-3 text-[15px] text-muted">
            Open the dashboard, create a page from a starter template, then publish it to see your site here.
          </p>
          <Link
            href="/admin"
            className="mt-7 inline-flex rounded-xl bg-accent px-5 py-3 text-[13.5px] font-bold text-[#17181c] transition hover:brightness-110"
          >
            Go to the dashboard
          </Link>
        </div>
      </main>
    );
  }

  return (
    <>
      <PageRenderer
        blocks={(home.blocks ?? []) as BlockNode[]}
        settings={(home.settings ?? {}) as PageSettings}
        slug={home.slug}
        pageId={home.id}
        title={home.title}
      />
      <Link
        href={`/admin/editor/${home.id}`}
        className="no-print fixed right-4 bottom-4 z-[80] flex items-center gap-2 rounded-full bg-[#101317] px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-[0_16px_40px_rgba(0,0,0,0.35)] ring-1 ring-white/10 transition hover:bg-[#1b2029]"
      >
        <span className="h-1.5 w-1.5 rounded-full bg-[#ff6b3d]" /> Edit in CMS
      </Link>
    </>
  );
}
