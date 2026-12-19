/**
 * Tawasul → Google Tasks
 * Adds a to-do for each new enquiry (reply), booking (prepare) and review
 * (approve), so nothing slips.
 *
 * Needs the Tasks advanced service: in the editor, click + next to
 * "Services", choose "Google Tasks API", and Add.
 * Then Deploy → New deployment → Web app (Execute as: Me, Who has access:
 * Anyone).
 */

var TASK_LIST = '@default';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var d = event.data || {};
    var task;

    switch (event.event) {
      case 'inquiry.received':
        task = { title: 'Reply to ' + d.name, notes: d.message + '\n\n' + d.email + (d.phone ? ' · ' + d.phone : '') };
        break;
      case 'appointment.booked':
        task = { title: 'Appointment with ' + (d.name || 'a visitor') + ', ' + d.date + ' ' + d.time, notes: [d.email, d.phone].filter(Boolean).join(' · ') };
        break;
      case 'review.submitted':
        task = { title: 'Approve ' + d.rating + '★ review from ' + d.author, notes: d.comment };
        break;
      default:
        task = { title: 'Tawasul is connected to Google Tasks' };
    }

    Tasks.Tasks.insert(task, TASK_LIST);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
