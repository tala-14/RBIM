<?php
$zoneRegistryHeroArt = app_url('assets/img/zone-registry-hero-map.svg');
?>
<div class="rbim-brgy-kpi-band">
<section class="stats-grid kpi-4 stats-grid--brgy-dash stats-grid--brgy-trend" aria-label="Barangay key performance indicators">

    <article class="stat-card kpi-blue stat-card--interactive"
             data-kpi="household" role="button" tabindex="0"
             aria-haspopup="dialog" aria-label="Total Households - open details">
        <div class="stat-top">
            <div class="stat-icon blue" aria-hidden="true">
                <svg class="stat-icon-svg stat-icon-svg--house" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="currentColor" fill-rule="evenodd" d="M11.2 2.55a1.2 1.2 0 0 1 1.6 0l8.2 6.95c.47.4.75.98.75 1.6V20.2c0 .99-.81 1.8-1.8 1.8H5.05a1.8 1.8 0 0 1-1.8-1.8v-9.1c0-.62.28-1.2.75-1.6l8.2-6.95zM12 4.7 6.15 9.65V20h3.6v-4.9a1.6 1.6 0 0 1 1.6-1.6h.5a1.6 1.6 0 0 1 1.6 1.6V20h3.6V9.65L12 4.7zm.15 11.85a1.15 1.15 0 0 0-1.15 1.15v.9h2.3v-.9c0-.64-.51-1.15-1.15-1.15z" clip-rule="evenodd"/>
                </svg>
            </div>
            <div class="rbim-kpi-metric">
                <p class="stat-label">Total Households</p>
                <p class="stat-value"><?php echo number_format($totalHouseholds); ?></p>
            </div>
        </div>
        <p class="stat-foot">
            <span class="stat-foot-text">Registered household surveys</span>
        </p>
    </article>

    <article class="stat-card kpi-gold stat-card--interactive"
             data-kpi="resident" role="button" tabindex="0"
             aria-haspopup="dialog" aria-label="Total Residents - open details">
        <div class="stat-top">
            <div class="stat-icon gold" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </div>
            <div class="rbim-kpi-metric">
                <p class="stat-label">Total Residents</p>
                <p class="stat-value"><?php echo number_format($totalResidents); ?></p>
            </div>
        </div>
        <p class="stat-foot">
            <span class="stat-foot-text">Residents linked to households</span>
        </p>
    </article>

    <article class="stat-card kpi-red stat-card--interactive"
             data-kpi="migrant" role="button" tabindex="0"
             aria-haspopup="dialog" aria-label="Total Migrants - open details">
        <div class="stat-top">
            <div class="stat-icon red" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="9" cy="7" r="2.5"/><path d="M4 21v-2a4 4 0 0 1 4-4h2"/><path d="M14 9h5l-1.5 3H15v9"/><path d="M18 6v3"/></svg>
            </div>
            <div class="rbim-kpi-metric">
                <p class="stat-label">Total Migrants</p>
                <p class="stat-value"><?php echo number_format($residentMigrants); ?></p>
            </div>
        </div>
        <p class="stat-foot">
            <span class="stat-foot-text">Residents with migrant status</span>
        </p>
    </article>

    <article class="stat-card kpi-navy stat-card--interactive"
             data-kpi="inhabitant" role="button" tabindex="0"
             aria-haspopup="dialog" aria-label="Total Inhabitants - open details">
        <div class="stat-top">
            <div class="stat-icon navy" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="6" r="2.5"/><path d="M12 11.5a4.5 4.5 0 0 0-4.5 4.5V19h9v-3a4.5 4.5 0 0 0-4.5-4.5z"/><path d="M8.5 19.5v2.5"/><path d="M15.5 19.5v2.5"/></svg>
            </div>
            <div class="rbim-kpi-metric">
                <p class="stat-label">Total Inhabitants</p>
                <p class="stat-value"><?php echo number_format($residentInhabitants); ?></p>
            </div>
        </div>
        <p class="stat-foot">
            <span class="stat-foot-text">Residents with inhabitant status</span>
        </p>
    </article>

</section>
</div>

<section class="rbim-map-panel rbim-map-panel--stream rbim-map-panel--brgy rbim-purok-panel--no-map rbim-zone-registry-ui" aria-label="Barangay puroks">

    <header class="rbim-zone-registry-titlebar">
        <p class="rbim-zone-registry-titlebar-label">
            <span class="rbim-zone-registry-titlebar-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 21s7-4.35 7-10.5a7 7 0 1 0-14 0c0 6.5 7 10.5 7 10.5z"/><circle cx="12" cy="10.5" r="2.5"/></svg>
            </span>
            <span>Zone registry</span>
        </p>
    </header>

    <div class="rbim-map-head rbim-zone-registry-hero">
        <div class="rbim-zone-registry-hero-bg" aria-hidden="true"></div>
        <div class="rbim-zone-registry-hero-inner">
            <div class="rbim-zone-registry-hero-art-wrap" aria-hidden="true">
                <img class="rbim-zone-registry-hero-art" src="<?php echo htmlspecialchars($zoneRegistryHeroArt); ?>" alt="" width="136" height="120" decoding="async">
            </div>
            <div class="rbim-zone-registry-hero-text">
                <?php if ($barangayMunicipality !== ''): ?>
                <p class="rbim-zone-registry-hero-kicker"><?php echo htmlspecialchars($barangayMunicipality); ?></p>
                <?php endif; ?>
                <h2>Barangay <?php echo htmlspecialchars($barangay); ?></h2>
                <p class="rbim-zone-registry-hero-lead">Add puroks and sitios in one place. New zones appear in your list right away and update the registry totals.</p>
            </div>
        </div>
    </div>

    <div class="rbim-zone-registry-shell">
        <div class="rbim-brgy-dashboard-tabs rbim-zone-registry-tabs" id="brgy-dashboard-tabs" role="tablist" aria-label="Barangay overview and purok tools" aria-orientation="horizontal">
            <button type="button" class="rbim-brgy-dashboard-tab" id="brgy-tab-overview-trigger" role="tab" aria-selected="true" aria-controls="brgy-tab-overview-panel" tabindex="0">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 10.5 12 4l8 6.5"/><path d="M6 10.5V19a1 1 0 0 0 1 1h3v-5h4v5h3a1 1 0 0 0 1-1v-8.5"/></svg>
                Barangay overview
            </button>
            <button type="button" class="rbim-brgy-dashboard-tab" id="brgy-tab-add-trigger" role="tab" aria-selected="false" aria-controls="brgy-tab-add-panel" tabindex="-1">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
                Add purok or zone
            </button>
            <button type="button" class="rbim-brgy-dashboard-tab" id="brgy-tab-puroks-trigger" role="tab" aria-selected="false" aria-controls="brgy-tab-puroks-panel" tabindex="-1">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-4.35 7-10.5a7 7 0 1 0-14 0c0 6.5 7 10.5 7 10.5z"/><circle cx="12" cy="10.5" r="2.5"/></svg>
                Puroks
            </button>
        </div>

    <div class="rbim-map-layout rbim-map-layout--purok-only">
        <aside class="rbim-map-side rbim-map-side--full">

            <section class="rbim-brgy-dashboard-tab-panel rbim-brgy-dashboard-tab-panel--overview" id="brgy-tab-overview-panel" role="tabpanel" aria-labelledby="brgy-tab-overview-trigger" tabindex="0">
                <div class="rbim-map-selected" id="rbim-map-selected">
                    <h3 id="rbim-map-selected-name"><?php echo htmlspecialchars($barangay); ?></h3>
                    <p id="rbim-map-selected-sub"><?php echo htmlspecialchars($barangayMunicipality); ?> &middot; purok registry</p>
                    <div class="rbim-map-selected-grid" id="rbim-map-selected-grid">
                        <div class="rbim-overview-metric">
                            <svg class="rbim-overview-metric-glyph" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-4.35 7-10.5a7 7 0 1 0-14 0C5 16.65 12 21 12 21z"/><circle cx="12" cy="10.5" r="2.5"/></svg>
                            <strong id="brgy-purok-count-overview"><?php echo number_format($totalPuroks); ?></strong>
                            <span>Puroks</span>
                        </div>
                        <div class="rbim-overview-metric">
                            <svg class="rbim-overview-metric-glyph" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 10v9a1 1 0 0 0 1 1h3v-5h6v5h3a1 1 0 0 0 1-1v-9"/></svg>
                            <strong id="brgy-household-count-overview"><?php echo number_format($totalHouseholds); ?></strong>
                            <span>Households</span>
                        </div>
                        <div class="rbim-overview-metric">
                            <svg class="rbim-overview-metric-glyph" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7.5" r="3"/><path d="M3.5 20v-1.75a4.25 4.25 0 0 1 4.25-4.25h2.5A4.25 4.25 0 0 1 14.5 18.25V20"/><path d="M17 11.5h4"/><path d="M19 9.5v4"/></svg>
                            <strong id="brgy-resident-count-overview"><?php echo number_format($totalResidents); ?></strong>
                            <span>Residents</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rbim-brgy-dashboard-tab-panel rbim-brgy-dashboard-tab-panel--add" id="brgy-tab-add-panel" role="tabpanel" aria-labelledby="brgy-tab-add-trigger" tabindex="0" hidden>
                <form class="brgy-purok-add-form" id="brgy-purok-add-form" autocomplete="off">
                    <div class="brgy-purok-add-fields">
                        <label class="brgy-purok-add-field brgy-purok-add-field--name">
                            <span class="brgy-purok-add-label">Name</span>
                            <input type="text" name="purok_name" id="brgy-purok-name" maxlength="100" required placeholder="e.g. Purok 4 - Riverside" autocomplete="off">
                        </label>
                        <label class="brgy-purok-add-field brgy-purok-add-field--kind">
                            <span class="brgy-purok-add-label">Type</span>
                            <select name="kind" id="brgy-purok-kind" aria-label="Zone type">
                                <option value="purok">Purok</option>
                                <option value="sitio">Sitio</option>
                            </select>
                        </label>
                        <div class="brgy-purok-add-field brgy-purok-add-field--submit">
                            <span class="brgy-purok-add-label brgy-purok-add-label--spacer" aria-hidden="true">Type</span>
                            <button type="submit" class="brgy-purok-add-btn">Add</button>
                        </div>
                    </div>
                    <p class="brgy-purok-add-status" id="brgy-purok-add-status" role="status" aria-live="polite" hidden></p>
                </form>
            </section>

            <section class="rbim-brgy-dashboard-tab-panel rbim-brgy-dashboard-tab-panel--puroks" id="brgy-tab-puroks-panel" role="tabpanel" aria-labelledby="brgy-tab-puroks-trigger" tabindex="0" hidden>
                <div class="rbim-map-legend" id="rbim-map-legend"></div>
            </section>
        </aside>
    </div>
    </div>

    <input type="hidden" id="brgy-purok-api" value="<?php echo htmlspecialchars($barangayPurokApiUrl); ?>">
    <input type="hidden" id="brgy-purok-csrf" value="<?php echo htmlspecialchars($barangayPurokCsrf); ?>">

</section>