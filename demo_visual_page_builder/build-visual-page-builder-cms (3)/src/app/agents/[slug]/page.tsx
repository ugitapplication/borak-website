import type { Metadata } from "next";
import { notFound } from "next/navigation";
import PageRenderer from "@/components/PageRenderer";
import { createBlock } from "@/lib/blocks/registry";
import type { BlockNode } from "@/lib/types";
import { getAgentBySlug, getSiteChrome, queryProperties } from "@/lib/realestate";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

type Props = { params: Promise<{ slug: string }> };

function mk(type: string, props: Record<string, any> = {}, styles: Record<string, any> = {}, children?: BlockNode[]): BlockNode {
  const n = createBlock(type, props);
  n.styles = { ...(n.styles ?? {}), ...styles };
  if (children) n.children = children;
  return n;
}

async function load(slug: string) {
  await ensureSeed();
  return getAgentBySlug(slug);
}

export async function generateMetadata({ params }: Props): Promise<Metadata> {
  const { slug } = await params;
  const agent = await load(slug);
  if (!agent) return { title: "Agent not found" };
  return { title: `${agent.name} — ${agent.role}`, description: agent.bio.slice(0, 160) };
}

export default async function AgentPage({ params }: Props) {
  const { slug } = await params;
  const agent = await load(slug);
  if (!agent || !agent.published) notFound();

  const [listings, chrome] = await Promise.all([
    queryProperties({ agentId: agent.id, limit: 6, sort: "featured" }),
    getSiteChrome(),
  ]);

  const profile = mk("section", {}, { paddingTop: 64, paddingBottom: 24, maxWidth: 1280 }, [
    mk("columns", { gap: 40, verticalAlign: "center" }, {}, [
      mk("column", { width: 34 }, {}, [
        mk("image", { src: agent.photo ?? "", alt: agent.name }, { radius: 24, width: 320, maxWidth: 320 }),
      ]),
      mk("column", { width: 66 }, {}, [
        mk("text", { html: agent.role }, { fontSize: 12, letterSpacing: 0.16, textTransform: "uppercase", textColor: "#FF6B3D", fontWeight: 700 }),
        mk("heading", { text: agent.name, level: "h1" }, { fontSize: 44, letterSpacing: -0.03, marginTop: 8 }),
        mk("text", { html: agent.bio || "No bio yet." }, { fontSize: 16.5, lineHeight: 1.8, textColor: "#414A57", marginTop: 16 }),
        agent.phone || agent.email
          ? mk("text", { html: [agent.phone ? `<strong>${agent.phone}</strong>` : "", agent.email ?? ""].filter(Boolean).join(" · ") }, { fontSize: 15, marginTop: 16 })
          : mk("spacer", { height: 1 }),
        agent.specialties?.length
          ? mk("amenities", { items: agent.specialties, title: "", style: "chips", columns: 3 }, { marginTop: 18 })
          : mk("spacer", { height: 1 }),
      ]),
    ]),
  ]);

  const listingsSection = mk("section", {}, { paddingTop: 40, paddingBottom: 40, maxWidth: 1280 }, [
    mk("propertyGrid", {
      heading: `${agent.name.split(" ")[0]}'s current listings`,
      subheading: listings.length ? `${listings.length} homes available right now.` : "Nothing live at the moment.",
      properties: listings,
      columns: 3,
      showViewAll: false,
    }),
  ]);

  const contact = mk("section", {}, { paddingTop: 24, paddingBottom: 80, maxWidth: 900 }, [
    mk("group", {}, { radius: 24, paddingTop: 8, paddingBottom: 8, paddingLeft: 8, paddingRight: 8 }, [
      mk("contactAgent", {
        agentId: agent.id,
        agent,
        title: `Work with ${agent.name.split(" ")[0]}`,
        subtitle: "Send a message and you'll get a reply the same working day.",
        enquiryTypes: true,
        phone: true,
        submitLabel: "Send message",
        id: "enquiry",
      }, { background: "transparent", shadow: "", paddingTop: 20, paddingBottom: 20, paddingLeft: 20, paddingRight: 20 }),
    ]),
  ]);

  const blocks = [chrome.header, profile, listingsSection, contact, chrome.footer].filter(Boolean) as BlockNode[];
  return <PageRenderer blocks={blocks} settings={chrome.settings} slug={`agents/${agent.slug}`} pageId={agent.id} title={agent.name} />;
}
