import { createListingCache } from "./listingCache";
import { IndexedDbStore } from "./indexedDbStore";

export const listingCache = createListingCache(new IndexedDbStore());
