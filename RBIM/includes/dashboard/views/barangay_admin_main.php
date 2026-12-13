          <section class="brgy-dashboard-branding" aria-labelledby="brgy-dashboard-branding-title">
            <div class="brgy-dashboard-branding-mark">
              <img id="brgy-branding-preview" src="<?php echo htmlspecialchars($barangayLogo); ?>" alt="<?php echo htmlspecialchars($barangay . ' official logo'); ?>" width="82" height="82" decoding="async">
            </div>
            <div class="brgy-dashboard-branding-copy">
              <span class="brgy-dashboard-eyebrow">Barangay identity</span>
              <h2 id="brgy-dashboard-branding-title"><?php echo htmlspecialchars($barangay); ?></h2>
              <p><?php echo htmlspecialchars($barangayMunicipality); ?> | Uploaded logo is shared with municipality and superadmin views.</p>
              <span class="brgy-dashboard-hint">PNG, JPG, or WebP | Up to 5 MB</span>
            </div>
            <div class="brgy-dashboard-branding-action">
              <input type="hidden" id="brgy-logo-csrf" value="<?php echo htmlspecialchars($barangayLogoCsrf); ?>">
              <input type="file" id="brgy-logo-file" accept="image/png,image/jpeg,image/webp" hidden>
              <button type="button" class="brgy-dashboard-button" id="brgy-logo-change">Edit logo</button>
              <span class="brgy-dashboard-status" id="brgy-logo-status" role="status" aria-live="polite"></span>
            </div>
          </section>

          <form class="brgy-dashboard-tools" method="get" action="<?php echo htmlspecialchars($urlReportsStats); ?>">
            <div class="brgy-dashboard-tools-heading">
              <span class="brgy-dashboard-eyebrow">Barangay reports</span>
              <h2>Explore your community data</h2>
              <p>Every chart and export is limited to <?php echo htmlspecialchars($barangay); ?>.</p>
            </div>
            <div class="brgy-dashboard-filter-grid">
              <label><span>Sex</span>
                <select name="sex">
                  <option value="">All</option>
                  <option value="1" <?php echo (($_GET['sex'] ?? '') === '1') ? 'selected' : ''; ?>>Male</option>
                  <option value="2" <?php echo (($_GET['sex'] ?? '') === '2') ? 'selected' : ''; ?>>Female</option>
                </select>
              </label>
              <label><span>Date from</span><input type="date" name="date_from" value="<?php echo htmlspecialchars((string) ($_GET['date_from'] ?? '')); ?>"></label>
              <label><span>Date to</span><input type="date" name="date_to" value="<?php echo htmlspecialchars((string) ($_GET['date_to'] ?? '')); ?>"></label>
              <label><span>Age group</span>
                <select name="age">
                  <option value="">All ages</option>
                  <?php foreach (['0-4','5-9','10-14','15-19','20-24','25-29','30-34','35-39','40-44','45-49','50-54','55-59','60-64','65-69','70-74','75-79','80+'] as $ageBand): ?>
                    <option value="<?php echo htmlspecialchars($ageBand); ?>" <?php echo (($_GET['age'] ?? '') === $ageBand) ? 'selected' : ''; ?>><?php echo htmlspecialchars($ageBand); ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label><span>Report action</span>
                <select name="open">
                  <option value="reports">View reports</option>
                  <option value="cross">Open cross graph</option>
                  <option value="export">Choose reports to export</option>
                  <option value="export-all">Export all reports (CSV)</option>
                </select>
              </label>
              <button class="brgy-dashboard-submit" type="submit">Apply filters</button>
            </div>
          </form>

