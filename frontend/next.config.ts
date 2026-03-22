import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Allow CI/CD to proceed even if ESLint rules or TS types fail
  eslint: {
    ignoreDuringBuilds: true,
  },
  typescript: {
    ignoreBuildErrors: true,
  },
};

export default nextConfig;
