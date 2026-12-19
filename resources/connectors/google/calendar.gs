/**
 * Tawasul → Google Calendar
 * Puts every appointment booked on your card into your calendar, and
 * invites the visitor when they left an email.
 * Paste this into a new Apps Script project, then Deploy → New deployment
 * → Web app (Execute as: Me, Who has access: Anyone).
 */

// Leave empty for your main calendar, or paste a calendar ID.
var CALENDAR_ID = '';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);

    // Only bookings become events; a test just proves the link works.
    if (event.event !== 'appointment.booked') {
      return reply({ ok: true, skipped: event.event });
    }

    var d = event.data;
    var start = parseLocal(d.starts_at_local);
    var end = new Date(start.getTime() + (d.duration_minutes || 30) * 60000);
    var calendar = CALENDAR_ID ? CalendarApp.getCalendarById(CALENDAR_ID) : CalendarApp.getDefaultCalendar();

    var options = {
      description: 'Booked on ' + event.profile.name + "'s card.\n" +
        (d.email ? 'Email: ' + d.email + '\n' : '') + (d.phone ? 'Phone: ' + d.phone : ''),
    };
    if (d.email) {
      options.guests = d.email;
      options.sendInvites = true;
    }

    calendar.createEvent('Appointment with ' + (d.name || 'a visitor'), start, end, options);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

// "2026-12-24T14:30:00" as a time in this script's time zone.
function parseLocal(value) {
  var p = value.split(/[-T:]/).map(Number);
  return new Date(p[0], p[1] - 1, p[2], p[3], p[4]);
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
