/**
 * Tawasul → Google Sheets
 * Adds a row to this spreadsheet for every enquiry, booking and review.
 * Open your sheet, then Extensions → Apps Script, paste this in, and
 * Deploy → New deployment → Web app (Execute as: Me, Who has access: Anyone).
 */

var SHEET_NAME = 'Tawasul';
var HEADER = ['Received', 'Type', 'Profile', 'Name', 'Email', 'Phone', 'When', 'Rating', 'Message'];

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var d = event.data || {};
    var book = SpreadsheetApp.getActiveSpreadsheet();
    var sheet = book.getSheetByName(SHEET_NAME) || book.insertSheet(SHEET_NAME);

    if (sheet.getLastRow() === 0) {
      sheet.appendRow(HEADER);
      sheet.getRange(1, 1, 1, HEADER.length).setFontWeight('bold');
      sheet.setFrozenRows(1);
    }

    var types = {
      'inquiry.received': 'Enquiry',
      'appointment.booked': 'Booking',
      'review.submitted': 'Review',
    };

    sheet.appendRow([
      new Date(event.occurred_at),
      types[event.event] || 'Test',
      event.profile ? event.profile.name : '',
      d.name || d.author || '',
      d.email || '',
      d.phone || '',
      d.date ? d.date + ' ' + d.time : '',
      d.rating || '',
      d.message || d.comment || '',
    ]);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
