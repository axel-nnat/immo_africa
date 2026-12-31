import { describe, expect, it } from "vitest";
import type { Panorama } from "@/lib/panoramas";
import { mergeRooms } from "./PanoramaManager";

const room = (id: string, links: string[] = []): Panorama => ({
  id,
  room: id,
  url: `https://img.test/${id}.webp`,
  preview_url: `https://img.test/${id}.jpg`,
  yaw: 0,
  links: links.map((to) => ({ to, yaw: 0, pitch: 0 })),
});

describe("éditeur de visite", () => {
  it("garde les modifications locales et ajoute la nouvelle pièce à la fin", () => {
    const local = [{ ...room("b"), room: "Cuisine renommée" }, room("a", ["b"])];
    const merged = mergeRooms(local, [room("a"), room("b"), room("c")]);
    expect(merged.map((item) => item.id)).toEqual(["b", "a", "c"]);
    expect(merged[0].room).toBe("Cuisine renommée");
    expect(merged[1].links).toHaveLength(1);
  });

  it("retire les passages vers une pièce supprimée", () => {
    const merged = mergeRooms([room("a", ["b"]), room("b")], [room("a")]);
    expect(merged).toHaveLength(1);
    expect(merged[0].links).toEqual([]);
  });
});
