import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import Notification from "@typo3/backend/notification.js";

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

let suggestionBusy = false;
let rateLimitNotified = false;

const friendlySuggestionError = (message) => {
  const text = String(message || "").trim();
  if (/rate limit/i.test(text)) {
    return "The AI provider is busy. Wait a moment and try again.";
  }
  return text || "Suggestion failed.";
};

const notifySuggestionError = (message) => {
  const text = friendlySuggestionError(message);
  if (/wait a moment/i.test(text)) {
    if (rateLimitNotified) {
      return;
    }
    rateLimitNotified = true;
  }
  Notification.error("T3AI", text);
};

document.addEventListener("click", (event) => {
  const btn = event.target.closest(".t3ai-free-tca-suggest-btn");
  if (!btn) return;
  event.preventDefault();
  if (suggestionBusy || btn.getAttribute("aria-busy") === "true") {
    return;
  }
  const url = TYPO3.settings.ajaxUrls.tca_field_suggestion;
  if (!url) {
    Notification.error("T3AI", "TCA suggestion route missing.");
    return;
  }
  const idleLabel = btn.textContent;
  suggestionBusy = true;
  btn.disabled = true;
  btn.setAttribute("aria-busy", "true");
  btn.replaceChildren();
  const spinner = document.createElement("span");
  spinner.className = "spinner-border spinner-border-sm";
  spinner.setAttribute("aria-hidden", "true");
  btn.append(spinner);
  new AjaxRequest(url)
    .post({
      pageId: btn.getAttribute("data-page-id"),
      tableName: btn.getAttribute("data-table-name"),
      fieldName: btn.getAttribute("data-field-name"),
      prompt: btn.getAttribute("data-prompt") || "",
    })
    .then(async (response) => {
      const resolved = await response.resolve();
      const body = resolved && typeof resolved === "object" ? resolved : JSON.parse(resolved);
      if (!body?.success) {
        notifySuggestionError(body?.error || "Suggestion failed.");
        return;
      }
      const plain = String(body.output || "").replace(/<[^>]+>/g, " ").replace(/\s+/g, " ").trim();
      if (!plain) {
        Notification.warning("T3AI", "The suggestion was empty.");
        return;
      }
      const wrap = btn.closest(".form-wizards-wrap") || btn.closest(".form-group") || btn.parentElement;
      const editorRoot = wrap?.querySelector(".ck-editor__editable");
      const instance = editorRoot?.ckeditorInstance;
      const field = wrap?.querySelector("textarea, input[data-formengine-input-name], input.form-control");
      if (instance) {
        instance.setData(plain);
      } else if (field) {
        field.value = plain;
        field.dispatchEvent(new Event("change", { bubbles: true }));
      } else {
        Notification.warning("T3AI", "Could not find the field to fill.");
        return;
      }
      Notification.success("T3AI", "Suggestion added. Save the form to keep it.");
      rateLimitNotified = false;
    })
    .catch(async (error) => {
      notifySuggestionError(await ajaxErrorMessage(error, "Suggestion failed."));
    })
    .finally(() => {
      suggestionBusy = false;
      btn.disabled = false;
      btn.removeAttribute("aria-busy");
      btn.textContent = idleLabel;
    });
});
