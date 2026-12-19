/**
 * Tawasul → Google Meet
 * Turns every booking on your card into a calendar event with a Google
 * Meet link, and emails the invitation (with the link) to the visitor.
 *
 * Needs the Calendar advanced service: in the editor, click + next to
 * "Services", choose "Google Calendar API", and Add.
 * Then Deploy → New deployment → Web app (Execute as: Me, Who has access:
 * Anyone).
 */

var CALENDAR_ID = 'primary';

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);

    if (event.event !== 'appointment.booked') {
      return reply({ ok: true, skipped: event.event });
    }

    var d = event.data;
    var zone = Session.getScriptTimeZone();
    var start = parseLocal(d.starts_at_local);
    var end = new Date(start.getTime() + (d.duration_minutes || 30) * 60000);

    var resource = {
      summary: 'Meeting with ' + (d.name || 'a visitor'),
      description: 'Booked on ' + event.profile.name + "'s card." + (d.phone ? '\nPhone: ' + d.phone : ''),
      start: { dateTime: rfc3339(start, zone), timeZone: zone },
      end: { dateTime: rfc3339(end, zone), timeZone: zone },
      attendees: d.email ? [{ email: d.email }] : [],
      conferenceData: {
        createRequest: {
          requestId: Utilities.getUuid(),
          conferenceSolutionKey: { type: 'hangoutsMeet' },
        },
      },
    };

    var created = Calendar.Events.insert(resource, CALENDAR_ID, {
      conferenceDataVersion: 1,
      sendUpdates: d.email ? 'all' : 'none',
    });

    return reply({ ok: true, meet: created.hangoutLink || null });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function parseLocal(value) {
  var p = value.split(/[-T:]/).map(Number);
  return new Date(p[0], p[1] - 1, p[2], p[3], p[4]);
}

function rfc3339(date, zone) {
  return Utilities.formatDate(date, zone, "yyyy-MM-dd'T'HH:mm:ssXXX");
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
