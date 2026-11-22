import type { Metadata } from "next";
import PageRenderer from "@/components/PageRenderer";
import type { BlockNode } from "@/lib/types";
import { countProperties, getCities, getSiteChrome, queryProperties } from "@/lib/realestate";
import { searchResultsBlocks } from "@/lib/property-blocks";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

const PER_PAGE = 9;

type Props = { searchParams: Promise<Record<string, string | string[] | undefined>> };

const first = (v: string | string[] | undefined) => (Array.isArray(v) ? v[0] : v) ?? "";

export const metadata: Metadata = {
  title: "Properties for sale & rent",
  description: "Browse verified homes, apartments and villas. Filter by area, price, bedrooms and more.",
};

export default async function PropertiesPage({ searchParams }: Props) {
  await ensureSeed();
  const sp = await searchParams;
  const query: Record<string, string> = {
    q: first(sp.q),
    city: first(sp.city),
    listingType: first(sp.listingType),
    propertyType: first(sp.propertyType),
    beds: first(sp.beds),
    baths: first(sp.baths),
    minPrice: first(sp.minPrice),
    maxPrice: first(sp.maxPrice),
    sort: first(sp.sort) || "newest",
  };
  Object.keys(query).forEach((k) => !query[k] && delete query[k]);

  const page = Math.max(1, Number(first(sp.page) || 1));
  const filters = {
    q: query.q || undefined,
    city: query.city || undefined,
    listingType: query.listingType || undefined,
    propertyType: query.propertyType || undefined,
    beds: query.beds ? Number(query.beds) : undefined,
    baths: query.baths ? Number(query.baths) : undefined,
    minPrice: query.minPrice ? Number(query.minPrice) : undefined,
    maxPrice: query.maxPrice ? Number(query.maxPrice) : undefined,
    sort: (query.sort as any) ?? "newest",
    limit: PER_PAGE,
    offset: (page - 1) * PER_PAGE,
  };

  const [results, total, cities, chrome] = await Promise.all([
    queryProperties(filters),
    countProperties(filters),
    getCities(),
    getSiteChrome(),
  ]);

  const blocks = [
    chrome.header,
    ...searchResultsBlocks({ results, total, cities, query, page, perPage: PER_PAGE }),
    chrome.footer,
  ].filter(Boolean) as BlockNode[];

  return <PageRenderer blocks={blocks} settings={chrome.settings} slug="properties" title="Properties" />;
}
