(function () {
  function ready(callback) {
    if (document.readyState !== 'loading') callback();
    else document.addEventListener('DOMContentLoaded', callback);
  }

  function fmtCount(value) {
    var n = Number(value) || 0;
    return n.toLocaleString();
  }

  ready(function () {
    var tabsRoot = document.getElementById('brgy-dashboard-tabs');
    var dashboardTabs = tabsRoot ? Array.prototype.slice.call(tabsRoot.querySelectorAll('[role="tab"]')) : [];

    function activateDashboardTab(tab, focusTab) {
      dashboardTabs.forEach(function (item) {
        var active = item === tab;
        item.setAttribute('aria-selected', active ? 'true' : 'false');
        item.setAttribute('tabindex', active ? '0' : '-1');
        var panel = document.getElementById(item.getAttribute('aria-controls'));
        if (panel) panel.hidden = !active;
      });
      if (focusTab && tab) tab.focus();
    }

    if (tabsRoot && dashboardTabs.length) {
      tabsRoot.addEventListener('click', function (event) {
        var tab = event.target.closest('[role="tab"]');
        if (tab && tabsRoot.contains(tab)) activateDashboardTab(tab, false);
      });
      tabsRoot.addEventListener('keydown', function (event) {
        var current = dashboardTabs.indexOf(event.target.closest('[role="tab"]'));
        if (current < 0) return;
        var next = current;
        if (event.key === 'ArrowRight') next = (current + 1) % dashboardTabs.length;
        else if (event.key === 'ArrowLeft') next = (current - 1 + dashboardTabs.length) % dashboardTabs.length;
        else if (event.key === 'Home') next = 0;
        else if (event.key === 'End') next = dashboardTabs.length - 1;
        else return;
        event.preventDefault();
        activateDashboardTab(dashboardTabs[next], true);
      });
      var initiallySelected = dashboardTabs.find(function (tab) {
        return tab.getAttribute('aria-selected') === 'true';
      }) || dashboardTabs[0];
      activateDashboardTab(initiallySelected, false);
    }
    var list = document.getElementById('rbim-map-legend');
    var apiInput = document.getElementById('brgy-purok-api');
    var csrfInput = document.getElementById('brgy-purok-csrf');
    var form = document.getElementById('brgy-purok-add-form');
    var statusEl = document.getElementById('brgy-purok-add-status');
    var countEl = document.getElementById('brgy-purok-count-overview');
    if (!list || !apiInput) return;

    var apiUrl = apiInput.value || '';
    var activePurokId = null;
    var puroks = [];

    function csrfToken() {
      return csrfInput && csrfInput.value ? csrfInput.value : '';
    }

    function setStatus(message, isError) {
      if (!statusEl) return;
      if (!message) {
        statusEl.hidden = true;
        statusEl.textContent = '';
        statusEl.classList.remove('is-error');
        return;
      }
      statusEl.hidden = false;
      statusEl.textContent = message;
      statusEl.classList.toggle('is-error', !!isError);
    }

    function normalizePurokRow(row) {
      return Object.assign({}, row, {
        households: Number(row.households) || 0,
        residents: Number(row.residents) || 0
      });
    }

    function updateStats(stats) {
      var mapStats = stats || window.RBIM_BARANGAY_MAP_STATS || {};
      if (countEl && mapStats.puroks != null) {
        countEl.textContent = fmtCount(mapStats.puroks);
      }
    }

    function setActiveLegend(purokId) {
      activePurokId = purokId;
      list.querySelectorAll('.rbim-map-legend-item').forEach(function (el) {
        var id = Number(el.getAttribute('data-purok-id'));
        el.classList.toggle('is-active', id === purokId);
      });
    }

    function renderList() {
      list.replaceChildren();
      puroks.forEach(function (purok) {
        if (purok.kind === 'street') {
          return;
        }

        var viewButton = document.createElement('button');
        viewButton.type = 'button';
        viewButton.className = 'rbim-map-legend-item';
        viewButton.setAttribute('data-purok-id', String(purok.purok_id));
        viewButton.setAttribute('aria-label', 'Select ' + (purok.purok_name || 'zone'));
        viewButton.innerHTML =
          '<span class="rbim-map-legend-text"><strong></strong><span></span></span>'
          + '<span class="rbim-map-legend-arrow" aria-hidden="true">›</span>';
        viewButton.querySelector('strong').textContent = purok.purok_name || '—';
        viewButton.querySelector('.rbim-map-legend-text > span').textContent =
          fmtCount(purok.households) + ' HH · ' + fmtCount(purok.residents) + ' residents';

        viewButton.addEventListener('click', function () {
          setActiveLegend(purok.purok_id);
          var nameEl = document.getElementById('rbim-map-selected-name');
          var subEl = document.getElementById('rbim-map-selected-sub');
          if (nameEl) nameEl.textContent = purok.purok_name || '—';
          if (subEl) {
            subEl.textContent = fmtCount(purok.households) + ' households · '
              + fmtCount(purok.residents) + ' residents';
          }
        });

        list.appendChild(viewButton);
      });

      if (activePurokId) {
        setActiveLegend(activePurokId);
      }

      if (!puroks.length) {
        var empty = document.createElement('p');
        empty.className = 'brgy-purok-empty';
        empty.textContent = 'No puroks listed yet. Add one using the form above.';
        list.appendChild(empty);
      }
    }

    function applyPurokRows(rows, stats) {
      puroks = Array.isArray(rows) ? rows.map(normalizePurokRow) : [];
      renderList();
      if (stats) {
        window.RBIM_BARANGAY_MAP_STATS = Object.assign({}, window.RBIM_BARANGAY_MAP_STATS || {}, stats);
        updateStats(stats);
      }
    }

    function loadPuroks() {
      var inline = window.RBIM_BARANGAY_PUROK_LIST;
      if (Array.isArray(inline) && inline.length) {
        applyPurokRows(inline, window.RBIM_BARANGAY_MAP_STATS);
        return Promise.resolve();
      }
      if (!apiUrl) {
        applyPurokRows([], null);
        return Promise.resolve();
      }
      return fetch(apiUrl, { credentials: 'same-origin' })
        .then(function (res) { return res.json(); })
        .then(function (payload) {
          if (!payload || !payload.ok) {
            applyPurokRows([], null);
            return;
          }
          applyPurokRows(payload.puroks || [], payload.stats || null);
        })
        .catch(function () {
          applyPurokRows([], null);
        });
    }

    if (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        if (!apiUrl) return;

        var nameInput = document.getElementById('brgy-purok-name');
        var kindInput = document.getElementById('brgy-purok-kind');
        var name = nameInput ? String(nameInput.value || '').trim() : '';
        var kind = kindInput ? String(kindInput.value || 'purok') : 'purok';
        if (name === '') {
          setStatus('Enter a purok or sitio name.', true);
          return;
        }

        setStatus('Saving…', false);
        var submitBtn = form.querySelector('.brgy-purok-add-btn');
        if (submitBtn) submitBtn.disabled = true;

        fetch(apiUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken()
          },
          body: JSON.stringify({ action: 'create', name: name, kind: kind })
        })
          .then(function (res) { return res.json(); })
          .then(function (payload) {
            if (!payload || !payload.ok) {
              setStatus((payload && payload.error) || 'Could not add purok.', true);
              return;
            }
            applyPurokRows(payload.puroks || [], payload.stats || null);
            if (nameInput) nameInput.value = '';
            setStatus('Added “' + name + '”.', false);
            window.setTimeout(function () { setStatus('', false); }, 3200);
          })
          .catch(function () {
            setStatus('Network error. Try again.', true);
          })
          .finally(function () {
            if (submitBtn) submitBtn.disabled = false;
          });
      });
    }

    updateStats(window.RBIM_BARANGAY_MAP_STATS);
    loadPuroks();
  });
})();