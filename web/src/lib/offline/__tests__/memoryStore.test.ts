import { MemoryStore } from "../store";
import { runStoreContract } from "./storeContract";

runStoreContract("MemoryStore", () => new MemoryStore());
