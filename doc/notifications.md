# Notification preferences

Every user can choose which ticket mails they get and when. Sites set the defaults per role in `[NotificationSettings]`
and `[NotificationProfile_<name>]` ([settings.md](settings.md)). A user who never chose gets the default of their
role, so a change of the default reaches everybody who did not choose.

## What you can choose

- **Ticket mails**: all tickets you follow, only tickets you are involved in (you opened it, it is assigned to you, or
  you wrote a post in it), or none.
- **Delivery**: each mail at once, a digest every hour, or a digest once a day.
- **Assignment notices** (staff): on or off; with a digest delivery an assignment notice is queued like a ticket mail.
- **SLA alerts** (staff): all alerts, or breaches only.

"Reset to default" removes your choice; you get the mails of the default again.

## Defaults per role

`RoleProfiles[]` maps a role name to a profile; the first listed role a user has decides. Without a listed role,
staff get `StaffProfile` and everybody else `CustomerProfile`. A profile with a missing or invalid value falls back to
the built-in default (all tickets, at once, assignment notices on, all SLA alerts) key by key. With
`Preferences=disabled` there is no page and everybody gets the built-in default.

## Mails that always arrive

- Replies to a ticket you opened as a customer arrive as a single mail at once, whatever you chose; support waits for
  your answer. Only the person who opened the ticket is covered, not colleagues of the same account. To stop the mails
  of a ticket, stop following it.
- SLA breaches and manual escalations reach the staff they are addressed to at once, whatever they chose.
- Fixed addresses of the site (`StaffRecipients[]`, `AlertRecipients[]`) are not affected.

## Digest

A digest is one mail per user, listing the tickets with their number, subject, status and a link, and under each the
posts (author, time, text cut at `DigestMaxChars` with a note) and assignments ("Assigned to you") that were waiting.
It is not part of a conversation: it carries no ticket reference, so answering it adds no post to any ticket (the mail
says so), and it links to the notification page. It goes to the user only, never to a CC address.

## CC addresses

To be described with the CC unsubscribe.
