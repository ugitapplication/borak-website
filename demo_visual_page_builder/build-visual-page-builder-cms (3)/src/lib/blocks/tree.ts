import type { BlockNode } from "@/lib/types";

export function uid(prefix = "b") {
  return `${prefix}_${Math.random().toString(36).slice(2, 9)}${Date.now().toString(36).slice(-3)}`;
}

export type Location = {
  node: BlockNode;
  parent: BlockNode[];
  index: number;
  parentId: string | null;
  depth: number;
};

export function findLocation(
  tree: BlockNode[],
  id: string,
  parentId: string | null = null,
  depth = 0,
): Location | null {
  for (let i = 0; i < tree.length; i++) {
    const node = tree[i];
    if (node.id === id) return { node, parent: tree, index: i, parentId, depth };
    if (node.children?.length) {
      const found = findLocation(node.children, id, node.id, depth + 1);
      if (found) return found;
    }
  }
  return null;
}

export function findNode(tree: BlockNode[], id: string): BlockNode | null {
  return findLocation(tree, id)?.node ?? null;
}

export function cloneTree<T>(v: T): T {
  return JSON.parse(JSON.stringify(v)) as T;
}

export function withNewIds(node: BlockNode): BlockNode {
  return {
    ...cloneTree(node),
    id: uid(),
    children: node.children?.map(withNewIds),
  };
}

export function updateNode(
  tree: BlockNode[],
  id: string,
  patch: Partial<BlockNode> | ((n: BlockNode) => Partial<BlockNode>),
): BlockNode[] {
  const next = cloneTree(tree);
  const loc = findLocation(next, id);
  if (!loc) return next;
  const changes = typeof patch === "function" ? patch(loc.node) : patch;
  if (changes.props) loc.node.props = { ...loc.node.props, ...changes.props };
  if (changes.styles) loc.node.styles = { ...loc.node.styles, ...changes.styles };
  if (changes.children) loc.node.children = changes.children;
  if (changes.type) loc.node.type = changes.type;
  return next;
}

export function insertNode(
  tree: BlockNode[],
  parentId: string | null,
  index: number,
  node: BlockNode,
): BlockNode[] {
  const next = cloneTree(tree);
  if (parentId === null) {
    const i = Math.max(0, Math.min(index, next.length));
    next.splice(i, 0, node);
    return next;
  }
  const loc = findLocation(next, parentId);
  if (!loc) return next;
  loc.node.children = loc.node.children ?? [];
  const i = Math.max(0, Math.min(index, loc.node.children.length));
  loc.node.children.splice(i, 0, node);
  return next;
}

export function removeNode(tree: BlockNode[], id: string): BlockNode[] {
  const next = cloneTree(tree);
  const loc = findLocation(next, id);
  if (!loc) return next;
  loc.parent.splice(loc.index, 1);
  return next;
}

export function isDescendant(tree: BlockNode[], ancestorId: string, id: string) {
  const ancestor = findNode(tree, ancestorId);
  if (!ancestor) return false;
  let found = false;
  const walk = (nodes: BlockNode[]) => {
    for (const n of nodes) {
      if (n.id === id) found = true;
      if (n.children) walk(n.children);
    }
  };
  if (ancestor.children) walk(ancestor.children);
  return found;
}

export function moveNode(
  tree: BlockNode[],
  id: string,
  toParentId: string | null,
  toIndex: number,
): BlockNode[] {
  if (id === toParentId) return tree;
  if (toParentId && isDescendant(tree, id, toParentId)) return tree;
  const loc = findLocation(tree, id);
  if (!loc) return tree;
  const moving = cloneTree(loc.node);
  let next = removeNode(tree, id);
  // adjust index if moving within the same parent downwards
  let index = toIndex;
  if (loc.parentId === toParentId && loc.index < toIndex) index = toIndex - 1;
  next = insertNode(next, toParentId, index, moving);
  return next;
}

export function duplicateNode(tree: BlockNode[], id: string): { tree: BlockNode[]; newId: string } {
  const loc = findLocation(tree, id);
  if (!loc) return { tree, newId: id };
  const copy = withNewIds(loc.node);
  return { tree: insertNode(tree, loc.parentId, loc.index + 1, copy), newId: copy.id };
}

export function moveByOffset(tree: BlockNode[], id: string, offset: number): BlockNode[] {
  const loc = findLocation(tree, id);
  if (!loc) return tree;
  const target = loc.index + offset;
  if (target < 0 || target >= loc.parent.length) return tree;
  return moveNode(tree, id, loc.parentId, target);
}

export function flatten(
  tree: BlockNode[],
  parentId: string | null = null,
  depth = 0,
  out: { node: BlockNode; parentId: string | null; depth: number; index: number }[] = [],
) {
  tree.forEach((node, index) => {
    out.push({ node, parentId, depth, index });
    if (node.children?.length) flatten(node.children, node.id, depth + 1, out);
  });
  return out;
}

export function countBlocks(tree: BlockNode[]): number {
  return tree.reduce((acc, n) => acc + 1 + (n.children ? countBlocks(n.children) : 0), 0);
}

export function slugify(input: string) {
  return input
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-")
    .replace(/^-|-$/g, "");
}

export function plainText(html?: string) {
  if (!html) return "";
  return html.replace(/<[^>]*>/g, "").replace(/&nbsp;/g, " ").trim();
}
