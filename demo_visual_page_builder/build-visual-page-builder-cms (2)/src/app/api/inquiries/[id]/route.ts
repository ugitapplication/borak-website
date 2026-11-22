import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { inquiries } from "@/db/schema";

export async function PATCH(
  request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid inquiry id" }, { status: 400 });
    }
    const body = await request.json();
    const allowed = new Set(["new", "contacted", "scheduled", "closed"]);
    if (!allowed.has(body.status)) {
      return NextResponse.json({ error: "Invalid status" }, { status: 400 });
    }
    const [updated] = await db
      .update(inquiries)
      .set({ status: body.status })
      .where(eq(inquiries.id, numericId))
      .returning();

    if (!updated) {
      return NextResponse.json({ error: "Inquiry not found" }, { status: 404 });
    }
    return NextResponse.json({ inquiry: updated });
  } catch (error) {
    console.error("PATCH /api/inquiries/[id] error:", error);
    return NextResponse.json({ error: "Failed to update inquiry" }, { status: 500 });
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
      return NextResponse.json({ error: "Invalid inquiry id" }, { status: 400 });
    }
    const [deleted] = await db
      .delete(inquiries)
      .where(eq(inquiries.id, numericId))
      .returning({ id: inquiries.id });
    if (!deleted) {
      return NextResponse.json({ error: "Inquiry not found" }, { status: 404 });
    }
    return NextResponse.json({ deletedId: deleted.id });
  } catch (error) {
    console.error("DELETE /api/inquiries/[id] error:", error);
    return NextResponse.json({ error: "Failed to delete inquiry" }, { status: 500 });
  }
}
