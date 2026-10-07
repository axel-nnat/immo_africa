import { generateSW } from "workbox-build";

const { count, size, warnings } = await generateSW({
  globDirectory: "public",
  globPatterns: ["offline.html", "offline-viewer.js", "manifest.webmanifest", "icons/*.svg"],
  swDest: "public/sw.js",
  navigateFallback: "/offline.html",
  navigateFallbackDenylist: [/^\/api\//, /^\/admin\//, /^\/_next\//],
  cleanupOutdatedCaches: true,
  clientsClaim: true,
  skipWaiting: true,
  runtimeCaching: [
    {
      urlPattern: ({ request }) => request.destination === "image",
      handler: "CacheFirst",
      options: {
        cacheName: "immoafrica-listing-images-v1",
        expiration: {
          maxEntries: 150,
          maxAgeSeconds: 7 * 24 * 60 * 60,
        },
        cacheableResponse: { statuses: [0, 200] },
      },
    },
  ],
});

for (const warning of warnings) console.warn(warning);
console.log(`Workbox service worker generated (${count} files, ${size} bytes precached).`);
