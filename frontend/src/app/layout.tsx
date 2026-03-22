import type { Metadata } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import "./globals.css";
import { Providers } from "./providers";
import { LocaleProvider } from "@/components/locale-provider";
import { headers, cookies } from 'next/headers';
import { GlobalSearch } from "@/components/global-search";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

export const metadata: Metadata = {
  title: "CRM Platform",
  description: "Access your Italy CRM workspace.",
};

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const h = await headers();
  const c = await cookies();
  let initialLocale: 'en'|'fr'|'it' = 'en';
  try {
    const stored = c.get('account_locale')?.value || '';
    const hdr = h.get('accept-language') || '';
    const prefer = (stored || hdr.split(',')[0] || 'en').slice(0,2).toLowerCase();
    if (['en','fr','it'].includes(prefer)) initialLocale = prefer as 'en'|'fr'|'it';
  } catch {}
  return (
    <html lang={initialLocale}>
      <body className={`${geistSans.variable} ${geistMono.variable} antialiased bg-slate-950 text-slate-50`}>
        <LocaleProvider initialLocale={initialLocale}>
          <Providers>
            {children}
            <GlobalSearch />
          </Providers>
        </LocaleProvider>
      </body>
    </html>
  );
}
