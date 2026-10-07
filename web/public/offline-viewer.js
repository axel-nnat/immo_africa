(() => {
  "use strict";

  const DB_NAME = "immoafrica-offline";
  const LISTINGS_STORE = "listings";
  const META_STORE = "meta";
  const ORDER_KEY = "order";
  const TTL_MS = 7 * 24 * 60 * 60 * 1000;
  const hint = document.getElementById("hint");
  const content = document.getElementById("content");

  function element(tag, text, className) {
    const node = document.createElement(tag);
    if (text !== undefined) node.textContent = text;
    if (className) node.className = className;
    return node;
  }

  function readDatabase() {
    return new Promise((resolve, reject) => {
      const request = indexedDB.open(DB_NAME, 1);
      request.onsuccess = () => {
        const database = request.result;
        if (!database.objectStoreNames.contains(LISTINGS_STORE) ||
            !database.objectStoreNames.contains(META_STORE)) {
          database.close();
          resolve([]);
          return;
        }
        const transaction = database.transaction([LISTINGS_STORE, META_STORE], "readonly");
        const listingsRequest = transaction.objectStore(LISTINGS_STORE).getAll();
        const orderRequest = transaction.objectStore(META_STORE).get(ORDER_KEY);
        transaction.oncomplete = () => {
          const byId = new Map(listingsRequest.result.map((listing) => [listing.id, listing]));
          const ordered = (orderRequest.result?.value || []).flatMap((id) => {
            const item = byId.get(id);
            return item ? [item] : [];
          });
          const found = new Set(ordered.map((item) => item.id));
          resolve(ordered.concat(listingsRequest.result.filter((item) => !found.has(item.id))));
          database.close();
        };
        transaction.onerror = () => reject(transaction.error);
        transaction.onabort = () => reject(transaction.error);
      };
      request.onerror = () => reject(request.error);
    });
  }

  function field(detail, key) {
    const value = detail && detail[key];
    return typeof value === "string" || typeof value === "number" ? String(value) : "";
  }

  function formatLocation(detail) {
    return field(detail, "display_location") || [
      field(detail, "landmark"),
      field(detail, "neighborhood"),
      field(detail, "city"),
    ].filter(Boolean).join(", ") || "Localisation non communiquée";
  }

  function price(detail) {
    const amount = Number(detail && detail.price);
    if (!Number.isFinite(amount) || amount <= 0) return "Prix non communiqué";
    return `${new Intl.NumberFormat("fr-FR").format(amount)} FCFA`;
  }

  function addBackLink() {
    const link = element("a", "← Annonces récemment consultées");
    link.href = "/recherche";
    content.append(link);
  }

  function renderList(items) {
    hint.textContent = items.length
      ? `${items.length} annonce${items.length > 1 ? "s" : ""} enregistrée${items.length > 1 ? "s" : ""} sur cet appareil.`
      : "Aucune annonce n’a encore été enregistrée. Reconnectez-vous et consultez des annonces pour les retrouver ici.";
    if (!items.length) return;

    const list = element("ul", undefined, "cards");
    for (const snapshot of items) {
      const detail = snapshot.detail || {};
      const item = element("li", undefined, "card");
      const link = element("a", field(detail, "title") || "Annonce immobilière");
      link.href = `/annonce/${encodeURIComponent(snapshot.id)}`;
      const place = element("p", formatLocation(detail), "muted");
      const amount = element("p", price(detail), "price");
      const age = Date.now() - Number(snapshot.savedAt || 0) > TTL_MS
        ? element("p", "Copie ancienne — vérifiez ces informations dès le retour du réseau.", "muted")
        : null;
      item.append(link, place, amount);
      if (age) item.append(age);
      list.append(item);
    }
    content.append(list);
  }

  function renderDetail(snapshot) {
    const detail = snapshot.detail || {};
    hint.textContent = Date.now() - Number(snapshot.savedAt || 0) > TTL_MS
      ? "Copie ancienne — les informations peuvent avoir changé depuis la dernière consultation."
      : "Annonce enregistrée sur cet appareil.";
    const article = element("article");
    article.append(
      element("h1", field(detail, "title") || "Annonce immobilière"),
      element("p", formatLocation(detail), "muted"),
      element("p", price(detail), "price"),
    );
    const description = field(detail, "description");
    if (description) article.append(element("p", description));
    const surface = Number(detail.surface_m2 ?? detail.surfaceM2);
    if (Number.isFinite(surface) && surface > 0) {
      article.append(element("p", `Surface : ${surface} m²`));
    }
    if (Array.isArray(detail.amenities) && detail.amenities.length) {
      article.append(element("p", `Équipements : ${detail.amenities.filter((x) => typeof x === "string").join(", ")}`));
    }
    content.append(article);
    addBackLink();
  }

  readDatabase().then((items) => {
    const match = location.pathname.match(/^\/annonce\/([1-9]\d*)\/?$/);
    if (!match) {
      renderList(items);
      return;
    }
    const snapshot = items.find((item) => String(item.id) === match[1]);
    if (snapshot) {
      renderDetail(snapshot);
      return;
    }
    hint.textContent = "Cette annonce n’a pas encore été enregistrée sur cet appareil.";
    const link = element("a", "Voir les annonces enregistrées");
    link.href = "/recherche";
    content.append(link);
  }).catch(() => {
    hint.textContent = "Le cache hors-ligne est indisponible sur cet appareil.";
  });
})();
