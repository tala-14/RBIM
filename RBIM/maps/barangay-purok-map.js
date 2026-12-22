
(function () {
  function ready(callback) {
    if (document.readyState !== 'loading') callback();
    else document.addEventListener('DOMContentLoaded', callback);
  }

  function pointInRing(point, ring) {
    var inside = false;
    var count = ring.length;
    if (count < 4) return false;

    for (var i = 0, j = count - 1; i < count; j = i++) {
      var xi = Number(ring[i][0]);
      var yi = Number(ring[i][1]);
      var xj = Number(ring[j][0]);
      var yj = Number(ring[j][1]);
      var cross = (point.lng - xi) * (yj - yi) - (point.lat - yi) * (xj - xi);

      if (Math.abs(cross) < 1e-9
        && point.lng >= Math.min(xi, xj) - 1e-9
        && point.lng <= Math.max(xi, xj) + 1e-9
        && point.lat >= Math.min(yi, yj) - 1e-9
        && point.lat <= Math.max(yi, yj) + 1e-9) return true;

      if ((yi > point.lat) !== (yj > point.lat)) {
        var crossingX = ((xj - xi) * (point.lat - yi)) / (yj - yi) + xi;
        if (point.lng < crossingX) inside = !inside;
      }
    }

    return inside;
  }

  function pointInPolygon(point, rings) {
    if (!rings.length || !pointInRing(point, rings[0])) return false;

    for (var i = 1; i < rings.length; i += 1) {
      if (pointInRing(point, rings[i])) return false;
    }

    return true;
  }

  function pointInFeature(point, feature) {
    var geometry = feature && feature.geometry;
    if (!geometry) return false;

    if (geometry.type === 'Polygon') {
      return pointInPolygon(point, geometry.coordinates || []);
    }

    if (geometry.type === 'MultiPolygon') {
      return (geometry.coordinates || []).some(function (polygon) {
        return pointInPolygon(point, polygon);
      });
    }

    return false;
  }

  function ringsForMask(feature) {
    var geometry = feature && feature.geometry;
    if (!geometry) return [];

    var polygons = geometry.type === 'Polygon'
      ? [geometry.coordinates || []]
      : geometry.type === 'MultiPolygon'
        ? (geometry.coordinates || [])
        : [];

    var rings = [];

    polygons.forEach(function (polygon) {
      polygon.forEach(function (ring) {
        rings.push(ring.map(function (point) {
          return [Number(point[1]), Number(point[0])];
        }));
      });
    });

    return rings;
  }

  function readyStatus(element, message, state) {
    element.textContent = message;
    element.dataset.state = state || '';
  }

  ready(function () {
    var canvas = document.getElementById('brgy-purok-map');
    var list = document.getElementById('rbim-map-legend');
    var apiInput = document.getElementById('brgy-purok-api');
    var leafletInput = document.getElementById('brgy-purok-leaflet');
    var loadingEl = document.getElementById('rbim-map-loading');

    function dismissMapLoading() {
      if (!canvas) return;
      canvas.classList.remove('is-loading');
      if (loadingEl) {
        loadingEl.hidden = true;
      }
    }

    function showMapError(message) {
      dismissMapLoading();
      if (canvas) {
        canvas.classList.add('brgy-purok-map--error');
      }
    }
    var selectedNameEl = document.getElementById('rbim-map-selected-name');
    var selectedSubEl = document.getElementById('rbim-map-selected-sub');
    var selectedGridEl = document.getElementById('rbim-map-selected-grid');
    var floatEl = document.getElementById('rbim-map-float');
    var floatTitleEl = document.getElementById('rbim-map-float-title');
    var floatMetricsEl = document.getElementById('rbim-map-float-metrics');
    var floatCloseBtn = document.getElementById('rbim-map-float-close');
    var floatDragEl = document.getElementById('rbim-map-float-drag');
    var floatResizeEl = document.getElementById('rbim-map-float-resize');
    var floatListEl = document.getElementById('rbim-map-float-list');
    var floatKickerEl = document.getElementById('rbim-map-float-kicker');
    var hintEl = document.getElementById('rbim-map-hint');
    if (!canvas || !list || !leafletInput) return;

    var barangayName = canvas.getAttribute('data-barangay') || '';
    var municipalityName = canvas.getAttribute('data-municipality') || '';
    var mapStats = window.RBIM_BARANGAY_MAP_STATS || {};
    var readOnly = canvas.getAttribute('data-purok-readonly') === '1';
    var activePurokId = null;
    var floatMoved = false;
    var puroks = [];
    var purokById = {};
    var markerByPurokId = {};
    var focusPurok = null;

    var FLOAT_PAD = 10;
    var FLOAT_MIN_W = 260;
    var FLOAT_MIN_H = 170;

    function clamp(value, min, max) {
      return Math.min(max, Math.max(min, value));
    }

    function stageSize() {
      var stage = canvas.parentElement;
      return {
        w: stage ? stage.clientWidth : 640,
        h: stage ? stage.clientHeight : 480
      };
    }

    function placeFloat(left, top, width, height) {
      if (!floatEl) return;
      var stage = stageSize();
      var w = clamp(width != null ? width : floatEl.offsetWidth, FLOAT_MIN_W, stage.w - FLOAT_PAD * 2);
      var h = clamp(height != null ? height : floatEl.offsetHeight, FLOAT_MIN_H, stage.h - FLOAT_PAD * 2);
      var x = clamp(left, FLOAT_PAD, Math.max(FLOAT_PAD, stage.w - w - FLOAT_PAD));
      var y = clamp(top, FLOAT_PAD, Math.max(FLOAT_PAD, stage.h - h - FLOAT_PAD));
      floatEl.style.width = w + 'px';
      floatEl.style.height = h + 'px';
      floatEl.style.left = x + 'px';
      floatEl.style.top = y + 'px';
      floatEl.style.right = 'auto';
      floatEl.style.bottom = 'auto';
    }

    function resetFloatPosition() {
      if (!floatEl) return;
      floatMoved = false;
      placeFloat(14, 14, 300, 180);
    }

    function bindFloatInteractions() {
      if (!floatEl || !floatDragEl || !floatResizeEl) return;

      var dragState = null;
      var resizeState = null;

      function onDragMove(e) {
        if (!dragState) return;
        placeFloat(
          dragState.left + (e.clientX - dragState.startX),
          dragState.top + (e.clientY - dragState.startY),
          dragState.width,
          dragState.height
        );
        floatMoved = true;
      }

      function onDragUp() {
        dragState = null;
        floatEl.classList.remove('is-dragging');
        document.removeEventListener('pointermove', onDragMove);
        document.removeEventListener('pointerup', onDragUp);
      }

      function onResizeMove(e) {
        if (!resizeState) return;
        placeFloat(
          resizeState.left,
          resizeState.top,
          resizeState.width + (e.clientX - resizeState.startX),
          resizeState.height + (e.clientY - resizeState.startY)
        );
        floatMoved = true;
      }

      function onResizeUp() {
        resizeState = null;
        floatEl.classList.remove('is-resizing');
        document.removeEventListener('pointermove', onResizeMove);
        document.removeEventListener('pointerup', onResizeUp);
      }

      floatDragEl.addEventListener('pointerdown', function (e) {
        if (e.button != null && e.button !== 0) return;
        if (e.target && e.target.closest && e.target.closest('.rbim-map-float-close')) return;
        e.preventDefault();
        dragState = {
          startX: e.clientX,
          startY: e.clientY,
          left: floatEl.offsetLeft,
          top: floatEl.offsetTop,
          width: floatEl.offsetWidth,
          height: floatEl.offsetHeight
        };
        floatEl.classList.add('is-dragging');
        document.addEventListener('pointermove', onDragMove);
        document.addEventListener('pointerup', onDragUp);
      });

      floatResizeEl.addEventListener('pointerdown', function (e) {
        if (e.button != null && e.button !== 0) return;
        e.preventDefault();
        e.stopPropagation();
        resizeState = {
          startX: e.clientX,
          startY: e.clientY,
          left: floatEl.offsetLeft,
          top: floatEl.offsetTop,
          width: floatEl.offsetWidth,
          height: floatEl.offsetHeight
        };
        floatEl.classList.add('is-resizing');
        document.addEventListener('pointermove', onResizeMove);
        document.addEventListener('pointerup', onResizeUp);
      });
    }

    function fmtCount(value) {
      var n = Number(value);
      if (!isFinite(n)) return '0';
      return n.toLocaleString();
    }

    function kindLabelFor(purok) {
      if (!purok) return 'Purok';
      if (purok.kind === 'sitio') return 'Sitio';
      if (purok.kind === 'landmark') return 'Landmark';
      if (purok.kind === 'street') return 'Street';
      return 'Purok';
    }

    function updateSelectedCard(purok) {
      if (!selectedNameEl || !selectedSubEl) return;

      if (!purok) {
        activePurokId = null;
        selectedNameEl.textContent = barangayName
          ? barangayName + ' overview'
          : 'Barangay overview';
        var subOverview = 'road map · click a purok';
        if (municipalityName) {
          subOverview = municipalityName + ' · ' + subOverview;
        }
        selectedSubEl.textContent = subOverview;
        if (selectedGridEl) {
          selectedGridEl.innerHTML =
            '<div><span>Puroks</span><strong>'
            + fmtCount(mapStats.puroks != null ? mapStats.puroks : puroks.length)
            + '</strong></div>'
            + '<div><span>Households</span><strong>'
            + fmtCount(mapStats.households)
            + '</strong></div>'
            + '<div><span>Residents</span><strong>'
            + fmtCount(mapStats.residents)
            + '</strong></div>';
        }
        if (list) {
          list.querySelectorAll('.rbim-map-legend-item').forEach(function (el) {
            el.classList.remove('is-active');
          });
        }
        return;
      }

      activePurokId = purok.purok_id;
      var kind = kindLabelFor(purok);
      selectedNameEl.textContent = purok.purok_name;
      selectedSubEl.textContent = kind + ' coverage summary';
      if (selectedGridEl) {
        selectedGridEl.innerHTML =
          '<div><span>Type</span><strong>' + kind + '</strong></div>'
          + '<div><span>Households</span><strong>'
          + fmtCount(purok.households)
          + '</strong></div>'
          + '<div><span>Residents</span><strong>'
          + fmtCount(purok.residents)
          + '</strong></div>';
      }
      setActiveLegend(purok.purok_id);
    }

    function setOverviewSelected() {
      updateSelectedCard(null);
    }

    function setActiveLegend(purokId) {
      list.querySelectorAll('.rbim-map-legend-item').forEach(function (el) {
        el.classList.toggle(
          'is-active',
          el.getAttribute('data-purok-id') === String(purokId)
        );
      });
    }

    function closeFloat() {
      if (!floatEl) return;
      floatEl.hidden = true;
      if (hintEl) hintEl.hidden = false;
    }

    function renderFloatList() {
      if (!floatListEl) return;
      floatListEl.innerHTML = '';
      if (!puroks.length) {
        var empty = document.createElement('li');
        empty.className = 'rbim-map-float-empty';
        empty.textContent = 'No purok or street records for this barangay.';
        floatListEl.appendChild(empty);
        return;
      }

      puroks.forEach(function (item) {
        var li = document.createElement('li');
        li.setAttribute('data-purok-id', String(item.purok_id));
        if (activePurokId === item.purok_id) {
          li.classList.add('is-active');
        }
        li.innerHTML =
          '<span class="rbim-map-float-brgy"></span>' +
          '<span class="rbim-map-float-counts">' +
          '<em>HH <strong></strong></em>' +
          '<em>Res <strong></strong></em>' +
          '</span>';
        li.querySelector('.rbim-map-float-brgy').textContent = item.purok_name || '—';
        var strongs = li.querySelectorAll('strong');
        strongs[0].textContent = fmtCount(item.households);
        strongs[1].textContent = fmtCount(item.residents);
        li.addEventListener('click', function () {
          if (focusPurok) focusPurok(item);
        });
        floatListEl.appendChild(li);
      });
    }

    function openBarangayOverviewFloat() {
      if (!floatEl || !floatTitleEl || !floatMetricsEl) return;

      updateSelectedCard(null);
      if (floatKickerEl) {
        floatKickerEl.textContent = 'Barangay · drag / resize';
      }
      floatTitleEl.textContent = barangayName || 'Barangay';
      floatMetricsEl.innerHTML =
        '<div><span>Puroks / zones</span><strong>'
        + fmtCount(mapStats.puroks != null ? mapStats.puroks : puroks.length)
        + '</strong></div>'
        + '<div><span>Households</span><strong>'
        + fmtCount(mapStats.households)
        + '</strong></div>'
        + '<div><span>Residents</span><strong>'
        + fmtCount(mapStats.residents)
        + '</strong></div>';
      renderFloatList();
      floatEl.hidden = false;
      if (hintEl) hintEl.hidden = true;
      if (!floatMoved) {
        resetFloatPosition();
      }
    }

    function openFloat(purok) {
      if (!floatEl || !floatTitleEl || !floatMetricsEl) return;

      activePurokId = purok.purok_id;
      floatEl.hidden = false;
      if (floatKickerEl) {
        floatKickerEl.textContent = 'Zone · drag / resize';
      }
      floatTitleEl.textContent = purok.purok_name;
      if (hintEl) hintEl.hidden = true;

      if (!floatMoved) {
        resetFloatPosition();
      }

      updateSelectedCard(purok);

      var kindLabel = kindLabelFor(purok);
      floatMetricsEl.innerHTML =
        '<div><span>Type</span><strong>' + kindLabel + '</strong></div>'
        + '<div><span>Households</span><strong>'
        + fmtCount(purok.households)
        + '</strong></div>'
        + '<div><span>Residents</span><strong>'
        + fmtCount(purok.residents)
        + '</strong></div>';

      renderFloatList();
    }

    function initializeMap() {
      try {
        return initializeMapCore();
      } catch (error) {
        showMapError(
          error && error.message
            ? error.message
            : 'The map could not be started.'
        );
      }
    }

    function initializeMapCore() {
      var boundaryData = window.RBIM_BARANGAY_PUROK_BOUNDARY;
      var boundaryFeatures = boundaryData && Array.isArray(boundaryData.features)
        ? boundaryData.features
        : [];

      if (typeof L === 'undefined') {
        showMapError('The map library could not be loaded.');
        return;
      }

      if (!boundaryFeatures.length) {
        showMapError('A boundary map is not available for this barangay yet.');
        return;
      }

      var boundaryLayer = L.geoJSON(boundaryData, {
        style: {
          color: '#0038a8',
          weight: 2.5,
          opacity: 0.9,
          fillColor: '#fcd116',
          fillOpacity: 0.06
        }
      });

      var boundaryFeature = boundaryFeatures[0];
      var bounds = boundaryLayer.getBounds();
      var boundaryRings = ringsForMask(boundaryFeature);
      var barangayMinZoom = 14;

      var map = L.map(canvas, {
        zoomControl: false,
        scrollWheelZoom: true,
        attributionControl: true,
        minZoom: barangayMinZoom,
        maxZoom: 19,
        zoomSnap: 0.25,
        zoomDelta: 0.5,
        maxBounds: bounds,
        maxBoundsViscosity: 1.0
      });

      var hint = document.getElementById('rbim-map-hint');
      var usingFallback = false;
      var activeBaseLayer = null;

      // OpenStreetMap only — no API key (Esri/CARTO/Bing tiles often require keys).
      var tileOptions = {
        maxZoom: 19,
        bounds: bounds,
        noWrap: true,
        keepBuffer: 2,
        updateWhenIdle: true,
        updateWhenZooming: false
      };

      var openStreetMap = L.tileLayer(
        'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        Object.assign({}, tileOptions, {
          attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        })
      );

      var openStreetMapMirror = L.tileLayer(
        'https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png',
        Object.assign({}, tileOptions, {
          subdomains: 'abc',
          attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors, Tiles style by <a href="https://www.hotosm.org/" target="_blank" rel="noopener">HOT</a>'
        })
      );

      function useBaseLayer(layer, hintText) {
        if (activeBaseLayer && map.hasLayer(activeBaseLayer)) {
          map.removeLayer(activeBaseLayer);
        }
        activeBaseLayer = layer;
        layer.addTo(map);
        if (hint && hintText) {
          hint.textContent = hintText;
        }
      }

      openStreetMap.on('tileerror', function () {
        if (usingFallback) return;
        usingFallback = true;
        useBaseLayer(openStreetMapMirror, 'Road map · OpenStreetMap (mirror)');
      });

      useBaseLayer(openStreetMap, barangayName + ' · barangay coverage only');
      boundaryLayer.addTo(map);
      boundaryLayer.bringToFront();

      function establishBarangayZoomLock() {
        map.fitBounds(bounds, {
          padding: [22, 22],
          maxZoom: 17,
          animate: false
        });
        barangayMinZoom = map.getZoom();
        map.setMinZoom(barangayMinZoom);
        map.setMaxBounds(bounds);
      }

      function constrainViewToBarangay() {
        if (typeof map.panInsideBounds === 'function') {
          map.panInsideBounds(bounds, { animate: false, noMoveStart: true });
        }

        var viewBounds = map.getBounds();
        if (viewBounds.isValid() && !bounds.contains(viewBounds)) {
          map.fitBounds(bounds, {
            padding: [18, 18],
            maxZoom: map.getZoom(),
            animate: false
          });
        }
      }

      function maxSafeZoomAt(center) {
        var target = Math.min(19, Math.max(barangayMinZoom + 2, 17));
        var zoom = target;

        while (zoom > barangayMinZoom) {
          map.setView(center, zoom, { animate: false });
          if (bounds.contains(map.getBounds())) {
            return zoom;
          }
          zoom -= 0.25;
        }

        map.fitBounds(bounds, { padding: [18, 18], maxZoom: 17, animate: false });
        return map.getZoom();
      }

      function fitDefaultView(animate) {
        map.fitBounds(bounds, {
          padding: [24, 24],
          maxZoom: 17,
          animate: animate !== false
        });
        constrainViewToBarangay();
      }

      var streetData = window.RBIM_BARANGAY_PUROK_STREETS;
      if (Array.isArray(streetData)) {
        streetData.forEach(function (street) {
          if (!street || !Array.isArray(street.coordinates) || street.coordinates.length < 2) {
            return;
          }
          var clipped = street.coordinates.filter(function (coord) {
            if (!Array.isArray(coord) || coord.length < 2) return false;
            return pointInFeature(
              { lat: Number(coord[0]), lng: Number(coord[1]) },
              boundaryFeature
            );
          });
          if (clipped.length < 2) {
            return;
          }
          var polyline = L.polyline(clipped, {
            color: '#0038a8',
            weight: 4,
            opacity: 0.85,
            dashArray: street.ref ? null : '6 4'
          });
          if (street.name) {
            polyline.bindTooltip(street.name, {
              sticky: true,
              direction: 'top',
              className: 'brgy-purok-tooltip'
            });
          }
          polyline.addTo(map);
        });
      }

      establishBarangayZoomLock();
      fitDefaultView(false);

      L.control.zoom({ position: 'topright' }).addTo(map);

      map.createPane('brgyCoverageMask');
      map.getPane('brgyCoverageMask').style.zIndex = 350;
      map.getPane('brgyCoverageMask').style.pointerEvents = 'none';

      var coverageMask = null;

      function updateCoverageMask() {
        if (coverageMask) {
          map.removeLayer(coverageMask);
        }

        var coverageBounds = map.getBounds().extend(bounds);
        var padLat = Math.max(
          (coverageBounds.getNorth() - coverageBounds.getSouth()) * 0.12,
          0.001
        );
        var padLng = Math.max(
          (coverageBounds.getEast() - coverageBounds.getWest()) * 0.12,
          0.001
        );

        var south = coverageBounds.getSouth() - padLat;
        var west = coverageBounds.getWest() - padLng;
        var north = coverageBounds.getNorth() + padLat;
        var east = coverageBounds.getEast() + padLng;

        var shell = [
          [south, west],
          [north, west],
          [north, east],
          [south, east],
          [south, west]
        ];

        coverageMask = L.polygon(
          [shell].concat(boundaryRings),
          {
            pane: 'brgyCoverageMask',
            stroke: false,
            fillColor: '#edf3f5',
            fillOpacity: 1,
            fillRule: 'evenodd',
            interactive: false
          }
        ).addTo(map);
      }

      try {
        updateCoverageMask();
        map.on('moveend zoomend', function () {
          updateCoverageMask();
          constrainViewToBarangay();
          boundaryLayer.bringToFront();
        });
      } catch (maskError) {
        // Mask is cosmetic; the base map should still render.
      }

      // Saved markers start hidden in Barangay Coverage.
      var savedMarkers = L.layerGroup();

      var apiUrl = apiInput && apiInput.value ? apiInput.value : '';
      var csrf = '';
      var csrfInput = document.querySelector('input[name="csrf_token"], #brgy-purok-csrf');
      if (csrfInput && csrfInput.value) {
        csrf = csrfInput.value;
      }

      var resetButton = document.getElementById('rbim-map-reset');

      bindFloatInteractions();
      dismissMapLoading();
      window.setTimeout(function () {
        map.invalidateSize();
      }, 50);

      function headers(json) {
        var result = {
          Accept: 'application/json',
          'X-CSRF-Token': csrf
        };

        if (json) {
          result['Content-Type'] = 'application/json';
        }

        return result;
      }

      function responsePayload(response) {
        return response.json().catch(function () {
          return {};
        }).then(function (payload) {
          if (!response.ok || !payload.ok) {
            throw new Error(payload.error || 'The request could not be completed.');
          }

          return payload;
        });
      }

      function makePopup(name) {
        var wrapper = document.createElement('div');
        wrapper.className = 'brgy-purok-popup';
        wrapper.textContent = name;
        return wrapper;
      }

      function makeTooltip(name) {
        var wrapper = document.createElement('span');
        wrapper.textContent = name;
        return wrapper;
      }

      focusPurok = function (purok) {
        if (purok.kind === 'street' && Array.isArray(streetData)) {
          var match = streetData.find(function (s) {
            return s && (s.name === purok.purok_name || s.ref === purok.reference);
          });
          if (match && Array.isArray(match.coordinates) && match.coordinates.length >= 2) {
            var streetClip = match.coordinates.filter(function (coord) {
              if (!Array.isArray(coord) || coord.length < 2) return false;
              return pointInFeature(
                { lat: Number(coord[0]), lng: Number(coord[1]) },
                boundaryFeature
              );
            });
            if (streetClip.length >= 2) {
              if (!map.hasLayer(savedMarkers)) {
                savedMarkers.addTo(map);
              }
              map.fitBounds(L.latLngBounds(streetClip), {
                padding: [28, 28],
                maxZoom: maxSafeZoomAt({
                  lat: streetClip[0][0],
                  lng: streetClip[0][1]
                })
              });
              constrainViewToBarangay();
              openFloat(purok);
              return;
            }
          }
        }

        var point = {
          lat: Number(purok.latitude),
          lng: Number(purok.longitude)
        };

        if (!map.hasLayer(savedMarkers)) {
          savedMarkers.addTo(map);
        }

        var focusZoom = maxSafeZoomAt(point);
        map.setView(point, focusZoom, { animate: true });
        constrainViewToBarangay();
        openFloat(purok);

        var marker = markerByPurokId[purok.purok_id];
        if (marker && marker.openPopup) {
          marker.openPopup();
        }
      };

      function renderList() {
        list.replaceChildren();
        savedMarkers.clearLayers();
        markerByPurokId = {};
        purokById = {};

        puroks.forEach(function (purok) {
          var point = {
            lat: Number(purok.latitude),
            lng: Number(purok.longitude)
          };

          if (purok.kind !== 'street'
            && !pointInFeature(point, boundaryFeature)) {
            return;
          }

          purokById[purok.purok_id] = purok;

          var marker = L.circleMarker(point, {
            radius: 8,
            color: '#ffffff',
            weight: 2,
            fillColor: '#ce1126',
            fillOpacity: 1
          }).bindPopup(makePopup(purok.purok_name));

          marker.bindTooltip(
            makeTooltip(purok.purok_name),
            {
              permanent: true,
              direction: 'top',
              offset: [0, -7],
              className: 'brgy-purok-tooltip'
            }
          );

          marker.on('click', function (e) {
            if (e && e.originalEvent) {
              L.DomEvent.stopPropagation(e.originalEvent);
            }
            focusPurok(purok);
          });

          marker.addTo(savedMarkers);
          markerByPurokId[purok.purok_id] = marker;

          var viewButton = document.createElement('button');
          viewButton.type = 'button';
          viewButton.className = 'rbim-map-legend-item';
          viewButton.setAttribute('data-purok-id', String(purok.purok_id));
          viewButton.setAttribute(
            'aria-label',
            'View ' + purok.purok_name + ' on map'
          );
          viewButton.innerHTML =
            '<span class="rbim-map-legend-text"><strong></strong><span></span></span>'
            + '<span class="rbim-map-legend-arrow" aria-hidden="true">›</span>';
          viewButton.querySelector('strong').textContent = purok.purok_name || '—';
          viewButton.querySelector('.rbim-map-legend-text > span').textContent =
            fmtCount(purok.households) + ' HH · ' + fmtCount(purok.residents) + ' residents';

          viewButton.addEventListener('click', function () {
            if (focusPurok) focusPurok(purok);
          });

          list.appendChild(viewButton);
        });

        if (puroks.length && !map.hasLayer(savedMarkers)) {
          savedMarkers.addTo(map);
        }

        if (activePurokId && purokById[activePurokId]) {
          setActiveLegend(activePurokId);
        }

        renderFloatList();
      }

      function normalizePurokRow(row) {
        return Object.assign({}, row, {
          mapped: row.mapped === true
            || row.mapped === 1
            || row.mapped === '1',
          households: Number(row.households) || 0,
          residents: Number(row.residents) || 0
        });
      }

      function applyPurokRows(rows) {
        puroks = Array.isArray(rows) ? rows.map(normalizePurokRow) : [];
        renderList();
        updateSelectedCard(null);
      }

      function loadPuroks() {
        var inline = window.RBIM_BARANGAY_PUROK_LIST;
        if (Array.isArray(inline)) {
          applyPurokRows(inline);
          return Promise.resolve();
        }

        if (!apiUrl) {
          applyPurokRows([]);
          return Promise.resolve();
        }

        return fetch(apiUrl, {
          credentials: 'same-origin',
          headers: headers(false)
        })
          .then(responsePayload)
          .then(function (payload) {
            applyPurokRows(
              Array.isArray(payload.puroks) ? payload.puroks : []
            );
          })
          .catch(function () {
            applyPurokRows([]);
          });
      }

      if (floatCloseBtn) {
        floatCloseBtn.addEventListener('click', function () {
          closeFloat();
          setOverviewSelected();
        });
      }

      if (resetButton) {
        resetButton.addEventListener('click', function () {
          closeFloat();
          fitDefaultView(true);
          updateSelectedCard(null);
        });
      }

      document.addEventListener('fullscreenchange', function () {
        window.setTimeout(function () {
          map.invalidateSize();
        }, 100);
      });

      if (window.ResizeObserver) {
        new ResizeObserver(function () {
          map.invalidateSize({ pan: false });
        }).observe(canvas);
      }

      loadPuroks();
    }

    function loadMap() {
      if (window.L) {
        initializeMap();
        return;
      }

      var script = document.createElement('script');
      script.src = leafletInput.value;
      script.async = true;
      script.onload = initializeMap;

      script.onerror = function () {
        showMapError('The map library could not be loaded.');
      };

      document.head.appendChild(script);
    }

    window.setTimeout(loadMap, 0);
  });
})();
