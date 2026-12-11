          <section class="stats-grid kpi-3" aria-label="Municipality key performance indicators">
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
              <p class="stat-foot">Barangays · <?php echo htmlspecialchars($municipality); ?></p>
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
                <div class="stat-icon navy" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
              </div>
              <p class="stat-foot"><button type="button" class="stat-foot-link">Inhabitants and migrants on record</button></p>
            </article>
          </section>

          <section class="rbim-map-panel rbim-map-panel--muni" aria-label="Municipality geographic overview">
            <div class="rbim-map-head">
              <div class="rbim-map-head-main">
                <span class="rbim-map-head-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 1 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                </span>
                <div>
                  <p class="rbim-map-kicker">Geographic overview</p>
                  <h2><?php echo htmlspecialchars($municipality); ?></h2>
                  <p>CyclOSM map of your municipality — click a barangay for coverage stats.</p>
                </div>
              </div>
              <div class="rbim-map-head-meta">
                <button type="button" class="rbim-map-reset" id="rbim-map-reset" title="Reset map view">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                  Reset view
                </button>
              </div>
            </div>
            <div class="rbim-map-layout rbim-map-layout--muni">
              <div class="rbim-map-stage">
                <div
                  id="rbim-siquijor-map"
                  class="rbim-map-canvas is-loading"
                  data-geojson="<?php echo htmlspecialchars($mapGeo); ?>"
                  data-barangay-geojson="<?php echo htmlspecialchars($mapBarangayGeo); ?>"
                  data-focus-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-municipality="<?php echo htmlspecialchars($municipality); ?>"
                  data-stats="<?php echo htmlspecialchars(json_encode($municipalityMapStats, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                  data-barangays="<?php echo htmlspecialchars(json_encode($municipalityBarangayLists, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
                ></div>
                <div class="rbim-map-loading" id="rbim-map-loading" aria-live="polite">Loading map…</div>
                <div class="rbim-map-hint" id="rbim-map-hint">CyclOSM · click a barangay</div>
                <div class="rbim-map-float rbim-map-float--muni" id="rbim-map-float" hidden>
                  <div class="rbim-map-float-head" id="rbim-map-float-drag">
                    <div>
                      <p class="rbim-map-float-kicker">Municipality · drag / resize</p>
                      <h3 id="rbim-map-float-title">—</h3>
                    </div>
                    <button type="button" class="rbim-map-float-close" id="rbim-map-float-close" aria-label="Close municipality details" hidden>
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
            </div>
          </section>
