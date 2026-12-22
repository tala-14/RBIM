(function (window) {
  'use strict';

  function bindBarangayLogoGrid(options) {
    if (!options || !options.uploadUrl) return;

    var grid = document.querySelector(options.gridSelector || '#barangay-grid');
    if (!grid) return;

    var fileInput = document.getElementById(options.fileInputId || 'brgy-logo-file');
    if (!fileInput) {
      fileInput = document.createElement('input');
      fileInput.type = 'file';
      fileInput.id = options.fileInputId || 'brgy-logo-file';
      fileInput.accept = 'image/png,image/jpeg,image/webp';
      fileInput.hidden = true;
      document.body.appendChild(fileInput);
    }

    var csrfEl = document.getElementById(options.csrfId || 'brgy-logo-csrf');
  var activeBarangayId = 0;
    var activeButton = null;

    grid.addEventListener('click', function (event) {
      var btn = event.target.closest('.brgy-logo-edit-btn, .cm-logo-edit-btn');
      if (!btn || !grid.contains(btn)) return;
      event.preventDefault();
      activeBarangayId = parseInt(btn.getAttribute('data-barangay-id') || '0', 10);
      if (!activeBarangayId) return;
      activeButton = btn;
      fileInput.value = '';
      fileInput.click();
    });

    fileInput.addEventListener('change', function () {
      var file = this.files && this.files[0];
      if (!file || !activeBarangayId) return;

      var allowedLogoTypes = ['image/png', 'image/jpeg', 'image/webp'];
      if (allowedLogoTypes.indexOf(file.type) === -1) {
        window.alert('Choose a PNG, JPG, or WebP image.');
        this.value = '';
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        window.alert('The image must be 5 MB or smaller.');
        this.value = '';
        return;
      }

      var card = activeButton ? activeButton.closest('.mgmt-card') : null;
      var img = card ? card.querySelector('.brgy-logo-img') : null;
      var statusEl = card ? card.querySelector('.brgy-logo-status') : null;

      var formData = new FormData();
      formData.append('action', 'upload_logo');
      if (csrfEl) formData.append('csrf_token', csrfEl.value);
      formData.append('barangay_id', String(activeBarangayId));
      formData.append('barangay_logo', file);

      if (activeButton) {
        activeButton.disabled = true;
        activeButton.setAttribute('aria-busy', 'true');
      }
      if (statusEl) statusEl.textContent = 'Uploading…';

      fetch(options.uploadUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
      })
        .then(function (response) {
          return response.json().then(function (data) {
            if (!response.ok || !data || !data.ok) {
              throw new Error((data && data.error) || 'The logo could not be uploaded.');
            }
            return data;
          });
        })
        .then(function (data) {
          if (img) {
            img.src = data.logo_url;
            img.dataset.fallbackStep = 'done';
          }
          document.querySelectorAll('.brgy-logo-img[data-barangay-id="' + activeBarangayId + '"]').forEach(function (node) {
            node.src = data.logo_url;
          });
          if (statusEl) statusEl.textContent = 'Logo updated.';
          if (typeof options.onSuccess === 'function') options.onSuccess(data);
        })
        .catch(function (error) {
          if (statusEl) statusEl.textContent = error.message || 'Upload failed.';
          else window.alert(error.message || 'Upload failed.');
        })
        .then(function () {
          if (activeButton) {
            activeButton.disabled = false;
            activeButton.removeAttribute('aria-busy');
          }
          fileInput.value = '';
          activeBarangayId = 0;
          activeButton = null;
        });
    });
  }

  function bindBarangayLogoSingle(options) {
    if (!options || !options.uploadUrl) return;

    var fileInput = document.getElementById(options.fileInputId || 'brgy-logo-file');
    var changeSelector = options.changeButtonSelector || (options.changeButtonId ? '#' + options.changeButtonId : '#brgy-logo-change');
    var changeButtons = document.querySelectorAll(changeSelector);
    if (!fileInput || !changeButtons.length) return;

    var previewSelector = options.previewSelector || options.previewId || '#brgy-branding-preview';
    var csrfEl = document.getElementById(options.csrfId || 'brgy-logo-csrf');
    var statusEl = document.getElementById(options.statusId || 'brgy-logo-status');
    var barangayId = options.barangayId || 0;

    function updatePreviewNodes(url) {
      if (!url) return;
      document.querySelectorAll(previewSelector).forEach(function (node) {
        if (node && node.tagName === 'IMG') node.src = url;
      });
    }

    changeButtons.forEach(function (changeButton) {
      changeButton.addEventListener('click', function () {
        fileInput.click();
      });
    });

    fileInput.addEventListener('change', function () {
      var file = this.files && this.files[0];
      if (!file) return;

      var allowedLogoTypes = ['image/png', 'image/jpeg', 'image/webp'];
      if (allowedLogoTypes.indexOf(file.type) === -1) {
        if (statusEl) statusEl.textContent = 'Choose a PNG, JPG, or WebP image.';
        this.value = '';
        return;
      }
      if (file.size > 5 * 1024 * 1024) {
        if (statusEl) statusEl.textContent = 'The image must be 5 MB or smaller.';
        this.value = '';
        return;
      }

      var formData = new FormData();
      formData.append('action', 'upload_logo');
      if (csrfEl) formData.append('csrf_token', csrfEl.value);
      formData.append('barangay_id', String(barangayId));
      formData.append('barangay_logo', file);

      changeButtons.forEach(function (btn) {
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
      });
      if (statusEl) statusEl.textContent = 'Uploading logo…';

      fetch(options.uploadUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
      })
        .then(function (response) {
          return response.json().then(function (data) {
            if (!response.ok || !data || !data.ok) {
              throw new Error((data && data.error) || 'The logo could not be uploaded.');
            }
            return data;
          });
        })
        .then(function (data) {
          updatePreviewNodes(data.logo_url);
          var editPreview = document.getElementById('brgy-branding-preview-edit');
          if (editPreview && data.logo_url) editPreview.src = data.logo_url;
          if (statusEl) statusEl.textContent = 'Logo updated successfully.';
          if (typeof options.onSuccess === 'function') options.onSuccess(data);
        })
        .catch(function (error) {
          if (statusEl) statusEl.textContent = error.message || 'The logo could not be uploaded.';
        })
        .then(function () {
          changeButtons.forEach(function (btn) {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
          });
          fileInput.value = '';
        });
    });
  }

  window.bindBarangayLogoGrid = bindBarangayLogoGrid;
  window.bindBarangayLogoSingle = bindBarangayLogoSingle;
})(window);