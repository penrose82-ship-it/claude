// ═══════════════════════════════════════════════════════════════════════════
//  DataStore.gs — Google Sheets persistence layer
//
//  Sheet structure
//  ───────────────
//  "Emails"  tab: one row per tracked email sent
//    A  Email ID   (UUID)
//    B  To
//    C  Subject
//    D  Sent At    (Date)
//    E  Opens      (count)
//    F  Clicks     (count)
//    G  Last Opened  (Date)
//    H  Last Clicked (Date)
//
//  "Events" tab: one row per individual open or click event
//    A  Timestamp
//    B  Email ID
//    C  Type       ("open" | "click")
//    D  Detail     (URL for clicks, empty for opens)
// ═══════════════════════════════════════════════════════════════════════════

var DataStore = {};

var EMAILS_TAB = 'Emails';
var EVENTS_TAB = 'Events';

// ---------------------------------------------------------------------------
// getSheet_ — returns the SpreadsheetApp Spreadsheet, creating it if absent
// ---------------------------------------------------------------------------
DataStore.getSheet_ = function() {
  const id = PropertiesService.getScriptProperties().getProperty('SHEET_ID');
  if (id) {
    try { return SpreadsheetApp.openById(id); } catch (_) {}
  }
  // First run — auto-create and store the ID
  const ss = SpreadsheetApp.create('Email Tracker');
  PropertiesService.getScriptProperties().setProperty('SHEET_ID', ss.getId());
  DataStore.initSheetStructure_(ss);
  Logger.log('Created tracking sheet: ' + ss.getUrl());
  return ss;
};

// ---------------------------------------------------------------------------
// initSheet — public; called by setup()
// ---------------------------------------------------------------------------
DataStore.initSheet = function() {
  const ss = DataStore.getSheet_();
  DataStore.initSheetStructure_(ss);
  return ss.getUrl();
};

DataStore.getSheetUrl = function() {
  try { return DataStore.getSheet_().getUrl(); } catch (_) { return ''; }
};

// ---------------------------------------------------------------------------
// initSheetStructure_ — creates headers + formatting on first run
// ---------------------------------------------------------------------------
DataStore.initSheetStructure_ = function(ss) {
  // Emails sheet
  let emails = ss.getSheetByName(EMAILS_TAB);
  if (!emails) {
    emails = ss.insertSheet(EMAILS_TAB);
    const hdr = ['Email ID', 'To', 'Subject', 'Sent At',
                 'Opens', 'Clicks', 'Last Opened', 'Last Clicked'];
    emails.appendRow(hdr);
    const hRange = emails.getRange(1, 1, 1, hdr.length);
    hRange.setFontWeight('bold')
          .setBackground('#1a73e8')
          .setFontColor('#ffffff');
    emails.setFrozenRows(1);
    emails.setColumnWidth(1, 280);
    emails.setColumnWidth(2, 200);
    emails.setColumnWidth(3, 240);
    emails.setColumnWidth(4, 160);
    emails.setColumnWidth(7, 160);
    emails.setColumnWidth(8, 160);
  }

  // Events sheet
  let events = ss.getSheetByName(EVENTS_TAB);
  if (!events) {
    events = ss.insertSheet(EVENTS_TAB);
    const hdr = ['Timestamp', 'Email ID', 'Type', 'Detail'];
    events.appendRow(hdr);
    const hRange = events.getRange(1, 1, 1, hdr.length);
    hRange.setFontWeight('bold')
          .setBackground('#1a73e8')
          .setFontColor('#ffffff');
    events.setFrozenRows(1);
    events.setColumnWidth(1, 160);
    events.setColumnWidth(2, 280);
    events.setColumnWidth(4, 400);
  }

  // Remove default empty sheet if present
  const def = ss.getSheetByName('Sheet1');
  if (def && ss.getNumSheets() > 2) {
    try { ss.deleteSheet(def); } catch (_) {}
  }
};

// ---------------------------------------------------------------------------
// logEmail — records a newly sent email
// ---------------------------------------------------------------------------
DataStore.logEmail = function(emailId, to, subject) {
  const sheet = DataStore.getSheet_().getSheetByName(EMAILS_TAB);
  sheet.appendRow([emailId, to, subject, new Date(), 0, 0, '', '']);
};

// ---------------------------------------------------------------------------
// logOpen — increments the Opens counter and records an event row
// ---------------------------------------------------------------------------
DataStore.logOpen = function(emailId) {
  const ss    = DataStore.getSheet_();
  const sheet = ss.getSheetByName(EMAILS_TAB);
  const data  = sheet.getDataRange().getValues();

  for (let i = 1; i < data.length; i++) {
    if (data[i][0] === emailId) {
      const row = i + 1;
      sheet.getRange(row, 5).setValue((data[i][4] || 0) + 1); // Opens
      sheet.getRange(row, 7).setValue(new Date());             // Last Opened
      break;
    }
  }
  ss.getSheetByName(EVENTS_TAB).appendRow([new Date(), emailId, 'open', '']);
};

// ---------------------------------------------------------------------------
// logClick — increments the Clicks counter and records an event row with URL
// ---------------------------------------------------------------------------
DataStore.logClick = function(emailId, url) {
  const ss    = DataStore.getSheet_();
  const sheet = ss.getSheetByName(EMAILS_TAB);
  const data  = sheet.getDataRange().getValues();

  for (let i = 1; i < data.length; i++) {
    if (data[i][0] === emailId) {
      const row = i + 1;
      sheet.getRange(row, 6).setValue((data[i][5] || 0) + 1); // Clicks
      sheet.getRange(row, 8).setValue(new Date());             // Last Clicked
      break;
    }
  }
  ss.getSheetByName(EVENTS_TAB).appendRow([new Date(), emailId, 'click', url]);
};

// ---------------------------------------------------------------------------
// getStats — returns summary + last 100 emails for the dashboard
// ---------------------------------------------------------------------------
DataStore.getStats = function() {
  try {
    const sheet = DataStore.getSheet_().getSheetByName(EMAILS_TAB);
    const data  = sheet.getDataRange().getValues();

    if (data.length <= 1) {
      return { emails: [], summary: { sent: 0, opened: 0, clicked: 0 } };
    }

    const tz = Session.getScriptTimeZone();
    const fmt = function(d) {
      if (!d) return '';
      try { return Utilities.formatDate(new Date(d), tz, 'MMM d, yyyy h:mm a'); } catch (_) { return ''; }
    };

    const emails = data.slice(1).reverse().slice(0, 100).map(function(r) {
      return {
        id:          r[0],
        to:          r[1],
        subject:     r[2],
        sentAt:      fmt(r[3]),
        opens:       r[4] || 0,
        clicks:      r[5] || 0,
        lastOpened:  r[6] ? fmt(r[6]) : '',
        lastClicked: r[7] ? fmt(r[7]) : '',
      };
    });

    const total   = data.length - 1;
    const opened  = emails.filter(function(e) { return e.opens  > 0; }).length;
    const clicked = emails.filter(function(e) { return e.clicks > 0; }).length;

    return {
      emails:  emails,
      summary: { sent: total, opened: opened, clicked: clicked },
    };
  } catch (err) {
    return {
      emails:  [],
      summary: { sent: 0, opened: 0, clicked: 0 },
      error:   err.message,
    };
  }
};
