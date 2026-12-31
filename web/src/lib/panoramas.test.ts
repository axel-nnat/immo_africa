import { describe, expect, it } from "vitest";
import { isPanoramaRatio, mapPanoramas } from "./panoramas";

describe("visite 360°", () => {
  it("reconnaît le format d'une photo 360°", () => {
    expect(isPanoramaRatio(4096, 2048)).toBe(true);
    expect(isPanoramaRatio(6000, 3010)).toBe(true);
    expect(isPanoramaRatio(4000, 3000)).toBe(false);
  });

  it("écarte les pièces mal formées et les passages vers des pièces absentes", () => {
    const rooms = mapPanoramas([
      { id: "a", room: "Salon", url: "https://img.test/a.webp", preview_url: "https://img.test/a.jpg", yaw: "1.5", links: [{ to: "b", yaw: 0.2, pitch: -0.1 }, { to: "x", yaw: 0, pitch: 0 }, { to: "a", yaw: 0, pitch: 0 }] },
      { id: "b", room: "  ", url: "https://img.test/b.webp", links: null },
      { id: "c", url: "javascript:alert(1)" },
      "n'importe quoi",
    ]);
    expect(rooms).toHaveLength(2);
    expect(rooms[0]).toMatchObject({ room: "Salon", yaw: 1.5, links: [{ to: "b", yaw: 0.2, pitch: -0.1 }] });
    expect(rooms[1]).toMatchObject({ room: "Pièce", preview_url: "https://img.test/b.webp", links: [] });
  });
});
