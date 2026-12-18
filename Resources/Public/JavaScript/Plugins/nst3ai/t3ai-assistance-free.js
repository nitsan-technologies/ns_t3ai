import * as UI from "@ckeditor/ckeditor5-ui";
import * as Core from "@ckeditor/ckeditor5-core";
import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import Notification from "@typo3/backend/notification.js";
import Modal from "@typo3/backend/modal.js";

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

export class T3AiAssistanceFree extends Core.Plugin {
  static pluginName = "t3aiassistancefree";

  init() {
    const editor = this.editor;
    editor.ui.componentFactory.add(T3AiAssistanceFree.pluginName, (locale) => {
      const button = new UI.ButtonView(locale);
      button.set({ label: "T3AI Assist", withText: false, tooltip: "T3AI Assistance (Free)" });
      button.on("execute", () => this.openPanel(editor, this.selectedText(editor)));
      return button;
    });
  }

  selectedText(editor) {
    const range = editor.model.document.selection.getFirstRange();
    if (!range) return "";
    let text = "";
    for (const item of range.getItems()) {
      if (item.is?.("$text") || item.is?.("$textProxy")) {
        text += item.data;
      }
    }
    return text.trim();
  }

  openPanel(editor, selectedText) {
    const url = TYPO3.settings.ajaxUrls.rte_assistance_template;
    if (!url) {
      Notification.error("T3AI", "RTE assistance route missing.");
      return;
    }
    new AjaxRequest(url).get().then(async (response) => {
      const html = await response.resolve();
      // Modal.advanced string content is Lit-escaped; inject HTML after show (see crawlers-setup.js).
      const modal = Modal.advanced({
        title: "T3AI Assistance",
        content: "",
        size: Modal.sizes?.medium || "medium",
      });
      const injectHtml = (raw) => {
        let markup = typeof raw === "string" ? raw : "";
        if (markup.includes("<!DOCTYPE") || markup.includes("<html")) {
          const doc = new DOMParser().parseFromString(markup, "text/html");
          markup = doc.body?.innerHTML || markup;
        }
        const modalBody = modal.querySelector(".modal-body");
        if (modalBody) {
          modalBody.innerHTML = markup;
        }
      };
      modal.addEventListener("typo3-modal-shown", () => {
        injectHtml(html);
        const run = document.getElementById("ns-t3ai-rte-assistance-run");
        const input = document.getElementById("ns-t3ai-rte-assistance-prompt");
        if (!run || !input) return;
        run.onclick = () => {
          const help = (input.value || "").trim();
          const selected = selectedText;
          if (!help) {
            Notification.warning("T3AI", "Enter an assistance prompt.");
            return;
          }
          const prompt = help + (selected ? "\n\n" + selected : "");
          run.disabled = true;
          new AjaxRequest(TYPO3.settings.ajaxUrls.rte_content_generation)
            .post({ prompt, featureKey: "rte.assistance" })
            .then(async (res) => {
              const resolved = await res.resolve();
              const body = resolved && typeof resolved === "object" ? resolved : JSON.parse(resolved);
              if (!body?.success) {
                Notification.error("T3AI", body?.error || "Failed");
                return;
              }
              const content = (body.generatedContent || "").replace(/<[^>]+>/g, " ").trim();
              editor.model.change((writer) => {
                editor.model.insertContent(writer.createText(content));
              });
              Modal.dismiss();
            })
            .catch(async (error) => {
              Notification.error("T3AI", await ajaxErrorMessage(error, "Assistance generation failed."));
            })
            .finally(() => {
              run.disabled = false;
            });
        };
      });
    }).catch(async (error) => {
      Notification.error("T3AI", await ajaxErrorMessage(error, "Could not open T3AI Assistance."));
    });
  }
}
