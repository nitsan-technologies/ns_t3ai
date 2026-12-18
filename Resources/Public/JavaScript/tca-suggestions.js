import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import Notification from "@typo3/backend/notification.js";
import FormEngineValidation from "@typo3/backend/form-engine-validation.js";
import GlobalButtonBarModal from '@nitsan/nst3ai/wizard-manipulation.js';
import { initTextApiModelPanels } from '@nitsan/nst3ai/ai-model-panels.js';
import {
    appendAiSelectionToPayload,
    parseAjaxJsonBody,
    resolveAjaxErrorMessage,
    UNREACHABLE_PROVIDER_MESSAGE,
    withAiRequestTimeout,
} from '@nitsan/nst3ai/ai-feature-provider.js';
import { notifyAiError } from '@nitsan/nst3ai/ai-error.js';

let tcaFieldSuggestionBtn = document.querySelectorAll('.t3ai-tca-field-suggestions-generation-btn');
const URL = TYPO3.settings.ajaxUrls['tca_field_suggestion'];
const typo3Version = TYPO3.settings.T3_Version;
let renderType;
if (tcaFieldSuggestionBtn) {
    tcaFieldSuggestionBtn.forEach((button) => {
        let wizardClass = '.form-wizards-element';
        if (typo3Version > 12) {
            wizardClass = '.form-wizards-item-element';
        }
        let inputField = button.closest('.form-wizards-wrap').querySelector(wizardClass).querySelector('input[type="text"]');
        let isTextarea = false;
        if (!inputField) {
            inputField = button.closest('.form-wizards-wrap').querySelector(wizardClass).querySelector('textarea');
            isTextarea = inputField ?? true;
        }
        let uniqueId;
        if (inputField !== null) {
            uniqueId = inputField.getAttribute('id');
        }
        button.addEventListener("click", async (ev) => {
            ev.preventDefault();

            renderType = button.getAttribute('data-field-type');
            const fieldName = button.getAttribute('data-field-name') || '';
            if (renderType === "t3aiTcaSlug") {
                document.querySelector('.t3js-form-field-slug-input').classList.remove("hidden");
                document.querySelector('.t3js-form-field-slug-readonly').classList.add("hidden");
            }

            let fieldTable = button.getAttribute('data-table-name');
            let fieldUid = button.getAttribute('data-page-id');

            let element = document.querySelector('[data-formengine-input-name="data[' + fieldTable + '][' + fieldUid + '][title]"]');
            let record_title = '';
            if (element) {
                record_title = element.value;
            }
            const suggestionPageId = button.getAttribute('data-page-id') || '';
            const modalTitle = fieldName === 'seo_title'
                ? (TYPO3.lang['page.optimizeSEO.meta'] || 'SEO Title')
                : (fieldName === 'description'
                    ? (TYPO3.lang['page.optimizeSEO.meta'] || 'Meta Description')
                    : TYPO3.lang['NsT3Ai.ai.suggestions']);
            const currentModal = await GlobalButtonBarModal.tcaSuggestionsModal(
                TYPO3.settings.ajaxUrls['ai_tca_suggestions'] + '&uid=' + encodeURIComponent(suggestionPageId) + '&pageId=' + encodeURIComponent(suggestionPageId) + '&renderType=' + encodeURIComponent(button.getAttribute('data-field-type') || '') + '&value=' + encodeURIComponent(record_title) + '&fieldName=' + encodeURIComponent(fieldName),
                fieldName === 'seo_title' ? 'SEO Title' : (fieldName === 'description' ? 'Meta Description' : modalTitle),
                'medium'
            );

            currentModal.addEventListener("typo3-modal-shown", () => {
                setTimeout(() => {
                    initTextApiModelPanels(currentModal);
                    const promptLabel = currentModal.querySelector('#t3ai-prompt-field-label');
                    const promptRequiredMsg = currentModal.querySelector('#t3ai_prompt_required_msg');
                    if (fieldName === 'seo_title') {
                        if (promptLabel) promptLabel.textContent = 'Title';
                        if (promptRequiredMsg) promptRequiredMsg.textContent = TYPO3.lang['seo.seoTitle.required'] || 'Title is required.';
                    } else if (fieldName === 'description') {
                        if (promptLabel) promptLabel.textContent = 'Description';
                        if (promptRequiredMsg) promptRequiredMsg.textContent = TYPO3.lang['seo.metaDescription.required'] || 'Description is required.';
                    }
                    let editPromptModal = currentModal.querySelector('#t3AiSlugSuggestion');
                    if (editPromptModal) {
                        handleEditPrompt('ai_slug_prompt', editPromptModal, ['[content]', '[target-languageIsoCode]'], currentModal);
                        let editPromptButton = currentModal.querySelector('#editPromptButton');
                        const syncCollapseAria = (expanded) => {
                            editPromptButton.setAttribute('aria-expanded', expanded ? 'true' : 'false');
                        };
                        editPromptModal.addEventListener('shown.bs.collapse', () => syncCollapseAria(true));
                        editPromptModal.addEventListener('hidden.bs.collapse', () => syncCollapseAria(false));
                        syncCollapseAria(editPromptModal.classList.contains('show'));
                        editPromptButton.addEventListener('click', () => {
                            handleEditPrompt('ai_slug_prompt', editPromptModal, ['[content]', '[target-languageIsoCode]'], currentModal);
                        });

                        let selectedPrompt = currentModal.querySelector(`[name="ai_slug_prompt"]`);
                        selectedPrompt.addEventListener('change', () => {
                            handleEditPrompt('ai_slug_prompt', editPromptModal, ['[content]', '[target-languageIsoCode]'], currentModal);
                        });

                    }

                    let generateButton = currentModal.querySelector('#t3ai-generate-field-suggestion');
                    if (generateButton) {
                        hideLoader(generateButton.closest('.t3ai-tca-suggestion-form'));
                        let saveBtn = currentModal.querySelector('[name="save-suggestion"]');
                        saveBtn.classList.add('disabled');
                        generateButton.addEventListener('click', (e) => {
                            let promptInput = currentModal.querySelector('#t3ai-prompt-input');
                            let prompt = promptInput ? promptInput.value : '';
                            if (prompt.trim() === '') {
                                if (promptInput) {
                                    promptInput.classList.add('is-invalid');
                                }
                                if (promptRequiredMsg) {
                                    promptRequiredMsg.hidden = false;
                                    promptRequiredMsg.style.display = 'block';
                                }
                                promptInput?.focus();
                            } else {
                                if (promptInput) {
                                    promptInput.classList.remove('is-invalid');
                                }
                                if (promptRequiredMsg) {
                                    promptRequiredMsg.hidden = true;
                                    promptRequiredMsg.style.display = 'none';
                                }
                                const formRoot = e.target.closest('.t3ai-tca-suggestion-form');
                                let slugPrompt;
                                if (currentModal.querySelector('[name="ai_slug_prompt"]')) {
                                    slugPrompt = currentModal.querySelector('[name="ai_slug_prompt"]').value;
                                }
                                generateButton.classList.add('disabled')
                                showLoader(formRoot);
                                disableCloseBtn();
                                const payload = appendAiSelectionToPayload({
                                    prompt: prompt,
                                    pageId: button.getAttribute('data-page-id'),
                                    uniqueId: uniqueId,
                                    slugPrompt: slugPrompt,
                                    renderType: renderType,
                                    fieldTable: fieldTable,
                                    fieldName: fieldName,
                                }, formRoot);
                                withAiRequestTimeout(new AjaxRequest(URL).post(payload))
                                        .then(async function (response) {
                                            const resolved = await response.resolve();
                                            enableCloseBtn();
                                            const responseBody = parseAjaxJsonBody(resolved);
                                            hideLoader(e.target.closest('.t3ai-tca-suggestion-form'));
                                            let saveBtn = currentModal.querySelector('[name="save-suggestion"]');
                                            if (responseBody.error) {
                                                notifyAiError(Notification, responseBody.error);
                                            } else {
                                                Notification.success(TYPO3.lang['NsT3Ai.success'], TYPO3.lang['NsT3Ai.tcaField.generate.success']);
                                                let responseContainer = generateButton.closest('.t3ai-tca-suggestion-form').querySelector('#response-container')
                                                responseContainer.innerHTML = responseBody.output;
                                                saveBtn.classList.remove('disabled');
                                                saveBtn.addEventListener('click', (e) => {
                                                    e.preventDefault();
                                                    let outlines = currentModal.querySelectorAll('.ns-t3ai__outlines');
                                                    let checkRadio = false;
                                                    outlines.forEach((outlineItem) => {
                                                        let radioBtn = outlineItem.querySelector('input[type="radio"]');
                                                        if (radioBtn.checked) {

                                                            if (inputField) {
                                                                let formEngineName = inputField.getAttribute('data-formengine-input-name');
                                                                let selector = 'input[type="hidden"][name="' + formEngineName + '"]';
                                                                let hiddenInput = button.closest('.form-wizards-wrap').querySelector(selector);
                                                                if (hiddenInput) {
                                                                    hiddenInput.value = outlineItem.querySelector('#teaserContent').value;
                                                                }
                                                                if (isTextarea) {
                                                                    inputField.innerHTML = outlineItem.querySelector('#teaserContent').value;
                                                                } else {
                                                                    inputField.value = outlineItem.querySelector('#teaserContent').value;
                                                                }
                                                                FormEngineValidation.validateField(inputField);
                                                                FormEngineValidation.markFieldAsChanged(inputField);
                                                            }
                                                            currentModal.hideModal();
                                                            checkRadio = true;
                                                        }
                                                    })

                                                    if (!checkRadio) {
                                                        if (promptInput) {
                                                            promptInput.classList.add('is-invalid');
                                                        }
                                                        if (promptRequiredMsg) {
                                                            promptRequiredMsg.hidden = false;
                                                            promptRequiredMsg.style.display = 'block';
                                                        }
                                                        Notification.info(TYPO3.lang['NsT3Ai.tcaField.notSelect.error'])
                                                    }
                                                });
                                            }
                                            generateButton.classList.remove('disabled')

                                        })
                                        .catch(async (error) => {
                                            enableCloseBtn();
                                            hideLoader(e.target.closest('.t3ai-tca-suggestion-form'));
                                            generateButton.classList.remove('disabled')
                                            notifyAiError(
                                                Notification,
                                                await resolveAjaxErrorMessage(error, UNREACHABLE_PROVIDER_MESSAGE),
                                            );
                                        });
                            }
                        });
                    }
                }, 2000);
            });
        });
    });

    const showLoader = (parentClass) => {
        parentClass.querySelector('#ns-t3ai__loader').classList.add('ns-show-overlay');
    }

    const hideLoader = (parentClass) => {
        parentClass.querySelector('#ns-t3ai__loader').classList.remove('ns-show-overlay');
    }

    function disableCloseBtn() {
        let closeButton = [
            parent.document.querySelector('.custom-close'),
            document.querySelector('[t3ai-modal="close"]')
        ];
        closeButton.forEach((item) => {
            if (item) {
                item.classList.add('pe-none');
            }
        });
    }

    function enableCloseBtn() {
        let closeButton = [
            parent.document.querySelector('.custom-close'),
            document.querySelector('[t3ai-modal="close"]')
        ];

        closeButton.forEach((item) => {
            if (item) {
                item.classList.remove('pe-none');
            }
        });
    }

    function validateCustomPrompt(str, words) {
        const lowerStr = String(str || '').toLowerCase();
        for (let i = 0; i < words.length; i++) {
            if (!lowerStr.includes(String(words[i]).toLowerCase())) {
                return false;
            }
        }
        return true;
    }

    function handleEditPrompt(name, editPromptModal, validationParams, currentModal) {
        if (!editPromptModal || !currentModal) {
            return;
        }
        const selectedPrompt = currentModal.querySelector(`[name="${name}"]`);
        if (!selectedPrompt) {
            return;
        }
        const textArea = editPromptModal.querySelector('textarea.output')
            || editPromptModal.querySelector('textarea:not([disabled])');
        const demoText = editPromptModal.querySelector('.demo-text');
        if (textArea) {
            textArea.value = selectedPrompt.value;
            textArea.innerHTML = selectedPrompt.value;
        }
        if (demoText) {
            demoText.value = selectedPrompt.value;
            demoText.innerHTML = selectedPrompt.value;
        }
        let selectedOption = null;
        for (let i = 0; i < selectedPrompt.options.length; i++) {
            if (selectedPrompt.options[i].value === selectedPrompt.value) {
                selectedOption = selectedPrompt.options[i];
                break;
            }
        }
        const saveChangeBtn = editPromptModal.querySelector('[name="save_prompt"]');
        if (saveChangeBtn && selectedOption && textArea) {
            const newSaveChangeBtn = saveChangeBtn.cloneNode(true);
            saveChangeBtn.parentNode.replaceChild(newSaveChangeBtn, saveChangeBtn);
            newSaveChangeBtn.addEventListener('click', () => {
                const userInput = textArea.value;
                if (validateCustomPrompt(userInput, validationParams)) {
                    selectedOption.value = userInput;
                    selectedPrompt.value = userInput;
                } else {
                    Notification.warning('Invalid Prompt', `Your Prompt must have a ${validationParams.join(', ')}.`);
                }
            });
        }
    }
}
