import GlobalButtonBarModal from '@nitsan/nst3ai/wizard-manipulation.js';
import Notification from '@typo3/backend/notification.js';
import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import { initTextApiModelPanels } from '@nitsan/nst3ai/ai-model-panels.js';
import {
    appendAiSelectionToPayload,
    parseAjaxJsonBody,
    resolveAjaxErrorMessage,
    UNREACHABLE_PROVIDER_MESSAGE,
    withAiRequestTimeout,
} from '@nitsan/nst3ai/ai-feature-provider.js';
import { notifyAiError } from '@nitsan/nst3ai/ai-error.js';

const URL = TYPO3.settings.ajaxUrls['page_action_seo_generation'];
const SEO_FIELD_BY_GENERATE_BUTTON = {
    't3ai-generate-seo-title-prompt': 'seo_title',
    't3ai-generate-description-prompt': 'description',
    't3ai-generate-og-title-prompt': 'og_title',
    't3ai-generate-og-description-prompt': 'og_description',
    't3ai-generate-twitter-title-prompt': 'twitter_title',
    't3ai-generate-twitter-description-prompt': 'twitter_description',
    't3ai-generate-keywords-prompt': 'keywords',
};
document.addEventListener('click', function (ev) {
    if (ev.target.classList.contains('t3ai-form-action-seo-generation')) {
        ev.preventDefault();
        let seoType = ev.target.getAttribute('data-generation-type');
        handleModelEvent(
            seoType,
            ev.target
        );
    }
})

async function handleModelEvent(type, button) {
    let pageId = button.getAttribute('data-page-id');
    let seoTitleField = '';
    let seoDescriptionField = '';
    let ogTitleField = '';
    let ogDescriptionField = '';
    let twitterTitleField = '';
    let twitterDescriptionField = '';
    let seoTitleFieldFormEngineName = '';
    let seoDescriptionFieldFormEngineName = '';
    let ogTitleFieldFormEngineName = '';
    let ogDescriptionFieldFormEngineName = '';
    let twitterTitleFieldFormEngineName = '';
    let twitterDescriptionFieldFormEngineName = '';
    let keywordsField = '';
    let keywordsFieldFormEngineName = '';

    if (type === 'seo_title,description') {
        seoTitleField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][seo_title]"]`);
        seoDescriptionField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][description]"]`);
        seoTitleFieldFormEngineName = `data[pages][${pageId}][seo_title]`;
        seoDescriptionFieldFormEngineName = `data[pages][${pageId}][description]`;
    }
    if (type === 'og_title,og_description') {
        ogTitleField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][og_title]"]`);
        ogDescriptionField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][og_description]"]`);
        ogTitleFieldFormEngineName = `data[pages][${pageId}][og_title]`;
        ogDescriptionFieldFormEngineName = `data[pages][${pageId}][og_description]`;
    }
    if (type === 'twitter_title,twitter_description') {
        twitterTitleField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][twitter_title]"]`);
        twitterDescriptionField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][twitter_description]"]`);
        twitterTitleFieldFormEngineName = `data[pages][${pageId}][twitter_title]`;
        twitterDescriptionFieldFormEngineName = `data[pages][${pageId}][twitter_description]`;
    }
    if (type === 'keywords') {
        keywordsField = document.querySelector(`[data-formengine-input-name="data[pages][${pageId}][keywords]"]`);
        keywordsFieldFormEngineName = `data[pages][${pageId}][keywords]`;
    }

    let modalTitle = TYPO3.lang['page.optimizeSEO'];
    if (type === 'og_title,og_description') {
        modalTitle = TYPO3.lang['page.optimizeSEO.og'] || 'Social Media Meta';
    } else if (type === 'keywords') {
        modalTitle = TYPO3.lang['page.optimizeSEO.keywords'] || 'Keywords';
    } else if (type === 'seo_title,description') {
        modalTitle = TYPO3.lang['page.optimizeSEO.meta'] || 'Meta Description';
    }
    const currentModal = await GlobalButtonBarModal.tcaSuggestionsModal(
        TYPO3.settings.ajaxUrls['form_action_page_seo_generation'] + '&pageId=' + button.getAttribute('data-page-id') + '&type=' + type,
        modalTitle,
        'medium'
    );

    let saveBtnListenerAdded = false;

    currentModal.addEventListener("typo3-modal-shown", () => {
        setTimeout(() => {
            initTextApiModelPanels(currentModal);
            hideLoader(currentModal);
            let generateButtonField = {
                'seo_title_prompt': 't3ai-generate-seo-title-prompt',
                'description_prompt': 't3ai-generate-description-prompt',
                'og_title_prompt': 't3ai-generate-og-title-prompt',
                'og_description_prompt': 't3ai-generate-og-description-prompt',
                'twitter_title_prompt': 't3ai-generate-twitter-title-prompt',
                'twitter_description_prompt': 't3ai-generate-twitter-description-prompt',
                'keywords_prompt': 't3ai-generate-keywords-prompt',
            };

            Object.keys(generateButtonField).forEach(value => {
                let generateBtn = currentModal.querySelector('#' + generateButtonField[value]);
                if (generateBtn) {
                    generateBtn.addEventListener('click', function (ev) {
                        ev.preventDefault();
                        let promptSelect = currentModal.querySelector('#' + value);
                        let prompt = promptSelect ? promptSelect.value : '';
                        if (prompt.trim() === '') {
                            const requiredMap = {
                                description_prompt: ['#description_required_msg', TYPO3.lang['seo.metaDescription.required'] || 'Description is required.'],
                                seo_title_prompt: ['#seo_title_required_msg', TYPO3.lang['seo.seoTitle.required'] || 'Title is required.'],
                            };
                            const required = requiredMap[value];
                            if (required && promptSelect) {
                                promptSelect.classList.add('is-invalid');
                                const msgEl = currentModal.querySelector(required[0]);
                                if (msgEl) {
                                    msgEl.textContent = required[1];
                                    msgEl.hidden = false;
                                    msgEl.style.display = 'block';
                                }
                                promptSelect.focus();
                            } else {
                                Notification.info(TYPO3.lang['emptyPromptError']);
                            }
                        } else {
                            if (promptSelect) {
                                promptSelect.classList.remove('is-invalid');
                            }
                            ['#description_required_msg', '#seo_title_required_msg'].forEach((sel) => {
                                const msgEl = currentModal.querySelector(sel);
                                if (msgEl) {
                                    msgEl.hidden = true;
                                    msgEl.style.display = 'none';
                                }
                            });
                            showLoader(currentModal);
                            disableCloseBtn();
                            const seoField = SEO_FIELD_BY_GENERATE_BUTTON[generateBtn.id] || '';
                            const numberOfTopicInput = currentModal.querySelector('[name="number_of_topic"], [name="numberOfTopic"], #numberOfTopic');
                            let numberOfTopic = numberOfTopicInput ? numberOfTopicInput.value : '';
                            if (numberOfTopicInput && seoField) {
                                const fieldAttr = numberOfTopicInput.getAttribute('data-number-' + seoField);
                                if (fieldAttr) {
                                    numberOfTopic = fieldAttr;
                                    numberOfTopicInput.value = fieldAttr;
                                }
                            }
                            const payload = appendAiSelectionToPayload({
                                prompt: prompt,
                                pageId: button.getAttribute('data-page-id'),
                                type: type,
                                seoField: seoField,
                                numberOfTopic: numberOfTopic,
                            }, currentModal);
                            withAiRequestTimeout(new AjaxRequest(URL).post(payload))
                                    .then(async function (response) {
                                        const resolved = await response.resolve();
                                        enableCloseBtn();
                                        const responseBody = parseAjaxJsonBody(resolved);
                                        hideLoader(currentModal);
                                        let saveBtn = currentModal.querySelector('[name="save-suggestion"]');

                                        if (responseBody.error) {
                                            notifyAiError(Notification, responseBody.error);
                                        } else {
                                            Notification.success(TYPO3.lang['NsT3Ai.success'], TYPO3.lang['NsT3Ai.tcaField.generate.success']);
                                            let responseContainer = generateBtn.closest('.form-section').querySelector('#response-container')
                                            responseContainer.innerHTML = responseBody.output;
                                            saveBtn.classList.remove('disabled');

                                            if (!saveBtnListenerAdded) {
                                                saveBtnListenerAdded = true;
                                                saveBtn.addEventListener('click', handleSaveClick);
                                            }
                                        }
                                    })
                                    .catch(async (error) => {
                                        enableCloseBtn();
                                        notifyAiError(
                                            Notification,
                                            await resolveAjaxErrorMessage(error, UNREACHABLE_PROVIDER_MESSAGE),
                                        );
                                        hideLoader(currentModal);
                                    })
                                    .finally(() => {
                                        hideLoader(currentModal);
                                        generateBtn.classList.remove('disabled');
                                    });
                        }
                    });
                }
            });
        }, 2000);
    });

    function handleSaveClick(e) {
        e.preventDefault();

        let sectionsWithResponses = [];
        let generateButtonField = {
            'seo_title_prompt': 't3ai-generate-seo-title-prompt',
            'description_prompt': 't3ai-generate-description-prompt',
            'og_title_prompt': 't3ai-generate-og-title-prompt',
            'og_description_prompt': 't3ai-generate-og-description-prompt',
            'twitter_title_prompt': 't3ai-generate-twitter-title-prompt',
            'twitter_description_prompt': 't3ai-generate-twitter-description-prompt',
            'keywords_prompt': 't3ai-generate-keywords-prompt',
        };

        Object.keys(generateButtonField).forEach(value => {
            let generateBtn = currentModal.querySelector('#' + generateButtonField[value]);
            if (generateBtn) {
                let responseContainer = generateBtn.closest('.form-section').querySelector('#response-container');
                if (responseContainer && responseContainer.innerHTML.trim() !== '') {
                    sectionsWithResponses.push(generateBtn.closest('.form-section'));
                }
            }
        });

        let hasValidSelection = false;
        let hasEmptyValue = false;
        let hasSelection = false;

        sectionsWithResponses.forEach((section) => {
            let outlines = section.querySelectorAll('.ns-t3ai__outlines');

            outlines.forEach((outlineItem) => {
                let radioBtn = outlineItem.querySelector('input[type="radio"]');
                if (radioBtn && radioBtn.checked) {
                    hasSelection = true;
                    let value = outlineItem.querySelector('.result-data-input').value.trim();
                    if (value === '') {
                        hasEmptyValue = true;
                    } else {
                        hasValidSelection = true;
                    }
                }
            });
        });

        if (!hasSelection || hasEmptyValue) {
            const ogTitleSelect = currentModal.querySelector('#og_title_prompt');
            const ogRequiredMsg = currentModal.querySelector('#og_title_required_msg');
            const descriptionSelect = currentModal.querySelector('#description_prompt');
            const descriptionRequiredMsg = currentModal.querySelector('#description_required_msg');
            const keywordsSelect = currentModal.querySelector('#keywords_prompt');
            const keywordsRequiredMsg = currentModal.querySelector('#keywords_required_msg');
            if (type === 'og_title,og_description' && ogTitleSelect) {
                ogTitleSelect.classList.add('is-invalid');
                if (ogRequiredMsg) {
                    ogRequiredMsg.hidden = false;
                    ogRequiredMsg.style.display = 'block';
                }
                ogTitleSelect.focus();
            } else if (type === 'seo_title,description') {
                const titleSelect = currentModal.querySelector('#seo_title_prompt');
                const titleRequiredMsg = currentModal.querySelector('#seo_title_required_msg');
                if (titleSelect) {
                    titleSelect.classList.add('is-invalid');
                    if (titleRequiredMsg) {
                        titleRequiredMsg.hidden = false;
                        titleRequiredMsg.style.display = 'block';
                    }
                }
                if (descriptionSelect) {
                    descriptionSelect.classList.add('is-invalid');
                    if (descriptionRequiredMsg) {
                        descriptionRequiredMsg.hidden = false;
                        descriptionRequiredMsg.style.display = 'block';
                    }
                }
                (titleSelect || descriptionSelect)?.focus();
            } else if (type === 'keywords' && keywordsSelect) {
                keywordsSelect.classList.add('is-invalid');
                if (keywordsRequiredMsg) {
                    keywordsRequiredMsg.hidden = false;
                    keywordsRequiredMsg.style.display = 'block';
                }
                keywordsSelect.focus();
            } else if (!hasSelection) {
                Notification.info(TYPO3.lang['NsT3Ai.tcaField.notSelect.error'] || 'Please select an option.');
            } else {
                Notification.info(TYPO3.lang['NsT3Ai.tcaField.emptyValue.error'] || 'Selected option has empty value.');
            }
            return;
        }

        [
            ['#og_title_prompt', '#og_title_required_msg'],
            ['#seo_title_prompt', '#seo_title_required_msg'],
            ['#description_prompt', '#description_required_msg'],
            ['#keywords_prompt', '#keywords_required_msg'],
        ].forEach(([selectSel, msgSel]) => {
            const selectEl = currentModal.querySelector(selectSel);
            const msgEl = currentModal.querySelector(msgSel);
            if (selectEl) {
                selectEl.classList.remove('is-invalid');
            }
            if (msgEl) {
                msgEl.hidden = true;
                msgEl.style.display = 'none';
            }
        });

        let processedSuccessfully = false;

        sectionsWithResponses.forEach((section) => {
            let outlines = section.querySelectorAll('.ns-t3ai__outlines');

            outlines.forEach((outlineItem) => {
                let radioBtn = outlineItem.querySelector('input[type="radio"]');
                if (radioBtn && radioBtn.checked) {
                    let value = outlineItem.querySelector('.result-data-input').value.trim();
                    let recordType = outlineItem.getAttribute('data-record-type');
                    let buttonId = outlineItem.closest('.form-section').querySelector('button').getAttribute('id');

                    if (recordType === 'seo_title_description' && buttonId === 't3ai-generate-seo-title-prompt') {
                        let selector = 'input[type="hidden"][name="' + seoTitleFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (seoTitleField) seoTitleField.value = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'seo_title_description' && buttonId === 't3ai-generate-description-prompt') {
                        let selector = 'input[type="hidden"][data-formengine-input-name="' + seoDescriptionFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (seoDescriptionField) seoDescriptionField.innerHTML = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'og_title_og_description' && buttonId === 't3ai-generate-og-title-prompt') {
                        let selector = 'input[type="hidden"][name="' + ogTitleFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (ogTitleField) ogTitleField.value = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'og_title_og_description' && buttonId === 't3ai-generate-og-description-prompt') {
                        let selector = 'input[type="hidden"][data-formengine-input-name="' + ogDescriptionFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (ogDescriptionField) ogDescriptionField.innerHTML = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'twitter_title_twitter_description' && buttonId === 't3ai-generate-twitter-title-prompt') {
                        let selector = 'input[type="hidden"][name="' + twitterTitleFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (twitterTitleField) twitterTitleField.value = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'twitter_title_twitter_description' && buttonId === 't3ai-generate-twitter-description-prompt') {
                        let selector = 'input[type="hidden"][data-formengine-input-name="' + twitterDescriptionFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (twitterDescriptionField) twitterDescriptionField.innerHTML = value;
                        processedSuccessfully = true;
                    }

                    if (recordType === 'keywords' && buttonId === 't3ai-generate-keywords-prompt') {
                        let selector = 'input[type="hidden"][data-formengine-input-name="' + keywordsFieldFormEngineName + '"]';
                        let hiddenInput = document.querySelector(selector);
                        if (hiddenInput) {
                            hiddenInput.value = value;
                        }
                        if (keywordsField) keywordsField.innerHTML = value;
                        processedSuccessfully = true;
                    }
                }
            });
        });

        if (processedSuccessfully) {
            Notification.success(TYPO3.lang['NsT3Ai.success'] || 'Success', TYPO3.lang['NsT3Ai.tcaField.save.success'] || 'Data saved successfully.');
            currentModal.hideModal();
        } else {
            Notification.error(TYPO3.lang['NsT3Ai.error'] || 'Error', 'Failed to process the selection.');
        }
    }
}

const showLoader = (parentClass) => {
    const loader = parentClass.querySelector('#ns-t3ai__loader');
    if (loader) {
        loader.classList.add('ns-show-overlay');
    }
}

const hideLoader = (parentClass) => {
    const loader = parentClass.querySelector('#ns-t3ai__loader');
    if (loader) {
        loader.classList.remove('ns-show-overlay');
    }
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