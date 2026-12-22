(function () {
  var canvas = document.getElementById('landing-siquijor-map');
  var status = document.getElementById('landing-map-status');

  if (!canvas) return;

  function showStatus(message) {
    if (!status) return;
    status.textContent = message;
    status.hidden = false;
  }

  function updateStatus() {
    if (!status) return;

    if (boundaryFailed) {
      showStatus('Municipality boundaries could not be loaded. Location markers are still available.');
    } else if (!boundaryLoaded) {
      showStatus('Loading the interactive map…');
    } else if (tileFailed && !tileLoaded) {
      showStatus('Street map tiles are unavailable. Municipality boundaries and locations remain visible.');
    } else {
      status.hidden = true;
    }
  }

  if (typeof window.L === 'undefined') {
    showStatus('The interactive map library could not be loaded.');
    return;
  }

  var map = L.map(canvas, {
    zoomControl: false,
    scrollWheelZoom: false,
    maxZoom: 18
  });
  L.control.zoom({ position: 'topright' }).addTo(map);

  var boundaryLoaded = false;
  var boundaryFailed = false;
  var tileLoaded = false;
  var tileFailed = false;
  var tileLayer = L.tileLayer(
    'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
    {
      maxZoom: 19,
      attribution:
        'Tiles &copy; Esri &mdash; Source: Esri, HERE, Garmin, FAO, NOAA, USGS'
    }
  ).addTo(map);

  tileLayer.on('tileload', function () {
    tileLoaded = true;
    updateStatus();
  });
  tileLayer.on('tileerror', function () {
    tileFailed = true;
    updateStatus();
  });

  var markerIcon = L.divIcon({
    className: 'landing-leaflet-pin',
    html: '<span class="landing-map-pin" aria-hidden="true"></span>',
    iconSize: [28, 34],
    iconAnchor: [14, 30],
    popupAnchor: [0, -28]
  });
  var locationButtons = Array.prototype.slice.call(document.querySelectorAll('[data-map-location]'));
  var markerBounds = L.latLngBounds([]);
  var municipalityLayers = {};

  locationButtons.forEach(function (button) {
    var name = button.getAttribute('data-name');
    var latitude = Number(button.getAttribute('data-lat'));
    var longitude = Number(button.getAttribute('data-lng'));
    var coordinates = button.querySelector('.landing-map-location-coordinates').textContent.trim();
    var marker = L.marker([latitude, longitude], {
      icon: markerIcon,
      title: name,
      alt: name,
      keyboard: true
    }).addTo(map);
    var popup = document.createElement('div');
    var popupTitle = document.createElement('strong');
    var popupCoordinates = document.createElement('span');

    popupTitle.className = 'landing-map-popup-title';
    popupTitle.textContent = name;
    popupCoordinates.className = 'landing-map-popup-coordinates';
    popupCoordinates.textContent = coordinates;
    popup.appendChild(popupTitle);
    popup.appendChild(popupCoordinates);

    marker.bindPopup(popup, { className: 'landing-map-popup' });
    marker.bindTooltip(name, {
      direction: 'top',
      opacity: 0.96,
      className: 'landing-map-tooltip'
    });
    markerBounds.extend(marker.getLatLng());

    button.addEventListener('click', function () {
      map.flyTo(marker.getLatLng(), Math.max(map.getZoom(), 12), { duration: 0.4 });
      marker.openPopup();
    });

    button.addEventListener('mouseenter', function () {
      var layer = municipalityLayers[name];
      if (!layer) return;
      layer.setStyle({
        weight: 2,
        color: municipalityColors[name] || '#31558f',
        fillColor: municipalityColors[name] || '#31558f',
        fillOpacity: 0.58
      });
      layer.bringToFront();
    });

    button.addEventListener('mouseleave', function () {
      var layer = municipalityLayers[name];
      if (!layer) return;
      boundaries.resetStyle(layer);
    });
  });

  var mapFitPadding = [22, 22];

  function fitMapToBounds(bounds, maxZoom) {
    if (!bounds || !bounds.isValid()) return;
    map.fitBounds(bounds, {
      padding: mapFitPadding,
      maxZoom: maxZoom == null ? 11 : maxZoom
    });
    updateIslandClip();
  }

  if (markerBounds.isValid()) {
    fitMapToBounds(markerBounds.pad(0.2), 11);
  }

  /* Coordinated provincial palette — subtle fills keep the topographic base visible */
  var municipalityColors = {
    'Enrique Villanueva': '#4a6fa5',
    Larena: '#3d8b7a',
    Lazi: '#c9a227',
    Maria: '#9e6b7e',
    'San Juan': '#5c6eae',
    Siquijor: '#d4a24c'
  };
  var tilePane = map.getPane('tilePane');
  var municipalityRings = [];
  var boundaries = L.geoJSON(null, {
    style: function (feature) {
      var name = feature.properties && feature.properties.name;
      return {
        color: 'rgba(255, 255, 255, 0.94)',
        weight: 1.25,
        opacity: 0.95,
        fillColor: municipalityColors[name] || '#31558f',
        fillOpacity: 0.24,
        lineJoin: 'round',
        lineCap: 'round'
      };
    },
    onEachFeature: function (feature, layer) {
      var name = feature.properties && feature.properties.name;
      if (name) {
        municipalityLayers[name] = layer;
        layer.bindTooltip(name, {
          sticky: true,
          opacity: 0.96,
          className: 'landing-map-tooltip'
        });
      }

      layer.on('mouseover', function () {
        layer.setStyle({
          weight: 1.75,
          color: municipalityColors[name] || '#31558f',
          fillColor: municipalityColors[name] || '#31558f',
          fillOpacity: 0.58
        });
      });
      layer.on('mouseout', function () {
        boundaries.resetStyle(layer);
      });
    }
  }).addTo(map);

  function getMunicipalityRings(geojson) {
    var rings = [];

    function addPolygon(polygon) {
      if (!polygon || !polygon[0]) return;
      rings.push(polygon[0].map(function (coordinate) {
        return [coordinate[1], coordinate[0]];
      }));
    }

    (geojson.features || []).forEach(function (feature) {
      var geometry = feature.geometry;
      if (!geometry) return;
      if (geometry.type === 'Polygon') {
        addPolygon(geometry.coordinates);
      } else if (geometry.type === 'MultiPolygon') {
        geometry.coordinates.forEach(addPolygon);
      }
    });

    return rings;
  }

  var mapFrame = canvas.closest('.landing-map-frame');

  function buildIslandPathData() {
    return municipalityRings
      .map(function (ring) {
        return ring
          .map(function (coordinate, index) {
            var point = map.latLngToLayerPoint(coordinate);
            return (index === 0 ? 'M ' : 'L ') + point.x + ' ' + point.y;
          })
          .join(' ') + ' Z';
      })
      .join(' ');
  }

  function updateIslandClip() {
    if (!tilePane) return;

    var mapContainer = map.getContainer();
    mapContainer.style.background = 'transparent';
    mapContainer.style.border = '0';
    mapContainer.style.boxShadow = 'none';
    mapContainer.style.borderRadius = '0';

    if (!municipalityRings.length) {
      mapContainer.style.clipPath = 'none';
      mapContainer.style.webkitClipPath = 'none';
      if (mapFrame) {
        mapFrame.style.clipPath = 'none';
        mapFrame.style.webkitClipPath = 'none';
        mapFrame.style.mask = 'none';
        mapFrame.style.webkitMask = 'none';
      }
      return;
    }

    var size = map.getSize();
    var clipPath = 'path("' + buildIslandPathData() + '")';

    tilePane.style.width = size.x + 'px';
    tilePane.style.height = size.y + 'px';
    tilePane.style.clipPath = clipPath;
    tilePane.style.webkitClipPath = clipPath;

    mapContainer.style.clipPath = 'none';
    mapContainer.style.webkitClipPath = 'none';

    var overlayPane = map.getPane('overlayPane');
    if (overlayPane) {
      overlayPane.style.clipPath = clipPath;
      overlayPane.style.webkitClipPath = clipPath;
    }

    if (mapFrame) {
      mapFrame.style.mask = 'none';
      mapFrame.style.webkitMask = 'none';
      mapFrame.style.clipPath = 'none';
      mapFrame.style.webkitClipPath = 'none';
      mapFrame.style.background = 'transparent';
    }
  }

  map.whenReady(function () {
    map.invalidateSize();
    updateIslandClip();
  });

  map.on('move zoom resize', updateIslandClip);

  fetch(canvas.getAttribute('data-geojson'))
    .then(function (response) {
      if (!response.ok) throw new Error('Municipality boundary request failed: ' + response.status);
      return response.json();
    })
    .then(function (geojson) {
      municipalityRings = getMunicipalityRings(geojson);
      boundaries.addData(geojson);
      var bounds = boundaries.getBounds();
      if (!bounds.isValid()) throw new Error('Municipality boundaries do not contain valid map bounds.');
      fitMapToBounds(bounds, 11);
      boundaryLoaded = true;
      updateStatus();
      window.requestAnimationFrame(function () {
        updateIslandClip();
      });
    })
    .catch(function (error) {
      boundaryFailed = true;
      updateStatus();
      console.error('Unable to load Siquijor municipality boundaries.', error);
    });

  window.rbimLandingMapResize = function () {
    map.invalidateSize();
    if (boundaryLoaded) {
      var bounds = boundaries.getBounds();
      fitMapToBounds(bounds, 11);
    } else if (markerBounds.isValid()) {
      fitMapToBounds(markerBounds.pad(0.2), 11);
    } else {
      updateIslandClip();
    }
  };
})();
