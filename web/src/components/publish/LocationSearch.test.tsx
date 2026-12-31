import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { LocationSearch } from "./LocationSearch";

afterEach(cleanup);

function mockResults(results: unknown[]) {
  const fetchMock = vi.fn().mockResolvedValue(
    new Response(JSON.stringify({ success: true, data: { results } }), { headers: { "Content-Type": "application/json" } }),
  );
  vi.stubGlobal("fetch", fetchMock);
  return fetchMock;
}

describe("recherche de lieu sur la carte", () => {
  it("place directement le point quand un seul lieu est trouvé", async () => {
    const fetchMock = mockResults([{ label: "Carrefour Kotto, Bonamoussadi, Douala V", lat: 4.07, lng: 9.76 }]);
    const onPick = vi.fn();
    render(<LocationSearch city="Douala" suggestion="Carrefour Kotto" onPick={onPick} />);

    fireEvent.click(screen.getByRole("button", { name: "Chercher « Carrefour Kotto » sur la carte" }));

    await waitFor(() => expect(onPick).toHaveBeenCalledWith(expect.objectContaining({ lat: 4.07, lng: 9.76 })));
    expect(String(fetchMock.mock.calls[0][0])).toContain("/api/backend/geocode?q=Carrefour+Kotto&city=Douala");
  });

  it("laisse choisir parmi plusieurs lieux", async () => {
    mockResults([
      { label: "Bonapriso, Douala I", lat: 4.03, lng: 9.69 },
      { label: "Bonapriso, Yaoundé", lat: 3.86, lng: 11.5 },
    ]);
    const onPick = vi.fn();
    render(<LocationSearch city="" suggestion="" onPick={onPick} />);

    fireEvent.change(screen.getByRole("searchbox"), { target: { value: "Bonapriso" } });
    fireEvent.keyDown(screen.getByRole("searchbox"), { key: "Enter" });
    fireEvent.click(await screen.findByRole("button", { name: "Bonapriso, Douala I" }));

    expect(onPick).toHaveBeenCalledWith(expect.objectContaining({ lat: 4.03 }));
  });
});
