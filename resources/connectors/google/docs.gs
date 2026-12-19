/**
 * Tawasul → Google Docs
 * Writes each enquiry, booking and review into one running Google Doc,
 * newest at the top, so you have a log you can read, search and share.
 * Paste this into a new Apps Script project, then Deploy → New deployment
 * → Web app (Execute as: Me, Who has access: Anyone).
 */

var DOC_NAME = 'Tawasul activity';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var d = event.data || {};
    var doc = findOrCreate();
    var body = doc.getBody();

    var titles = {
      'inquiry.received': 'Enquiry from ' + d.name,
      'appointment.booked': 'Booking: ' + (d.name || 'a visitor') + ', ' + d.date + ' ' + d.time,
      'review.submitted': d.rating + '★ review from ' + d.author,
    };
    var lines = [
      d.email ? 'Email: ' + d.email : null,
      d.phone ? 'Phone: ' + d.phone : null,
      d.message || d.comment || null,
      'Received ' + new Date(event.occurred_at).toLocaleString() + ' on ' + (event.profile ? event.profile.name : 'your card'),
    ].filter(Boolean);

    var at = 0;
    body.insertParagraph(at++, titles[event.event] || 'Test from Tawasul')
      .setHeading(DocumentApp.ParagraphHeading.HEADING2);
    lines.forEach(function (line) { body.insertParagraph(at++, line); });
    body.insertHorizontalRule(at);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function findOrCreate() {
  var props = PropertiesService.getScriptProperties();
  var id = props.getProperty('DOC_ID');
  if (id) {
    try { return DocumentApp.openById(id); } catch (missing) {}
  }
  var doc = DocumentApp.create(DOC_NAME);
  props.setProperty('DOC_ID', doc.getId());
  return doc;
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
