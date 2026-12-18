import Notification from "@typo3/backend/notification.js";

function openAgent(payload) {
  const bridge = window.top?.NsT3afAgent;
  if (!bridge || typeof bridge.openWithContext !== "function") {
    Notification.info(
      "Ask AI Agent",
      "Open Ask AI Agent from the AI Universe toolbar to generate Free SEO suggestions."
    );
    return;
  }
  bridge.openWithContext(payload);
}

function parseFixableJson(raw) {
  if (!raw) {
    return [];
  }
  try {
    const parsed = JSON.parse(raw);
    return Array.isArray(parsed) ? parsed : [];
  } catch (_error) {
    return [];
  }
}

function resolveFieldKey(finding) {
  const explicit = String(finding.fieldKey || finding.field_key || "").trim();
  if (explicit === "metaTitle" || explicit === "metaDescription" || explicit === "keywords") {
    return explicit;
  }
  const label = String(finding.label || "").toLowerCase();
  if (label.includes("title")) {
    return "metaTitle";
  }
  if (label.includes("description")) {
    return "metaDescription";
  }
  if (label.includes("keyphrase") || label.includes("keyword")) {
    return "keywords";
  }
  return "";
}

function uniqueFieldKeys(findings, fallbackCsv) {
  const fromFindings = (Array.isArray(findings) ? findings : [])
    .map((finding) => resolveFieldKey(finding))
    .filter((key) => key !== "");
  const fromCsv = String(fallbackCsv || "")
    .split(",")
    .map((key) => key.trim())
    .filter((key) => key === "metaTitle" || key === "metaDescription" || key === "keywords");
  return [...new Set(fromFindings.length > 0 ? fromFindings : fromCsv)];
}

/**
 * Slash forces Free SEO tools (structural path). Free installs have no ns_t3cs —
 * NL "fix …" often makes the model invent t3cs_sync_datasource and fail.
 * One finding → t3ai_fix_check. Several → t3ai_generate_all_seo for those fields.
 */
function buildFixSlash(findings, pageId, fieldKeysCsv) {
  const pid = Number(pageId) || 0;
  const keys = orderedSeoKeys(uniqueFieldKeys(findings, fieldKeysCsv));
  if (keys.length === 0) {
    return "";
  }
  if (keys.length === 1) {
    return `/t3ai_fix_check pageId=${pid} checkId=${keys[0]}`;
  }
  return `/t3ai_generate_all_seo pageId=${pid} fieldKeys=${keys.join(",")}`;
}

const SEO_FIELD_ORDER = ["metaTitle", "metaDescription", "keywords"];

function orderedSeoKeys(keys) {
  const present = new Set(Array.isArray(keys) ? keys : []);
  return SEO_FIELD_ORDER.filter((key) => present.has(key));
}

function seoFieldPhrase(key) {
  if (key === "metaTitle") {
    return "SEO title";
  }
  if (key === "metaDescription") {
    return "meta description";
  }
  if (key === "keywords") {
    return "focus keyphrase";
  }
  return "";
}

function editorFixPrompt(keys) {
  const labels = orderedSeoKeys(keys).map(seoFieldPhrase).filter((label) => label !== "");
  if (labels.length === 0) {
    return "";
  }
  if (labels.length === 1) {
    return `Fix the ${labels[0]} on this page.`;
  }
  if (labels.length === 2) {
    return `Fix the ${labels[0]} and ${labels[1]} on this page.`;
  }
  const last = labels[labels.length - 1];
  return `Fix the ${labels.slice(0, -1).join(", ")} and ${last} on this page.`;
}

function openFixFindings(findings, pageId, fieldKeysCsv) {
  const normalized = (Array.isArray(findings) ? findings : []).filter(
    (finding) => finding && typeof finding === "object"
  );
  const command = buildFixSlash(normalized, pageId, fieldKeysCsv);
  if (command === "") {
    Notification.warning(
      "Fix Free SEO",
      "No Free SEO findings to fix on this page (title, description, keywords)."
    );
    return;
  }
  const keys = orderedSeoKeys(uniqueFieldKeys(normalized, fieldKeysCsv));
  openAgent({
    chips: [
      ...normalized.map((finding, index) => ({
        key: `finding-${index}`,
        label: finding.label || "Finding",
        value: finding.note || finding.label || "",
      })),
      { key: "page", label: "Page", value: String(pageId) },
    ],
    promptText: editorFixPrompt(keys),
    context: {
      pageId,
      languageId: 0,
      fieldKeys: keys,
      seoToolCommand: command,
    },
    fresh: true,
  });
}

/** Survives iframe reloads; mirrors Pro scan-report applied → refresh. */
const APPLIED_LISTENER = Symbol.for("nst3ai.freeSeoReport.appliedListener");

function bindAppliedListener() {
  const topWin = window.top;
  const topDoc = topWin?.document;
  if (!topDoc) {
    return;
  }

  const previous = topWin[APPLIED_LISTENER];
  if (typeof previous === "function") {
    topDoc.removeEventListener("nst3af:agent:applied", previous);
  }

  const handler = (event) => {
    const detail = event.detail || {};
    const appliedPageId = Number(detail.pageId || 0);
    const root =
      (appliedPageId > 0
        ? document.querySelector(
            `[data-nst3ai-free-seo-report][data-page-id="${appliedPageId}"]`
          )
        : null) || document.querySelector("[data-nst3ai-free-seo-report]");
    if (!(root instanceof HTMLElement)) {
      return;
    }
    const pageId = Number(root.dataset.pageId || 0);
    if (appliedPageId > 0 && pageId > 0 && appliedPageId !== pageId) {
      return;
    }
    // Claim refresh so ns_t3af does not only refresh ContentContainer.
    event.preventDefault();
    Notification.success(
      "Changes applied",
      "Refreshing Free SEO checks so findings turn green when the fix passes.",
      4
    );
    window.location.reload();
  };

  topWin[APPLIED_LISTENER] = handler;
  topDoc.addEventListener("nst3af:agent:applied", handler);
}

function bindReport(root) {
  const pageId = Number(root.dataset.pageId || 0);
  root.addEventListener("click", (event) => {
    const rescan = event.target.closest("[data-nst3ai-free-rescan]");
    if (rescan) {
      event.preventDefault();
      window.location.reload();
      return;
    }

    const fixCheck = event.target.closest("[data-nst3ai-free-fix-check]");
    if (fixCheck) {
      event.preventDefault();
      openFixFindings(
        [
          {
            label: fixCheck.dataset.label || "SEO",
            note: fixCheck.dataset.note || "",
            fieldKey: fixCheck.dataset.fieldKey || "",
          },
        ],
        Number(fixCheck.dataset.pageId || pageId),
        fixCheck.dataset.fieldKey || ""
      );
      return;
    }

    const fixRow = event.target.closest("[data-nst3ai-free-fix-row]");
    if (fixRow) {
      event.preventDefault();
      openFixFindings(
        parseFixableJson(fixRow.dataset.fixable),
        Number(fixRow.dataset.pageId || pageId),
        fixRow.dataset.fieldKeys || ""
      );
      return;
    }

    const ask = event.target.closest("[data-nst3ai-ask-agent]");
    if (!ask) {
      return;
    }
    event.preventDefault();
    const askPageId = Number(ask.dataset.pageId || pageId) || 0;
    const askKeys = String(ask.dataset.fieldKeys || "").trim();
    if (askKeys === "") {
      Notification.info(
        "T3AI",
        "SEO title, meta description and focus keyphrase are already set."
      );
      return;
    }
    openFixFindings(parseFixableJson(ask.dataset.fixable), askPageId, askKeys);
  });
}

export function init() {
  document.querySelectorAll("[data-nst3ai-free-seo-report]").forEach((root) => {
    if (!(root instanceof HTMLElement) || root.dataset.nst3aiFreeSeoBound === "1") {
      return;
    }
    root.dataset.nst3aiFreeSeoBound = "1";
    bindReport(root);
  });
  bindAppliedListener();
}

init();
export default { init };
