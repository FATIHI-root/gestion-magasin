document.addEventListener('DOMContentLoaded', function () {
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    try {
      localStorage.setItem('app-theme', theme);
    } catch (e) {}
    window.dispatchEvent(new CustomEvent('theme:change', { detail: { theme: theme } }));
  }

  function currentTheme() {
    return document.documentElement.getAttribute('data-theme') || 'light';
  }

  function ensureToastStack() {
    var stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    return stack;
  }

  function showToast(options) {
    options = options || {};
    var stack = ensureToastStack();
    var toast = document.createElement('div');
    toast.className = 'app-toast' + (options.variant ? ' ' + options.variant : '');
    toast.innerHTML =
      '<div class="app-toast-icon"><i class="bi ' + (options.icon || 'bi-bell-fill') + '"></i></div>' +
      '<div class="app-toast-copy">' +
        '<strong>' + (options.title || 'Notification') + '</strong>' +
        '<p>' + (options.message || '') + '</p>' +
        (options.link && options.linkLabel ? '<a class="app-toast-link" href="' + options.link + '">' + options.linkLabel + '</a>' : '') +
      '</div>' +
      '<button type="button" class="app-toast-close" aria-label="Fermer"><i class="bi bi-x-lg"></i></button>';

    stack.appendChild(toast);

    requestAnimationFrame(function () {
      toast.classList.add('is-visible');
    });

    var removeToast = function () {
      toast.classList.remove('is-visible');
      setTimeout(function () {
        if (toast.parentNode) toast.parentNode.removeChild(toast);
      }, 240);
    };

    toast.querySelector('.app-toast-close').addEventListener('click', removeToast);

    var timeout = setTimeout(removeToast, options.timeout || 6500);
    toast.addEventListener('mouseenter', function () { clearTimeout(timeout); });
    toast.addEventListener('mouseleave', function () { timeout = setTimeout(removeToast, 2600); });
  }

  document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      applyTheme(currentTheme() === 'dark' ? 'light' : 'dark');
    });
  });

  document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-password-toggle'));
      if (!input) return;
      var isPassword = input.getAttribute('type') === 'password';
      input.setAttribute('type', isPassword ? 'text' : 'password');
      btn.innerHTML = isPassword ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    });
  });

  document.querySelectorAll('.alert').forEach(function (a) {
    setTimeout(function () {
      a.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
      a.style.opacity = '0';
      a.style.transform = 'translateY(-6px)';
      setTimeout(function () { a.remove(); }, 350);
    }, 5000);
  });

  document.querySelectorAll('[data-confirm]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      if (!confirm(btn.dataset.confirm || 'Confirmer cette action ?')) {
        e.preventDefault();
      }
    });
  });

  document.querySelectorAll('.stats-grid > *').forEach(function (el, i) {
    el.style.animationDelay = (i * 0.06) + 's';
    el.classList.add('fade-in');
  });


  function prepareResponsiveTables() {
    document.querySelectorAll('.table').forEach(function (table) {
      if (table.closest('.invoice-paper')) return;
      table.classList.add('responsive-table-ready');
      var headers = Array.prototype.slice.call(table.querySelectorAll('thead th')).map(function (th) {
        return (th.textContent || '').trim();
      });
      table.querySelectorAll('tbody tr').forEach(function (row) {
        var cells = row.querySelectorAll('td');
        cells.forEach(function (cell, index) {
          if (!cell.hasAttribute('data-label')) {
            var label = headers[index] || '';
            if (cell.hasAttribute('colspan') && Number(cell.getAttribute('colspan') || '0') > 1) {
              label = '';
            }
            cell.setAttribute('data-label', label);
          }
        });
      });
    });
  }

  prepareResponsiveTables();

  var roleSelect = document.getElementById('roleSelect');
  var supplierField = document.getElementById('supplierField');
  if (roleSelect && supplierField) {
    var syncSupplierField = function () {
      supplierField.style.display = roleSelect.value === 'fournisseur' ? 'block' : 'none';
    };
    roleSelect.addEventListener('change', syncSupplierField);
    syncSupplierField();
  }

  // ── Combobox produit : saisie libre + dropdown filtré ──────────────────────
  var categoryFilter   = document.getElementById('categoryFilter');
  var productSelect    = document.getElementById('productSelect');   // <select> caché (source de données)
  var productCombo     = document.getElementById('productCombo');    // champ de saisie visible
  var productIdHidden  = document.getElementById('productIdHidden'); // valeur soumise au formulaire
  var productDropdown  = document.getElementById('productDropdown'); // liste déroulante

  if (productCombo && productSelect && productIdHidden && productDropdown) {
    // ── Déplacer le dropdown dans <body> pour échapper au overflow:hidden de .card ──
    document.body.appendChild(productDropdown);
    productDropdown.style.position = 'fixed';
    productDropdown.style.zIndex   = '99999';

    // Charger toutes les options depuis le <select> caché
    var allProductOptions = [];
    for (var oi = 0; oi < productSelect.options.length; oi++) {
      var pOpt = productSelect.options[oi];
      if (pOpt.value !== '') {
        allProductOptions.push({
          value:    pOpt.value,
          text:     pOpt.text,
          name:     pOpt.text.split(' — ')[0],
          category: pOpt.getAttribute('data-category') || ''
        });
      }
    }

    function getVisibleProducts() {
      var cat    = categoryFilter ? categoryFilter.value : '';
      var search = productCombo.value.trim().toLowerCase();
      return allProductOptions.filter(function (o) {
        return (cat === '' || o.category === cat) &&
               (search === '' || o.text.toLowerCase().indexOf(search) !== -1);
      });
    }

    function positionDropdown() {
      var rect    = productCombo.getBoundingClientRect();
      var dropW   = Math.min(rect.width, window.innerWidth - 16);
      var left    = Math.max(8, Math.min(rect.left, window.innerWidth - dropW - 8));
      productDropdown.style.top   = (rect.bottom + 3) + 'px';
      productDropdown.style.left  = left + 'px';
      productDropdown.style.width = dropW + 'px';
    }

    function renderProductDropdown(list) {
      productDropdown.innerHTML = '';
      if (list.length === 0) {
        var empty = document.createElement('div');
        empty.className = 'pcd-empty';
        empty.textContent = 'Aucun produit trouvé';
        productDropdown.appendChild(empty);
      } else {
        list.forEach(function (o) {
          var item = document.createElement('div');
          item.className = 'pcd-item';
          var namePart = document.createElement('strong');
          namePart.textContent = o.name;
          var rest = o.text.indexOf(' — ') !== -1 ? ' — ' + o.text.split(' — ').slice(1).join(' — ') : '';
          var infoPart = document.createElement('span');
          infoPart.textContent = rest;
          item.appendChild(namePart);
          item.appendChild(infoPart);
          item.addEventListener('mousedown', function (e) {
            e.preventDefault();
            productIdHidden.value = o.value;
            productCombo.value    = o.name;
            productCombo.setCustomValidity('');
            productDropdown.style.display = 'none';
          });
          item.addEventListener('mouseover', function () { this.classList.add('pcd-active'); });
          item.addEventListener('mouseout',  function () { this.classList.remove('pcd-active'); });
          productDropdown.appendChild(item);
        });
      }
      positionDropdown();
      productDropdown.style.display = 'block';
    }

    function openDropdown() {
      renderProductDropdown(getVisibleProducts());
    }

    function closeDropdown() {
      productDropdown.style.display = 'none';
    }

    productCombo.addEventListener('focus', openDropdown);

    productCombo.addEventListener('input', function () {
      productIdHidden.value = '';
      productCombo.setCustomValidity('');
      renderProductDropdown(getVisibleProducts());
    });

    productCombo.addEventListener('blur', function () {
      setTimeout(closeDropdown, 180);
    });

    // Repositionner si la fenêtre défile ou est redimensionnée
    window.addEventListener('scroll', function () {
      if (productDropdown.style.display === 'block') positionDropdown();
    }, true);
    window.addEventListener('resize', function () {
      if (productDropdown.style.display === 'block') positionDropdown();
    });

    if (categoryFilter) {
      categoryFilter.addEventListener('change', function () {
        productIdHidden.value = '';
        productCombo.value    = '';
        productCombo.setCustomValidity('');
        if (document.activeElement === productCombo || productDropdown.style.display === 'block') {
          openDropdown();
        }
      });
    }

    // Validation : bloquer soumission si aucun produit sélectionné
    var saleAddForm = document.getElementById('saleAddForm');
    if (saleAddForm) {
      saleAddForm.addEventListener('submit', function (e) {
        if (!productIdHidden.value) {
          e.preventDefault();
          productCombo.setCustomValidity('Veuillez sélectionner un produit dans la liste.');
          productCombo.reportValidity();
          productCombo.focus();
          openDropdown();
        } else {
          productCombo.setCustomValidity('');
        }
      });
    }
  }

  var clientTypeSelect = document.getElementById('clientTypeSelect');
  var entrepriseFields = document.getElementById('entrepriseFields');
  var clientNomLabel = document.getElementById('clientNomLabel');
  if (clientTypeSelect && entrepriseFields) {
    var syncClientType = function () {
      var isEntreprise = clientTypeSelect.value === 'entreprise';
      if (isEntreprise) {
        entrepriseFields.style.display = 'block';
        if (clientNomLabel) clientNomLabel.textContent = 'Raison sociale *';
      } else {
        entrepriseFields.style.display = 'none';
        if (clientNomLabel) clientNomLabel.textContent = 'Nom du client *';
      }

      var iceInput = entrepriseFields.querySelector('input[name="client_ice"]');
      var adresseInput = entrepriseFields.querySelector('textarea[name="client_adresse"]');
      if (iceInput) {
        iceInput.required = isEntreprise;
        iceInput.maxLength = 15;
        iceInput.pattern = '\\d{1,15}';
        iceInput.inputMode = 'numeric';
      }
      if (adresseInput) {
        adresseInput.required = isEntreprise;
      }
    };
    clientTypeSelect.addEventListener('change', syncClientType);
    syncClientType();
  }

  // ── Autocomplete entreprises ────────────────────────────────────────────
  (function () {
    var createPage         = document.querySelector('[data-entreprise-search-url]');
    var clientNomInput     = document.getElementById('clientNomInput');
    var entrepriseDropdown = document.getElementById('entrepriseDropdown');
    var clientTypeSel      = document.getElementById('clientTypeSelect');

    if (!clientNomInput || !entrepriseDropdown || !createPage) return;

    var searchUrl = createPage.getAttribute('data-entreprise-search-url') || '';

    // Déplacer le dropdown dans <body> pour éviter les problèmes overflow
    document.body.appendChild(entrepriseDropdown);
    entrepriseDropdown.style.position = 'fixed';
    entrepriseDropdown.style.zIndex   = '99997';

    var debounceTimer = null;

    function positionEDrop() {
      var rect  = clientNomInput.getBoundingClientRect();
      var dropW = Math.min(rect.width, window.innerWidth - 16);
      var left  = Math.max(8, Math.min(rect.left, window.innerWidth - dropW - 8));
      entrepriseDropdown.style.top   = (rect.bottom + 3) + 'px';
      entrepriseDropdown.style.left  = left + 'px';
      entrepriseDropdown.style.width = dropW + 'px';
    }

    function closeEDrop() {
      entrepriseDropdown.style.display = 'none';
    }

    function fillFields(e) {
      clientNomInput.value = e.nom || '';
      var iceInput     = document.querySelector('input[name="client_ice"]');
      var adresseInput = document.querySelector('textarea[name="client_adresse"]');
      var telInput     = document.querySelector('input[name="client_telephone"]');
      if (iceInput)     iceInput.value     = e.ice       || '';
      if (adresseInput) adresseInput.value = e.adresse   || '';
      if (telInput)     telInput.value     = e.telephone || '';
    }

    function renderEDrop(list) {
      entrepriseDropdown.innerHTML = '';
      if (list.length === 0) {
        var empty = document.createElement('div');
        empty.className  = 'pcd-empty';
        empty.textContent = 'Aucune entreprise trouvée';
        entrepriseDropdown.appendChild(empty);
      } else {
        list.forEach(function (e) {
          var item = document.createElement('div');
          item.className = 'pcd-item';
          var namePart = document.createElement('strong');
          namePart.textContent = e.nom;
          item.appendChild(namePart);
          if (e.ice) {
            var sub = document.createElement('span');
            sub.textContent = ' — ICE : ' + e.ice;
            item.appendChild(sub);
          }
          item.addEventListener('mousedown', function (ev) {
            ev.preventDefault();
            fillFields(e);
            closeEDrop();
          });
          item.addEventListener('mouseover', function () { this.classList.add('pcd-active'); });
          item.addEventListener('mouseout',  function () { this.classList.remove('pcd-active'); });
          entrepriseDropdown.appendChild(item);
        });
      }
      positionEDrop();
      entrepriseDropdown.style.display = 'block';
    }

    clientNomInput.addEventListener('input', function () {
      if (clientTypeSel && clientTypeSel.value !== 'entreprise') { closeEDrop(); return; }
      var q = clientNomInput.value.trim();
      clearTimeout(debounceTimer);
      if (q.length < 2) { closeEDrop(); return; }
      debounceTimer = setTimeout(function () {
        fetch(searchUrl + '?q=' + encodeURIComponent(q))
          .then(function (r) { return r.ok ? r.json() : []; })
          .then(function (data) {
            if (clientTypeSel && clientTypeSel.value !== 'entreprise') return;
            renderEDrop(Array.isArray(data) ? data : []);
          })
          .catch(function () { closeEDrop(); });
      }, 280);
    });

    clientNomInput.addEventListener('blur', function () {
      setTimeout(closeEDrop, 180);
    });

    if (clientTypeSel) {
      clientTypeSel.addEventListener('change', function () { closeEDrop(); });
    }

    window.addEventListener('scroll', function () {
      if (entrepriseDropdown.style.display === 'block') positionEDrop();
    }, true);
    window.addEventListener('resize', function () {
      if (entrepriseDropdown.style.display === 'block') positionEDrop();
    });
  }());

  var paymentModeSelect = document.getElementById('paymentModeSelect');
  var chequeFields = document.getElementById('chequeFields');
  var chequeNumberInput = document.getElementById('chequeNumberInput');
  var splitPaymentToggle = document.getElementById('splitPaymentToggle');
  var splitPaymentFields = document.getElementById('splitPaymentFields');
  var paymentModeSelect2 = document.getElementById('paymentModeSelect2');
  var chequeFields2 = document.getElementById('chequeFields2');
  var chequeNumberInput2 = document.getElementById('chequeNumberInput2');
  var secondaryAmountInput = document.getElementById('secondaryAmountInput');
  var primaryAmountPreview = document.getElementById('primaryAmountPreview');
  var primaryAmountHidden = document.getElementById('primaryAmountHidden');
  var cashRestrictionHelp = document.getElementById('cashRestrictionHelp');
  var saleValidateForm = document.getElementById('saleValidateForm');
  if (paymentModeSelect && saleValidateForm) {
    var formatMoneyText = function (value) {
      var amount = Number(value || 0);
      return amount.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
    };

    var syncPaymentMode = function () {
      var total = parseFloat(saleValidateForm.getAttribute('data-sale-total') || '0');
      var clientTypeValue = clientTypeSelect ? clientTypeSelect.value : 'particulier';
      var cashBlocked = clientTypeValue === 'entreprise' && total > 5000;
      var splitEnabled = !!(splitPaymentToggle && splitPaymentToggle.checked && paymentModeSelect2 && secondaryAmountInput);

      [paymentModeSelect, paymentModeSelect2].forEach(function (select) {
        if (!select) return;
        var cashOption = select.querySelector('option[value="cash"]');
        if (cashOption) cashOption.disabled = cashBlocked;
        if (cashBlocked && select.value === 'cash') {
          select.value = select === paymentModeSelect ? 'carte_bancaire' : '';
        }
      });

      if (cashRestrictionHelp) {
        cashRestrictionHelp.style.display = cashBlocked ? 'block' : 'none';
      }

      var isCheque = paymentModeSelect.value === 'cheque';
      if (chequeFields) {
        chequeFields.style.display = isCheque ? 'block' : 'none';
      }
      if (chequeNumberInput) {
        chequeNumberInput.required = isCheque;
        if (!isCheque) chequeNumberInput.value = '';
      }

      if (splitPaymentFields) {
        splitPaymentFields.style.display = splitEnabled ? 'block' : 'none';
      }

      if (paymentModeSelect2) {
        Array.prototype.slice.call(paymentModeSelect2.options).forEach(function (option) {
          if (!option.value) return;
          option.disabled = option.value === paymentModeSelect.value || (cashBlocked && option.value === 'cash');
        });
        if (paymentModeSelect2.value === paymentModeSelect.value) {
          paymentModeSelect2.value = '';
        }
      }

      var isCheque2 = splitEnabled && paymentModeSelect2 && paymentModeSelect2.value === 'cheque';
      if (chequeFields2) {
        chequeFields2.style.display = isCheque2 ? 'block' : 'none';
      }
      if (chequeNumberInput2) {
        chequeNumberInput2.required = isCheque2;
        if (!isCheque2) chequeNumberInput2.value = '';
      }

      if (secondaryAmountInput) {
        secondaryAmountInput.required = splitEnabled;
        if (!splitEnabled) {
          secondaryAmountInput.value = '';
        }
      }

      var secondaryAmount = secondaryAmountInput ? parseFloat(secondaryAmountInput.value || '0') : 0;
      if (splitEnabled && total > 0 && secondaryAmount >= total) {
        secondaryAmount = Math.max(total - 0.01, 0);
        if (secondaryAmountInput) secondaryAmountInput.value = secondaryAmount > 0 ? secondaryAmount.toFixed(2) : '';
      }
      if (!splitEnabled) secondaryAmount = 0;

      var primaryAmount = Math.max(total - secondaryAmount, 0);
      if (primaryAmountPreview) primaryAmountPreview.value = formatMoneyText(primaryAmount);
      if (primaryAmountHidden) primaryAmountHidden.value = primaryAmount.toFixed(2);
    };

    [paymentModeSelect, paymentModeSelect2, secondaryAmountInput, splitPaymentToggle].forEach(function (field) {
      if (!field) return;
      field.addEventListener('change', syncPaymentMode);
      field.addEventListener('input', syncPaymentMode);
    });
    if (clientTypeSelect) {
      clientTypeSelect.addEventListener('change', syncPaymentMode);
    }
    syncPaymentMode();
  }

  var mobileNav = document.getElementById('mobileNav');
  var mobileNavBackdrop = document.getElementById('mobileNavBackdrop');
  var appMenuToggle = document.getElementById('appMenuToggle');
  var mobileNavClose = document.getElementById('mobileNavClose');

  function openNav() {
    if (!mobileNav || !mobileNavBackdrop) return;
    mobileNav.classList.add('open');
    mobileNavBackdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeNav() {
    if (!mobileNav || !mobileNavBackdrop) return;
    mobileNav.classList.remove('open');
    mobileNavBackdrop.classList.remove('open');
    document.body.style.overflow = '';
  }

  if (appMenuToggle) appMenuToggle.addEventListener('click', openNav);
  if (mobileNavClose) mobileNavClose.addEventListener('click', closeNav);
  if (mobileNavBackdrop) mobileNavBackdrop.addEventListener('click', closeNav);

  window.addEventListener('resize', function () {
    if (window.innerWidth > 920) closeNav();
  });

  var notificationCenter = document.querySelector('[data-notification-center]');
  var notificationToggle = document.getElementById('notificationToggle');
  var notificationPanel = document.getElementById('notificationPanel');
  var notificationPanelClose = document.getElementById('notificationPanelClose');
  if (notificationCenter && notificationToggle && notificationPanel) {
    var closeNotifications = function () {
      notificationCenter.classList.remove('open');
      notificationToggle.setAttribute('aria-expanded', 'false');
      notificationPanel.setAttribute('aria-hidden', 'true');
      notificationPanel.hidden = true;
    };

    var openNotifications = function () {
      notificationCenter.classList.add('open');
      notificationToggle.setAttribute('aria-expanded', 'true');
      notificationPanel.hidden = false;
      notificationPanel.setAttribute('aria-hidden', 'false');
    };

    closeNotifications();

    notificationToggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (notificationCenter.classList.contains('open')) {
        closeNotifications();
      } else {
        openNotifications();
      }
    });

    if (notificationPanelClose) {
      notificationPanelClose.addEventListener('click', function (e) {
        e.preventDefault();
        closeNotifications();
      });
    }

    document.addEventListener('click', function (e) {
      if (!notificationCenter.contains(e.target)) {
        closeNotifications();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        closeNotifications();
      }
    });
  }

  function normalizeText(value) {
    return (value || '')
      .toString()
      .toLowerCase()
      .replace(/\s+/g, ' ')
      .trim();
  }

  function isVisibleRow(row) {
    if (!row) return false;
    if (row.hidden) return false;
    if (row.classList.contains('empty-state-row')) return false;
    return window.getComputedStyle(row).display !== 'none';
  }

  function getFieldLabel(field) {
    if (!field) return '';
    if (field.dataset && field.dataset.exportLabel) return field.dataset.exportLabel;
    var parent = field.parentElement;
    while (parent) {
      var label = parent.querySelector('label');
      if (label) return label.textContent.replace(/\s+/g, ' ').trim();
      parent = parent.parentElement;
    }
    return field.name || field.id || 'Filtre';
  }

  function getFormFilters(form) {
    if (!form) return [];
    var fields = form.querySelectorAll('input, select, textarea');
    var filters = [];

    fields.forEach(function (field) {
      if (!field.name && !field.id) return;
      if (field.type === 'hidden' || field.type === 'submit' || field.type === 'button') return;

      var value = '';
      if (field.tagName === 'SELECT') {
        value = field.value;
        if (value === '' || value === '0') return;
        var selectedOption = field.options[field.selectedIndex];
        value = selectedOption ? selectedOption.textContent : value;
      } else {
        value = field.value;
        if (!normalizeText(value)) return;
      }

      filters.push({
        label: getFieldLabel(field),
        value: value.toString().replace(/\s+/g, ' ').trim()
      });
    });

    return filters;
  }

  function getTableExportData(table) {
    if (!table) return null;

    var headers = [];
    var includeIndexes = [];
    table.querySelectorAll('thead th').forEach(function (th, index) {
      var text = th.textContent.replace(/\s+/g, ' ').trim();
      if (!text) return;
      if (normalizeText(text) === 'actions') return;
      includeIndexes.push(index);
      headers.push(text);
    });

    var rows = [];
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      if (!isVisibleRow(tr)) return;
      if (tr.querySelector('.empty-state')) return;

      var cells = tr.querySelectorAll('td');
      if (!cells.length) return;

      var row = [];
      includeIndexes.forEach(function (index) {
        if (!cells[index]) return;
        row.push(cells[index].textContent.replace(/\s+/g, ' ').trim());
      });

      if (row.length) rows.push(row);
    });

    return { headers: headers, rows: rows };
  }

  function escapeHtml(value) {
    return (value || '')
      .toString()
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function buildPrintableHtml(title, filters, headers, rows) {
    var filtersHtml = '';
    if (filters.length) {
      filtersHtml = '<div class="print-filters">' + filters.map(function (filter) {
        return '<div class="print-filter-chip"><span>' + escapeHtml(filter.label) + '</span><strong>' + escapeHtml(filter.value) + '</strong></div>';
      }).join('') + '</div>';
    }

    var theadHtml = '<tr>' + headers.map(function (header) {
      return '<th>' + escapeHtml(header) + '</th>'; 
    }).join('') + '</tr>';

    var tbodyHtml = rows.map(function (row) {
      return '<tr>' + row.map(function (cell) {
        return '<td>' + escapeHtml(cell) + '</td>'; 
      }).join('') + '</tr>';
    }).join('');

    return '<!DOCTYPE html>' +
      '<html lang="fr"><head><meta charset="UTF-8"><title>' + escapeHtml(title) + '</title>' +
      '<style>' +
      '@page{size:A4 portrait;margin:12mm;}' +
      '*{box-sizing:border-box;}' +
      'body{font-family:Inter,Arial,sans-serif;color:#0f172a;margin:0;background:#fff;font-size:12px;}' +
      '.sheet{width:100%;}' +
      '.sheet-header{display:flex;justify-content:space-between;gap:24px;align-items:flex-start;border-bottom:2px solid #0f172a;padding-bottom:12px;margin-bottom:16px;}' +
      '.brand strong{display:block;font-size:22px;letter-spacing:-0.03em;}' +
      '.brand span,.meta{color:#475569;}' +
      '.meta{font-size:11px;text-align:right;line-height:1.55;}' +
      '.print-filters{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 16px;}' +
      '.print-filter-chip{border:1px solid #cbd5e1;border-radius:999px;padding:6px 10px;background:#f8fafc;display:flex;gap:8px;align-items:center;}' +
      '.print-filter-chip span{color:#64748b;}' +
      'table{width:100%;border-collapse:collapse;}' +
      'thead th{background:#0f172a;color:#fff;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.04em;padding:10px 8px;text-align:left;}' +
      'tbody td{padding:9px 8px;border-bottom:1px solid #e2e8f0;vertical-align:top;}' +
      'tbody tr:nth-child(even){background:#f8fafc;}' +
      '.footer{margin-top:16px;display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:10.5px;}' +
      '</style></head><body><div class="sheet">' +
      '<div class="sheet-header"><div class="brand"><strong>' + escapeHtml(title) + '</strong><span>Gestion Magasin</span></div>' +
      '<div class="meta">Export genere le ' + new Date().toLocaleString('fr-FR') + '<br>Document prepare pour impression / enregistrement PDF</div></div>' +
      filtersHtml +
      '<table><thead>' + theadHtml + '</thead><tbody>' + tbodyHtml + '</tbody></table>' +
      '<div class="footer"><span>Total lignes : ' + rows.length + '</span><span>Fin du document</span></div>' +
      '</div></body></html>';
  }

  document.querySelectorAll('[data-export-table]').forEach(function (button) {
    button.addEventListener('click', function () {
      var table = document.querySelector(button.getAttribute('data-export-table'));
      var formSelector = button.getAttribute('data-export-filters');
      var form = formSelector ? document.querySelector(formSelector) : null;
      var exportData = getTableExportData(table);

      if (!exportData || !exportData.rows.length) {
        showToast({
          variant: 'danger',
          icon: 'bi-file-earmark-x',
          title: 'Export impossible',
          message: button.getAttribute('data-export-empty') || 'Aucune ligne a exporter.'
        });
        return;
      }

      var title = button.getAttribute('data-export-title') || document.title || 'Export';
      var html = buildPrintableHtml(title, getFormFilters(form), exportData.headers, exportData.rows);
      var frame = document.createElement('iframe');
      frame.className = 'print-frame';
      frame.setAttribute('aria-hidden', 'true');
      frame.style.position = 'fixed';
      frame.style.right = '0';
      frame.style.bottom = '0';
      frame.style.width = '0';
      frame.style.height = '0';
      frame.style.border = '0';
      document.body.appendChild(frame);

      var cleanFrame = function () {
        setTimeout(function () {
          if (frame && frame.parentNode) {
            frame.parentNode.removeChild(frame);
          }
        }, 800);
      };

      var frameWindow = frame.contentWindow;
      var frameDocument = frame.contentDocument || (frameWindow ? frameWindow.document : null);

      if (!frameDocument || !frameWindow) {
        cleanFrame();
        showToast({
          variant: 'danger',
          icon: 'bi-file-earmark-x',
          title: 'Export impossible',
          message: "Le navigateur n'a pas pu preparer l'impression."
        });
        return;
      }

      frameDocument.open();
      frameDocument.write(html);
      frameDocument.close();

      var launchPrint = function () {
        try {
          frameWindow.focus();
          frameWindow.print();
        } catch (e) {
          showToast({
            variant: 'danger',
            icon: 'bi-file-earmark-x',
            title: 'Export impossible',
            message: "Le navigateur a bloque l'impression."
          });
        }
        cleanFrame();
      };

      if (frameDocument.readyState === 'complete') {
        setTimeout(launchPrint, 200);
      } else {
        frame.onload = function () {
          setTimeout(launchPrint, 200);
        };
      }
    });
  });

  function bindTableSearch(config) {
    var table = document.querySelector(config.tableSelector);
    if (!table) return;

    var search = config.searchSelector ? document.querySelector(config.searchSelector) : null;
    var reset = config.resetSelector ? document.querySelector(config.resetSelector) : null;
    var selects = (config.selects || []).map(function (item) {
      return {
        element: document.querySelector(item.selector),
        attr: item.attr
      };
    }).filter(function (item) {
      return !!item.element;
    });
    var dateFrom = config.dateFromSelector ? document.querySelector(config.dateFromSelector) : null;
    var dateTo = config.dateToSelector ? document.querySelector(config.dateToSelector) : null;

    function getRows() {
      return Array.prototype.slice.call(table.querySelectorAll('tbody tr')).filter(function (row) {
        return !row.querySelector('.empty-state') && !row.classList.contains('empty-filter-row');
      });
    }

    function apply() {
      var rows = getRows();
      var searchValue = search ? normalizeText(search.value) : '';
      var fromValue = dateFrom ? (dateFrom.value || '') : '';
      var toValue = dateTo ? (dateTo.value || '') : '';
      var visibleCount = 0;

      rows.forEach(function (row) {
        var haystack = normalizeText(row.getAttribute('data-filter-text') || row.textContent || '');
        var rowDate = (row.getAttribute('data-date') || '').slice(0, 10);
        var matchSearch = !searchValue || haystack.indexOf(searchValue) !== -1;
        var matchDateFrom = !fromValue || (rowDate && rowDate >= fromValue);
        var matchDateTo = !toValue || (rowDate && rowDate <= toValue);
        var matchSelects = selects.every(function (item) {
          var currentValue = normalizeText(item.element.value || '');
          var rowValue = normalizeText(row.getAttribute(item.attr) || '');
          if (currentValue === '' || currentValue === '0' || currentValue === 'tous' || currentValue === 'toutes') return true;
          return rowValue === currentValue;
        });
        var visible = matchSearch && matchSelects && matchDateFrom && matchDateTo;
        row.style.display = visible ? '' : 'none';
        if (visible) visibleCount += 1;
      });

      var existingEmpty = table.querySelector('.empty-filter-row');
      if (!visibleCount && rows.length) {
        if (!existingEmpty) {
          var colCount = table.querySelectorAll('thead th').length || 1;
          var tr = document.createElement('tr');
          tr.className = 'empty-filter-row empty-state-row';
          tr.innerHTML = '<td colspan="' + colCount + '" class="empty-state"><i class="bi bi-funnel"></i><p>Aucun resultat avec ces filtres.</p></td>';
          table.querySelector('tbody').appendChild(tr);
        }
      } else if (existingEmpty) {
        existingEmpty.remove();
      }
    }

    if (search) search.addEventListener('input', apply);
    selects.forEach(function (item) {
      item.element.addEventListener('change', apply);
      item.element.addEventListener('input', apply);
    });
    [dateFrom, dateTo].forEach(function (field) {
      if (!field) return;
      field.addEventListener('change', apply);
      field.addEventListener('input', apply);
    });

    if (reset) {
      reset.addEventListener('click', function () {
        if (search) search.value = '';
        selects.forEach(function (item) {
          item.element.selectedIndex = 0;
        });
        if (dateFrom) dateFrom.value = config.resetDateFrom || '';
        if (dateTo) dateTo.value = config.resetDateTo || '';
        apply();
      });
    }

    apply();
  }

  function bindClientFilter(config) {
    var table = document.querySelector(config.tableSelector);
    if (!table) return;

    var bodyRows = Array.prototype.slice.call(table.querySelectorAll('tbody tr')).filter(function (row) {
      return !row.querySelector('.empty-state');
    });

    var input = config.searchSelector ? document.querySelector(config.searchSelector) : null;
    var status = config.statusSelector ? document.querySelector(config.statusSelector) : null;
    var reset = config.resetSelector ? document.querySelector(config.resetSelector) : null;

    var apply = function () {
      var searchValue = input ? normalizeText(input.value) : '';
      var statusValue = status ? normalizeText(status.value) : '';
      var visibleCount = 0;

      bodyRows.forEach(function (row) {
        var haystack = normalizeText(row.getAttribute('data-filter-text') || row.textContent);
        var rowStatus = normalizeText(row.getAttribute('data-status') || '');
        var matchSearch = !searchValue || haystack.indexOf(searchValue) !== -1;
        var matchStatus = !statusValue || rowStatus === statusValue;
        var visible = matchSearch && matchStatus;
        row.style.display = visible ? '' : 'none';
        if (visible) visibleCount += 1;
      });

      var existingEmpty = table.querySelector('.empty-filter-row');
      if (!visibleCount && bodyRows.length) {
        if (!existingEmpty) {
          var colCount = table.querySelectorAll('thead th').length || 1;
          var tr = document.createElement('tr');
          tr.className = 'empty-filter-row empty-state-row';
          tr.innerHTML = '<td colspan="' + colCount + '" class="empty-state"><i class="bi bi-funnel"></i><p>Aucun resultat avec ces filtres.</p></td>';
          table.querySelector('tbody').appendChild(tr);
        }
      } else if (existingEmpty) {
        existingEmpty.remove();
      }
    };

    if (input) input.addEventListener('input', apply);
    if (status) status.addEventListener('change', apply);
    if (reset) {
      reset.addEventListener('click', function () {
        if (input) input.value = '';
        if (status) status.value = '';
        apply();
      });
    }

    apply();
  }


  var SALES_DRAFT_KEY = 'sales-draft-v1';
  var SALES_CANCELLED_KEY = 'sales-cancelled-v1';

  function loadSalesDraft() {
    try {
      var raw = localStorage.getItem(SALES_DRAFT_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function saveSalesDraft(draft) {
    try {
      localStorage.setItem(SALES_DRAFT_KEY, JSON.stringify(draft));
    } catch (e) {}
  }

  function clearSalesDraft() {
    try {
      localStorage.removeItem(SALES_DRAFT_KEY);
    } catch (e) {}
  }

  function loadCancelledSales() {
    try {
      var raw = localStorage.getItem(SALES_CANCELLED_KEY);
      if (!raw) return [];
      var parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  function saveCancelledSales(items) {
    try {
      localStorage.setItem(SALES_CANCELLED_KEY, JSON.stringify(Array.isArray(items) ? items : []));
    } catch (e) {}
  }

  function pushCancelledSale(draft) {
    if (!draft || !hasSalesDraftItems(draft)) return [];

    var cancelledSales = loadCancelledSales();
    var client = draft.client || {};

    cancelledSales.unshift({
      local_id: 'cancelled-' + Date.now(),
      cancelled_at: new Date().toISOString(),
      client: {
        client_type: client.client_type === 'entreprise' ? 'entreprise' : 'particulier',
        client_nom: client.client_nom || '',
        client_telephone: client.client_telephone || '',
        client_ice: client.client_ice || '',
        client_adresse: client.client_adresse || ''
      },
      total: draft.total || 0
    });

    if (cancelledSales.length > 20) {
      cancelledSales = cancelledSales.slice(0, 20);
    }

    saveCancelledSales(cancelledSales);
    return cancelledSales;
  }

  function parseSalesDraftSnapshot() {
    var snapshot = document.getElementById('salesDraftSnapshot');
    if (!snapshot) return null;
    try {
      return JSON.parse(snapshot.textContent || '{}');
    } catch (e) {
      return null;
    }
  }

  function getSalesDraftItemCount(items) {
    return (items || []).reduce(function (sum, item) {
      return sum + (parseInt(item.quantite, 10) || 0);
    }, 0);
  }

  function hasSalesDraftItems(draft) {
    return !!(draft && Array.isArray(draft.items) && draft.items.some(function (item) {
      return (parseInt(item.quantite, 10) || 0) > 0;
    }));
  }

  function formatDraftMoney(value) {
    var amount = Number(value || 0);
    return amount.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MAD';
  }

  function formatDraftDate(value) {
    if (!value) return "A l'instant";
    var date = new Date(value);
    if (isNaN(date.getTime())) return "A l'instant";
    return date.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
  }

  function collectClientDraft(form) {
    if (!form) return {};
    var fields = ['client_type', 'client_nom', 'client_telephone', 'client_ice', 'client_adresse', 'mode_paiement', 'numero_cheque', 'paiement_fractionne', 'mode_paiement_2', 'numero_cheque_2', 'montant_paiement_1', 'montant_paiement_2'];
    var data = {};
    fields.forEach(function (name) {
      var field = form.querySelector('[name="' + name + '"]');
      if (!field) {
        data[name] = '';
        return;
      }
      if (field.type === 'checkbox') {
        data[name] = field.checked ? (field.value || '1') : '0';
        return;
      }
      data[name] = field.value;
    });
    return data;
  }

  function fillClientDraft(form, client) {
    if (!form || !client) return;
    Object.keys(client).forEach(function (name) {
      var field = form.querySelector('[name="' + name + '"]');
      if (!field) return;
      if (field.type === 'checkbox') {
        field.checked = client[name] === '1' || client[name] === 1 || client[name] === true;
        field.dispatchEvent(new Event('change', { bubbles: true }));
        field.dispatchEvent(new Event('input', { bubbles: true }));
        return;
      }
      if (field.value && normalizeText(field.value)) return;
      field.value = client[name] || '';
      field.dispatchEvent(new Event('change', { bubbles: true }));
      field.dispatchEvent(new Event('input', { bubbles: true }));
    });
  }

  function renderSalesDraftStatus() {
    // La vente en cours est affichee directement dans le tableau des ventes.
  }

  function buildSalesDraftTableRowHtml(draft, withSellerColumn, resumeUrl) {
    var draftDate = draft && draft.updated_at ? new Date(draft.updated_at) : new Date();
    if (isNaN(draftDate.getTime())) draftDate = new Date();

    var isoDate = draftDate.toISOString().slice(0, 10);
    var displayDate = draftDate.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
    var clientType = draft && draft.client && draft.client.client_type === 'entreprise' ? 'entreprise' : 'particulier';
    var clientTypeLabel = clientType === 'entreprise' ? 'Entreprise' : 'Particulier';
    var clientName = draft && draft.client && normalizeText(draft.client.client_nom) ? draft.client.client_nom : 'Client non renseigne';
    var filterText = normalizeText(clientName + ' vente en cours brouillon ' + clientType + ' reprendre');

    return '<tr class="sales-draft-row" ' +
      'data-date="' + escapeHtml(isoDate) + '" ' +
      'data-client-type="' + escapeHtml(clientType) + '" ' +
      'data-status="en_cours" ' +
      'data-filter-text="' + escapeHtml(filterText) + '">' +
        '<td style="color:var(--text-muted);font-size:12px">#—</td>' +
        '<td>' + escapeHtml(displayDate) + '</td>' +
        '<td>' +
          '<div style="font-weight:500">' + escapeHtml(clientName) + '</div>' +
          '<div style="font-size:11px;color:var(--text-muted)">' + escapeHtml(clientTypeLabel) + '</div>' +
        '</td>' +
        (withSellerColumn ? '<td style="color:var(--text-secondary)">Brouillon local</td>' : '') +
        '<td style="color:var(--amber);font-weight:700">' + escapeHtml(formatDraftMoney(draft.total || 0)) + '</td>' +
        '<td><span class="badge badge-warning">En cours</span></td>' +
        '<td><div style="display:flex;gap:6px;flex-wrap:wrap"><a href="' + escapeHtml(resumeUrl) + '" class="btn btn-sm btn-primary"><i class="bi bi-arrow-repeat"></i> Reprendre</a><button type="button" class="btn btn-sm btn-danger" data-sales-draft-cancel><i class="bi bi-x-circle"></i> Annuler</button></div></td>' +
      '</tr>';
  }

  function buildCancelledSalesTableRowsHtml(cancelledSales, withSellerColumn) {
    return cancelledSales.map(function (sale) {
      var cancelledDate = sale && sale.cancelled_at ? new Date(sale.cancelled_at) : new Date();
      if (isNaN(cancelledDate.getTime())) cancelledDate = new Date();

      var isoDate = cancelledDate.toISOString().slice(0, 10);
      var displayDate = cancelledDate.toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' });
      var clientType = sale && sale.client && sale.client.client_type === 'entreprise' ? 'entreprise' : 'particulier';
      var clientTypeLabel = clientType === 'entreprise' ? 'Entreprise' : 'Particulier';
      var clientName = sale && sale.client && normalizeText(sale.client.client_nom) ? sale.client.client_nom : 'Client non renseigne';
      var filterText = normalizeText(clientName + ' vente annulee brouillon local ' + clientType);

      return '<tr class="sales-cancelled-row" ' +
        'data-local-id="' + escapeHtml(sale.local_id || '') + '" ' +
        'data-date="' + escapeHtml(isoDate) + '" ' +
        'data-client-type="' + escapeHtml(clientType) + '" ' +
        'data-status="annulee" ' +
        'data-filter-text="' + escapeHtml(filterText) + '">' +
          '<td style="color:var(--text-muted);font-size:12px">#—</td>' +
          '<td>' + escapeHtml(displayDate) + '</td>' +
          '<td>' +
            '<div style="font-weight:500">' + escapeHtml(clientName) + '</div>' +
            '<div style="font-size:11px;color:var(--text-muted)">' + escapeHtml(clientTypeLabel) + '</div>' +
          '</td>' +
          (withSellerColumn ? '<td style="color:var(--text-secondary)">Brouillon local</td>' : '') +
          '<td style="color:var(--amber);font-weight:700">' + escapeHtml(formatDraftMoney(sale.total || 0)) + '</td>' +
          '<td><span class="badge badge-danger">Annulee</span></td>' +
          '<td><span style="color:var(--text-muted);font-size:12px">Aucune action</span></td>' +
        '</tr>';
    }).join('');
  }

  function syncSalesDraftTableRow(draft) {
    // La vente en cours est maintenant lue depuis la base de donnees.
    return;
  }

  function renderSalesDraftRestore() {
    // Le brouillon se reprend via le tableau des ventes.
  }

  function restoreSalesDraftToSession(draft, button) {
    var page = document.querySelector('[data-sales-create-page]');
    if (!page || !hasSalesDraftItems(draft)) return;

    var addUrl = page.getAttribute('data-add-url');
    var csrfToken = page.getAttribute('data-csrf-token');

    if (!addUrl || !csrfToken) {
      showToast({
        variant: 'danger',
        icon: 'bi-exclamation-octagon',
        title: 'Restauration impossible',
        message: 'Les donnees de securite sont manquantes sur cette page.'
      });
      return;
    }

    if (button) {
      button.disabled = true;
      button.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Restauration...';
    }

    var chain = Promise.resolve();

    draft.items.forEach(function (item) {
      chain = chain.then(function () {
        var params = new URLSearchParams();
        params.append('csrf_token', csrfToken);
        params.append('product_id', item.product_id);
        params.append('quantite', item.quantite);
        return fetch(addUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: params.toString()
        }).then(function (response) {
          if (!response.ok) throw new Error('restore_failed');
          return response.text();
        });
      });
    });

    chain.then(function () {
      saveSalesDraft(draft);
      window.location.reload();
    }).catch(function () {
      if (button) {
        button.disabled = false;
        button.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Restaurer';
      }
      showToast({
        variant: 'danger',
        icon: 'bi-exclamation-octagon',
        title: 'Restauration impossible',
        message: "La vente en cours n'a pas pu etre rechargee."
      });
    });
  }

  function bindSalesDraft() {
    var draft = loadSalesDraft();
    syncSalesDraftTableRow(draft);

    // Ici on garde une trace dans le tableau : la ligne passe en Annulee au lieu de disparaitre.
    document.addEventListener('click', function (event) {
      var cancelButton = event.target.closest('[data-sales-draft-cancel]');
      if (!cancelButton) return;

      var currentDraft = loadSalesDraft();
      if (hasSalesDraftItems(currentDraft)) {
        pushCancelledSale(currentDraft);
      }

      clearSalesDraft();
      syncSalesDraftTableRow(null);
      showToast({
        variant: 'info',
        icon: 'bi-x-circle',
        title: 'Vente annulee',
        message: 'La vente en cours reste visible dans le tableau avec le statut Annulee.'
      });
    });

    var createPage = document.querySelector('[data-sales-create-page]');
    if (!createPage) return;

    var snapshot = parseSalesDraftSnapshot() || { items: [], total: 0 };
    var validateForm = document.getElementById('saleValidateForm');
    var addForm = document.getElementById('saleAddForm');
    var removeForms = Array.prototype.slice.call(document.querySelectorAll('.sale-remove-form'));
    var hasServerItems = Array.isArray(snapshot.items) && snapshot.items.length > 0;
    var pageUrl = new URL(window.location.href);
    var openFresh = pageUrl.searchParams.get('fresh') === '1';
    var openResume = !!pageUrl.searchParams.get('resume');
    var cleanupSkipped = false;
    var cleanupDone = false;

    function buildActiveDraft() {
      var activeDraft = loadSalesDraft() || {};
      activeDraft.items = hasServerItems ? snapshot.items : (activeDraft.items || []);
      activeDraft.total = hasServerItems ? (snapshot.total || 0) : (activeDraft.total || 0);
      activeDraft.client = validateForm ? collectClientDraft(validateForm) : (activeDraft.client || {});
      activeDraft.updated_at = new Date().toISOString();
      return activeDraft;
    }

    function persistActiveDraft() {
      var activeDraft = buildActiveDraft();
      if (hasSalesDraftItems(activeDraft) || normalizeText((activeDraft.client || {}).client_nom)) {
        saveSalesDraft(activeDraft);
        syncSalesDraftTableRow(activeDraft);
        return activeDraft;
      }
      return activeDraft;
    }

    function clearServerPanier(useKeepalive) {
      if (!hasServerItems || cleanupSkipped || cleanupDone) return Promise.resolve();

      var clearUrl = createPage.getAttribute('data-clear-url');
      var csrfToken = createPage.getAttribute('data-csrf-token');
      if (!clearUrl || !csrfToken) return Promise.resolve();

      cleanupDone = true;

      var params = new URLSearchParams();
      params.append('csrf_token', csrfToken);

      return fetch(clearUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: params.toString(),
        keepalive: !!useKeepalive
      }).catch(function () {
        cleanupDone = false;
        return null;
      });
    }

    function bindSaleForms() {
      var forms = [];
      if (addForm) forms.push(addForm);
      if (validateForm) forms.push(validateForm);
      removeForms.forEach(function (form) { forms.push(form); });

      forms.forEach(function (form) {
        form.addEventListener('submit', function () {
          cleanupSkipped = true;
          if (form === validateForm) {
            clearSalesDraft();
          }
        });
      });
    }

    function bindExitLinks() {
      var anchors = Array.prototype.slice.call(document.querySelectorAll('a[href]'));
      anchors.forEach(function (link) {
        var href = link.getAttribute('href') || '';
        if (!href || href.indexOf('javascript:') === 0 || href.charAt(0) === '#') return;
        if (link.target && link.target !== '_self') return;

        link.addEventListener('click', function (event) {
          if (!hasServerItems || cleanupSkipped) return;
          if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
          if (event.defaultPrevented) return;

          var destination = link.href;
          try {
            var target = new URL(destination, window.location.origin);
            if (target.origin !== window.location.origin) return;
          } catch (e) {
            return;
          }

          event.preventDefault();
          persistActiveDraft();
          clearServerPanier(false).finally(function () {
            window.location.href = destination;
          });
        });
      });
    }

    function bindUnloadCleanup() {
      var cleanupOnExit = function () {
        if (!hasServerItems || cleanupSkipped || cleanupDone) return;

        // On garde le brouillon local, mais on vide la session serveur si on quitte l'ecran.
        persistActiveDraft();
        clearServerPanier(true);
      };

      window.addEventListener('pagehide', cleanupOnExit);
      window.addEventListener('beforeunload', cleanupOnExit);
    }

    if (hasServerItems) {
      var nextDraft = {
        items: snapshot.items,
        total: snapshot.total || 0,
        updated_at: new Date().toISOString(),
        client: draft && draft.client ? draft.client : {}
      };
      saveSalesDraft(nextDraft);
      draft = nextDraft;
      syncSalesDraftTableRow(draft);
    }

    bindSaleForms();
    bindExitLinks();
    bindUnloadCleanup();

    if (!hasServerItems && openResume) {
      showToast({
        variant: 'warning',
        icon: 'bi-exclamation-circle',
        title: 'Aucune vente en cours',
        message: "Le brouillon n'a pas ete retrouve en base."
      });
    }

    if (validateForm) {
      if (!openFresh) {
        fillClientDraft(validateForm, draft && draft.client ? draft.client : null);
      }

      var saveDraftTimer = null;
      var saveDraftToBackend = function () {
        if (!hasServerItems) return;

        var saveUrl = createPage.getAttribute('data-save-draft-url');
        var csrfToken = createPage.getAttribute('data-csrf-token');
        if (!saveUrl || !csrfToken) return;

        var client = collectClientDraft(validateForm);
        var params = new URLSearchParams();
        params.append('csrf_token', csrfToken);
        Object.keys(client).forEach(function (key) {
          params.append(key, client[key] || '');
        });

        fetch(saveUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: params.toString()
        }).catch(function () {
          return null;
        });
      };

      var queueDraftSave = function () {
        clearTimeout(saveDraftTimer);
        saveDraftTimer = setTimeout(saveDraftToBackend, 250);
      };

      var syncDraftFromForm = function () {
        var activeDraft = buildActiveDraft();
        if (hasSalesDraftItems(activeDraft) || normalizeText((activeDraft.client || {}).client_nom)) {
          saveSalesDraft(activeDraft);
          syncSalesDraftTableRow(activeDraft);
          queueDraftSave();
        }
      };

      validateForm.querySelectorAll('input, select, textarea').forEach(function (field) {
        field.addEventListener('input', syncDraftFromForm);
        field.addEventListener('change', syncDraftFromForm);
      });
    }

    if (!hasServerItems && !hasSalesDraftItems(draft)) {
      clearSalesDraft();
      syncSalesDraftTableRow(null);
    }
  }


  function bindSalesFilters() {
    var table = document.querySelector('#salesTable');
    if (!table) return;

    var status = document.getElementById('salesStatusFilter');
    var clientType = document.getElementById('salesClientTypeFilter');
    var dateFrom = document.getElementById('salesDateFrom');
    var dateTo = document.getElementById('salesDateTo');
    var search = document.getElementById('salesSearchInput');
    var reset = document.getElementById('salesResetFilter');
    var today = new Date().toISOString().slice(0, 10);

    if (dateFrom && !dateFrom.value) dateFrom.value = today;
    if (dateTo && !dateTo.value) dateTo.value = today;

    function getRows() {
      return Array.prototype.slice.call(table.querySelectorAll('tbody tr')).filter(function (row) {
        return !row.querySelector('.empty-state') && !row.classList.contains('empty-filter-row');
      });
    }

    function apply() {
      var rows = getRows();
      var statusValue = status ? normalizeText(status.value) : '';
      var clientTypeValue = clientType ? normalizeText(clientType.value) : '';
      var fromValue = dateFrom ? (dateFrom.value || '') : '';
      var toValue = dateTo ? (dateTo.value || '') : '';
      var searchValue = search ? normalizeText(search.value) : '';
      var visibleCount = 0;

      rows.forEach(function (row) {
        var rowStatus = normalizeText(row.getAttribute('data-status') || '');
        var rowClientType = normalizeText(row.getAttribute('data-client-type') || '');
        var rowDate = (row.getAttribute('data-date') || '').slice(0, 10);
        var rowText = normalizeText(row.getAttribute('data-filter-text') || row.textContent || '');

        var matchStatus = !statusValue || rowStatus === statusValue;
        var matchClientType = !clientTypeValue || rowClientType === clientTypeValue;
        var matchFrom = !fromValue || (rowDate && rowDate >= fromValue);
        var matchTo = !toValue || (rowDate && rowDate <= toValue);
        var matchSearch = !searchValue || rowText.indexOf(searchValue) !== -1;

        var visible = matchStatus && matchClientType && matchFrom && matchTo && matchSearch;
        row.style.display = visible ? '' : 'none';
        if (visible) visibleCount += 1;
      });

      var existingEmpty = table.querySelector('.empty-filter-row');
      if (!visibleCount && rows.length) {
        if (!existingEmpty) {
          var colCount = table.querySelectorAll('thead th').length || 1;
          var tr = document.createElement('tr');
          tr.className = 'empty-filter-row empty-state-row';
          tr.innerHTML = '<td colspan="' + colCount + '" class="empty-state"><i class="bi bi-funnel"></i><p>Aucune vente avec ces filtres.</p></td>';
          table.querySelector('tbody').appendChild(tr);
        }
      } else if (existingEmpty) {
        existingEmpty.remove();
      }
    }

    [status, clientType, dateFrom, dateTo].forEach(function (field) {
      if (!field) return;
      field.addEventListener('change', apply);
      field.addEventListener('input', apply);
    });

    if (search) {
      search.addEventListener('input', apply);
    }

    if (reset) {
      reset.addEventListener('click', function () {
        if (search) search.value = '';
        if (status) status.value = '';
        if (clientType) clientType.value = '';
        if (dateFrom) dateFrom.value = today;
        if (dateTo) dateTo.value = today;
        apply();
      });
    }

    apply();
  }

  bindSalesDraft();

  bindSalesFilters();

  bindClientFilter({
    tableSelector: '#suppliersTable',
    searchSelector: '#supplierSearchInput',
    resetSelector: '#supplierResetFilter'
  });

  bindClientFilter({
    tableSelector: '#stockAlertsTable',
    searchSelector: '#stockAlertSearchInput',
    statusSelector: '#stockAlertStatusFilter',
    resetSelector: '#stockAlertResetFilter'
  });

  bindTableSearch({
    tableSelector: '#productsTable',
    searchSelector: '#productsSearchInput',
    resetSelector: '#productsResetFilter',
    selects: [
      { selector: '#productsCategoryFilter', attr: 'data-category-id' },
      { selector: '#productsSupplierFilter', attr: 'data-supplier-id' },
      { selector: '#productsStockFilter', attr: 'data-stock-status' }
    ]
  });

  bindTableSearch({
    tableSelector: '#usersTable',
    searchSelector: '#usersSearchInput',
    resetSelector: '#usersResetFilter',
    selects: [
      { selector: '#usersRoleFilter', attr: 'data-role' },
      { selector: '#usersStatusFilter', attr: 'data-status' }
    ]
  });

  bindTableSearch({
    tableSelector: '#categoriesTable',
    searchSelector: '#categoriesSearchInput',
    resetSelector: '#categoriesResetFilter'
  });

  bindTableSearch({
    tableSelector: '#salesHistoryTable',
    searchSelector: '#salesHistorySearchInput',
    resetSelector: '#salesHistoryResetFilter',
    dateFromSelector: '#salesHistoryDateFrom',
    dateToSelector: '#salesHistoryDateTo'
  });

});
