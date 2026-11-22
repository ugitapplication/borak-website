import { NextResponse } from "next/server";
import { desc } from "drizzle-orm";
import { z } from "zod";
import { db } from "@/db";
import { inquiries } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";

const createInquirySchema = z.object({
  name: z.string().min(1).max(140),
  email: z.string().email().max(180),
  phone: z.string().max(60).optional(),
  inquiryType: z.string().max(80).default("Schedule Tour"),
  tourMode: z.string().max(40).default("In-Person"),
  propertyTitle: z.string().max(200).optional(),
  preferredDate: z.string().max(120).optional(),
  message: z.string().max(2500).optional(),
  pageSlug: z.string().max(160).optional(),
});

export async function GET() {
  try {
    await ensureSeeded();
    const list = await db.select().from(inquiries).orderBy(desc(inquiries.createdAt));
    return NextResponse.json({ inquiries: list });
  } catch (error) {
    console.error("GET /api/inquiries error:", error);
    return NextResponse.json({ error: "Failed to load inquiries" }, { status: 500 });
  }
}

export async function POST(request: Request) {
  try {
    await ensureSeeded();
    const body = await request.json();
    const parsed = createInquirySchema.safeParse(body);
    if (!parsed.success) {
      return NextResponse.json(
        { error: "Please enter a valid name and email address." },
        { status: 400 }
      );
    }
    const d = parsed.data;
    const [created] = await db
      .insert(inquiries)
      .values({
        name: d.name.trim(),
        email: d.email.trim(),
        phone: d.phone?.trim() || "",
        inquiryType: d.inquiryType,
        tourMode: d.tourMode,
        propertyTitle: d.propertyTitle?.trim() || "",
        preferredDate: d.preferredDate?.trim() || "",
        message: d.message?.trim() || "",
        status: "new",
        pageSlug: d.pageSlug?.trim() || "",
      })
      .returning();

    return NextResponse.json({ inquiry: created }, { status: 201 });
  } catch (error) {
    console.error("POST /api/inquiries error:", error);
    return NextResponse.json({ error: "Failed to submit inquiry" }, { status: 500 });
  }
}
