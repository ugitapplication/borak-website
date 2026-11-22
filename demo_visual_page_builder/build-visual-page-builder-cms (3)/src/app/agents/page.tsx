import type { Metadata } from "next";
import PageRenderer from "@/components/PageRenderer";
import { createBlock } from "@/lib/blocks/registry";
import type { BlockNode } from "@/lib/types";
import { getSiteChrome, queryAgents } from "@/lib/realestate";
import { ensureSeed } from "@/lib/seed";

export const dynamic = "force-dynamic";

export const metadata: Metadata = {
  title: "Our agents",
  description: "Local property specialists with real neighbourhood knowledge.",
};

function mk(type: string, props: Record<string, any> = {}, styles: Record<string, any> = {}, children?: BlockNode[]): BlockNode {
  const n = createBlock(type, props);
  n.styles = { ...(n.styles ?? {}), ...styles };
  if (children) n.children = children;
  return n;
}

export default async function AgentsPage() {
  await ensureSeed();
  const [list, chrome] = await Promise.all([queryAgents({ limit: 50 }), getSiteChrome()]);

  const content = mk(
    "section",
    {},
    { paddingTop: 72, paddingBottom: 88, maxWidth: 1280 },
    [
      mk("heading", { text: "Meet the team", level: "h1" }, { fontSize: 46, letterSpacing: -0.03 }),
      mk(
        "text",
        { html: "Every agent here lives in the areas they sell. No call centres, no hand-offs — you work with the person who knows the street." },
        { fontSize: 17, lineHeight: 1.7, textColor: "#4A5568", maxWidth: 640, marginTop: 14, marginBottom: 44 },
      ),
      mk("agentGrid", { agents: list, heading: "", subheading: "", columns: 4, source: "all", limit: 50 }),
    ],
  );

  const blocks = [chrome.header, content, chrome.footer].filter(Boolean) as BlockNode[];
  return <PageRenderer blocks={blocks} settings={chrome.settings} slug="agents" title="Agents" />;
}
