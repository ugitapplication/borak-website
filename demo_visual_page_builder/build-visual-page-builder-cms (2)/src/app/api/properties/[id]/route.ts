import { NextResponse } from "next/server";
import { eq } from "drizzle-orm";
import { db } from "@/db";
import { properties } from "@/db/schema";

export async function PATCH(
  request: Request,
  context: { params: Promise<{ id: string }> }
) {
  try {
    const { id } = await context.params;
    const numericId = Number(id);
    if (!Number.isInteger(numericId) || numericId <= 0) {
      return NextResponse.json({ error: "Invalid property id" }, { status: 400 });
    }
    const body = await request.json();
    const updates: Partial<typeof properties.$inferInsert> = {
      updatedAt: new Date(),
    };

    const stringFields = [
      "title",
      "status",
      "propertyType",
      "priceLabel",
      "lotSize",
      "address",
      "city",
      "neighborhood",
      "description",
      "featuredImage",
    ] as const;

    for (const f of stringFields) {
      if (typeof body[f] === "string") {
        updates[f] = body[f];
      }
    }
    const numFields = ["price", "bedrooms", "bathrooms", "sqft", "yearBuilt"] as const;
    for (const f of numFields) {
      if (body[f] !== undefined && Number.isFinite(Number(body[f]))) {
        updates[f] = Number(body[f]);
      }
    }
    if (typeof body.featured === "boolean") updates.featured = body.featured;
    if (Array.isArray(body.amenities)) updates.amenities = body.amenities;
    if (Array.isArray(body.gallery)) updates.gallery = body.gallery;

    const [updated] = await db
      .update(properties)
      .set(updates)
      .where(eq(properties.id, numericId))
      .returning();

    if (!updated) {
      return NextResponse.json({ error: "Property not found" }, { status: 404 });
    }
    return NextResponse.json({ property: updated });
  } catch (error) {
    console.error("PATCH /api/properties/[id] error:", error);
    return NextResponse.json({ error: "Failed to update property" }, { status: 500 });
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
      return NextResponse.json({ error: "Invalid property id" }, { status: 400 });
    }
    const [deleted] = await db
      .delete(properties)
      .where(eq(properties.id, numericId))
      .returning({ id: properties.id });
    if (!deleted) {
      return NextResponse.json({ error: "Property not found" }, { status: 404 });
    }
    return NextResponse.json({ deletedId: deleted.id });
  } catch (error) {
    console.error("DELETE /api/properties/[id] error:", error);
    return NextResponse.json({ error: "Failed to delete property" }, { status: 500 });
  }
}
