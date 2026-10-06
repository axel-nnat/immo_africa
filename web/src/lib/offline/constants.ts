/**
 * Constantes du cache hors-ligne (lot 8B-1).
 * Partagées avec le Service Worker et la vue hors-ligne autonome (lot 8B-2) :
 * toute modification ici doit être répercutée dans public/offline/viewer.js
 * (un test de cohérence est prévu en 8B-2).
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
