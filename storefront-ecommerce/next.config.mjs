/** @type {import('next').NextConfig} */

// Optional: comma-separated hostnames for next/image remotePatterns, e.g.
// NEXT_PUBLIC_IMAGE_DOMAINS=cdn.client.com,files.client.com
const extraImageHosts = (process.env.NEXT_PUBLIC_IMAGE_DOMAINS || '')
  .split(/[,;\s]+/)
  .map((h) => h.trim().toLowerCase())
  .filter(Boolean)
  .map((hostname) => ({ protocol: 'https', hostname }));

const configuredBasePath = (process.env.NEXT_PUBLIC_BASE_PATH || '').trim();
const basePath = configuredBasePath && configuredBasePath !== '/'
  ? `/${configuredBasePath.replace(/^\/+|\/+$/g, '')}`
  : '';

const nextConfig = {
  output: 'export',
  ...(basePath ? { basePath } : {}),
  reactStrictMode: true,
  trailingSlash: true,
  images: {
    unoptimized: true,
    remotePatterns: [
      ...extraImageHosts,
    ],
  },
  // Disable powered-by header in static export.
  poweredByHeader: false,
  // Force the static-page generator to a single in-process worker. Without
  // this, Next.js spawns N child workers (`cmd.exe` -> node) which on some
  // Windows hosts intermittently fails with `[Error: spawn UNKNOWN]` (libuv
  // errno -4094, UV_UNKNOWN) when the parent path contains spaces or when
  // antivirus throttles process creation. Single-worker is slower but
  // deterministic on Hostinger build boxes.
  experimental: {
    cpus: 1,
    workerThreads: false,
  },
};

export default nextConfig;
