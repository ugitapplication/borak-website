import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { eq } from "drizzle-orm";
import { Pencil, LayoutDashboard } from "lucide-react";
import { db } from "@/db";
import { pages } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import { DEFAULT_PAGE_SETTINGS } from "@/lib/blocks";
import { BlockList } from "@/components/blocks/BlockRenderer";

export const dynamic = "force-dynamic";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  await ensureSeeded();
  const { slug } = await params;
  const [page] = await db
    .select()
    .from(pages)
    .where(eq(pages.slug, slug))
    .limit(1);

  if (!page) {
    return { title: "Page Not Found — LuminaCMS" };
  }
  return {
    title: page.seoTitle || page.title,
    description: page.seoDescription || page.excerpt || undefined,
  };
}

export default async function PublicRenderedPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  await ensureSeeded();
  const { slug } = await params;

  const [page] = await db
    .select()
    .from(pages)
    .where(eq(pages.slug, slug))
    .limit(1);

  if (!page) {
    notFound();
  }

  const pageSettings = {
    ...DEFAULT_PAGE_SETTINGS,
    ...(page.pageSettings || {}),
  };

  return (
    <div
      className="min-h-screen w-full"
      style={{
        backgroundColor: pageSettings.backgroundColor || "#FFFFFF",
        color: pageSettings.textColor || "#111827",
        fontFamily: pageSettings.fontFamily,
      }}
    >
      {pageSettings.customCss && <style>{pageSettings.customCss}</style>}

      {page.status === "draft" && (
        <div className="bg-amber-500 text-slate-950 text-xs font-semibold px-4 py-2 text-center flex items-center justify-center gap-3">
          <span>Draft Preview — This page is not yet marked as Published.</span>
          <Link
            href={`/editor/${page.id}`}
            className="underline font-bold hover:opacity-80"
          >
            Return to Editor
          </Link>
        </div>
      )}

      <main>
        <BlockList
          blocks={Array.isArray(page.blocks) ? page.blocks : []}
          pageSettings={pageSettings}
          mode="live"
          containerTarget={{ kind: "root" }}
        />
      </main>

      {/* Subtle WordPress-style Floating Author Bar */}
      <div className="fixed bottom-4 right-4 z-40 flex items-center gap-1.5 rounded-full bg-slate-900/90 backdrop-blur-md text-white px-2.5 py-1.5 shadow-2xl border border-white/15">
        <Link
          href={`/editor/${page.id}`}
          className="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-600 hover:bg-blue-500 transition-colors"
        >
          <Pencil className="w-3 h-3" /> Edit Visually
        </Link>
        <Link
          href="/"
          className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium text-slate-200 hover:text-white hover:bg-white/10 transition-colors"
        >
          <LayoutDashboard className="w-3 h-3" /> CMS
        </Link>
      </div>
    </div>
  );
}
