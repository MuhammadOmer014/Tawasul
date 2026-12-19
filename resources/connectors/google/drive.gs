/**
 * Tawasul → Google Drive
 * Saves every enquiry, booking and review as its own file in a Drive
 * folder, as plain text plus the full JSON, so nothing is ever lost.
 * Paste this into a new Apps Script project, then Deploy → New deployment
 * → Web app (Execute as: Me, Who has access: Anyone).
 */

var FOLDER_NAME = 'Tawasul';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var d = event.data || {};
    var folder = folderFor(FOLDER_NAME);

    var kind = {
      'inquiry.received': 'Enquiry',
      'appointment.booked': 'Booking',
      'review.submitted': 'Review',
    }[event.event] || 'Test';

    var who = d.name || d.author || 'visitor';
    var stamp = Utilities.formatDate(new Date(event.occurred_at), Session.getScriptTimeZone(), 'yyyy-MM-dd HH.mm');
    var text = [
      kind + ' — ' + who,
      d.email ? 'Email: ' + d.email : '',
      d.phone ? 'Phone: ' + d.phone : '',
      d.date ? 'When: ' + d.date + ' ' + d.time : '',
      d.rating ? 'Rating: ' + d.rating + '/5' : '',
      d.message || d.comment || '',
    ].filter(Boolean).join('\n') + '\n\n' + JSON.stringify(event, null, 2);

    folder.createFile(stamp + ' ' + kind + ' - ' + who + '.txt', text, MimeType.PLAIN_TEXT);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function folderFor(name) {
  var found = DriveApp.getFoldersByName(name);
  return found.hasNext() ? found.next() : DriveApp.createFolder(name);
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
