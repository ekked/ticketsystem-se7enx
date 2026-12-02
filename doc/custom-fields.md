# Custom fields

A custom field is an extra entry on a ticket that the help desk defines itself: an order number, a contract date, a
product, a flag. The definition says what kind of value it takes, which queues it applies to and who may see it; the
value belongs to one ticket.

## The types

| Type | Input | Stored and shown as |
|---|---|---|
| Text (one line) | one line, at most 255 characters (the field's maximum length if smaller) | the text |
| Text (several lines) | line breaks kept, at most 5000 characters by default (`[FieldSettings] TextareaMaxLength`) | the text |
| Number | `-12`, `3.5` or `3,5`; at most the field's decimal places (0 to 4); within its minimum and maximum | `12.50` with the decimal places |
| Date | `YYYY-MM-DD`, a real calendar date | the same |
| Choice | one of the field's choices | the choice's label |
| Multiple choice | any of the field's choices | the labels, separated by commas |
| Staff member | a member of the support staff | the name |
| Checkbox | yes or no | yes or no |

An empty entry stores nothing. A checkbox shown on a form always stores yes or no, so "no" can be told from "never
asked". A required checkbox must be ticked.

## Queues

A field applies to the queues ticked on its form; with none ticked it applies to every queue. Queues that are no longer
in `[TicketSettings] Categories` are dropped when the field is saved. If queues were chosen but none of them exists
any more, the field applies to no queue and the list shows "no queue" until someone changes it.

Values are kept when a ticket changes queue; a ticket shows only the fields of its current queue, so moving it back
shows the old value again.

## Flags

- **Required**: the form that shows the field does not accept an empty entry.
- **For staff only**: customers neither see the field nor set it; staff do.
- **Searchable**: the field can be used as a filter in the staff search and the lists.
- **Retired**: the field is hidden everywhere; its values are kept. Restoring brings it back.

## Managing the fields

Open **Custom fields** in the left menu of the TicketSystem tab (or the tab of that name on the help desk settings).
The list shows each field's name, identifier, type, queues, flags and the number of tickets that carry a value; with
`(queue)/<category>` (the filter on top) it shows one queue's fields.

- **New field** and **Change** open the form. The identifier (a to z, digits and `_`, starting with a letter, at most 29
  characters) names the field in filters and exports and cannot be changed afterwards.
- Choices are written one per line as `key=Label`; a line without `=` gets a key made from its label. Keys use a to z,
  digits and `_`.
- While tickets carry values, the type cannot be changed and no choice can be removed.
- **Delete** removes a field without values; a field with values is retired instead.

Every form carries a form token. A form sent without a valid token saves nothing and asks to be sent again.

## The policy

| Function | Grants |
|---|---|
| `ticketsystem/manage` | looking at the list and the forms |
| `ticketsystem/fields` | saving, retiring, restoring and deleting fields |

The role "Ticket Support" does not get `ticketsystem/fields` by default; give it to the roles that should define
fields. Without it the page is read only and every change is refused.
