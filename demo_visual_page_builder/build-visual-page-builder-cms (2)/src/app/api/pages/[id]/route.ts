import { NextResponse } from "next/server";
import { and, desc, eq, ne } from "drizzle-orm";
import { db } from "@/db";
import { pages, pageRevisions } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import type { PageBlock, PageSettings } from "@/lib/blocks";

function sanitizeSlug(input: string): string {
  return (
    input
      .toLowerCase()
      .trim()
      .replace(/[^a-z0-9\s-]/g, "")
      .replace(/\s+/g, "-")
      .replace(/-+/g, "-")
      .replace(/^-|-$/g, "") || "untitled-page"
  );
}

export async function GET(
  _request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    await ensureSeeded();
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }

    const [page] = await db.select().from(pages).where(eq(pages.id, numericId)).limit(1);
    if (!page) {
      return NextResponse.json({ error: "Page not found" }, { status: 404 });
    }

    const revisions = await db
      .select()
      .from(pageRevisions)
      .where(eq(pageRevisions.pageId, numericId))
      .orderBy(desc(pageRevisions.createdAt))
      .limit(20);

    return NextResponse.json({ page, revisions });
  } catch (error) {
    console.error("GET /api/pages/[id] error:", error);
    return NextResponse.json({ error: "Failed to load page" }, { status: 500 });
  }
}

export async function PATCH(
  request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    await ensureSeeded();
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }

    const [existing] = await db.select().from(pages).where(eq(pages.id, numericId)).limit(1);
    if (!existing) {
      return NextResponse.json({ error: "Page not found" }, { status: 404 });
    }

    const body = await request.json();
    const updatePayload: Partial<typeof pages.$inferInsert> = {
      updatedAt: new Date(),
    };

    if (typeof body.title === "string" && body.title.trim()) {
      updatePayload.title = body.title.trim();
    }
    if (typeof body.slug === "string" && body.slug.trim()) {
      const cleaned = sanitizeSlug(body.slug);
      const conflict = await db
        .select({ id: pages.id })
        .from(pages)
        .where(and(eq(pages.slug, cleaned), ne(pages.id, numericId)))
        .limit(1);
      if (conflict.length > 0) {
        return NextResponse.json(
          { error: `The slug "/p/${cleaned}" is already used by another page.` },
          { status: 409 }
        );
      }
      updatePayload.slug = cleaned;
    }
    if (body.status === "draft" || body.status === "published") {
      updatePayload.status = body.status;
      if (body.status === "published" && !existing.publishedAt) {
        updatePayload.publishedAt = new Date();
      }
    }
    if (typeof body.excerpt === "string") updatePayload.excerpt = body.excerpt;
    if (typeof body.seoTitle === "string") updatePayload.seoTitle = body.seoTitle;
    if (typeof body.seoDescription === "string") updatePayload.seoDescription = body.seoDescription;
    if (typeof body.featuredImage === "string") updatePayload.featuredImage = body.featuredImage;
    if (Array.isArray(body.blocks)) updatePayload.blocks = body.blocks as PageBlock[];
    if (body.pageSettings && typeof body.pageSettings === "object") {
      updatePayload.pageSettings = body.pageSettings as PageSettings;
    }

    const [updated] = await db
      .update(pages)
      .set(updatePayload)
      .where(eq(pages.id, numericId))
      .returning();

    if (body.saveRevision) {
      await db.insert(pageRevisions).values({
        pageId: updated.id,
        title: updated.title,
        blocks: updated.blocks,
        pageSettings: updated.pageSettings,
        note:
          typeof body.revisionNote === "string" && body.revisionNote.trim()
            ? body.revisionNote.trim()
            : updated.status === "published"
            ? "Published update"
            : "Saved draft snapshot",
      });
    }

    return NextResponse.json({ page: updated });
  } catch (error) {
    console.error("PATCH /api/pages/[id] error:", error);
    return NextResponse.json({ error: "Failed to update page" }, { status: 500 });
  }
}

export async function DELETE(
  _request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }
    const [deleted] = await db
      .delete(pages)
      .where(eq(pages.id, numericId))
      .returning({ id: pages.id });
    if (!deleted) {
      return NextResponse.json({ error: "Page not found" }, { status: 404 });
    }
    return NextResponse.json({ deletedId: deleted.id });
  } catch (error) {
    console.error("DELETE /api/pages/[id] error:", error);
    return NextResponse.json({ error: "Failed to delete page" }, { status: 500 });
  }
}
