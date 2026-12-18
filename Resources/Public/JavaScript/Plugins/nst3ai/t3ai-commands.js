import * as UI from "@ckeditor/ckeditor5-ui";
import * as Core from "@ckeditor/ckeditor5-core";
import $ from "jquery";
import { T3AiAssistance } from "@nitsan/nst3ai/t3ai-assistance.js";
import { placeRtePanel } from "@nitsan/nst3ai/t3ai-rte-position.js";
import Notification from "@typo3/backend/notification.js";

const AiAssistance = new T3AiAssistance();

const aiIcon =
  '<svg viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M14.08 17.35c.39-.44.51-.88.55-1.47.07-1.31-.06-2.69 0-4 .04-.33.5-.35.64-.08l.02 4.52a2.847 2.847 0 01-2.53 2.45h-9.8a2.859 2.859 0 01-2.54-2.75v-9.4C.82 2.89 4.9 4.1 7.49 3.9c.47.03.53.61.07.7-1.44.08-3-.11-4.42 0-1.09.08-1.91.9-2.02 1.98v9.54c.12 1.11.97 1.91 2.09 1.98h9.3c.65-.05 1.15-.27 1.57-.76z"/><path d="M12.57 8.05l-.67 2.4c-.12.39-.68.46-.87.08l-.75-2.41s-.07-.04-.11-.06c-.69-.28-1.71-.36-2.36-.66-.3-.14-.36-.52-.14-.77.81-.34 1.69-.55 2.54-.81l.7-2.47c.15-.39.7-.38.87-.01l.75 2.4 2.46.7c.39.19.36.73-.05.87l-2.37.74zm5.05 1.89l-.52 1.82c-.08.2-.35.25-.52.14-.2-.13-.5-1.63-.66-1.92l-1.77-.49c-.25-.06-.29-.4-.13-.57.19-.2 1.54-.44 1.87-.61l.52-1.82c.13-.28.52-.24.63.04l.54 1.74c.54.2 1.23.28 1.75.49.31.13.34.46.05.64l-1.76.54zm-2.93-8.7s.11-.01.16 0c.16.05.27.83.38.99.2.14.87.18 1 .33.31.37-.81.43-.97.58-.12.16-.22.95-.35 1.02-.06.03-.16.03-.21 0-.12-.07-.24-.85-.37-1-.18-.1-.91-.19-1.01-.33a.204.204 0 01-.02-.2c.07-.14.83-.27 1-.37.12-.16.21-.98.38-1.03zm-6.56 8.8s.12-.02.16 0c.13.04.26.87.39 1.01.19.1.87.18.98.31.32.36-.82.44-.96.58-.12.16-.23.96-.35 1.02-.06.03-.15.03-.21 0-.12-.06-.26-.83-.35-.98-.18-.12-.93-.21-1.02-.35a.204.204 0 01-.02-.2c.07-.14.83-.25 1-.37.12-.17.21-.98.38-1.03z"/><path fill="none" d="M0 0h20v20H0z"/></svg>';

export class T3AiCommands extends Core.Plugin {
  static pluginName = "t3aicommands";

  init() {
    const editor = this.editor;
    this.createToolbarAIButtons(editor);

    // Monitor the editor content for changes
    editor.model.document.on("change:data", () => {
      this.togglePluginBasedOnContent();
    });
  }

  createToolbarAIButtons(editor) {
    editor.ui.componentFactory.add(T3AiCommands.pluginName, (e) => {
      const button = new UI.ButtonView(e);
      button.set({
        label: "T3Ai",
        withText: false,
        tooltip: "T3AI Prompts",
        icon: aiIcon,
      });

      button.on("execute", (e) => {
        this.showUI(e);
      });

      // Store the button view for later use
      this.buttonView = button;
      return button;
    });
  }

  togglePluginBasedOnContent() {
    const editor = this.editor;
    const contentIsEmpty = editor.getData().trim() === '';

    // Enable or disable the toolbar button based on the content
    if (this.buttonView) {
      this.buttonView.isEnabled = !contentIsEmpty;
    }
  }
  showUI(e) {
    const url = TYPO3.settings.ajaxUrls["rte_command_template"];
    const ajaxRoute = TYPO3.settings.ajaxUrls.rte_content_generation;
    if (document.querySelector('.t3ai-rte-modal')) {
      document.querySelector('.t3ai-rte-modal').remove()
    }
    if (url && !document.querySelector(".t3ai-rte-command-modal")) {
      fetch(url, { cache: "force-cache" })
        .then((response) => response.text())
        .then((html) => {
          /* Change Content of Main */
          const parser = new DOMParser();
          const doc = parser.parseFromString(html, "text/html");

          const buttonEl = e.source.element;
          const newElement = document.createElement("div");
          newElement.classList.add("t3ai-rte-command-modal");
          newElement.append(doc.querySelector(".t3ai-rte-container"));
          placeRtePanel(newElement, buttonEl, 500);

          const form = newElement.querySelector(".form");
          const dropdowns = newElement.querySelectorAll("select.dropdown");

          // Check if Dropdowns are Exist
          // Loop Dropdowns and Create Custom Dropdown for each Select Element
          if (dropdowns.length > 0) {
            dropdowns.forEach((dropdown) => {
              createCustomDropdown(dropdown);
            });
          }

          // Check if Form Element Exist in the T3AI modal
          if (form !== null) {
            form.addEventListener("submit", (e) => {
              e.preventDefault();
            });
          }

          // Create Custom Dropdown
          function createCustomDropdown(dropdown) {
            // Get All Select Options
            // And Convert them from NodeList to Array
            const optgroup = dropdown.querySelectorAll("optgroup");
            const optgroupArr = Array.prototype.slice.call(optgroup);
            const options = dropdown.querySelectorAll("option");
            const optionsArr = Array.prototype.slice.call(options);

            // Check if options are available
            if (optionsArr.length === 0) {
              const customDropdown = document.createElement("div");
              customDropdown.classList.add("dropdown");
              dropdown.insertAdjacentElement("afterend", customDropdown);

              const message = document.createElement("div");
              message.classList.add('prompt-dropdown-menu');
              message.innerHTML = `<p>${TYPO3.lang['NsT3Ai.default.ai-prompt.missing']}</p><p>${TYPO3.lang['NsT3Ai.default.ai-prompt.missing.descrition']}</p>`;
              customDropdown.appendChild(message);

              dropdown.style.display = "none";
              return;
            }

            // Create Custom Dropdown Element and Add Class Dropdown
            const customDropdown = document.createElement("div");
            customDropdown.classList.add("dropdown");
            dropdown.insertAdjacentElement("afterend", customDropdown);

            // Create Element for Selected Option
            const selected = document.createElement("div");
            selected.classList.add("dropdown-select");
            selected.textContent = optionsArr[0].textContent;
            customDropdown.appendChild(selected);

            // Create Element for Dropdown Menu
            // Add Class and Append it to Custom Dropdown
            const menu = document.createElement("div");
            menu.classList.add("prompt-dropdown-menu");
            customDropdown.appendChild(menu);
            toggleDropdown.bind(menu);

            // Create Search Input Element
            const search = document.createElement("input");
            search.placeholder = "Search T3AI Prompts";
            search.type = "search";
            search.classList.add("dropdown-menu-search");
            menu.appendChild(search);

            // Create Wrapper Element for Menu Items
            // Add Class and Append to Menu Element
            const menuInnerWrapper = document.createElement("div");
            const menuInnerNoData = document.createElement("strong");
            menuInnerNoData.classList.add("dropdown-menu-inner__nodata");
            menuInnerNoData.innerHTML = 'No Prompt found';
            menuInnerNoData.style.display = 'none';
            menuInnerWrapper.classList.add("dropdown-menu-inner");
            menu.appendChild(menuInnerWrapper);
            menu.appendChild(menuInnerNoData);

            // Loop All Options and Create Custom Option for Each Option
            // And Append it to Inner Wrapper Element
            optgroupArr.forEach((optgroup) => {
              const options = optgroup.querySelectorAll("option");
              const optionsArr = Array.prototype.slice.call(options);
              const itemGroup = document.createElement("div");
              itemGroup.classList.add("dropdown-menu-item-wrap");
              itemGroup.dataset.value = optgroup.getAttribute('label');
              const itemGroupLabel = document.createElement("strong");
              itemGroupLabel.textContent = itemGroup.dataset.value;
              itemGroup.prepend(itemGroupLabel);

              optionsArr.forEach((option) => {
                const item = document.createElement("div");
                item.classList.add("dropdown-menu-item");
                item.dataset.value = option.value;
                item.textContent = option.textContent;
                itemGroup.appendChild(item);

                item.addEventListener("click", setSelected.bind(item, selected, dropdown, menu));
              });
              menuInnerWrapper.appendChild(itemGroup);
            });

            // Add Selected Class to First Custom Select Option
            menuInnerWrapper.querySelector(".dropdown-menu-item").classList.add("selected");

            // Hide the Original Dropdown(Select)
            search.addEventListener("input", filterItems.bind(search, optionsArr, menu));
            document.addEventListener("click", closeIfClickedOutside.bind(customDropdown, menu));
            dropdown.style.display = "none";
          }

          // Toggle for Display and Hide Dropdown
          function toggleDropdown() {
            if (this.offsetParent !== null) {
              document.querySelector(".t3ai-rte-command-modal").remove();
            } else {
              this.style.display = "block";
              this.querySelector("input").focus();
            }
          }

          // Set Selected Option
          function setSelected(selected, dropdown, menu) {
            // Get Value and Label from Clicked Custom Option
            const value = this.dataset.value;
            const label = this.textContent;

            // Change the Text on Selected Element
            // Change the Value on Select Field
            selected.textContent = label;
            dropdown.value = value;
            let selectedText = '';
            if (getSelectedText(editor)) {
              selectedText = getSelectedText(editor);
            } else {
              Notification.info('Select the text you want to use this feature!');
              return;
            }

            // Close the Menu
            document.querySelector(".t3ai-rte-command-modal").remove();
            const advance = true;
            AiAssistance.showUI(e, editor, value, label, selectedText, advance);

          }

          // Filter the Items
          function filterItems(itemsArr, menu) {
            // Get All Custom Select Options
            // Get Value of Search Input
            // Get Filtered Items
            // Get the Indexes of Filtered Items
            const customOptionInner = menu.querySelectorAll(".dropdown-menu-inner");
            const customOptions = menu.querySelectorAll(".dropdown-menu-inner .dropdown-menu-item");
            const customOptionGroup = menu.querySelectorAll(".dropdown-menu-inner .dropdown-menu-item-wrap");
            const value = this.value.toLowerCase();
            const filteredItems = itemsArr.filter((item) =>
              item.value.toLowerCase().includes(value)
            );
            const indexesArr = filteredItems.map((item) =>
              itemsArr.indexOf(item)
            );

            // Check if Option is not Inside Indexes Array
            // And Hide it and if it is Inside Indexes Array and it is Hidden Show it
            itemsArr.forEach((option) => {
              if (!indexesArr.includes(itemsArr.indexOf(option))) {
                customOptions[itemsArr.indexOf(option)].style.display = "none";
              } else {
                if (
                  customOptions[itemsArr.indexOf(option)].offsetParent === null
                ) {
                  customOptions[itemsArr.indexOf(option)].style.display = "block";
                }
              }
            });

            if (customOptionGroup.length) {
              customOptionGroup.forEach(element => {
                if (element.querySelector('[style="display: block;"]') || !element.querySelector('[style]')) {
                  element.style.display = 'flex';
                } else {
                  element.style.display = 'none';
                }
              });
            }
            if (customOptionInner.length) {
              customOptionInner.forEach(element => {
                if (element.querySelector('[style="display: block;"]') || !element.querySelector('[style]')) {
                  document.querySelector('.dropdown-menu-inner__nodata').style.display = 'none';
                } else {
                  document.querySelector('.dropdown-menu-inner__nodata').style.display = 'block';
                }
              });
            }
          }

          // get editor selected data:
          function getSelectedText(editor) {
            let selectedContent = '';
            editor.model.change(() => {
              const selection = editor.model.document.selection;
              selectedContent = editor.model.getSelectedContent(selection);
            });
            const viewFragment = editor.data.toView(selectedContent);
            return editor.data.processor.toData(viewFragment);
          }

          // Close Dropdown if Clicked Outside Dropdown Element
          function closeIfClickedOutside(menu, e) {
            if (
              e.target.closest(".dropdown") === null &&
              e.target !== this &&
              menu.offsetParent !== null
            ) {
              document.querySelector(".t3ai-rte-command-modal").remove();
            }
          }

          $("#openai-cancel, .custom-close").on("click", function (e) {
            document.querySelector(".t3ai-rte-command-modal").remove();
          });

          const historyButton = document.querySelector(".btn-history");
          if (historyButton) {
            historyButton.addEventListener("click", () => {
              if (document.querySelector(".history-teaser")) {
                document
                  .querySelector(".history-teaser")
                  .classList.toggle("history-teaser--visible");
              }
            });
          }
        })
        .catch((err) => {
          console.warn('this.options.errorMsg', err);
        });
    } else {
      document.querySelector(".t3ai-rte-command-modal").remove();
    }
  }
}
