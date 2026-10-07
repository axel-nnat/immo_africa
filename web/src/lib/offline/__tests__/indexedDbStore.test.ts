import "fake-indexeddb/auto";
import { IndexedDbStore } from "../indexedDbStore";
import { runStoreContract } from "./storeContract";

let databaseSequence = 0;

runStoreContract(
  "IndexedDbStore",
  () => new IndexedDbStore(`immoafrica-offline-test-${++databaseSequence}`),
);
