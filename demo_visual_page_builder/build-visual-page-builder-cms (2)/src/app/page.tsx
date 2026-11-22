import { desc } from "drizzle-orm";
import { db } from "@/db";
import { agents, inquiries, mediaAssets, pages, properties } from "@/db/schema";
import { ensureSeeded } from "@/db/seed";
import {
  CmsDashboard,
  type DashboardAgentItem,
  type DashboardInquiryItem,
  type DashboardMediaItem,
  type DashboardPageItem,
  type DashboardPropertyItem,
} from "@/components/cms/CmsDashboard";

export const dynamic = "force-dynamic";

export default async function HomePage() {
  await ensureSeeded();

  const [allPages, allMedia, allProperties, allAgents, allInquiries] = await Promise.all([
    db.select().from(pages).orderBy(desc(pages.updatedAt)),
    db.select().from(mediaAssets).orderBy(desc(mediaAssets.createdAt)),
    db.select().from(properties).orderBy(desc(properties.featured), desc(properties.createdAt)),
    db.select().from(agents).orderBy(desc(agents.createdAt)),
    db.select().from(inquiries).orderBy(desc(inquiries.createdAt)),
  ]);

  const initialPages: DashboardPageItem[] = allPages.map((p) => ({
    id: p.id,
    title: p.title,
    slug: p.slug,
    status: p.status,
    excerpt: p.excerpt || "",
    featuredImage: p.featuredImage || "",
    blockCount: Array.isArray(p.blocks) ? p.blocks.length : 0,
    updatedAt: p.updatedAt.toISOString(),
    publishedAt: p.publishedAt ? p.publishedAt.toISOString() : null,
  }));

  const initialMedia: DashboardMediaItem[] = allMedia.map((m) => ({
    id: m.id,
    filename: m.filename,
    url: m.url,
    altText: m.altText || "",
    mimeType: m.mimeType,
    sizeBytes: m.sizeBytes,
    createdAt: m.createdAt.toISOString(),
  }));

  const initialProperties: DashboardPropertyItem[] = allProperties.map((pr) => ({
    id: pr.id,
    title: pr.title,
    slug: pr.slug,
    status: pr.status,
    propertyType: pr.propertyType,
    price: pr.price,
    priceLabel: pr.priceLabel,
    bedrooms: pr.bedrooms,
    bathrooms: pr.bathrooms,
    sqft: pr.sqft,
    lotSize: pr.lotSize,
    yearBuilt: pr.yearBuilt,
    address: pr.address,
    city: pr.city,
    neighborhood: pr.neighborhood,
    featuredImage: pr.featuredImage,
    featured: pr.featured,
  }));

  const initialAgents: DashboardAgentItem[] = allAgents.map((a) => ({
    id: a.id,
    name: a.name,
    role: a.role,
    email: a.email,
    phone: a.phone,
    photoUrl: a.photoUrl,
    licenseNumber: a.licenseNumber,
    specialties: a.specialties,
    salesVolume: a.salesVolume,
    activeListings: a.activeListings,
  }));

  const initialInquiries: DashboardInquiryItem[] = allInquiries.map((inq) => ({
    id: inq.id,
    name: inq.name,
    email: inq.email,
    phone: inq.phone,
    inquiryType: inq.inquiryType,
    tourMode: inq.tourMode,
    propertyTitle: inq.propertyTitle,
    preferredDate: inq.preferredDate,
    message: inq.message,
    status: inq.status,
    createdAt: inq.createdAt.toISOString(),
  }));

  return (
    <CmsDashboard
      initialPages={initialPages}
      initialMedia={initialMedia}
      initialProperties={initialProperties}
      initialAgents={initialAgents}
      initialInquiries={initialInquiries}
    />
  );
}
