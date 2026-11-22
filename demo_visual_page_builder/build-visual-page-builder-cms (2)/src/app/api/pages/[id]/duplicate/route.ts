import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { pages, pageRevisions } from "@/db/schema";
import { deepCloneBlock } from "@/lib/blocks";

export async function POST(
  _request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }

    const [source] = await db.select().from(pages).where(eq(pages.id, numericId)).limit(1);
    if (!source) {
      return NextResponse.json({ error: "Page not found" }, { status: 404 });
    }

    let suffix = 1;
    let candidateSlug = `${source.slug}-copy`;
    while (true) {
      const exists = await db
        .select({ id: pages.id })
        .from(pages)
        .where(eq(pages.slug, candidateSlug))
        .limit(1);
      if (exists.length === 0) break;
      candidateSlug = `${source.slug}-copy-${++suffix}`;
    }

    const clonedBlocks = (source.blocks || []).map(deepCloneBlock);

    const [created] = await db
      .insert(pages)
      .values({
        title: `${source.title} (Copy)`,
        slug: candidateSlug,
        status: "draft",
        excerpt: source.excerpt,
        seoTitle: source.seoTitle,
        seoDescription: source.seoDescription,
        featuredImage: source.featuredImage,
        blocks: clonedBlocks,
        pageSettings: source.pageSettings,
      })
      .returning();

    await db.insert(pageRevisions).values({
      pageId: created.id,
      title: created.title,
      blocks: created.blocks,
      pageSettings: created.pageSettings,
      note: `Duplicated from "${source.title}"`,
    });

    return NextResponse.json({ page: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/pages/[id]/duplicate error:", error);
    return NextResponse.json({ error: "Failed to duplicate page" }, { status: 500 });
  }
}
