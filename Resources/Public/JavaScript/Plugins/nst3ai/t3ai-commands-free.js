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

export class T3AiCommandsFree extends Core.Plugin {
  static pluginName = "t3aicommandsfree";

  init() {
    const editor = this.editor;
    editor.ui.componentFactory.add(T3AiCommandsFree.pluginName, (locale) => {
      const button = new UI.ButtonView(locale);
      button.set({ label: "T3AI Commands", withText: false, tooltip: "T3AI Commands (Free)" });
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
    const url = TYPO3.settings.ajaxUrls.rte_command_template;
    if (!url) {
      Notification.error("T3AI", "RTE command route missing.");
      return;
    }
    new AjaxRequest(url).get().then(async (response) => {
      const html = await response.resolve();
      // Modal.advanced string content is Lit-escaped; inject HTML after show (see crawlers-setup.js).
      const modal = Modal.advanced({
        title: "T3AI Commands",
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
        const run = document.getElementById("ns-t3ai-rte-command-run");
        const select = document.getElementById("ns-t3ai-rte-command-select");
        if (!run || !select) return;
        run.onclick = () => {
          const text = selectedText;
          if (!text) {
            Notification.warning("T3AI", "Select text in the editor first.");
            return;
          }
          const prompt = (select.value || "") + text;
          run.disabled = true;
          new AjaxRequest(TYPO3.settings.ajaxUrls.rte_content_generation)
            .post({ prompt, featureKey: "rte.commands" })
            .then(async (res) => {
              const resolved = await res.resolve();
              const body = resolved && typeof resolved === "object" ? resolved : JSON.parse(resolved);
              if (!body?.success) {
                Notification.error("T3AI", body?.error || "Failed");
                return;
              }
              const content = body.generatedContent || "";
              editor.model.change((writer) => {
                const insert = writer.createText(content.replace(/<[^>]+>/g, " ").trim());
                editor.model.insertContent(insert);
              });
              Modal.dismiss();
            })
            .catch(async (error) => {
              Notification.error("T3AI", await ajaxErrorMessage(error, "Command generation failed."));
            })
            .finally(() => {
              run.disabled = false;
            });
        };
      });
    }).catch(async (error) => {
      Notification.error("T3AI", await ajaxErrorMessage(error, "Could not open T3AI Commands."));
    });
  }
}
