import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import Notification from "@typo3/backend/notification.js";

const postJson = (url, payload) => new AjaxRequest(url).post(payload);

/**
 * TYPO3 AjaxRequest throws AjaxResponse on HTTP errors. The payload is on
 * error.resolve(), not error.response.resolve().
 */
const ajaxErrorMessage = async (error, fallback) => {
  if (error && typeof error.resolve === "function") {
    try {
      const body = await error.resolve();
      if (body && typeof body === "object") {
        const text = body.error || body.message;
        if (typeof text === "string" && text.trim() !== "") {
          return text.trim();
        }
      }
    } catch (_error) {
      // Not JSON — use the fallback.
    }
  }
  if (error instanceof Error && error.message) {
    return error.message;
  }
  return fallback;
};

const resultBox = () => document.getElementById("t3ai-free-pixabay-result");

const clearResult = () => {
  resultBox()?.replaceChildren();
};

const showLoading = (label) => {
  const result = resultBox();
  if (!result) {
    return;
  }
  result.replaceChildren();
  const wrap = document.createElement("div");
  wrap.className = "d-flex align-items-center gap-2 text-muted py-2 t3ai-free-pixabay-loading";
  wrap.setAttribute("role", "status");
  wrap.setAttribute("aria-live", "polite");
  const spinner = document.createElement("span");
  spinner.className = "spinner-border spinner-border-sm";
  spinner.setAttribute("aria-hidden", "true");
  const text = document.createElement("span");
  text.textContent = label;
  wrap.append(spinner, text);
  result.append(wrap);
};

const setBusy = (button, busy, idleLabel) => {
  if (!(button instanceof HTMLButtonElement)) {
    return;
  }
  button.disabled = busy;
  button.setAttribute("aria-busy", busy ? "true" : "false");
  if (busy) {
    if (!button.dataset.idleLabel) {
      button.dataset.idleLabel = idleLabel || button.textContent || "";
    }
    button.replaceChildren();
    const spinner = document.createElement("span");
    spinner.className = "spinner-border spinner-border-sm me-1";
    spinner.setAttribute("aria-hidden", "true");
    button.append(spinner, document.createTextNode(button.dataset.busyLabel || "Working…"));
  } else {
    button.textContent = button.dataset.idleLabel || idleLabel || button.textContent;
  }
};

const notifyError = (message) => {
  clearResult();
  Notification.error("T3AI", message);
};

const renderPixabay = (body) => {
  const result = resultBox();
  if (!result) {
    return;
  }
  result.replaceChildren();
  const images = body.images || [];
  if (images.length === 0) {
    notifyError("Pixabay returned no image for that search.");
    return;
  }
  const grid = document.createElement("div");
  grid.className = "d-flex flex-wrap align-items-start gap-3";
  images.forEach((image) => {
    const card = document.createElement("div");
    card.className = "card t3ai-free-pixabay-card";
    card.style.width = "220px";
    card.style.height = "auto";
    const img = document.createElement("img");
    img.src = image.previewUrl || image.url;
    img.alt = image.tags || body.query || "Pixabay image";
    img.className = "card-img-top";
    img.style.width = "100%";
    img.style.height = "auto";
    img.style.display = "block";
    img.style.objectFit = "contain";
    const bodyEl = document.createElement("div");
    bodyEl.className = "card-body p-2";
    const save = document.createElement("button");
    save.type = "button";
    save.className = "btn btn-primary btn-sm w-100";
    save.textContent = "Save to fileadmin";
    save.dataset.url = image.url;
    save.dataset.fallbackUrl = image.fallbackUrl || "";
    save.dataset.tags = image.tags || "";
    save.dataset.query = body.query || "";
    bodyEl.append(save);
    if (image.pageUrl) {
      const link = document.createElement("a");
      link.href = image.pageUrl;
      link.target = "_blank";
      link.rel = "noreferrer";
      link.className = "d-block mt-2 small";
      link.textContent = image.user ? `Photo by ${image.user}` : "View on Pixabay";
      bodyEl.append(link);
    }
    card.append(img, bodyEl);
    grid.append(card);
  });
  result.append(grid);
  if (body.nextPage) {
    const next = document.createElement("button");
    next.type = "button";
    next.className = "btn btn-default btn-sm mt-3";
    next.textContent = "Next photos";
    next.dataset.page = String(body.nextPage);
    next.dataset.query = body.query || "";
    result.append(next);
  }
};

const pixabayPerPage = (form) => {
  const raw = parseInt(String(new FormData(form).get("perPage") || "3"), 10);
  return Number.isFinite(raw) && raw > 0 ? raw : 3;
};

const searchPixabay = async (query, page, perPage, triggerButton) => {
  const url = TYPO3.settings.ajaxUrls.free_pixabay_search;
  if (!url) {
    notifyError("Pixabay route is missing.");
    return;
  }
  if (triggerButton) {
    triggerButton.dataset.busyLabel = page > 1 ? "Loading…" : "Searching…";
  }
  setBusy(triggerButton, true, triggerButton?.textContent || "Search Pixabay");
  showLoading(page > 1 ? "Loading more photos…" : "Searching Pixabay…");
  try {
    const response = await postJson(url, { query, page, perPage });
    const body = await response.resolve();
    if (body?.error) {
      notifyError(String(body.error));
      return;
    }
    renderPixabay(body);
  } catch (error) {
    notifyError(await ajaxErrorMessage(error, "Pixabay search failed."));
  } finally {
    setBusy(triggerButton, false);
  }
};

document.addEventListener("submit", (event) => {
  const pixabayForm = event.target.closest("#t3ai-free-pixabay");
  if (!pixabayForm) {
    return;
  }
  event.preventDefault();
  const data = new FormData(pixabayForm);
  const query = String(data.get("query") || "").trim();
  if (query === "") {
    notifyError("Enter a Pixabay search term.");
    return;
  }
  const perPage = pixabayPerPage(pixabayForm);
  const submit = pixabayForm.querySelector('button[type="submit"]');
  if (submit) {
    submit.dataset.busyLabel = "Searching…";
  }
  searchPixabay(query, 1, perPage, submit);
});

document.addEventListener("click", async (event) => {
  const save = event.target.closest("#t3ai-free-pixabay-result button[data-url]");
  if (save) {
    event.preventDefault();
    const url = TYPO3.settings.ajaxUrls.free_pixabay_save;
    if (!url) {
      notifyError("Pixabay save route is missing.");
      return;
    }
    save.dataset.busyLabel = "Saving…";
    setBusy(save, true, "Save to fileadmin");
    try {
      const response = await postJson(url, {
        imageUrl: save.dataset.url,
        fallbackUrl: save.dataset.fallbackUrl || "",
        query: save.dataset.query || "",
        tags: save.dataset.tags || "",
      });
      const body = await response.resolve();
      if (body?.error) {
        Notification.error("T3AI", String(body.error));
        return;
      }
      Notification.success("T3AI", `Saved ${body.fileName} to fileadmin/${body.folder}`);
    } catch (error) {
      Notification.error("T3AI", await ajaxErrorMessage(error, "The photo could not be saved."));
    } finally {
      setBusy(save, false);
    }
    return;
  }

  const next = event.target.closest("#t3ai-free-pixabay-result button[data-page]");
  if (!next) {
    return;
  }
  event.preventDefault();
  next.dataset.busyLabel = "Loading…";
  const form = document.getElementById("t3ai-free-pixabay");
  const perPage = form instanceof HTMLFormElement ? pixabayPerPage(form) : 3;
  searchPixabay(next.dataset.query || "", parseInt(next.dataset.page || "1", 10), perPage, next);
});
