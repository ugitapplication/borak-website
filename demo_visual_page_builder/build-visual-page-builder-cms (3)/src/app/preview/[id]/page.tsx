import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import PageRenderer from "@/components/PageRenderer";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

export default async function PreviewPage({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  const rows = await db.select().from(pages).where(eq(pages.id, Number(id))).limit(1);
  if (!rows.length) notFound();
  const page = rows[0];

  return (
    <div className="min-h-screen bg-ink">
      <div className="sticky top-0 z-[90] flex h-11 items-center gap-3 border-b border-line bg-panel px-4 text-[12px]">
        <span className="rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-bold tracking-[0.12em] text-amber-400 uppercase">
          Preview
        </span>
        <span className="font-semibold text-white">{page.title}</span>
        <span className="font-mono text-muted">/{page.slug}</span>
        <span className={`ml-2 rounded-full px-2 py-0.5 text-[10px] font-bold uppercase ${page.status === "published" ? "bg-emerald-500/15 text-emerald-400" : "bg-amber-500/15 text-amber-400"}`}>
          {page.status}
        </span>
        <Link
          href={`/admin/editor/${page.id}`}
          className="ml-auto rounded-lg bg-accent px-3 py-1.5 text-[11.5px] font-bold text-[#17181c] transition hover:brightness-110"
        >
          Back to editor
        </Link>
      </div>
      <PageRenderer
        blocks={(page.blocks ?? []) as BlockNode[]}
        settings={(page.settings ?? {}) as PageSettings}
        slug={page.slug}
        pageId={page.id}
        title={page.title}
      />
    </div>
  );
}
