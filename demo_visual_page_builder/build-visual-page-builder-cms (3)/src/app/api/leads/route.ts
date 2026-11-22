import { NextResponse } from "next/server";
import { desc } from "drizzle-orm";
import { db } from "@/db";
import { leads } from "@/db/schema";

export const dynamic = "force-dynamic";

export async function GET(req: Request) {
  const sp = new URL(req.url).searchParams;
  const limit = Number(sp.get("limit") ?? 200);
  const rows = await db.select().from(leads).orderBy(desc(leads.id)).limit(limit);
  return NextResponse.json({ leads: rows, total: rows.length });
}

export async function POST(req: Request) {
  const body = await req.json().catch(() => ({}));
  const data: Record<string, string> = {};
  for (const [k, v] of Object.entries(body.data ?? {})) {
    data[String(k).slice(0, 60)] = String(v ?? "").slice(0, 2000);
  }
  const emailKey = Object.keys(data).find((k) => /e-?mail/i.test(k));
  const nameKey = Object.keys(data).find((k) => /^(name|full)/i.test(k));
  const msgKey = Object.keys(data).find((k) => /(message|body|comment)/i.test(k));
  const phoneKey = Object.keys(data).find((k) => /(phone|mobile|tel)/i.test(k));

  const [row] = await db
    .insert(leads)
    .values({
      pageId: body.pageId ? Number(body.pageId) : null,
      pageSlug: body.pageSlug ? String(body.pageSlug).slice(0, 120) : null,
      propertyId: body.propertyId ? Number(body.propertyId) : null,
      propertyTitle: body.propertyTitle ? String(body.propertyTitle).slice(0, 160) : null,
      enquiryType: body.enquiryType ? String(body.enquiryType).slice(0, 40) : null,
      formName: String(body.formName ?? "Form").slice(0, 120),
      name: nameKey ? data[nameKey].slice(0, 200) : null,
      email: emailKey ? data[emailKey].slice(0, 200) : null,
      phone: phoneKey ? data[phoneKey].slice(0, 60) : null,
      message: msgKey ? data[msgKey].slice(0, 2000) : null,
      status: "new",
      data: body.agentId ? { ...data, agentId: String(body.agentId) } : data,
    })
    .returning();

  return NextResponse.json({ ok: true, lead: row }, { status: 201 });
}
