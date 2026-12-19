/**
 * Tawasul → Gmail
 * Emails you each new enquiry, booking and review from your card.
 * Paste this into a new Apps Script project, then Deploy → New deployment
 * → Web app (Execute as: Me, Who has access: Anyone).
 */

// Where the emails go. Leave empty to use the Google account running this.
var SEND_TO = '';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var to = SEND_TO || Session.getEffectiveUser().getEmail();
    var d = event.data || {};
    var name = event.profile ? event.profile.name : 'your card';
    var subject, body, replyTo;

    switch (event.event) {
      case 'inquiry.received':
        subject = 'New enquiry for ' + name + ' from ' + d.name;
        body = d.name + ' (' + d.email + (d.phone ? ', ' + d.phone : '') + ') wrote:\n\n' + d.message;
        replyTo = d.email;
        break;
      case 'appointment.booked':
        subject = 'New booking for ' + name + ': ' + d.date + ' at ' + d.time;
        body = (d.name || 'A visitor') + ' booked ' + d.date + ' at ' + d.time + '.\n' +
          (d.email ? 'Email: ' + d.email + '\n' : '') + (d.phone ? 'Phone: ' + d.phone + '\n' : '');
        replyTo = d.email;
        break;
      case 'review.submitted':
        subject = 'New ' + d.rating + '★ review for ' + name;
        body = d.author + ' wrote:\n\n' + d.comment + '\n\nIt is waiting for your approval.';
        break;
      default:
        subject = 'Tawasul is connected to Gmail';
        body = 'This is a test. New enquiries, bookings and reviews will arrive like this.';
    }

    var options = {};
    if (replyTo) options.replyTo = replyTo;
    MailApp.sendEmail(to, subject, body + '\n\n— ' + (event.profile ? event.profile.url : ''), options);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
