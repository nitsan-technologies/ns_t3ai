import * as UI from "@ckeditor/ckeditor5-ui";
import * as Core from "@ckeditor/ckeditor5-core";
import $ from "jquery";
import Notification from "@typo3/backend/notification.js";
import { notifyAiError } from "@nitsan/nst3ai/ai-error.js";
import { placeRtePanel } from "@nitsan/nst3ai/t3ai-rte-position.js";

const aiIcon = '<svg viewBox="0 0 28.01 24.66" xmlns="http://www.w3.org/2000/svg" fill="currentColor"><path d="M24.41 10.01l-4.11.1c-3.87.1-7.34-2.36-8.54-6.03L10.48.17c-.09-.27-.48-.2-.48.08l.1 4.11c.1 3.87-2.36 7.34-6.03 8.54l-3.9 1.28c-.27.09-.2.48.08.48l4.11-.1c3.87-.1 7.34 2.36 8.54 6.03l1.27 3.91c.09.27.48.2.48-.08l-.1-4.11a8.752 8.752 0 016.03-8.54l3.91-1.27c.27-.09.2-.48-.08-.48z"/><path d="M22.42 22.66a4.088 4.088 0 014.46-2.02l.83.18c.27.06.42-.32.17-.45l-.75-.41a4.088 4.088 0 01-2.02-4.46l.18-.83c.06-.27-.32-.42-.45-.17l-.41.75a4.088 4.088 0 01-4.46 2.02l-.83-.18c-.27-.06-.42.32-.17.45l.75.41c1.59.88 2.41 2.69 2.02 4.46l-.18.83c-.06.27.32.42.45.17l.41-.75zM18.91 5.57c1.07-.7 2.47-.61 3.44.21.21.18.51-.08.36-.32-.7-1.07-.61-2.47.21-3.44.18-.21-.08-.51-.32-.36-1.07.7-2.47.61-3.44-.21-.21-.18-.51.08-.36.32.7 1.07.61 2.47-.21 3.44-.18.21.08.51.32.36z"/></svg>';

/**
 * CKEditor selection as HTML. Must stay module-scoped — toolbar execute runs
 * before showUI's fetch callback, so a nested function is ReferenceError.
 *
 * @param {import('@ckeditor/ckeditor5-core').Editor} editor
 * @returns {string}
 */
function getSelectedText(editor) {
    let selectedContent = '';
    editor.model.change(() => {
        const selection = editor.model.document.selection;
        selectedContent = editor.model.getSelectedContent(selection);
    });
    const viewFragment = editor.data.toView(selectedContent);
    return editor.data.processor.toData(viewFragment);
}

export class T3AiAssistance extends Core.Plugin {
    static pluginName = "t3aiassistance";

    init() {
        const editor = this.editor;
        this.createToolbarAIButtons(editor);
    }

    createToolbarAIButtons(editor) {
        editor.ui.componentFactory.add(T3AiAssistance.pluginName, (e) => {
            const button = new UI.ButtonView(e);
            button.set({
                label: "T3AI Copilot",
                withText: false,
                tooltip: "T3AI Copilot",
                icon: aiIcon,
            });

            button.on("execute", (e) => {
                this.showUI(e, editor, '', '', getSelectedText(editor));
            });
            return button;
        });
    }

    showUI(e, editor, value, label, selectedText, advance, translationOptions = {}) {
        const url = TYPO3.settings.ajaxUrls['rte_assistance_template'];
        if (url && !document.querySelector('.t3ai-rte-modal')) {
            fetch(url, { cache: "force-cache" }).then((response) => response.text()).then((html) => {
                /* Change Content of Main */
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                const buttonEl = e.source.element;
                const newElement = document.createElement('div');
                newElement.classList.add('t3ai-rte-modal');

                const currentSelection = (selectedText && String(selectedText).trim() !== '')
                    ? String(selectedText).trim()
                    : (getSelectedText(editor) || '').trim();

                let insertButton = doc.querySelector('#insert');
                insertButton.innerText = currentSelection ? 'Replace' : 'Insert';

                let advanceOptions = doc.querySelector('.advanceOptions');
                advanceOptions.style.display = advance ? 'none' : 'block';

                newElement.append(doc.querySelector('.t3ai-rte-container'));
                placeRtePanel(newElement, buttonEl, 720);

                var dragItem = document.querySelector(".t3ai-rte-modal");
                var container = dragItem
                    ? (dragItem.closest(".t3js-module-body")
                        || dragItem.closest(".module")
                        || document.body)
                    : null;

                var active = false;
                var currentX;
                var currentY;
                var initialX;
                var initialY;
                var xOffset = 0;
                var yOffset = 0;

                if (container) {
                    container.addEventListener("touchstart", dragStart, false);
                    container.addEventListener("touchend", dragEnd, false);
                    container.addEventListener("touchmove", drag, false);

                    container.addEventListener("mousedown", dragStart, false);
                    container.addEventListener("mouseup", dragEnd, false);
                    container.addEventListener("mousemove", drag, false);
                }

                function dragStart(e) {
                    if (e.type === "touchstart") {
                        initialX = e.touches[0].clientX - xOffset;
                        initialY = e.touches[0].clientY - yOffset;
                    } else {
                        initialX = e.clientX - xOffset;
                        initialY = e.clientY - yOffset;
                    }

                    if (e.target === dragItem) {
                        active = true;
                    }
                }

                function dragEnd(e) {
                    initialX = currentX;
                    initialY = currentY;

                    active = false;
                }

                function drag(e) {
                    if (active) {
                        e.preventDefault();

                        if (e.type === "touchmove") {
                            currentX = e.touches[0].clientX - initialX;
                            currentY = e.touches[0].clientY - initialY;
                        } else {
                            currentX = e.clientX - initialX;
                            currentY = e.clientY - initialY;
                        }

                        xOffset = currentX;
                        yOffset = currentY;

                        setTranslate(currentX, currentY, dragItem);
                    }
                }

                function setTranslate(xPos, yPos, el) {
                    $('#element').offset();
                    el.style.transform = "translate3d(" + xPos + "px, " + yPos + "px, 0)";
                }

                let floatingInput = document.getElementById('floatingInput');
                let openaiSubmit = document.getElementById('openai-submit');

                if (floatingInput) {
                    floatingInput.addEventListener('focusin', function (event) {
                        let historyTeaser = document.querySelector('.history-teaser');
                        if (historyTeaser) {
                            historyTeaser.classList.remove('history-teaser--visible');
                        }
                    });

                    floatingInput.addEventListener('keypress', function (event) {
                        if (event.key === 'Enter' && openaiSubmit) {
                            event.preventDefault();
                            openaiSubmit.click();
                        } else {
                            document.getElementById('prompt').value = '';
                        }
                    });
                }

                $('#openai-submit').on("click", function (e) {
                    e.preventDefault();
                    let historyTeaser = document.querySelector('.history-teaser');
                    if (historyTeaser) {
                        historyTeaser.classList.remove('history-teaser--visible');
                    }
                    const loader = document.getElementById('t3ai-loader');
                    const ajaxRoute = TYPO3.settings.ajaxUrls.rte_content_generation;
                    let userInput = $('#floatingInput').val();
                    let userPrompt = $('#prompt').val();
                    let textArea = document.querySelector('.rte-editor-textarea__content');
                    let insert = document.querySelector('#insert');
                    let insertBelow = document.querySelector('#insertBelow');
                    let responseDiv = document.querySelector('.rte-editor-response');
                    let footerDiv = document.querySelector('.rte-editor-footer');
                    let copyClipboard = document.querySelector('#copy-clipboard');
                    const liveSelection = (getSelectedText(editor) || '').trim() || currentSelection;
                    if (!liveSelection) {
                        Notification.info(
                            TYPO3.lang['NsT3Ai.rte.copilot.selectionRequired.title'] || 'Selection required',
                            TYPO3.lang['NsT3Ai.rte.copilot.selectionRequired'] || 'Select text in the editor first, then run Copilot.',
                        );
                        return;
                    }
                    if (!userInput) {
                        alert(TYPO3.lang['NsT3Ai.description.error']);
                    } else {
                        responseDiv.classList.remove('d-none');
                        footerDiv.classList.remove('d-none');
                        textArea.innerHTML = '';
                        loader.style.display = 'flex';
                        copyClipboard.style.display = 'none';

                        let buttons = [insert, insertBelow, copyClipboard];
                        buttons.forEach((button, index) => {
                            button.disabled = index !== 3;
                        });
                        document.getElementById('historyList').innerHTML = '';
                        addPromptHistory(userInput);
                        let xhr = new XMLHttpRequest();
                        let formData = new FormData();
                        if (!advance) {
                            formData.append('temperature', getElementValue('#temperature'));
                            formData.append('resultAmount', getElementValue('#result-amount'));
                            userInput = userInput + " Style: " + getElementValue('#writing-style') + ". Tone: " + getElementValue('#tone') + ". "
                        }
                        formData.append('prompt', userPrompt ? userPrompt : userInput);
                        formData.append('selectedText', liveSelection);
                        if (translationOptions && translationOptions.featureArea) {
                            formData.append('featureArea', String(translationOptions.featureArea));
                        }
                        if (translationOptions && translationOptions.targetLanguageIso) {
                            formData.append('targetLanguageIso', String(translationOptions.targetLanguageIso));
                        }
                        // RTE often runs in an iframe without ?id= — also check top URL /
                        // returnUrl / FormEngine / settings so Summarize gets site scope.
                        const pageId = (() => {
                            const candidates = [];
                            const pushFromSearch = (href) => {
                                try {
                                    const params = new URL(href, window.location.href).searchParams;
                                    candidates.push(Number(
                                        params.get('id') || params.get('pageId') || params.get('pid') || 0,
                                    ));
                                    const ret = params.get('returnUrl') || '';
                                    if (ret) {
                                        const retParams = new URL(ret, window.location.href).searchParams;
                                        candidates.push(Number(
                                            retParams.get('id') || retParams.get('pageId') || retParams.get('pid') || 0,
                                        ));
                                    }
                                } catch (_e) {
                                    // ignore
                                }
                            };
                            pushFromSearch(window.location.href);
                            try {
                                if (window.top && window.top !== window) {
                                    pushFromSearch(window.top.location.href);
                                }
                            } catch (_e) {
                                // cross-origin top
                            }
                            try {
                                const docs = [document];
                                try {
                                    if (window.top && window.top.document) {
                                        docs.push(window.top.document);
                                    }
                                } catch (_e) {
                                    // cross-origin
                                }
                                for (const doc of docs) {
                                    const marked = doc.querySelector(
                                        '[data-page-id], [data-uid][data-table="pages"], input[name="edit[pages]"]',
                                    );
                                    if (marked) {
                                        const raw = marked.getAttribute('data-page-id')
                                            || marked.getAttribute('data-uid')
                                            || marked.value
                                            || '0';
                                        candidates.push(Number(raw));
                                    }
                                    const hiddenPid = doc.querySelector(
                                        'input[name="data[tt_content][NEW][pid]"], input[name*="[pid]"], input[name="pid"]',
                                    );
                                    if (hiddenPid) {
                                        candidates.push(Number(hiddenPid.value || 0));
                                    }
                                    // FormEngine: edit[tt_content][123]=edit → parent page from returnUrl already;
                                    // also read effectivePid / popover data if present.
                                    const effective = doc.querySelector('[data-effective-pid], [name="effectivePid"]');
                                    if (effective) {
                                        candidates.push(Number(
                                            effective.getAttribute('data-effective-pid') || effective.value || 0,
                                        ));
                                    }
                                }
                            } catch (_e) {
                                // ignore
                            }
                            try {
                                const settingsPage = Number(
                                    (typeof TYPO3 !== 'undefined' && TYPO3.settings && (TYPO3.settings.pageId || TYPO3.settings.id)) || 0,
                                );
                                candidates.push(settingsPage);
                            } catch (_e) {
                                // ignore
                            }
                            for (const value of candidates) {
                                if (Number.isFinite(value) && value > 0) {
                                    return value;
                                }
                            }
                            return 0;
                        })();
                        if (pageId > 0) {
                            formData.append('pageId', String(pageId));
                            formData.append('pid', String(pageId));
                        }

                        formData.append('max_tokens', '4e3');
                        formData.append('top_p', '1');
                        formData.append('frequency_penalty', '0');
                        formData.append('presence_penalty', '0');

                        xhr.open("POST", ajaxRoute, true);
                        xhr.onreadystatechange = async () => {
                            if (xhr.readyState === 4) {
                                if (xhr.status === 200) {
                                    if (xhr.responseText.length > 0) {
                                        let responseBody;
                                        try {
                                            responseBody = JSON.parse(xhr.responseText);
                                        } catch (error) {
                                            notifyAiError(Notification, error);
                                            return;
                                        }
                                        if (responseBody.error && !responseBody.success) {
                                            notifyAiError(Notification, responseBody.error);
                                            textArea.innerHTML = "";
                                            e.target.disabled = 0;
                                            loader.style.display = 'none';
                                        } else if (responseBody.success) {
                                            const parser = new DOMParser();
                                            const doc = parser.parseFromString(responseBody.generatedContent || '', 'text/html');
                                            textArea.innerHTML = doc.querySelector('body')?.innerHTML || responseBody.generatedContent || '';
                                            e.target.disabled = 0;
                                            loader.style.display = 'none';
                                            copyClipboard.style.display = 'inline-flex';
                                            let buttons = [insert, insertBelow, copyClipboard];
                                            buttons.forEach((button, index) => {
                                                button.disabled = index === 3;
                                            });
                                        } else {
                                            notifyAiError(Notification, responseBody.error);
                                            textArea.innerHTML = "";
                                            e.target.disabled = 0;
                                            loader.style.display = 'none';
                                        }
                                    }
                                }
                            }
                        }
                        xhr.onerror = (error) => {
                            notifyAiError(Notification, error);
                            e.target.disabled = 0;
                        };
                        xhr.send(formData);
                    }
                });

                function getElementValue(id) {
                    let element = document.querySelector(id);
                    return element ? element.value : '';
                }

                $('#insert').on("click", function () {
                    // Get the selected text or cursor position
                    const model = editor.model;
                    const viewFragment = editor.data.processor.toView($('.rte-editor-textarea__content').html());
                    const modelFragment = editor.data.toModel(viewFragment);

                    model.change(writer => {
                        // Insert the content at the selection (cursor or selected text)
                        editor.model.insertContent(modelFragment);
                    });
                    document.querySelector('.t3ai-rte-modal').remove();
                });

                $('#insertBelow').on("click", function () {
                    // Step 1: Retrieve the HTML content to insert
                    const htmlContent = $('.rte-editor-textarea__content').html();

                    // Step 2: Convert HTML to model fragment
                    const viewFragment = editor.data.processor.toView(htmlContent);
                    const modelFragment = editor.data.toModel(viewFragment);

                    // Step 3 & 4: Determine insertion position and insert content
                    editor.model.change(writer => {
                        const selection = editor.model.document.selection;
                        let insertPosition;

                        if (!selection.isCollapsed) {
                            // If text is selected, insert after the selected text
                            insertPosition = selection.getLastPosition();
                        } else {
                            const selectedElement = selection.getSelectedElement();

                            if (selectedElement) {
                                // If an element is selected (e.g., an image or a block element)
                                insertPosition = writer.createPositionAfter(selectedElement);
                            } else {
                                // No element is selected, find the nearest block ancestor
                                const blockAncestor = selection.focus.parent.findAncestor(element => element.is('block'));

                                if (blockAncestor) {
                                    // Insert after the nearest block ancestor
                                    insertPosition = writer.createPositionAfter(blockAncestor);
                                } else {
                                    // Fallback: Insert at the current cursor position
                                    insertPosition = selection.getFirstPosition();
                                }
                            }
                        }

                        // Insert the content at the determined position
                        writer.insert(modelFragment, insertPosition);
                    });
                    document.querySelector('.t3ai-rte-modal').remove();
                });

                $('#copy-clipboard').on("click", function (e) {
                    e.preventDefault();
                    let copyText = document.querySelector(".rte-editor-textarea__content");

                    // Get the HTML content
                    const htmlContent = copyText.innerHTML;
                    const textContent = copyText.innerText;

                    // Create Blob objects for HTML and Plain Text
                    const htmlBlob = new Blob([htmlContent], { type: 'text/html' });
                    const textBlob = new Blob([textContent], { type: 'text/plain' });

                    // Create ClipboardItem with both HTML and Plain Text blobs
                    const clipboardItem = new ClipboardItem({
                        'text/html': htmlBlob,
                        'text/plain': textBlob
                    });

                    // Write to clipboard
                    navigator.clipboard.write([clipboardItem]).then(function () {
                        Notification.success('Copied to clipboard!');
                    }).catch(function (error) {
                        console.error('Error copying to clipboard: ', error);
                        Notification.error('Failed to copy!');
                    });
                });

                $('#openai-cancel, .custom-close').on("click", function (e) {
                    document.querySelector('.t3ai-rte-modal').remove();
                });

                const historyButton = document.querySelector('.btn-history');
                if (historyButton) {
                    historyButton.addEventListener('click', () => {
                        document.getElementById('historyList').innerHTML = '';
                        loadPromptHistory();
                        const history = JSON.parse(localStorage.getItem('promptHistory')) || [];
                        let historyTeaser = document.querySelector('.history-teaser');
                        let historyTeaserInfo = document.querySelector('.history-teaser__info');
                        let historyInfo = document.querySelector('.history__info');

                        if (historyTeaser) {
                            historyTeaser.classList.toggle('history-teaser--visible');
                            if (history.length > 0) {
                                historyTeaserInfo.style.display = 'none';
                                historyInfo.style.display = 'flex';
                            } else {
                                historyTeaserInfo.style.display = 'block';
                                historyInfo.style.display = 'none';
                            }
                        }

                    });
                }

                //Add prompt history item
                function addPromptHistory(userInput) {
                    // Add the new user input to local storage
                    let history = JSON.parse(localStorage.getItem('promptHistory')) || [];

                    // Check if the user input already exists in the history
                    if (history.includes(userInput)) {
                        return;
                    }

                    history.push(userInput);
                    localStorage.setItem('promptHistory', JSON.stringify(history));

                    // Create a new history item and add it to the history list
                    const historyItem = document.createElement('button');
                    historyItem.className = 'list-group-item list-group-item-action history-teaser__item';
                    historyItem.type = 'button';
                    historyItem.textContent = userInput;

                    // Event listener to append value to newPrompt input when clicked
                    historyItem.addEventListener('click', function () {
                        document.getElementById('floatingInput').value = this.textContent;
                        document.querySelector('.history-teaser').classList.remove('history-teaser--visible');
                    });

                    // Add the new history item to the history list
                    document.getElementById('historyList').appendChild(historyItem);
                }

                function loadPromptHistory() {
                    let history = JSON.parse(localStorage.getItem('promptHistory')) || [];
                    // Reverse the history and get the last three items
                    let count = document.querySelector('.btn-history').getAttribute('data-value');
                    history = history.reverse().slice(0, count);

                    history.forEach(function (item) {
                        const historyItem = document.createElement('button');
                        historyItem.className = 'list-group-item list-group-item-action history-teaser__item';
                        historyItem.type = 'button';
                        historyItem.textContent = item;

                        // Event listener to append value to newPrompt input when clicked
                        historyItem.addEventListener('click', function () {
                            document.getElementById('floatingInput').value = this.textContent;
                            document.querySelector('.history-teaser').classList.remove('history-teaser--visible');
                        });

                        if (document.getElementById('historyList')) {
                            document.getElementById('historyList').appendChild(historyItem);
                        }
                    });
                }

                document.getElementById('clearHistory').addEventListener('click', function () {
                    // Clear all history items from the list
                    document.getElementById('historyList').innerHTML = '';

                    // Remove history from local storage
                    localStorage.removeItem('promptHistory');

                    document.querySelector('.history-teaser').classList.remove('history-teaser--visible');
                });

                if (value) {
                    document.querySelector('#floatingInput').value = label;
                    document.querySelector('#prompt').value = value;
                    document.querySelector('#openai-submit').click();
                }
            }).catch((err) => {
                console.error(err);
            });
        } else {
            document.querySelector('.t3ai-rte-modal').remove();
        }
    }
}
