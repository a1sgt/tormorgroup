(function () {
  const defaults = {
    GHS: {
      '1': 'plugins/airtimebundle/assets/images/currency/1-cedi.png',
      '2': 'plugins/airtimebundle/assets/images/currency/2-cedi.jpg',
      '5': 'plugins/airtimebundle/assets/images/currency/5-cedi.png',
      '10': 'plugins/airtimebundle/assets/images/currency/10-cedi.png',
      '20': 'plugins/airtimebundle/assets/images/currency/20-cedi.png',
      '50': 'plugins/airtimebundle/assets/images/currency/50-cedi.jpg'
    },
    CFA: {}
  };

  const configured = window.currencyCalculatorImages || {};

  function formatDenomination(denomination) {
    const value = Number(denomination);
    return Number.isFinite(value)
      ? value.toLocaleString('en', { maximumFractionDigits: 2 })
      : String(denomination);
  }

  function formatGhsCoinDenomination(denomination) {
    const peswas = Math.round(Number(denomination) * 100);
    return `${peswas} peswa${peswas === 1 ? '' : 's'}`;
  }

  function currencyFor(modal, row) {
    const explicit = String(row.dataset.currency || modal.dataset.currency || '').toUpperCase();
    if (explicit.includes('CFA') || explicit.includes('XOF')) return 'CFA';
    if (explicit.includes('GHS') || explicit.includes('CEDI')) return 'GHS';

    const modalName = String(modal.id || '').toUpperCase();
    if (modalName.includes('CFA') || modalName.includes('XOF')) return 'CFA';

    const label = row.querySelector('td')?.textContent || '';
    return /\bCFA\b|\bFCFA\b|\bXOF\b/i.test(label) ? 'CFA' : 'GHS';
  }

  function imageUrl(path) {
    if (!path) return '';
    const value = String(path);
    if (/^(https?:)?\/\//i.test(value) || value.startsWith('/')) return value;
    return `${window.currencyCalculatorAssetRoot || ''}/${value.replace(/^\/+/, '')}`;
  }

  function makeCoinVisual(denomination, currency, imagePath) {
    const visual = document.createElement('span');
    visual.className = 'app-currency-visual app-currency-visual--coin';
    Object.assign(visual.style, {
      display: 'grid',
      width: '42px',
      minWidth: '42px',
      height: '42px',
      boxSizing: 'border-box',
      placeItems: 'center',
      overflow: 'hidden',
      borderRadius: '50%',
    });
    if (currency === 'CFA') visual.classList.add('app-currency-visual--cfa');
    visual.setAttribute('aria-hidden', 'true');
    if (imagePath) {
      const image = document.createElement('img');
      image.src = imageUrl(imagePath);
      image.alt = '';
      image.loading = 'lazy';
      Object.assign(image.style, { display: 'block', width: '100%', height: '100%', objectFit: 'cover' });
      image.addEventListener('error', () => setCoinPlaceholder(visual, denomination, currency), { once: true });
      visual.appendChild(image);
    } else {
      setCoinPlaceholder(visual, denomination, currency);
    }
    return visual;
  }

  function setCoinPlaceholder(visual, denomination, currency) {
    visual.classList.add('app-currency-visual--coin-placeholder');
    visual.setAttribute('aria-hidden', 'true');
    Object.assign(visual.style, {
      display: 'grid',
      width: '42px',
      minWidth: '42px',
      height: '42px',
      boxSizing: 'border-box',
      placeContent: 'center',
      gap: '2px',
      overflow: 'hidden',
      borderRadius: '50%',
      textAlign: 'center',
    });
    visual.replaceChildren();
    const amount = document.createElement('strong');
    amount.textContent = currency === 'GHS' && Number(denomination) < 1
      ? `${Math.round(Number(denomination) * 100)}p`
      : formatDenomination(denomination);
    visual.appendChild(amount);
  }

  function setNotePlaceholder(visual, denomination, currency) {
    visual.classList.add('app-currency-visual--note-placeholder');
    visual.setAttribute('aria-hidden', 'true');
    Object.assign(visual.style, {
      display: 'grid',
      width: '100%',
      minWidth: '64px',
      height: '42px',
      boxSizing: 'border-box',
      placeItems: 'center',
      alignContent: 'center',
      padding: '3px 6px',
      overflow: 'hidden',
      borderRadius: '4px',
    });
    visual.replaceChildren();
    const amount = document.createElement('strong');
    amount.className = 'app-currency-note-amount';
    amount.textContent = formatDenomination(denomination);
    visual.appendChild(amount);
  }

  function makeNoteVisual(denomination, currency, imagePath, hideWhenUnavailable = false) {
    if (!imagePath && hideWhenUnavailable) return null;

    const visual = document.createElement('span');
    visual.className = 'app-currency-visual app-currency-visual--note';
    if (currency === 'CFA') visual.classList.add('app-currency-visual--cfa');
    Object.assign(visual.style, {
      display: 'grid',
      width: '100%',
      minWidth: '64px',
      maxWidth: '112px',
      height: '48px',
      boxSizing: 'border-box',
      placeItems: 'center',
      overflow: 'hidden',
      borderRadius: '7px',
    });
    visual.setAttribute('aria-hidden', 'true');
    if (imagePath) {
      const image = document.createElement('img');
      image.src = imageUrl(imagePath);
      image.alt = '';
      image.loading = 'lazy';
      Object.assign(image.style, { display: 'block', width: '100%', height: '100%', objectFit: 'cover' });
      image.addEventListener('error', () => {
        if (hideWhenUnavailable) {
          const display = visual.parentElement;
          display?.classList.add('app-currency-denomination-display--text-only');
          visual.remove();
        } else {
          setNotePlaceholder(visual, denomination, currency);
        }
      }, { once: true });
      visual.appendChild(image);
    } else {
      setNotePlaceholder(visual, denomination, currency);
    }
    return visual;
  }

  function setDenominationLabel(container, text) {
    container.querySelectorAll('.currency-note-value').forEach(label => label.remove());
    let label = container.querySelector('[data-currency-denomination-label]');
    if (!label) label = container.querySelector('.app-currency-label');
    if (!label) {
      label = document.createElement('span');
      container.appendChild(label);
    }
    label.classList.add('app-currency-label');
    label.classList.remove('visually-hidden');
    label.dataset.currencyDenominationLabel = 'true';
    label.textContent = text;
  }

  function decorateDisplayDenomination(element) {
    if (element.dataset.currencyDenominationDecorated === '1') return;

    const denomination = String(element.dataset.denomination || '').trim();
    const currency = String(element.dataset.currency || '').toUpperCase();
    const value = Number(denomination);
    if (!denomination || !['GHS', 'CFA'].includes(currency) || !Number.isFinite(value)) return;

    const label = currency === 'GHS' && value < 1
      ? formatGhsCoinDenomination(value)
      : element.textContent.trim();
    const isCoin = (currency === 'CFA' && value <= 500) || (currency === 'GHS' && value < 1);
    const imagePath = configured[currency]?.[String(value)]
      || (!isCoin ? defaults[currency]?.[String(value)] : '')
      || '';
    const visual = isCoin
      ? makeCoinVisual(denomination, currency, imagePath)
      : makeNoteVisual(denomination, currency, imagePath, true);
    const denominationLabel = document.createElement('span');
    denominationLabel.className = 'app-currency-label';
    denominationLabel.textContent = label || `${currency} ${denomination}`;

    if (visual && !isCoin) {
      Object.assign(visual.style, { width: '80px', maxWidth: '80px', flex: '0 0 80px' });
    }
    element.dataset.currencyDenominationDecorated = '1';
    element.classList.add(
      'app-currency-denomination-display',
      `app-currency-denomination-display--${currency.toLowerCase()}`
    );
    if (!visual) element.classList.add('app-currency-denomination-display--text-only');
    element.replaceChildren(...(visual ? [visual, denominationLabel] : [denominationLabel]));
  }

  function decorateRow(modal, row, coinSection) {
    const denomination = String(row.dataset.denomination || '').trim();
    const firstCell = row.querySelector('td');
    if (!denomination || !firstCell) return;

    row.classList.add('app-currency-denomination-row');
    const countInput = row.querySelector('.count-input');
    const volumeInput = row.querySelector('.volume-input');
    if (!countInput || !volumeInput) return;

    volumeInput.placeholder = '0.00';
    countInput.inputMode = 'numeric';
    countInput.autocomplete = 'off';
    volumeInput.inputMode = 'decimal';
    if (!volumeInput.value.trim()) {
      const count = parseFloat(countInput.value) || 0;
      volumeInput.value = (parseFloat(denomination) * count).toFixed(2);
    }

    const currency = currencyFor(modal, row);
    row.classList.toggle('app-currency-denomination-row--cfa', currency === 'CFA');
    const label = firstCell.querySelector('.visually-hidden')?.textContent.trim() || firstCell.textContent.trim();
    const accessibleLabel = currency === 'CFA'
      ? `CFA ${formatDenomination(denomination)}`
      : Number(denomination) < 1
        ? formatGhsCoinDenomination(denomination)
        : `GH¢ ${formatDenomination(denomination)}`;
    countInput.setAttribute('aria-label', `Count of ${accessibleLabel}`);
    volumeInput.setAttribute('aria-label', `Amount for ${accessibleLabel}`);
    const value = Number(denomination);
    const looksLikeCoin = /(?:p|pesewas?)\s*$/i.test(label)
      || (currency === 'CFA' && value <= 500)
      || (currency === 'GHS' && value < 1);
    const isGhsWholeDenominationNote = currency === 'GHS' && (value === 1 || value === 2);
    const isCoin = !isGhsWholeDenominationNote && (coinSection || looksLikeCoin);
    firstCell.classList.toggle('app-currency-denomination-cell--coin', isCoin);
    const imagePath = configured[currency]?.[denomination]
      || (!isCoin ? defaults[currency]?.[denomination] : '')
      || '';
    const existingVisual = firstCell.querySelector('.app-currency-visual, .currency-note-art');
    const existingImg = existingVisual?.querySelector('img');
    const existingPlaceholder = existingVisual?.querySelector('.currency-note-placeholder');

    if (existingVisual && existingVisual.classList.contains('currency-note-art')) {
      existingVisual.classList.remove('currency-note-art');
      existingVisual.classList.add('app-currency-visual', 'app-currency-visual--note');
      Object.assign(existingVisual.style, {
        display: 'grid',
        width: '100%',
        minWidth: '64px',
        maxWidth: '160px',
        height: '42px',
        boxSizing: 'border-box',
        overflow: 'hidden',
      });
      if (!imagePath) {
        setNotePlaceholder(existingVisual, denomination, currency);
      } else {
        let image = existingImg;
        if (!image) {
          image = document.createElement('img');
          image.alt = '';
          image.loading = 'lazy';
          Object.assign(image.style, { display: 'block', width: '100%', height: '100%', objectFit: 'cover' });
          existingVisual.insertBefore(image, existingVisual.firstChild);
        }
        image.addEventListener('error', () => setNotePlaceholder(existingVisual, denomination, currency), { once: true });
        image.src = imageUrl(imagePath);
        existingPlaceholder?.remove();
        setDenominationLabel(firstCell, accessibleLabel);
        return;
      }
    }

    if (existingVisual) {
      if (existingImg && imagePath) {
        existingImg.addEventListener('error', () => setNotePlaceholder(existingVisual, denomination, currency), { once: true });
        existingImg.src = imageUrl(imagePath);
        setDenominationLabel(firstCell, accessibleLabel);
        return;
      }
      existingVisual.remove();
    }

    const visual = isCoin
      ? makeCoinVisual(denomination, currency, imagePath)
      : makeNoteVisual(denomination, currency, imagePath);

    const denominationLabel = document.createElement('span');
    denominationLabel.className = 'app-currency-label';
    denominationLabel.dataset.currencyDenominationLabel = 'true';
    denominationLabel.textContent = accessibleLabel;

    firstCell.replaceChildren(...(visual ? [visual, denominationLabel] : [denominationLabel]));
  }

  function ensureTableHeaders(table) {
    let head = table.tHead;
    if (!head) {
      head = document.createElement('thead');
      table.insertBefore(head, table.firstChild);
    }

    let row = head.rows[0];
    if (!row) {
      row = head.insertRow();
    }

    const headers = ['Denomination', 'Count', 'Amount'];
    row.replaceChildren();
    headers.forEach(text => {
      const cell = document.createElement('th');
      cell.scope = 'col';
      cell.textContent = text;
      row.appendChild(cell);
    });
    row.classList.add('app-currency-column-headings');
  }

  function updateModalTotals(modal) {
    const totals = new Map();
    modal.querySelectorAll('tr[data-denomination]').forEach(row => {
      const countInput = row.querySelector('.count-input');
      if (!countInput) return;
      const currency = currencyFor(modal, row);
      const denomination = Number(row.dataset.denomination) || 0;
      const count = Number(countInput.value) || 0;
      const total = totals.get(currency) || { amount: 0, count: 0 };
      total.amount += denomination * count;
      total.count += count;
      totals.set(currency, total);
    });

    if (totals.size === 0) return;
    let footer = modal.querySelector('.modal-footer');
    if (!footer) {
      footer = document.createElement('div');
      footer.className = 'modal-footer';
      (modal.querySelector('.modal-content') || modal).appendChild(footer);
    }

    let totalRow = footer.querySelector('.app-currency-total-footer');
    if (!totalRow) {
      totalRow = document.createElement('div');
      totalRow.className = 'app-currency-total-footer';
      totalRow.setAttribute('role', 'status');
      totalRow.setAttribute('aria-live', 'polite');
      footer.prepend(totalRow);
    }
    totalRow.replaceChildren();
    totals.forEach((total, currency) => {
      const item = document.createElement('div');
      item.className = 'app-currency-total-footer__item';
      const label = document.createElement('span');
      label.className = 'app-currency-total-footer__label';
      label.textContent = `${currency} total entered`;
      const amount = document.createElement('strong');
      amount.className = 'app-currency-total-footer__amount';
      amount.textContent = `${currency} ${total.amount.toFixed(2)}`;
      const count = document.createElement('small');
      count.textContent = `${total.count} ${total.count === 1 ? 'note/coin' : 'notes/coins'}`;
      item.append(label, amount, count);
      totalRow.appendChild(item);
    });
    updateModalFooterErrors(modal, totalRow);
  }

  function updateModalFooterErrors(modal, totalRow = modal.querySelector('.app-currency-total-footer')) {
    if (!totalRow) return;
    const sources = modal.querySelectorAll(
      '#modalMismatch, #currency-total-error, .currency-total-error, .js-currency-total-error, .app-currency-calculator-table tfoot .text-danger'
    );
    const messages = [];
    sources.forEach(source => {
      if (source.hidden || source.classList.contains('d-none') || source.style.display === 'none') return;
      const message = source.textContent.trim();
      if (message && !messages.includes(message)) messages.push(message);
    });

    let error = totalRow.querySelector('.app-currency-total-footer__error');
    if (!messages.length) {
      error?.remove();
      return;
    }
    if (!error) {
      error = document.createElement('div');
      error.className = 'app-currency-total-footer__error';
      error.setAttribute('role', 'alert');
      totalRow.appendChild(error);
    }
    const message = messages.join(' ');
    if (error.textContent !== message) error.textContent = message;
  }

  function getModalCurrency(modal) {
    const row = modal.querySelector('tr[data-denomination]');
    return row ? currencyFor(modal, row) : (/CFA|XOF/i.test(modal.id) ? 'CFA' : 'GHS');
  }

  function parseAmount(value) {
    const match = String(value || '').replace(/,/g, '').match(/-?\d+(?:\.\d+)?/);
    return match ? Number(match[0]) : null;
  }

  function getLabeledCurrency(field, form) {
    if (!field.id) return '';
    const labels = Array.from(form.querySelectorAll('label[for]'))
      .filter(label => label.htmlFor === field.id)
      .map(label => label.textContent || '')
      .join(' ');
    const labelText = `${labels} ${field.getAttribute('aria-label') || ''}`;
    if (/\bCFA\b|\bFCFA\b|\bXOF\b/i.test(labelText)) return 'CFA';
    if (/\bGHS\b|GH\s*[₵¢]|cedi/i.test(labelText)) return 'GHS';
    return '';
  }

  function getExpectedAmountSource(modal, trigger) {
    const requiredTotal = modal.querySelector('#required-currency-total, [data-currency-required-total]');
    if (requiredTotal) {
      const value = requiredTotal.value || requiredTotal.textContent;
      const amount = parseAmount(value);
      if (amount !== null) return { element: requiredTotal, amount };
    }

    const form = trigger?.closest('form');
    const currency = getModalCurrency(modal);
    if (form) {
      const expectedSelector = trigger?.dataset.currencyExpectedInput || modal.dataset.currencyExpectedInput;
      if (expectedSelector) {
        const expectedField = form.querySelector(expectedSelector);
        const expectedValue = parseAmount(expectedField?.value);
        if (expectedValue !== null) return { element: expectedField, amount: expectedValue };
      }

      const payableField = form.querySelector(
        'input[name="amount_paid"], input#amount_paid, input[name="amount_payable"], input#amount_payable, input[name="payable_amount"], input#payable_amount'
      );
      const payableAmount = parseAmount(payableField?.value);
      if (payableAmount !== null) return { element: payableField, amount: payableAmount };

      const converterFields = Array.from(form.querySelectorAll('#amount_in, #amount_out'));
      const matchingConverter = converterFields.find(field => getLabeledCurrency(field, form) === currency);
      if (matchingConverter) {
        const amount = parseAmount(matchingConverter.value);
        if (amount !== null) return { element: matchingConverter, amount };
      }
    }

    const triggerInput = trigger instanceof HTMLInputElement
      ? trigger
      : trigger?.querySelector('input:not([type="hidden"])');
    const ignoredName = /paid|received|denos|count|volume|commission|charge|fee|balance|change|phone|rate/i;
    if (triggerInput && !ignoredName.test(`${triggerInput.name} ${triggerInput.id}`)) {
      const amount = parseAmount(triggerInput.value);
      if (amount !== null) return { element: triggerInput, amount };
    }

    if (!form) return null;

    const candidates = Array.from(form.querySelectorAll('input, select, textarea'))
      .filter(field => !ignoredName.test(`${field.name} ${field.id}`) && !['checkbox', 'radio', 'file', 'hidden', 'button', 'submit'].includes((field.type || '').toLowerCase()))
      .map((field, index) => {
        const key = `${field.name} ${field.id}`.toLowerCase();
        let score = 0;
        if (/payable|required|amount_to_send|cash_to_pay/.test(key)) score = 100;
        else if (/mashup_amount|special_amount_load|staff_bundle_load|amount_(cfa|ghs|in|out|input)|load_amount|\bload\b/.test(key)) score = 80;
        else if (key.trim() === 'amount' || /(^|\s)amount($|\s)/.test(key)) score = 70;
        else if (/amount/.test(key)) score = 55;
        const label = form.querySelector(`label[for="${CSS.escape(field.id || '')}"]`);
        if (label && /payable|amount|load/i.test(label.textContent)) score += 10;
        return { field, score, index };
      })
      .filter(candidate => candidate.score > 0);

    candidates.sort((a, b) => b.score - a.score || b.index - a.index);
    for (const candidate of candidates) {
      const amount = parseAmount(candidate.field.value);
      if (amount !== null) return { element: candidate.field, amount };
    }
    return null;
  }

  function ensureExpectedAmountHeader(modal) {
    const existing = modal.querySelector('#currencyExpectedAmount, .app-currency-expected-total strong');
    if (existing) return existing;

    const header = modal.querySelector('.modal-header');
    if (!header) return null;
    let panel = header.querySelector('.app-currency-expected-total');
    if (!panel) {
      panel = document.createElement('div');
      panel.className = 'app-currency-expected-total';
      const label = document.createElement('span');
      label.className = 'app-currency-expected-total__label';
      label.textContent = 'Expected amount to be paid';
      const amount = document.createElement('strong');
      amount.className = 'app-currency-expected-total__amount';
      panel.append(label, amount);
      const closeButton = header.querySelector('.btn-close');
      header.insertBefore(panel, closeButton || null);
    }
    return panel.querySelector('strong');
  }

  function isCurrencyCalculatorModal(modal) {
    if (modal.classList.contains('app-currency-calculator-modal')) return true;
    return Array.from(modal.querySelectorAll('table')).some(table =>
      table.querySelector('tbody tr[data-denomination] .count-input') &&
      table.querySelector('tbody tr[data-denomination] .volume-input')
    );
  }

  function updateExpectedAmountHeader(modal, trigger = null) {
    if (!isCurrencyCalculatorModal(modal)) return;
    if (modal.dataset.hideExpectedAmount === 'true') return;
    if (modal.querySelector('#currencyExpectedAmount')) return;
    const amountElement = ensureExpectedAmountHeader(modal);
    if (!amountElement) return;

    const source = getExpectedAmountSource(modal, trigger);
    const currency = getModalCurrency(modal);
    amountElement.textContent = source
      ? `${currency} ${source.amount.toFixed(2)}`
      : `${currency} 0.00`;

    const form = trigger?.closest('form');
    if (form && modal.dataset.expectedForm !== '1') {
      modal.dataset.expectedForm = '1';
      form.addEventListener('input', event => {
        if (!modal.contains(event.target)) updateExpectedAmountHeader(modal, trigger);
      });
      form.addEventListener('change', event => {
        if (!modal.contains(event.target)) updateExpectedAmountHeader(modal, trigger);
      });
    }
  }

  function enhanceModal(modal) {
    const tables = Array.from(modal.querySelectorAll('table')).filter(table =>
      table.querySelector('tbody tr[data-denomination] .count-input') &&
      table.querySelector('tbody tr[data-denomination] .volume-input')
    );
    if (!tables.length) return;

    modal.classList.add('app-currency-calculator-modal');
    modal.querySelector('.modal-dialog')?.classList.add('app-currency-calculator-dialog');
    updateExpectedAmountHeader(modal);

    tables.forEach(table => {
      table.classList.add('app-currency-calculator-table');
      Object.assign(table.style, { display: 'block', width: '100%' });
      ensureTableHeaders(table);
      const body = table.querySelector('tbody');
      if (body) {
        Object.assign(body.style, { display: 'grid', gridTemplateColumns: 'minmax(0, 1fr)', gap: '.65rem' });
      }
      let coinSection = false;
      table.querySelectorAll('tbody tr').forEach(row => {
        if (row.matches('tr[data-denomination]')) {
          Object.assign(row.style, {
            display: 'grid',
            alignItems: 'center',
            gap: '.6rem',
            minWidth: '0',
          });
          row.querySelectorAll(':scope > td').forEach(cell => {
            Object.assign(cell.style, { minWidth: '0', padding: '0', border: '0', background: 'transparent' });
          });
          decorateRow(modal, row, coinSection);
          const countInput = row.querySelector('.count-input');
          if (countInput && countInput.dataset.currencyTotalBound !== '1') {
            countInput.dataset.currencyTotalBound = '1';
            countInput.addEventListener('input', () => updateModalTotals(modal));
          }
          return;
        }
        const cell = row.querySelector('th, td');
        if (cell && cell.colSpan > 1) {
          const sectionName = cell.textContent.trim().toLowerCase();
          if (/\bcoins?\b|pesewas?/.test(sectionName)) coinSection = true;
          if (/\bnotes?\b|banknotes?/.test(sectionName)) coinSection = false;
          row.classList.add('app-currency-section-row');
          cell.classList.add('app-currency-section-cell');
        }
      });
    });
    updateModalTotals(modal);
  }

  function initialize() {
    document.querySelectorAll('.modal').forEach(enhanceModal);
    document.querySelectorAll('[data-currency-denomination-display]').forEach(decorateDisplayDenomination);
    document.addEventListener('click', event => {
      const trigger = event.target instanceof Element
        ? event.target.closest('[data-bs-toggle="modal"][data-bs-target], [data-bs-toggle="modal"][href^="#"]')
        : null;
      if (!trigger) return;
      const selector = trigger.getAttribute('data-bs-target') || trigger.getAttribute('href');
      if (!selector || !selector.startsWith('#')) return;
      const modal = document.querySelector(selector);
      if (!modal) return;
      modal._currencyCalculatorTrigger = trigger;
      updateExpectedAmountHeader(modal, trigger);
    }, true);

    const observer = new MutationObserver(records => {
      const changedModals = new Set();
      records.forEach(record => {
        const target = record.target instanceof Element ? record.target : record.target.parentElement;
        const owningModal = target?.closest('.modal');
        if (owningModal && !target.closest('.app-currency-total-footer')) {
          changedModals.add(owningModal);
        }
        record.addedNodes.forEach(node => {
          if (!(node instanceof Element)) return;
          if (node.closest('.app-currency-total-footer')) return;
          if (node.matches('[data-currency-denomination-display]')) decorateDisplayDenomination(node);
          node.querySelectorAll('[data-currency-denomination-display]').forEach(decorateDisplayDenomination);
          if (node.matches('.modal')) changedModals.add(node);
          const modal = node.closest('.modal');
          if (modal) changedModals.add(modal);
          node.querySelectorAll('.modal').forEach(nestedModal => changedModals.add(nestedModal));
        });
      });
      changedModals.forEach(modal => {
        if (modal.querySelector('.app-currency-total-footer')) updateModalFooterErrors(modal);
        else enhanceModal(modal);
      });
    });
    observer.observe(document.body, { childList: true, subtree: true });

    document.querySelectorAll('.currency-image-upload').forEach(input => {
      input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        const preview = input.closest('.currency-image-option')?.querySelector('.currency-image-preview');
        if (!file || !preview) return;

        let image = preview.querySelector('img');
        if (!image) {
          preview.replaceChildren();
          image = document.createElement('img');
          preview.appendChild(image);
        }
        if (image.dataset.previewUrl) URL.revokeObjectURL(image.dataset.previewUrl);
        image.dataset.previewUrl = URL.createObjectURL(file);
        image.src = image.dataset.previewUrl;
        image.alt = `Preview of ${file.name}`;
      });
    });
    document.addEventListener('shown.bs.modal', event => {
      if (event.target instanceof HTMLElement) {
        enhanceModal(event.target);
        updateExpectedAmountHeader(event.target, event.relatedTarget || null);
      }
    });
    document.addEventListener('show.bs.modal', event => {
      if (event.target instanceof HTMLElement) {
        updateExpectedAmountHeader(event.target, event.relatedTarget || event.target._currencyCalculatorTrigger || null);
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialize, { once: true });
  } else {
    initialize();
  }
})();
