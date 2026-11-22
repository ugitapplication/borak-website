"use client";

import { createContext, useContext } from "react";
import type { PageSettings } from "@/lib/types";

export type PageRuntime = {
  settings: PageSettings;
  slug?: string;
  pageId?: number;
  title?: string;
};

export const PageContext = createContext<PageRuntime>({ settings: {} });

export function usePageRuntime() {
  return useContext(PageContext);
}
