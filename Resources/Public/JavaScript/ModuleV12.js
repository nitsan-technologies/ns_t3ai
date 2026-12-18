import AjaxRequest from "@typo3/core/ajax/ajax-request.js";
import Notification from "@typo3/backend/notification.js";

const ajaxErrorMessage = async (error, fallback) => {
  if (error && typeof error.resolve === 'function') {
    try {
      const body = await error.resolve();
      if (body && typeof body === 'object') {
        const text = body.error || body.message;
        if (typeof text === 'string' && text.trim() !== '') {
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

const setButtonBusy = (button, busy) => {
  if (!(button instanceof HTMLButtonElement)) {
    return;
  }
  button.disabled = busy;
  button.setAttribute('aria-busy', busy ? 'true' : 'false');
};

document.addEventListener('click', (event) => {
  const seoToggle = event.target.closest('.ns-t3ai__btn-seo');
  if (seoToggle) {
    event.preventDefault();
    const panel = document.getElementById(seoToggle.getAttribute('ns-data-target') || '');
    if (!panel) {
      return;
    }
    const open = panel.classList.toggle('active-tab');
    seoToggle.classList.toggle('active', open);
    return;
  }
  const tabLink = event.target.closest('.ns-t3ai__seo .nav-tabs .nav-link');
  if (tabLink) {
    const target = tabLink.getAttribute('data-typo3-tab') || tabLink.getAttribute('data-bs-target') || '';
    const pane = target ? document.getElementById(target.replace(/^#/, '')) : null;
    pane?.closest('.tab-content')?.querySelectorAll(':scope > .tab-pane').forEach((item) => {
      const on = item === pane;
      item.classList.toggle('active', on);
      item.classList.toggle('show', on);
      item.classList.remove('fade');
    });
  }
  const genBtn = event.target.closest('.ns-t3ai-seo-generation-btn');
  if (genBtn) {
    event.preventDefault();
    sendAjaxRequest(
      genBtn.getAttribute('data-page-id'),
      genBtn.getAttribute('data-field-name'),
      genBtn
    );
    return;
  }
  const setBtn = event.target.closest('.ns-t3ai-seo-set-btn');
  if (setBtn) {
    event.preventDefault();
    const fieldName = setBtn.getAttribute('data-field-name');
    const pageId = setBtn.getAttribute('data-page-id');
    const radios = document.getElementsByName('generated' + fieldName + 'Suggestions');
    let selectedText = '';
    for (const radio of radios) {
      if (radio.checked) {
        selectedText = radio.value;
        break;
      }
    }
    if (!selectedText && fieldName === 'keywords') {
      const boxes = document.getElementsByName('keywordSuggestions');
      const picked = [];
      for (const box of boxes) {
        if (box.checked && box.value) {
          picked.push(box.value);
        }
      }
      selectedText = picked.join(', ');
    }
    if (!selectedText) {
      Notification.warning('T3AI', 'Select a suggestion first.');
      return;
    }
    sendSaveRequest(pageId, fieldName, selectedText, setBtn);
  }
});

function sendAjaxRequest(pageId, fieldName, button) {
  const routeKey = fieldName + '_generation';
  const url = TYPO3.settings.ajaxUrls[routeKey];
  if (!url) {
    Notification.error('T3AI', 'Missing AJAX route: ' + routeKey);
    return;
  }
  setButtonBusy(button, true);
  new AjaxRequest(url)
    .post({
      pageId: pageId,
      prompt: document.getElementById(fieldName + '_prompt')?.value || '',
      fieldName: fieldName,
    })
    .then(async (response) => {
      handleResponse(pageId, fieldName, parseJsonBody(await response.resolve()));
    })
    .catch(async (error) => {
      Notification.error('T3AI', await ajaxErrorMessage(error, 'Generation failed.'));
    })
    .finally(() => { setButtonBusy(button, false); });
}

function parseJsonBody(resolved) {
  if (resolved && typeof resolved === 'object') {
    return resolved;
  }
  if (typeof resolved === 'string' && resolved.trim() !== '') {
    try {
      return JSON.parse(resolved);
    } catch (error) {
      return null;
    }
  }
  return null;
}

function handleResponse(pageId, fieldName, responseBody) {
  if (!responseBody?.success) {
    Notification.error('T3AI', responseBody?.error || 'Generation failed.');
    return;
  }
  const nav = document.querySelector('#nav_' + fieldName);
  if (nav) {
    nav.innerHTML = responseBody.output;
  }
  document.querySelectorAll('.ns-t3ai-seo-set-btn[data-field-name="' + fieldName + '"]').forEach((btn) => {
    btn.style.display = '';
  });
}

function savedFieldMessage(fieldName) {
  const labels = {
    keywords: ['seo.saved.keywords', 'Keywords saved.'],
    seo_title: ['seo.saved.title', 'SEO title saved.'],
    description: ['seo.saved.description', 'Meta description saved.'],
  };
  const entry = labels[fieldName];
  if (!entry) {
    return 'Saved.';
  }
  const translated = TYPO3?.lang?.[entry[0]];
  return typeof translated === 'string' && translated.trim() !== '' ? translated : entry[1];
}

function sendSaveRequest(pageId, fieldName, suggestion, button) {
  setButtonBusy(button, true);
  new AjaxRequest(TYPO3.settings.ajaxUrls.save_request)
    .post({ pageId, fieldName, suggestion })
    .then(async (response) => {
      const body = parseJsonBody(await response.resolve());
      if (body?.success) {
        Notification.success('T3AI', savedFieldMessage(fieldName));
      } else {
        Notification.error('T3AI', body?.error || 'Save failed.');
      }
    })
    .catch(async (error) => {
      Notification.error('T3AI', await ajaxErrorMessage(error, 'Save failed.'));
    })
    .finally(() => { setButtonBusy(button, false); });
}
