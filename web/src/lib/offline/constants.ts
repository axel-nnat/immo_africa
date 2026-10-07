/**
 * Constantes du cache hors-ligne, partagées avec le service worker et la vue
 * autonome public/offline-viewer.js.
 */
export const OFFLINE_LISTING_CAPACITY = 50;
export const OFFLINE_SNAPSHOT_TTL_DAYS = 7;
export const OFFLINE_SCHEMA_VERSION = 1;
export const OFFLINE_MAX_PRECACHED_PHOTOS = 3;
/** Entrées supplémentaires évincées avant la seconde tentative après un dépassement de quota. */
export const OFFLINE_QUOTA_EXTRA_EVICTION = 5;

export const OFFLINE_DB_NAME = "immoafrica-offline";
export const OFFLINE_DB_VERSION = 1;
export const OFFLINE_STORE_LISTINGS = "listings";
export const OFFLINE_STORE_META = "meta";
export const OFFLINE_META_ORDER_KEY = "order";

export const MS_PER_DAY = 86_400_000;
