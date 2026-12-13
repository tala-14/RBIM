          <section class="stats-grid kpi-4" aria-label="Key performance indicators">
            <article class="stat-card kpi-blue stat-card--interactive" data-kpi="city" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total City / Municipality — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total City / Municipality</p>
                  <p class="stat-value"><?php echo number_format($totalCities); ?></p>
                </div>
                <div class="stat-icon blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Municipalities · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-red stat-card--interactive" data-kpi="barangay" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Barangays — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Barangays</p>
                  <p class="stat-value"><?php echo number_format($totalBarangays); ?></p>
                </div>
                <div class="stat-icon red" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 21h18"/><path d="M5 21V8l7-5 7 5v13"/><path d="M9 21v-6h6v6"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Barangays · Province of Siquijor</button></p>
            </article>

            <article class="stat-card kpi-gold stat-card--interactive" data-kpi="household" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Households — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Households</p>
                  <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
                </div>
                <div class="stat-icon gold" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Registered household profiles</button></p>
            </article>

            <article class="stat-card kpi-navy stat-card--interactive" data-kpi="resident" role="button" tabindex="0" aria-haspopup="dialog" aria-label="Total Residents — open preview">
              <div class="stat-top">
                <div>
                  <p class="stat-label">Total Residents</p>
                  <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
                </div>
                <div class="stat-icon gold-navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel rbim-map-panel--stream" aria-label="Siquijor municipality map">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2>Province of Siquijor</h2>
                  <p>CyclOSM map of Siquijor — click a municipality to view barangay boundaries and pins.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a municipality</div>
                <div class="rbim-map-float" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details">
                      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                  </div>
                  <div class="rbim-map-float-metrics" id="rbim-map-float-metrics"></div>
                  <div class="rbim-map-float-list-wrap">
                    <p class="rbim-map-float-list-title">Barangay list</p>
                    <ul class="rbim-map-float-list" id="rbim-map-float-list"></ul>
                  </div>
                  <div class="rbim-map-float-resize" id="rbim-map-float-resize" title="Drag to resize" aria-hidden="true"></div>
                </div>
              </div>
              <aside class="rbim-map-side">
                <div class="rbim-map-selected" id="rbim-map-selected">
                  <p class="rbim-map-selected-label">Selected area</p>
                  <h3 id="rbim-map-selected-name">Province overview</h3>
                  <p id="rbim-map-selected-sub">CyclOSM view · click a municipality</p>
                  <div class="rbim-map-selected-grid" id="rbim-map-selected-grid">
                    <div><span>Barangays</span><strong><?php echo number_format($totalBarangays); ?></strong></div>
                    <div><span>Households</span><strong><?php echo number_format($totalHouseholds); ?></strong></div>
                    <div><span>Residents</span><strong><?php echo number_format($totalResidents); ?></strong></div>
                  </div>
                </div>
                <h3 class="rbim-map-side-title">Municipalities</h3>
                <div class="rbim-map-legend" id="rbim-map-legend"></div>
              </aside>
            </div>
          </section>
