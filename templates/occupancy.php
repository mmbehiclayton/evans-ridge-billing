<?php
$company  = config()['company'];
$lp       = logo_path();
$logob64  = $lp !== '' ? 'data:' . mime_content_type($lp) . ';base64,' . base64_encode(file_get_contents($lp)) : '';

// occ_status is already resolved by SQL (tag takes priority over sale status)
foreach ($units as &$u) {
    $u['status'] = $u['occ_status'];
}
unset($u);

$statusColors = ['available' => '#6b9bb8', 'reserved' => '#d47820', 'sold' => '#a84010', 'show' => '#8b1a1a', 'club' => '#1a3a6b', 'not_available' => '#8a8a8a'];
$statusLabels = ['available' => '', 'reserved' => 'Reserved', 'sold' => 'Sold', 'show' => 'Show House', 'club' => 'Club House', 'not_available' => 'Not Available'];

$total  = count($units);
$counts = array_count_values(array_column($units, 'status'));

// Split into two rows, top row has ceil(n/2)
$half   = max(1, (int) ceil($total / 2));
$topRow = array_slice($units, 0, $half);
$botRow = array_slice($units, $half);
$N      = max(count($topRow), 1);

// SVG layout
$svgW   = 1400;
$lpad   = 22;
$availW = $svgW - $lpad - 22 - 50;   // 50 = ROAD label column
$gap    = 8;
$cellW  = max(64, (int) floor(($availW - ($N - 1) * $gap) / $N));
$cellH  = 148;
$triH   = 20;

// Fixed Y coordinates
$hdrH      = 88;
$topRectY  = $hdrH + 7;                            // 95
$roadBgY   = $topRectY + $cellH + 10;              // 253
$roadBgH   = 62;
$topTriTip = $roadBgY + 8;                         // 261 — dips into road
$botTriTip = $roadBgY + $roadBgH - 8;              // 307 — dips into road
$botRectY  = $roadBgY + $roadBgH + 8;              // 323
$ftrY      = $botRectY + $cellH + 10;              // 481
$ftrH      = 68;
$svgH      = $ftrY + $ftrH;                        // 549

$roadCenterY = (int) (($topRectY + $cellH / 2 + $botRectY + $cellH / 2) / 2);  // mid between rows

// Legend items
$legendItems = [['#6b9bb8','Available'], ['#d47820','Reserved'], ['#a84010','Sold']];
if (!empty($counts['not_available'])) $legendItems[] = ['#8a8a8a', 'Not Available'];
if (!empty($counts['club'])) $legendItems[] = ['#1a3a6b', 'Club House'];
if (!empty($counts['show'])) $legendItems[] = ['#8b1a1a', 'Show House'];
$legendW = count($legendItems) * 120;
$legendX = (int) (($svgW - $legendW) / 2);
?>
<div class="head occ-head">
  <div>
    <h1>Occupancy map</h1>
    <div class="occ-stats">
      <span class="occ-stat"><span class="occ-dot" style="background:#6b9bb8"></span>Available: <?= $counts['available'] ?? 0 ?></span>
      <span class="occ-stat"><span class="occ-dot" style="background:#d47820"></span>Reserved: <?= $counts['reserved'] ?? 0 ?></span>
      <span class="occ-stat"><span class="occ-dot" style="background:#a84010"></span>Sold: <?= $counts['sold'] ?? 0 ?></span>
      <?php if (!empty($counts['not_available'])): ?>
      <span class="occ-stat"><span class="occ-dot" style="background:#8a8a8a"></span>Not available: <?= $counts['not_available'] ?? 0 ?></span>
      <?php endif ?>
      <?php if (!empty($counts['club']) || !empty($counts['show'])): ?>
      <span class="occ-stat"><span class="occ-dot" style="background:#1a3a6b"></span>Special: <?= ($counts['club'] ?? 0) + ($counts['show'] ?? 0) ?></span>
      <?php endif ?>
      <span class="occ-stat muted">Total: <?= $total ?></span>
    </div>
  </div>
  <div class="actions noprint">
    <button type="button" class="ghost" onclick="occDownload()">Download PNG</button>
    <button type="button" class="ghost" data-print>Print</button>
  </div>
</div>

<?php if (!$total): ?>
<p class="empty">No units yet. <a href="/units">Add units</a> and they will appear here.</p>
<?php else: ?>

<div class="occ-wrap">
<svg id="occ-map" viewBox="0 0 <?= $svgW ?> <?= $svgH ?>"
     xmlns="http://www.w3.org/2000/svg"
     style="width:100%;max-width:<?= $svgW ?>px;height:auto;display:block">
  <defs>
    <symbol id="hi" viewBox="0 0 60 54">
      <polygon points="30,2 58,26 2,26" fill="white" opacity="0.92"/>
      <rect x="6" y="23" width="48" height="29" fill="white" opacity="0.92"/>
      <rect x="22" y="38" width="16" height="14" fill="white" opacity="0.45"/>
      <rect x="10" y="30" width="11" height="8"  fill="white" opacity="0.38"/>
      <rect x="39" y="30" width="11" height="8"  fill="white" opacity="0.38"/>
    </symbol>
  </defs>

  <!-- Header -->
  <rect x="0" y="0" width="<?= $svgW ?>" height="<?= $hdrH ?>" fill="#061539"/>
  <line x1="0" y1="<?= $hdrH ?>" x2="<?= $svgW ?>" y2="<?= $hdrH ?>" stroke="#cf9724" stroke-width="4"/>
  <?php if ($logob64): ?>
  <image href="<?= $logob64 ?>" x="18" y="8" height="72" width="220"
         preserveAspectRatio="xMinYMid meet"
         style="filter:brightness(0) invert(1)"/>
  <?php else: ?>
  <text x="20" y="50" font-family="system-ui,sans-serif" font-size="22" font-weight="700" fill="white">Evans <tspan fill="#cf9724">Ridge</tspan>
    <tspan x="20" dy="22" font-size="11" fill="#c5cada" letter-spacing="3">LIMITED</tspan></text>
  <?php endif ?>
  <text x="700" y="40" text-anchor="middle" font-family="system-ui,sans-serif" font-size="26" font-weight="700" fill="white"><?= e($company['name']) ?></text>
  <text x="700" y="66" text-anchor="middle" font-family="system-ui,sans-serif" font-size="13" fill="#cf9724" letter-spacing="3"><?= e(strtoupper($company['address'])) ?></text>

  <!-- Background -->
  <rect x="0" y="<?= $hdrH ?>" width="<?= $svgW ?>" height="<?= $ftrY - $hdrH ?>" fill="#dbe8f0"/>

  <!-- Road band -->
  <rect x="0" y="<?= $roadBgY ?>" width="<?= $svgW ?>" height="<?= $roadBgH ?>" fill="white"/>
  <text x="680" y="<?= $roadBgY + 38 ?>" text-anchor="middle"
        font-family="'Arial Black',Arial,sans-serif" font-size="20" font-weight="900" fill="#061539">INTERNAL ACCESS ROAD</text>

  <!-- ROAD vertical label (right edge, between the two rows) -->
  <text x="<?= $svgW - 24 ?>" y="<?= $roadCenterY ?>" text-anchor="middle"
        transform="rotate(90, <?= $svgW - 24 ?>, <?= $roadCenterY ?>)"
        font-family="system-ui,sans-serif" font-size="15" font-weight="700" fill="#8095a8" letter-spacing="8">ROAD</text>

  <!-- === TOP ROW === -->
  <?php foreach ($topRow as $i => $u):
    $x   = $lpad + $i * ($cellW + $gap);
    $col = $statusColors[$u['status']] ?? $statusColors['available'];
    $lbl = $statusLabels[$u['status']] ?? '';
    $mx  = (int) round($x + $cellW / 2);
    $fs  = $cellW < 80 ? 9 : 11;
    $bn  = $u['buyer'] ? (mb_strlen($u['buyer']) > 11 ? mb_substr($u['buyer'], 0, 11) . '…' : $u['buyer']) : '';
  ?>
  <g class="occ-unit">
    <title><?= e($u['code']) ?><?= $lbl ? ' — ' . $lbl : '' ?><?= $bn ? ' — ' . e($bn) : '' ?></title>
    <?php if ($u['sale_id'] && $u['client_id']): ?><a href="/clients/<?= (int) $u['client_id'] ?>"><?php endif ?>
    <rect x="<?= $x ?>" y="<?= $topRectY ?>" width="<?= $cellW ?>" height="<?= $cellH ?>" rx="16" fill="<?= $col ?>"/>
    <polygon points="<?= (int)round($x+$cellW*.28) ?>,<?= $topRectY+$cellH ?> <?= (int)round($x+$cellW*.72) ?>,<?= $topRectY+$cellH ?> <?= $mx ?>,<?= $topTriTip ?>" fill="<?= $col ?>"/>
    <use href="#hi" x="<?= (int)round($x+($cellW-50)/2) ?>" y="<?= $topRectY+14 ?>" width="50" height="45"/>
    <text x="<?= $mx ?>" y="<?= $topRectY+88 ?>" text-anchor="middle" font-family="system-ui,sans-serif" font-size="<?= $fs ?>" font-weight="700" fill="white"><?= e($u['code']) ?></text>
    <?php if ($lbl): ?>
    <text x="<?= $mx ?>" y="<?= $topRectY+106 ?>" text-anchor="middle" font-family="Georgia,serif" font-size="10" font-style="italic" font-weight="700" fill="rgba(255,255,255,.92)"><?= e($lbl) ?></text>
    <?php endif ?>
    <?php if ($bn): ?>
    <text x="<?= $mx ?>" y="<?= $topRectY+121 ?>" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9" fill="rgba(255,255,255,.8)"><?= e($bn) ?></text>
    <?php endif ?>
    <?php if ($u['sale_id'] && $u['client_id']): ?></a><?php endif ?>
  </g>
  <?php endforeach ?>

  <!-- === BOTTOM ROW === -->
  <?php foreach ($botRow as $i => $u):
    $x   = $lpad + $i * ($cellW + $gap);
    $col = $statusColors[$u['status']] ?? $statusColors['available'];
    $lbl = $statusLabels[$u['status']] ?? '';
    $mx  = (int) round($x + $cellW / 2);
    $fs  = $cellW < 80 ? 9 : 11;
    $bn  = $u['buyer'] ? (mb_strlen($u['buyer']) > 11 ? mb_substr($u['buyer'], 0, 11) . '…' : $u['buyer']) : '';
  ?>
  <g class="occ-unit">
    <title><?= e($u['code']) ?><?= $lbl ? ' — ' . $lbl : '' ?><?= $bn ? ' — ' . e($bn) : '' ?></title>
    <?php if ($u['sale_id'] && $u['client_id']): ?><a href="/clients/<?= (int) $u['client_id'] ?>"><?php endif ?>
    <polygon points="<?= (int)round($x+$cellW*.28) ?>,<?= $botRectY ?> <?= (int)round($x+$cellW*.72) ?>,<?= $botRectY ?> <?= $mx ?>,<?= $botTriTip ?>" fill="<?= $col ?>"/>
    <rect x="<?= $x ?>" y="<?= $botRectY ?>" width="<?= $cellW ?>" height="<?= $cellH ?>" rx="16" fill="<?= $col ?>"/>
    <use href="#hi" x="<?= (int)round($x+($cellW-50)/2) ?>" y="<?= $botRectY+14 ?>" width="50" height="45"/>
    <text x="<?= $mx ?>" y="<?= $botRectY+88 ?>" text-anchor="middle" font-family="system-ui,sans-serif" font-size="<?= $fs ?>" font-weight="700" fill="white"><?= e($u['code']) ?></text>
    <?php if ($lbl): ?>
    <text x="<?= $mx ?>" y="<?= $botRectY+106 ?>" text-anchor="middle" font-family="Georgia,serif" font-size="10" font-style="italic" font-weight="700" fill="rgba(255,255,255,.92)"><?= e($lbl) ?></text>
    <?php endif ?>
    <?php if ($bn): ?>
    <text x="<?= $mx ?>" y="<?= $botRectY+121 ?>" text-anchor="middle" font-family="system-ui,sans-serif" font-size="9" fill="rgba(255,255,255,.8)"><?= e($bn) ?></text>
    <?php endif ?>
    <?php if ($u['sale_id'] && $u['client_id']): ?></a><?php endif ?>
  </g>
  <?php endforeach ?>

  <!-- Footer -->
  <rect x="0" y="<?= $ftrY ?>" width="<?= $svgW ?>" height="<?= $ftrH ?>" fill="#061539"/>
  <?php foreach ($legendItems as $j => [$lc, $ll]):
    $lx = $legendX + $j * 120; ?>
  <rect x="<?= $lx ?>" y="<?= $ftrY+12 ?>" width="14" height="14" rx="3" fill="<?= $lc ?>"/>
  <text x="<?= $lx+20 ?>" y="<?= $ftrY+23 ?>" font-family="system-ui,sans-serif" font-size="12" fill="white"><?= e($ll) ?></text>
  <?php endforeach ?>
  <text x="700" y="<?= $ftrY+50 ?>" text-anchor="middle" font-family="system-ui,sans-serif" font-size="12" fill="#9aacbc"><?= e($company['phone']) ?> &#160;|&#160; <?= e($company['email']) ?> &#160;|&#160; <?= e($company['address']) ?></text>
</svg>
</div>

<script>
function occDownload() {
  var svg = document.getElementById('occ-map');
  var vb  = svg.viewBox.baseVal;
  var clone = svg.cloneNode(true);
  var ns = 'http://www.w3.org/2000/svg';

  // 1. Replace <image> logo with SVG text so canvas is never tainted by a bitmap.
  clone.querySelectorAll('image').forEach(function(imgEl) {
    var g  = document.createElementNS(ns, 'g');
    var t1 = document.createElementNS(ns, 'text');
    t1.setAttribute('x', '20'); t1.setAttribute('y', '50');
    t1.setAttribute('font-family', 'system-ui,sans-serif');
    t1.setAttribute('font-size', '22'); t1.setAttribute('font-weight', '700');
    t1.setAttribute('fill', 'white');
    t1.textContent = 'Evans ';
    var ts = document.createElementNS(ns, 'tspan');
    ts.setAttribute('fill', '#cf9724'); ts.textContent = 'Ridge';
    t1.appendChild(ts);
    var t2 = document.createElementNS(ns, 'text');
    t2.setAttribute('x', '20'); t2.setAttribute('y', '72');
    t2.setAttribute('font-family', 'system-ui,sans-serif');
    t2.setAttribute('font-size', '10'); t2.setAttribute('fill', '#c5cada');
    t2.setAttribute('letter-spacing', '3'); t2.textContent = 'LIMITED';
    g.appendChild(t1); g.appendChild(t2);
    imgEl.parentNode.replaceChild(g, imgEl);
  });

  // 2. Expand <use> elements — Firefox does not resolve symbol refs in
  //    serialized SVG loaded via <img>, so we inline the shapes directly.
  clone.querySelectorAll('use').forEach(function(use) {
    var href = use.getAttribute('href') || use.getAttribute('xlink:href') || '';
    var sym  = href.startsWith('#') ? clone.querySelector(href) : null;
    if (!sym) return;
    var x = parseFloat(use.getAttribute('x') || '0');
    var y = parseFloat(use.getAttribute('y') || '0');
    var w = parseFloat(use.getAttribute('width') || '50');
    var h = parseFloat(use.getAttribute('height') || '45');
    var g = document.createElementNS(ns, 'g');
    // Symbol viewBox is 0 0 60 54
    g.setAttribute('transform', 'translate(' + x + ',' + y + ') scale(' + (w/60) + ',' + (h/54) + ')');
    Array.from(sym.childNodes).forEach(function(c) { g.appendChild(c.cloneNode(true)); });
    use.parentNode.replaceChild(g, use);
  });

  // 3. Strip <a> wrappers — links are meaningless in a PNG.
  clone.querySelectorAll('a').forEach(function(a) {
    while (a.firstChild) a.parentNode.insertBefore(a.firstChild, a);
    a.parentNode.removeChild(a);
  });

  // 4. Serialise to Blob URL (no length limit unlike data URIs).
  var xml  = new XMLSerializer().serializeToString(clone);
  var blob = new Blob([xml], {type: 'image/svg+xml;charset=utf-8'});
  var burl = URL.createObjectURL(blob);

  var img = new Image();
  img.onload = function() {
    var sc = 2;
    var c  = document.createElement('canvas');
    c.width  = vb.width  * sc;
    c.height = vb.height * sc;
    var ctx = c.getContext('2d');
    ctx.scale(sc, sc);
    ctx.drawImage(img, 0, 0);
    URL.revokeObjectURL(burl);
    try {
      var a = document.createElement('a');
      a.download = 'evans-ridge-occupancy.png';
      a.href = c.toDataURL('image/png');
      document.body.appendChild(a); a.click(); document.body.removeChild(a);
    } catch(e) {
      // Canvas tainted — fall back to SVG download
      var sb = new Blob([xml], {type: 'image/svg+xml;charset=utf-8'});
      var su = URL.createObjectURL(sb);
      var a2 = document.createElement('a');
      a2.download = 'evans-ridge-occupancy.svg';
      a2.href = su;
      document.body.appendChild(a2); a2.click(); document.body.removeChild(a2);
      URL.revokeObjectURL(su);
    }
  };
  img.onerror = function() {
    URL.revokeObjectURL(burl);
    alert('Could not generate PNG. Use the Print button to save as PDF.');
  };
  img.src = burl;
}
</script>
<?php endif ?>
