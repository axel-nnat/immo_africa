import { describe, expect, it } from "vitest";
import { OFFLINE_LISTING_CAPACITY } from "../constants";
import { remove, touch } from "../lruIndex";

function fill(count: number) {
  let order: string[] = [];
  let evicted: string[] = [];
  for (let i = 1; i <= count; i++) {
    const result = touch(order, String(i));
    order = result.order;
    evicted = evicted.concat(result.evicted);
  }
  return { order, evicted };
}

describe("lruIndex", () => {
  it("la capacité par défaut est exactement 50", () => {
    expect(OFFLINE_LISTING_CAPACITY).toBe(50);
  });

  it.each([
    [49, 49, 0],
    [50, 50, 0],
    [51, 50, 1],
  ])("après %i consultations : %i conservées, %i évincée(s)", (views, kept, dropped) => {
    const { order, evicted } = fill(views);
    expect(order).toHaveLength(kept);
    expect(evicted).toHaveLength(dropped);
  });

  it("la 51e consultation évince la plus ancienne (id 1) et garde la plus récente en tête", () => {
    const { order, evicted } = fill(51);
    expect(evicted).toEqual(["1"]);
    expect(order[0]).toBe("51");
    expect(order).not.toContain("1");
    expect(order).toContain("2");
  });

  it("reconsulter une annonce la remonte en tête sans doublon ni éviction", () => {
    const result = touch(["c", "b", "a"], "a");
    expect(result.order).toEqual(["a", "c", "b"]);
    expect(result.evicted).toEqual([]);
  });

  it("évince la bonne annonce : la reconsultée est protégée", () => {
    let state = { order: [] as string[], evicted: [] as string[] };
    for (const id of ["a", "b", "c"]) state = touch(state.order, id, 3);
    state = touch(state.order, "a", 3); // a redevient récente
    state = touch(state.order, "d", 3); // doit évincer b, pas a
    expect(state.order).toEqual(["d", "a", "c"]);
    expect(state.evicted).toEqual(["b"]);
  });

  it("retourne plusieurs évincés, du plus ancien au moins ancien", () => {
    const result = touch(["e", "d", "c", "b", "a"], "f", 3);
    expect(result.order).toEqual(["f", "e", "d"]);
    expect(result.evicted).toEqual(["a", "b", "c"]);
  });

  it.each([0, -1, 1.5, Number.NaN])("refuse la capacité invalide %s", (capacity) => {
    expect(() => touch([], "a", capacity)).toThrow(RangeError);
  });

  it("remove retire un identifiant sans toucher aux autres", () => {
    expect(remove(["c", "b", "a"], "b")).toEqual(["c", "a"]);
    expect(remove(["a"], "zzz")).toEqual(["a"]);
  });
});
