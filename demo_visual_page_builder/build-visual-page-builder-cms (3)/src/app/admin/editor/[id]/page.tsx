import { notFound } from "next/navigation";
import { desc, eq } from "drizzle-orm";
import type { Metadata } from "next";
import { db } from "@/db";
import { mediaItems, pages } from "@/db/schema";
import EditorShell from "@/components/editor/EditorShell";
import type { BlockNode, PageSettings } from "@/lib/types";

export const dynamic = "force-dynamic";

type Props = { params: Promise<{ id: string }> };

async function load(id: string) {
  const rows = await db.select().from(pages).where(eq(pages.id, Number(id))).limit(1);
  return rows[0] ?? null;
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { id } = await params;
  const page = await load(id);
  return { title: page ? `Editing ${page.title}` : "Editor" };
}

export default async function EditorPage({ params }: Props) {
  const { id } = await params;
  const page = await load(id);
  if (!page) notFound();

  const media = await db.select().from(mediaItems).orderBy(desc(mediaItems.id)).limit(200);

  return (
    <EditorShell
      page={{
        id: page.id,
        title: page.title,
        slug: page.slug,
        status: page.status,
        blocks: (page.blocks ?? []) as BlockNode[],
        settings: (page.settings ?? {}) as PageSettings,
      }}
      initialMedia={media.map((m) => ({
        id: m.id,
        url: m.url,
        name: m.name,
        mime: m.mime,
        size: m.size,
        width: m.width,
        height: m.height,
        source: m.source,
      }))}
    />
  );
}
