/**
 * Tawasul → Google Contacts
 * Saves everyone who sends an enquiry or books an appointment as a
 * contact, with a note saying where they came from.
 *
 * Needs the People advanced service: in the editor, click + next to
 * "Services", choose "People API", and Add.
 * Then Deploy → New deployment → Web app (Execute as: Me, Who has access:
 * Anyone).
 */

function doPost(e) {
  try {
    var event = JSON.parse(e.postData.contents);
    var d = event.data || {};

    if ((event.event !== 'inquiry.received' && event.event !== 'appointment.booked') || !d.email) {
      return reply({ ok: true, skipped: event.event });
    }

    var source = event.event === 'appointment.booked'
      ? 'Booked ' + d.date + ' ' + d.time
      : 'Sent an enquiry';

    var person = {
      names: [{ unstructuredName: d.name || d.email }],
      emailAddresses: [{ value: d.email }],
      biographies: [{ value: source + ' on ' + event.profile.name + "'s Tawasul card." }],
    };
    if (d.phone) person.phoneNumbers = [{ value: d.phone }];

    People.People.createContact(person);

    return reply({ ok: true });
  } catch (error) {
    return reply({ ok: false, error: String(error) });
  }
}

function reply(result) {
  return ContentService.createTextOutput(JSON.stringify(result))
    .setMimeType(ContentService.MimeType.JSON);
}
