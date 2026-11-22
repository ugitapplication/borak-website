import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { mediaAssets } from "@/db/schema";

export async function PATCH(
  request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid asset id" }, { status: 400 });
    }
    const body = await request.json();
    const updates: Partial<typeof mediaAssets.$inferInsert> = {};
    if (typeof body.altText === "string") updates.altText = body.altText.trim();
    if (typeof body.filename === "string" && body.filename.trim()) {
      updates.filename = body.filename.trim();
    }

    const [updated] = await db
      .update(mediaAssets)
      .set(updates)
      .where(eq(mediaAssets.id, numericId))
      .returning();

    if (!updated) {
      return NextResponse.json({ error: "Media asset not found" }, { status: 404 });
    }
    return NextResponse.json({ asset: updated });
  } catch (error) {
    console.error("PATCH /api/media/[id] error:", error);
    return NextResponse.json({ error: "Failed to update media asset" }, { status: 500 });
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
      return NextResponse.json({ error: "Invalid asset id" }, { status: 400 });
    }
    const [deleted] = await db
      .delete(mediaAssets)
      .where(eq(mediaAssets.id, numericId))
      .returning({ id: mediaAssets.id });
    if (!deleted) {
      return NextResponse.json({ error: "Media asset not found" }, { status: 404 });
    }
    return NextResponse.json({ deletedId: deleted.id });
  } catch (error) {
    console.error("DELETE /api/media/[id] error:", error);
    return NextResponse.json({ error: "Failed to delete media asset" }, { status: 500 });
  }
}
