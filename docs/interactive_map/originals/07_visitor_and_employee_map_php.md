# 07 — Ready-to-Deploy Vanilla PHP / HTML / CSS / JS (`visitor_map.php` & `employee_map.php`)

> **Zero External Dependencies:** Pure Vanilla PHP 8+, HTML5, CSS3, and ES6+ JavaScript.
> **Zero-Animation Policy:** Enforced via `transition: none !important; animation: none !important;`.
> **Strict Mode Separation:** `visitor_map.php` calls `getCinehausMapData(false)` (no underground floors, no security toggles/coordinates, redacted black `EMPLOYEE ONLY` blocks with zero DOM metadata). `employee_map.php` calls `getCinehausMapData(true)` (full floors `UG -3` to `3. OG`, full room details, and 4 toggleable security layers).

---

## 1. Shared Map Renderer (`app/includes/render_interactive_map.php`)

```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/gallery_rooms.php';

function renderCinehausMapPage(bool $isEmployee): void
{
    $data = getCinehausMapData($isEmployee);
    $modeTitle = $isEmployee ? 'Employee Operations & Security Map' : 'Visitor Site & Floor Map';
    $jsonPayload = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CINEHAUS Frankfurt — <?= htmlspecialchars($modeTitle) ?></title>
<style>
  *, *::before, *::after {
    box-sizing: border-box;
    transition: none !important;
    animation: none !important;
  }
  body {
    margin: 0;
    font-family: system-ui, -apple-system, sans-serif;
    background: #111317;
    color: #f1f3f5;
    display: flex;
    flex-direction: column;
    height: 100vh;
    overflow: hidden;
  }
  header {
    background: #1a1d24;
    border-bottom: 1px solid #2e333d;
    padding: 10px 16px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .brand { font-weight: 700; font-size: 15px; }
  .brand span { color: #9aa4b2; font-weight: 400; font-size: 13px; margin-left: 8px; }
  .toolbar { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; }
  button, select {
    background: #252a34;
    color: #f1f3f5;
    border: 1px solid #3a4150;
    padding: 6px 10px;
    font-size: 13px;
    cursor: pointer;
  }
  button.active { background: #e03131; border-color: #ff6b6b; font-weight: 600; }
  .workspace { display: flex; flex: 1; min-height: 0; }
  .viewport { flex: 1; background: #0d0f12; position: relative; cursor: grab; overflow: hidden; }
  .viewport:active { cursor: grabbing; }
  svg { width: 100%; height: 100%; display: block; user-select: none; }
  aside {
    width: 310px;
    background: #181b21;
    border-left: 1px solid #2e333d;
    padding: 14px;
    overflow-y: auto;
    font-size: 13px;
  }
  aside h2 { margin: 0 0 8px 0; font-size: 15px; }
  .badge { display: inline-block; padding: 2px 6px; font-size: 11px; background: #2b303b; margin-bottom: 8px; }
  .sec-controls { margin-top: 14px; padding-top: 12px; border-top: 1px solid #2e333d; }
  .sec-controls label { display: block; margin-bottom: 6px; cursor: pointer; }
  .room-public { fill: #23354d; stroke: #4dabf7; stroke-width: 0.4; cursor: pointer; }
  .room-vip { fill: #3b2647; stroke: #cc5de8; stroke-width: 0.4; cursor: pointer; }
  .room-staff { fill: #2b3a2e; stroke: #51cf66; stroke-width: 0.4; cursor: pointer; }
  .room-technical { fill: #3d311d; stroke: #fcc419; stroke-width: 0.4; cursor: pointer; }
  .room-mgmt { fill: #1f363d; stroke: #22b8cf; stroke-width: 0.4; cursor: pointer; }
  .room-redacted { fill: #000000; stroke: #343a40; stroke-width: 0.4; cursor: default; }
  .room-label { fill: #e9ecef; font-size: 2.3px; pointer-events: none; text-anchor: middle; dominant-baseline: middle; }
  .redacted-label { fill: #868e96; font-size: 2.1px; font-weight: 700; pointer-events: none; text-anchor: middle; dominant-baseline: middle; }
</style>
</head>
<body>
<header>
  <div class="brand">
    CINEHAUS FRANKFURT
    <span>Kinogasse 1, 60311 Frankfurt am Main (4.5 ha / 45,000 m²) — <?= htmlspecialchars($modeTitle) ?></span>
  </div>
  <div class="toolbar" id="floorBar"></div>
  <div class="toolbar">
    <button type="button" id="zoomIn">+ Zoom</button>
    <button type="button" id="zoomOut">- Zoom</button>
    <button type="button" id="zoomReset">Reset (250m)</button>
  </div>
</header>

<div class="workspace">
  <div class="viewport" id="viewport">
    <svg id="mapSvg" viewBox="0 0 250 180" preserveAspectRatio="xMidYMid meet"></svg>
  </div>
  <aside>
    <h2>Space Inspector</h2>
    <div id="inspectorBody">Select any visible zone or auditorium on the map to inspect capacity, floor, and accessibility.</div>

    <?php if ($isEmployee): ?>
    <div class="sec-controls">
      <h2>Security Overlays (Employee Only)</h2>
      <label><input type="checkbox" data-layer="gate" checked> Access Control Gates (<code>gate</code>)</label>
      <label><input type="checkbox" data-layer="lock" checked> T90 &amp; Acoustic Locks (<code>lock</code>)</label>
      <label><input type="checkbox" data-layer="core" checked> F90 Stairwells &amp; Lifts (<code>core</code>)</label>
      <label><input type="checkbox" data-layer="escape" checked> Escape &amp; DIN 14090 Routes (<code>escape</code>)</label>
    </div>
    <?php endif; ?>
  </aside>
</div>

<script>
const MAP_DATA = <?= $jsonPayload ?>;
const IS_EMPLOYEE = <?= $isEmployee ? 'true' : 'false' ?>;

let currentFloor = 'gf';
let vb = { x: 0, y: 0, w: 250, h: 180 };
let isDragging = false;
let dragStart = { x: 0, y: 0 };

const svg = document.getElementById('mapSvg');
const floorBar = document.getElementById('floorBar');
const inspector = document.getElementById('inspectorBody');

function updateViewBox() {
  svg.setAttribute('viewBox', `${vb.x} ${vb.y} ${vb.w} ${vb.h}`);
  renderMap();
}

function buildFloorButtons() {
  floorBar.innerHTML = '';
  Object.entries(MAP_DATA.floors).forEach(([key, label]) => {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.textContent = label;
    if (key === currentFloor) btn.classList.add('active');
    btn.onclick = () => {
      currentFloor = key;
      buildFloorButtons();
      renderMap();
    };
    floorBar.appendChild(btn);
  });
}

function renderMap() {
  svg.innerHTML = '';
  const ns = 'http://www.w3.org/2000/svg';

  // Plot boundary & Kinogasse 1 road
  const plot = document.createElementNS(ns, 'rect');
  plot.setAttribute('x', 0); plot.setAttribute('y', 0);
  plot.setAttribute('width', 250); plot.setAttribute('height', 180);
  plot.setAttribute('fill', '#14181f'); plot.setAttribute('stroke', '#3b4252'); plot.setAttribute('stroke-width', '0.6');
  svg.appendChild(plot);

  const road = document.createElementNS(ns, 'rect');
  road.setAttribute('x', 0); road.setAttribute('y', 162);
  road.setAttribute('width', 250); road.setAttribute('height', 18);
  road.setAttribute('fill', '#212529');
  svg.appendChild(road);

  const roadTxt = document.createElementNS(ns, 'text');
  roadTxt.setAttribute('x', 125); roadTxt.setAttribute('y', 171);
  roadTxt.setAttribute('class', 'room-label');
  roadTxt.textContent = 'KINOGASSE 1 — 60311 FRANKFURT AM MAIN (SOUTH ARTERIAL)';
  svg.appendChild(roadTxt);

  // Filter rooms: always show site context lightly on upper/lower floors, full opacity on active floor
  const visibleRooms = MAP_DATA.rooms.filter(r => r.floor === currentFloor || (currentFloor !== 'site' && r.floor === 'site'));

  visibleRooms.forEach(room => {
    const isContext = room.floor !== currentFloor;
    const g = document.createElementNS(ns, 'g');
    if (isContext) g.setAttribute('opacity', '0.32');

    let el;
    if (room.shape === 'polygon' && room.points) {
      el = document.createElementNS(ns, 'polygon');
      el.setAttribute('points', room.points);
    } else {
      el = document.createElementNS(ns, 'rect');
      el.setAttribute('x', room.x); el.setAttribute('y', room.y);
      el.setAttribute('width', room.w); el.setAttribute('height', room.h);
    }

    el.setAttribute('class', `room-${room.access}`);
    g.appendChild(el);

    // Semantic zoom label rendering
    const showLabel = vb.w <= 155 || room.w >= 22 || room.access === 'redacted';
    if (showLabel) {
      const txt = document.createElementNS(ns, 'text');
      txt.setAttribute('x', room.x + room.w / 2);
      txt.setAttribute('y', room.y + room.h / 2);
      txt.setAttribute('class', room.access === 'redacted' ? 'redacted-label' : 'room-label');
      txt.textContent = room.access === 'redacted' ? 'EMPLOYEE ONLY' : room.name;
      g.appendChild(txt);
    }

    // Door markers at Meso/Micro zoom
    if (vb.w <= 145 && Array.isArray(room.doors)) {
      room.doors.forEach(d => {
        const door = document.createElementNS(ns, 'circle');
        door.setAttribute('cx', d.x); door.setAttribute('cy', d.y);
        door.setAttribute('r', '0.9');
        door.setAttribute('fill', d.type === 'exit' ? '#ff6b6b' : '#69db7c');
        g.appendChild(door);
      });
    }

    // Strict Visitor Redaction: zero click handler or metadata on EMPLOYEE ONLY blocks
    if (room.access !== 'redacted') {
      el.addEventListener('click', () => {
        inspector.innerHTML = `
          <div class="badge">${room.access.toUpperCase()} | FLOOR: ${room.floor.toUpperCase()}</div>
          <div><strong>${room.name}</strong></div>
          <p>Area: <strong>${room.area} m²</strong><br>
          Max Capacity: <strong>${room.cap} persons</strong><br>
          Wheelchair Positions (DIN 18040): <strong>${room.wheelchair ?? 0}</strong></p>
        `;
      });
    }

    svg.appendChild(g);
  });

  // Employee-only security overlays
  if (IS_EMPLOYEE && MAP_DATA.security) {
    document.querySelectorAll('.sec-controls input[type="checkbox"]').forEach(cb => {
      if (!cb.checked) return;
      const layer = cb.dataset.layer;
      const items = MAP_DATA.security[layer] || [];
      items.forEach(item => {
        if (item.points) {
          const poly = document.createElementNS(ns, 'polyline');
          poly.setAttribute('points', item.points);
          poly.setAttribute('fill', 'none');
          poly.setAttribute('stroke', '#ff4d4f');
          poly.setAttribute('stroke-width', '0.9');
          poly.setAttribute('stroke-dasharray', '2,1');
          svg.appendChild(poly);
        } else {
          const c = document.createElementNS(ns, 'circle');
          c.setAttribute('cx', item.x); c.setAttribute('cy', item.y);
          c.setAttribute('r', '1.8');
          c.setAttribute('fill', layer === 'gate' ? '#ff922b' : (layer === 'lock' ? '#fcc419' : '#339af0'));
          svg.appendChild(c);
        }
      });
    });
  }
}

document.getElementById('zoomIn').onclick = () => {
  if (vb.w <= 50) return;
  vb.x += vb.w * 0.1; vb.y += vb.h * 0.1;
  vb.w *= 0.8; vb.h *= 0.8;
  updateViewBox();
};
document.getElementById('zoomOut').onclick = () => {
  vb.w = Math.min(250, vb.w * 1.25);
  vb.h = Math.min(180, vb.h * 1.25);
  vb.x = Math.max(0, Math.min(250 - vb.w, vb.x));
  vb.y = Math.max(0, Math.min(180 - vb.h, vb.y));
  updateViewBox();
};
document.getElementById('zoomReset').onclick = () => {
  vb = { x: 0, y: 0, w: 250, h: 180 };
  updateViewBox();
};

const vp = document.getElementById('viewport');
vp.addEventListener('mousedown', e => { isDragging = true; dragStart = { x: e.clientX, y: e.clientY }; });
window.addEventListener('mouseup', () => { isDragging = false; });
vp.addEventListener('mousemove', e => {
  if (!isDragging) return;
  const scaleX = vb.w / vp.clientWidth;
  const scaleY = vb.h / vp.clientHeight;
  vb.x = Math.max(0, Math.min(250 - vb.w, vb.x - (e.clientX - dragStart.x) * scaleX));
  vb.y = Math.max(0, Math.min(180 - vb.h, vb.y - (e.clientY - dragStart.y) * scaleY));
  dragStart = { x: e.clientX, y: e.clientY };
  updateViewBox();
});

document.querySelectorAll('.sec-controls input').forEach(cb => cb.addEventListener('change', renderMap));

buildFloorButtons();
renderMap();
</script>
</body>
</html>
<?php
}
```

---

## 2. Entry Points (`visitor_map.php` & `employee_map.php`)

- **`visitor_map.php`:**
```php
<?php
require_once __DIR__ . '/app/includes/render_interactive_map.php';
renderCinehausMapPage(false);
```

- **`employee_map.php`:**
```php
<?php
require_once __DIR__ . '/app/includes/render_interactive_map.php';
// Enforce authenticated employee session before calling:
renderCinehausMapPage(true);
```
