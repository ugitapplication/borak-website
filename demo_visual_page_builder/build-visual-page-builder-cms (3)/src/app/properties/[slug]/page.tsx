import type { Metadata } from "next";
import { notFound } from "next/navigation";
import PageRenderer from "@/components/PageRenderer";
import type { BlockNode } from "@/lib/types";
import {
  formatPrice,
  getPropertyBySlug,
  getSiteChrome,
  incrementViews,
  queryProperties,
  shortAddress,
} from "@/lib/realestate";
import { propertyDetailBlocks } from "@/lib/property-blocks";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

type Props = { params: Promise<{ slug: string }> };

async function load(slug: string) {
  await ensureSeed();
  const property = await getPropertyBySlug(slug);
  if (!property || !property.published) return null;
  return property;
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const property = await load(slug);
  if (!property) return { title: "Listing not found" };
  const title = property.seoTitle || `${property.title} · ${formatPrice(property)}`;
  const description =
    property.seoDescription ||
    `${property.bedrooms} bed ${property.propertyType} at ${shortAddress(property)} — ${formatPrice(property)}.`;
  const image = property.coverImage || property.images?.[0]?.url;
  return {
    title,
    description,
    openGraph: { title, description, images: image ? [{ url: image }] : undefined, type: "website" },
  };
}

export default async function PropertyDetailPage({ params }: Props) {
  const { slug } = await params;
  const property = await load(slug);
  if (!property) notFound();

  incrementViews(property.id);

  const [similar, chrome] = await Promise.all([
    queryProperties({
      city: property.city ?? undefined,
      propertyType: property.propertyType,
      limit: 6,
      sort: "newest",
    }),
    getSiteChrome(),
  ]);

  const related = similar.filter((p) => p.id !== property.id).slice(0, 3);

  const blocks = [
    chrome.header,
    ...propertyDetailBlocks(property, related),
    chrome.footer,
  ].filter(Boolean) as BlockNode[];

  return (
    <PageRenderer
      blocks={blocks}
      settings={chrome.settings}
      slug={`properties/${property.slug}`}
      pageId={property.id}
      title={property.title}
    />
  );
}
