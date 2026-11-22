import { NextResponse } from "next/server";
import { desc, eq } from "drizzle-orm";
import { db } from "@/db";
import { pageRevisions } from "@/db/schema";

export const dynamic = "force-dynamic";

type Ctx = { params: Promise<{ id: string }> };

export async function GET(_req: Request, ctx: Ctx) {
  const { id } = await ctx.params;
  const rows = await db
    .select()
    .from(pageRevisions)
    .where(eq(pageRevisions.pageId, Number(id)))
    .orderBy(desc(pageRevisions.id))
    .limit(25);
  return NextResponse.json({ revisions: rows });
}
