// ═══════════════════════════════════════════════════════════════════════════
//  Email Tracker — Code.gs
//  Web-app entry point + one-time setup helpers
//
//  QUICK START
//  1.  Run setup()          → creates your Google Sheet
//  2.  Deploy as a web app  → Extensions › Deploy › New deployment
//      • Execute as: Me
//      • Who has access: Anyone, even anonymous
//  3.  Copy the web-app URL, then run:
//          configure({ scriptUrl: 'https://script.google.com/macros/s/…/exec' })
//  4.  Open the web-app URL in your browser → Dashboard
//      Click "Compose Tracked Email" to send your first tracked message.
// ═══════════════════════════════════════════════════════════════════════════

// ---------------------------------------------------------------------------
// doGet — routes every incoming request
// ---------------------------------------------------------------------------
function doGet(e) {
  const p = (e && e.parameter) ? e.parameter : {};

  // ── Tracking pixel (email open) ─────────────────────────────────────────
  if (p.t === 'o' && p.id) {
    try { DataStore.logOpen(p.id); } catch (_) {}
    return servePixel_();
  }

  // ── Link click → log + redirect ─────────────────────────────────────────
  if (p.t === 'c' && p.id && p.u) {
    try {
      const dest = decodeURIComponent(p.u);
      DataStore.logClick(p.id, dest);
      return HtmlService.createHtmlOutput(
        '<!DOCTYPE html><html><head>' +
        '<meta http-equiv="refresh" content="0;url=' + dest + '">' +
        '</head><body>' +
        '<script>window.location.replace(' + JSON.stringify(dest) + ');</scr' + 'ipt>' +
        '</body></html>'
      );
    } catch (_) {}
  }

  // ── Compose page ────────────────────────────────────────────────────────
  if (p.page === 'compose') {
    return HtmlService.createHtmlOutputFromFile('Compose')
      .setTitle('Compose Tracked Email')
      .setXFrameOptionsMode(HtmlService.XFrameOptionsMode.ALLOWALL);
  }

  // ── Dashboard (default) ─────────────────────────────────────────────────
  try {
    const tmpl = HtmlService.createTemplateFromFile('Dashboard');
    tmpl.statsJson = JSON.stringify(DataStore.getStats());
    tmpl.sheetUrl  = DataStore.getSheetUrl();
    return tmpl.evaluate()
      .setTitle('Email Tracker')
      .setXFrameOptionsMode(HtmlService.XFrameOptionsMode.ALLOWALL);
  } catch (err) {
    return HtmlService.createHtmlOutput(
      '<pre style="font-family:monospace;padding:20px">Error: ' + err.message +
      '\n\nMake sure you have run setup() and configure() first.</pre>'
    );
  }
}

// ---------------------------------------------------------------------------
// servePixel_ — returns a 1×1 transparent GIF
// ---------------------------------------------------------------------------
function servePixel_() {
  const b64   = 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7';
  const bytes = Utilities.base64Decode(b64);
  const str   = bytes.reduce(function(s, b) { return s + String.fromCharCode(b); }, '');
  try {
    // Apps Script accepts string MIME types at runtime even though the enum
    // doesn't list image/gif — this sets the correct Content-Type header.
    return ContentService.createTextOutput(str).setMimeType('image/gif');
  } catch (_) {
    // Fallback: the GET request was already logged above; response type doesn't
    // affect tracking accuracy.
    return ContentService.createTextOutput('').setMimeType(ContentService.MimeType.TEXT);
  }
}

// ---------------------------------------------------------------------------
// sendTrackedEmailFromForm — called by Compose.html via google.script.run
// ---------------------------------------------------------------------------
function sendTrackedEmailFromForm(opts) {
  return Tracker.send(opts);
}

// ---------------------------------------------------------------------------
// setup — run once to initialise the tracking spreadsheet
// ---------------------------------------------------------------------------
function setup() {
  const url = DataStore.initSheet();
  Logger.log('✅ Tracking sheet ready: ' + url);
  Logger.log('');
  Logger.log('Next step: deploy this project as a web app, then call:');
  Logger.log('  configure({ scriptUrl: "YOUR_WEB_APP_URL" })');
}

// ---------------------------------------------------------------------------
// configure — stores the deployed web-app URL in Script Properties
// ---------------------------------------------------------------------------
function configure(opts) {
  if (!opts || !opts.scriptUrl) {
    throw new Error('Pass your web-app URL: configure({ scriptUrl: "https://…" })');
  }
  PropertiesService.getScriptProperties().setProperty('SCRIPT_URL', opts.scriptUrl.trim());
  Logger.log('✅ Script URL saved. You are ready to send tracked emails!');
  Logger.log('Open your dashboard at: ' + opts.scriptUrl.trim());
}

// ---------------------------------------------------------------------------
// getConfig_ — internal helper used across all .gs files
// ---------------------------------------------------------------------------
function getConfig_() {
  const p = PropertiesService.getScriptProperties();
  return {
    scriptUrl: p.getProperty('SCRIPT_URL') || '',
    sheetId:   p.getProperty('SHEET_ID')   || '',
  };
}
