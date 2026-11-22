import { NextResponse } from "next/server";
import { and, desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { pages, pageRevisions } from "@/db/schema";

export async function GET(
  _request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }
    const revisions = await db
      .select()
      .from(pageRevisions)
      .where(eq(pageRevisions.pageId, numericId))
      .orderBy(desc(pageRevisions.createdAt))
      .limit(25);
    return NextResponse.json({ revisions });
  } catch (error) {
    console.error("GET /api/pages/[id]/revisions error:", error);
    return NextResponse.json({ error: "Failed to load revisions" }, { status: 500 });
  }
}

export async function POST(
  request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid page id" }, { status: 400 });
    }
    const body = await request.json();
    const revisionId = Number(body.revisionId);
    if (!Number.isInteger(revisionId) || revisionId <= 0) {
      return NextResponse.json({ error: "Invalid revisionId" }, { status: 400 });
    }

    const [revision] = await db
      .select()
      .from(pageRevisions)
      .where(and(eq(pageRevisions.id, revisionId), eq(pageRevisions.pageId, numericId)))
      .limit(1);

    if (!revision) {
      return NextResponse.json({ error: "Revision not found" }, { status: 404 });
    }

    const [updated] = await db
      .update(pages)
      .set({
        title: revision.title,
        blocks: revision.blocks,
        pageSettings: revision.pageSettings,
        updatedAt: new Date(),
      })
      .where(eq(pages.id, numericId))
      .returning();

    await db.insert(pageRevisions).values({
      pageId: numericId,
      title: updated.title,
      blocks: updated.blocks,
      pageSettings: updated.pageSettings,
      note: `Restored revision #${revision.id}`,
    });

    return NextResponse.json({ page: updated });
  } catch (error) {
    console.error("POST /api/pages/[id]/revisions error:", error);
    return NextResponse.json({ error: "Failed to restore revision" }, { status: 500 });
  }
}
