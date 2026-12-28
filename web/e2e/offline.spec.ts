import { expect, test } from "@playwright/test";

test("keeps at most 50 recent listings and the latest detail available offline", async ({ page, context }) => {
  await page.goto("/recherche");
  await expect(page.getByRole("link", { name: "Appartement lumineux de test 51" })).toBeVisible();
  await page.getByRole("link", { name: "Appartement lumineux de test 51" }).click();
  await expect(page.getByRole("heading", { name: "Appartement lumineux de test 51" })).toBeVisible();

  await page.waitForFunction(async () => {
    const request = indexedDB.open("immoafrica-offline", 1);
    const database = await new Promise<IDBDatabase>((resolve, reject) => {
      request.onsuccess = () => resolve(request.result);
      request.onerror = () => reject(request.error);
    });
    if (!database.objectStoreNames.contains("listings")) return false;
    const transaction = database.transaction("listings", "readonly");
    const read = transaction.objectStore("listings").getAll();
    const snapshots = await new Promise<Array<{ id: string; detail?: { description?: string } }>>(
      (resolve, reject) => {
        read.onsuccess = () => resolve(read.result);
        read.onerror = () => reject(read.error);
      },
    );
    return snapshots.length === 50 &&
      snapshots.some((snapshot) => snapshot.id === "51" &&
        snapshot.detail?.description === "Deux chambres près du marché central — annonce 51.") &&
      !snapshots.some((snapshot) => snapshot.id === "1");
  });
  await page.waitForFunction(() => Boolean(navigator.serviceWorker.controller));
  await page.reload();
  // Connecté, une page rechargée reste la vraie page, jamais la version hors-ligne.
  await expect(page.getByRole("heading", { name: "Appartement lumineux de test 51" })).toBeVisible();
  await expect(page.getByRole("navigation", { name: "Navigation principale" })).toBeVisible();
  await expect(page.getByText("Mode hors-ligne actif")).toHaveCount(0);

  await context.setOffline(true);
  await page.goto("/annonce/51");
  await expect(page.getByRole("status")).toHaveText("Mode hors-ligne actif");
  await expect(page.getByRole("heading", { name: "Appartement lumineux de test 51" })).toBeVisible();
  await expect(page.getByText("Face au marché central, Akwa, Douala")).toBeVisible();

  await page.goto("/recherche");
  await expect(page.getByRole("link", { name: "Appartement lumineux de test 51" })).toBeVisible();
 await expect(page.getByRole("link", { name: "Appartement lumineux de test 1", exact: true })).toHaveCount(0);
});
