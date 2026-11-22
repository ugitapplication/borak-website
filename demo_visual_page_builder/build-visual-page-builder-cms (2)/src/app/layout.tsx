import type { Metadata } from "next";
import type { ReactNode } from "react";
import { Inter, Plus_Jakarta_Sans, Playfair_Display, JetBrains_Mono } from "next/font/google";
import "./globals.css";

const inter = Inter({
  subsets: ["latin"],
  variable: "--font-inter",
  display: "swap",
});

const jakarta = Plus_Jakarta_Sans({
  subsets: ["latin"],
  variable: "--font-jakarta",
  display: "swap",
});

const playfair = Playfair_Display({
  subsets: ["latin"],
  variable: "--font-playfair",
  display: "swap",
});

const jetbrains = JetBrains_Mono({
  subsets: ["latin"],
  variable: "--font-mono",
  display: "swap",
});

export const metadata: Metadata = {
  title: "EstateCraft CMS — Real Estate Visual Page Builder & Property Manager",
  description:
    "Complete Real Estate CMS with WordPress-grade drag-and-drop visual page editor, live property listings, mortgage calculators, agent directory, and tour lead inbox.",
};

export default function RootLayout({ children }: { children: ReactNode }) {
  return (
    <html
      lang="en"
      className={`${inter.variable} ${jakarta.variable} ${playfair.variable} ${jetbrains.variable}`}
    >
      <body className="bg-[#F4F4F2] text-[#111827] font-sans antialiased selection:bg-blue-600/15 selection:text-blue-900">
        {children}
      </body>
    </html>
  );
}
