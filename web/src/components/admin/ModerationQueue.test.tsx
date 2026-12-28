import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/react";
import { afterEach, describe, expect, it, vi } from "vitest";
import { ModerationQueue } from "./ModerationQueue";

const listing = {
  id: 42,
  owner: { id: 5, name: "Propriétaire test" },
  title: "Studio à Akwa",
  description: "Proche des commerces.",
  price: 90000,
  price_period: "month",
  city: "Douala",
  neighborhood: "Akwa",
  landmark: "Face au marché",
  photo_urls: [],
  video_url: null,
  media: { failed_count: 1 },
  sla: { deadline_at: "2026-10-07T04:00:00+01:00", elapsed_minutes: 95, remaining_minutes: 25, state: "warning" as const },
  flags: [{ code: "few_photos", label_fr: "Peu de photos", points: 15 }],
};

function response(body: unknown, status = 200): Response {
  return new Response(JSON.stringify(body), { status, headers: { "Content-Type": "application/json" } });
}

afterEach(() => {
  cleanup();
  vi.unstubAllGlobals();
});

describe("ModerationQueue", () => {
  it("loads the admin queue and displays SLA and risk flags", async () => {
    const fetchMock = vi.fn().mockResolvedValue(response({ success: true, data: { data: [listing] } }));
    vi.stubGlobal("fetch", fetchMock);
    render(<ModerationQueue />);


    expect(await screen.findByRole("heading", { name: "Studio à Akwa" })).toBeTruthy();
    expect(screen.getByText("Encore 25 min")).toBeTruthy();
    expect(screen.getByText("Peu de photos (+15)")).toBeTruthy();
    expect(fetchMock).toHaveBeenCalledWith(
      expect.stringContaining("/api/backend/admin/moderation/listings"),
      expect.objectContaining({ method: "GET" }),
    );
  });

  it("sends an approval then refreshes the queue", async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(response({ success: true, data: { data: [listing] } }))
      .mockResolvedValueOnce(response({ success: true, data: listing }))
      .mockResolvedValueOnce(response({ success: true, data: { data: [] } }));
    vi.stubGlobal("fetch", fetchMock);
    render(<ModerationQueue />);

    await screen.findByRole("heading", { name: "Studio à Akwa" });
    fireEvent.click(screen.getByRole("button", { name: "Approuver" }));

    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    expect(fetchMock.mock.calls[1]?.[0]).toContain("/42/approve");
    expect(await screen.findByText("La file est vide")).toBeTruthy();
  });

  it("reports an account without the administrator role", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(response({ message: "Action réservée aux administrateurs." }, 403)));
    render(<ModerationQueue />);


    expect((await screen.findByRole("alert")).textContent).toContain(
      "Action réservée aux administrateurs.",
    );
  });

  it("reports an expired session", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(response({ message: "Unauthorized" }, 401)));
    render(<ModerationQueue />);


    expect((await screen.findByRole("alert")).textContent).toContain(
      "Votre session a expiré. Reconnectez-vous.",
    );
  });

  it("does not send a rejection without a message", async () => {
    const fetchMock = vi.fn().mockResolvedValue(response({ success: true, data: { data: [listing] } }));
    vi.stubGlobal("fetch", fetchMock);
    render(<ModerationQueue />);
    fireEvent.click(await screen.findByRole("button", { name: "Rejeter" }));
    expect((await screen.findByRole("alert")).textContent).toContain("au moins 5 caractères");
    expect(fetchMock).toHaveBeenCalledTimes(1);
  });

  it("displays an empty queue", async () => {
    vi.stubGlobal("fetch", vi.fn().mockResolvedValue(response({ success: true, data: { data: [] } })));
    render(<ModerationQueue />);


    expect(await screen.findByText("La file est vide")).toBeTruthy();
  });

  it.each([
    ["reject", "Rejeter", "fraud_suspected"],
    ["request-correction", "Demander une correction", undefined],
  ] as const)("submits %s decisions with the required owner message", async (decision, button, reasonCode) => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(response({ success: true, data: { data: [listing] } }))
      .mockResolvedValueOnce(response({ success: true, data: listing }))
      .mockResolvedValueOnce(response({ success: true, data: { data: [] } }));
    vi.stubGlobal("fetch", fetchMock);
    render(<ModerationQueue />);

    await screen.findByRole("heading", { name: "Studio à Akwa" });
    fireEvent.change(
      screen.getByLabelText("Message au propriétaire"),
      { target: { value: "Merci de compléter votre annonce." } },
    );
    fireEvent.click(screen.getByRole("button", { name: button }));

    await waitFor(() => expect(fetchMock).toHaveBeenCalledTimes(3));
    expect(fetchMock.mock.calls[1]?.[0]).toContain(`/42/${decision}`);
    const request = fetchMock.mock.calls[1]?.[1] as RequestInit;
    expect(JSON.parse(String(request.body))).toEqual({
      ...(reasonCode ? { reason_code: reasonCode } : {}),
      message: "Merci de compléter votre annonce.",
    });
  });
});
