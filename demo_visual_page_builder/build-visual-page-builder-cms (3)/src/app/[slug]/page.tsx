import Link from "next/link";
import { notFound } from "next/navigation";
import type { Metadata } from "next";
import { and, eq } from "drizzle-orm";
import { db } from "@/db";
import { pages } from "@/db/schema";
import PageRenderer from "@/components/PageRenderer";
import { RESERVED_SLUGS } from "@/lib/pages";
import { ensureSeed } from "@/lib/seed";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

type Props = { params: Promise<{ slug: string }> };

async function load(slug: string) {
  await ensureSeed();
  if (RESERVED_SLUGS.has(slug)) return null;
  const rows = await db
    .select()
    .from(pages)
    .where(and(eq(pages.slug, slug), eq(pages.status, "published")))
    .limit(1);
  return rows[0] ?? null;
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const page = await load(slug);
  if (!page) return { title: "Page not found" };
  const settings = (page.settings ?? {}) as PageSettings;
  return {
    title: settings.seoTitle || page.title,
    description: settings.seoDescription || undefined,
    openGraph: {
      title: settings.seoTitle || page.title,
      description: settings.seoDescription || undefined,
      images: settings.ogImage ? [{ url: settings.ogImage }] : undefined,
    },
  };
}

export default async function PublicPage({ params }: Props) {
  const { slug } = await params;
  const page = await load(slug);
  if (!page) notFound();

  return (
    <>
      <PageRenderer
        blocks={(page.blocks ?? []) as BlockNode[]}
        settings={(page.settings ?? {}) as PageSettings}
        slug={page.slug}
        pageId={page.id}
        title={page.title}
      />
      <Link
        href={`/admin/editor/${page.id}`}
        className="no-print fixed right-4 bottom-4 z-[80] flex items-center gap-2 rounded-full bg-[#101317] px-4 py-2.5 text-[12.5px] font-semibold text-white shadow-[0_16px_40px_rgba(0,0,0,0.35)] ring-1 ring-white/10 transition hover:bg-[#1b2029]"
      >
        <span className="h-1.5 w-1.5 rounded-full bg-[#ff6b3d]" /> Edit in CMS
      </Link>
    </>
  );
}
