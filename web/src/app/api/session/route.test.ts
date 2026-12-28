// @vitest-environment node
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { GET as relayGet, POST as relayPost } from "../backend/[...path]/route";
import { DELETE, POST } from "./route";

const cookieStore = new Map<string, string>();
const requestHeaders = new Headers();
vi.mock("next/headers", () => ({
  cookies: async () => ({
    get: (name: string) => (cookieStore.has(name) ? { value: cookieStore.get(name) } : undefined),
  }),
  headers: async () => requestHeaders,
}));

function request(url: string, method: string, body?: object, origin: string | null = "http://site.test"): Request {
  return new Request(`http://site.test${url}`, {
    method,
    headers: { host: "site.test", ...(origin ? { origin } : {}), "content-type": "application/json" },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
}

const fetchMock = vi.fn();
beforeEach(() => vi.stubGlobal("fetch", fetchMock));
afterEach(() => {
  cookieStore.clear();
  requestHeaders.delete("x-forwarded-for");
  fetchMock.mockReset();
  vi.unstubAllGlobals();
});

describe("session", () => {
  it("stores a token accepted by the API in an httpOnly cookie", async () => {
    fetchMock.mockResolvedValue(Response.json({ data: { id: 1, role: "owner" } }));
    const response = await POST(request("/api/session", "POST", { token: "1|abcdefghijkl" }));
    const cookie = response.headers.get("set-cookie") ?? "";
    expect(response.status).toBe(200);
    expect(cookie).toContain("HttpOnly");
    expect(cookie.toLowerCase()).toContain("samesite=lax");
    expect(await response.text()).not.toContain("abcdefghijkl");
  });

  it("refuses a token rejected by the API", async () => {
    fetchMock.mockResolvedValue(new Response("", { status: 401 }));
    const response = await POST(request("/api/session", "POST", { token: "1|abcdefghijkl" }));
    expect(response.status).toBe(401);
    expect(response.headers.get("set-cookie")).toBeNull();
  });

  it.each(["https://autre.test", null])("refuses writes from origin %s", async (origin) => {
    cookieStore.set("immoafrica_session", "1|abcdefghijkl");
    expect((await POST(request("/api/session", "POST", { token: "1|abcdefghijkl" }, origin))).status).toBe(403);
    expect((await DELETE(request("/api/session", "DELETE", undefined, origin))).status).toBe(403);
    const params = { params: Promise.resolve({ path: ["listings"] }) };
    expect((await relayPost(request("/api/backend/listings", "POST", {}, origin), params)).status).toBe(403);
    expect(fetchMock).not.toHaveBeenCalled();
  });

  it("logs out even when the API is down", async () => {
    cookieStore.set("immoafrica_session", "1|abcdefghijkl");
    fetchMock.mockRejectedValue(new Error("panne"));
    const response = await DELETE(request("/api/session", "DELETE"));
    expect(response.status).toBe(200);
    expect(response.headers.get("set-cookie")).toContain("immoafrica_session=;");
  });
});

describe("relay", () => {
  it("adds the token and the visitor address, and keeps the API status", async () => {
    cookieStore.set("immoafrica_session", "1|abcdefghijkl");
    requestHeaders.set("x-forwarded-for", "203.0.113.7");
    fetchMock.mockResolvedValue(Response.json({ message: "non" }, { status: 422 }));
    const response = await relayGet(request("/api/backend/listings/mine?page=2", "GET"), {
      params: Promise.resolve({ path: ["listings", "mine"] }),
    });
    expect(response.status).toBe(422);
    expect(fetchMock.mock.calls[0][0]).toMatch(/\/api\/v1\/listings\/mine\?page=2$/);
    expect(fetchMock.mock.calls[0][1].headers).toMatchObject({
      Authorization: "Bearer 1|abcdefghijkl",
      "X-Forwarded-For": "203.0.113.7",
    });
  });

  it("requires a session and cannot leave the API prefix", async () => {
    const path = { params: Promise.resolve({ path: ["..", "user"] }) };
    expect((await relayGet(request("/api/backend/x", "GET"), path)).status).toBe(401);
    cookieStore.set("immoafrica_session", "1|abcdefghijkl");
    expect((await relayGet(request("/api/backend/x", "GET"), path)).status).toBe(400);
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
