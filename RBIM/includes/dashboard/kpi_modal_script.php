    <script>
      (function () {
        var modalData = window.RBIM_KPI_MODALS || {};
        var backdrop = document.getElementById('kpi-modal-backdrop');
        var modal = document.getElementById('kpi-modal');
        if (!backdrop || !modal) return;

        var head = document.getElementById('kpi-modal-head');
        var kicker = document.getElementById('kpi-modal-kicker');
        var titleEl = document.getElementById('kpi-modal-title');
        var subEl = document.getElementById('kpi-modal-sub');
        var countEl = document.getElementById('kpi-modal-count');
        var summaryEl = document.getElementById('kpi-modal-summary');
        var metricsEl = document.getElementById('kpi-modal-metrics');
        var listWrap = document.getElementById('kpi-modal-list-wrap');
        var listTitle = document.getElementById('kpi-modal-list-title');
        var listEl = document.getElementById('kpi-modal-list');
        var viewBtn = document.getElementById('kpi-modal-view');
        var closeBtn = document.getElementById('kpi-modal-close');
        var accentClasses = ['kpi-modal-head--blue', 'kpi-modal-head--red', 'kpi-modal-head--gold', 'kpi-modal-head--navy'];
        var countClasses = ['kpi-modal-count--blue', 'kpi-modal-count--red', 'kpi-modal-count--gold', 'kpi-modal-count--navy'];
        var closing = false;
        var lastFocus = null;
        var listLimit = 10;

        function formatCount(n) {
          var num = Number(n);
          if (!isFinite(num)) return '0';
          return num.toLocaleString('en-PH');
        }

        function setAccent(accent) {
          var map = { blue: 0, red: 1, gold: 2, navy: 3 };
          var idx = map[accent] != null ? map[accent] : 0;
          accentClasses.forEach(function (c, i) {
            head.classList.toggle(c, i === idx);
          });
          countClasses.forEach(function (c, i) {
            countEl.classList.toggle(c, i === idx);
          });
        }

        function renderMetrics(metrics) {
          metricsEl.innerHTML = '';
          if (!metrics || !metrics.length) {
            metricsEl.hidden = true;
            return;
          }
          metricsEl.hidden = false;
          metrics.forEach(function (row) {
            var dt = document.createElement('dt');
            dt.textContent = row.label || '';
            var dd = document.createElement('dd');
            dd.textContent = row.value || '';
            metricsEl.appendChild(dt);
            metricsEl.appendChild(dd);
          });
        }

        function renderList(payload) {
          var items = payload.list || [];
          var totalItems = Number(payload.listTotal);
          if (!isFinite(totalItems) || totalItems < items.length) totalItems = items.length;
          listEl.innerHTML = '';
          if (!items.length) {
            listWrap.hidden = true;
            return;
          }
          listWrap.hidden = false;
          listTitle.textContent = payload.listTitle || 'Details';
          var shown = items.slice(0, listLimit);
          shown.forEach(function (item) {
            var li = document.createElement('li');
            var strong = document.createElement('strong');
            strong.textContent = item.title || '—';
            var span = document.createElement('span');
            span.textContent = item.meta || '';
            li.appendChild(strong);
            li.appendChild(span);
            listEl.appendChild(li);
          });
          if (totalItems > shown.length) {
            var more = document.createElement('li');
            more.className = 'kpi-modal-list-more';
            more.textContent = '+' + (totalItems - shown.length) + ' more on the full page';
            listEl.appendChild(more);
          }
        }

        function populate(key) {
          var data = modalData[key];
          if (!data) return;
          setAccent(data.accent || 'blue');
          kicker.textContent = 'Category preview';
          titleEl.textContent = data.title || '—';
          subEl.textContent = data.subtitle || '';
          countEl.textContent = formatCount(data.count);
          summaryEl.textContent = data.summary || '';
          renderMetrics(data.metrics);
          renderList(data);
          viewBtn.href = data.href || '#';
        }

        function openModal(key) {
          if (!modalData[key] || closing) return;
          populate(key);
          lastFocus = document.activeElement;
          backdrop.hidden = false;
          document.body.classList.add('kpi-modal-open');
          requestAnimationFrame(function () {
            backdrop.classList.add('is-open');
          });
          closeBtn.focus();
        }

        function finishClose() {
          backdrop.hidden = true;
          backdrop.classList.remove('is-closing');
          closing = false;
          document.body.classList.remove('kpi-modal-open');
          if (lastFocus && typeof lastFocus.focus === 'function') {
            lastFocus.focus();
          }
        }

        function closeModal() {
          if (backdrop.hidden || closing || !backdrop.classList.contains('is-open')) return;
          closing = true;
          backdrop.classList.remove('is-open');
          backdrop.classList.add('is-closing');
          window.setTimeout(finishClose, 280);
        }

        document.querySelectorAll('.stat-card--interactive[data-kpi]').forEach(function (card) {
          var kpiKey = card.getAttribute('data-kpi');
          card.addEventListener('click', function () {
            openModal(kpiKey);
          });
          card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              openModal(kpiKey);
            }
          });
          card.querySelectorAll('.stat-foot-link').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
              e.stopPropagation();
              openModal(kpiKey);
            });
          });
        });

        closeBtn.addEventListener('click', closeModal);
        backdrop.addEventListener('click', function (e) {
          if (e.target === backdrop) closeModal();
        });
        modal.addEventListener('click', function (e) {
          e.stopPropagation();
        });

        document.addEventListener('keydown', function (e) {
          if (e.key === 'Escape' && backdrop.classList.contains('is-open')) {
            closeModal();
          }
        });
      })();
    </script>
