import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { unlink } from "fs/promises";
import path from "path";
import { db } from "@/db";
import { mediaItems } from "@/db/schema";

export const dynamic = "force-dynamic";

type Ctx = { params: Promise<{ id: string }> };

export async function DELETE(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const rows = await db.select().from(mediaItems).where(eq(mediaItems.id, Number(id))).limit(1);
  if (!rows.length) return NextResponse.json({ error: "Not found" }, { status: 404 });
  const item = rows[0];
  if (item.url.startsWith("/uploads/")) {
    const file = path.join(process.cwd(), "public", item.url.replace(/^\//, ""));
    await unlink(file).catch(() => undefined);
  }
  await db.delete(mediaItems).where(eq(mediaItems.id, item.id));
  return NextResponse.json({ ok: true });
}
