# Status transitions per role

By default every status change follows the rules of the status set ([statuses.md](statuses.md)): a person who may reply
marks a ticket solved or reopens a solved one, staff set any of the set's staff choices. A transition table narrows this
per role and per queue: it says which status may follow which, and for whom.

## The table

The table `ticketsystem_transition` has one row per allowed change:

| Column | Meaning |
|---|---|
| `role_id` | the role the row is for |
| `queue` | the queue (ticket category) the row applies to, or `*` for every queue |
| `from_status` | the ticket's current status, or `*` for any status |
| `to_status` | the status the ticket may get |

The table is created by `bin/php/install.php` and starts empty ([upgrade.md](upgrade.md)). The table
`ticketsystem_field_rule` is created by the same run; it does not take part in status changes.

## Governed queues

A queue is **governed** when any row names it, or names `*`. In a governed queue a person may make a chosen status
change only when a row of one of their roles allows the pair of current and new status.

- A queue without any row, and no row for `*`, is not governed: today's rules apply, with the same messages and the same
  offered choices. An empty table changes nothing.
- A governed queue gives a role without rows nothing: it allows that role no chosen change there.
- A table that does not exist (the installer has not run yet) means no rules.

## What is governed

Chosen status changes, on every path the service offers:

- `changeStatus()` with the actions `set` (a status of the set), `resolve` and `reopen` (the set's solved and reopen
  statuses). The usual gates stay: `resolve` and `reopen` need the right to reply to the ticket, `set` needs staff
  rights or the right to reply. The table then decides which pairs are allowed.
- A staff reply with a chosen status.
- A canned reply whose `set_status` is used as the chosen status.

A refused change leaves the ticket unchanged, records nothing in its history and tells the person which change is not
allowed. A refused reply posts nothing, sends no mail and keeps the draft in the form.

## What is not governed

- **Automatic statuses**: the status of a new ticket, of a customer's post (including a customer's reply by e-mail on a
  solved ticket, which reopens it), of a staff reply without a chosen status, the closing of solved tickets by the
  auto-close job, closing the source ticket of a merge, escalation, automatic assignment, imported statuses and a status written in the content editor of the
  ticket object.
- **The current status**: keeping it is not a change and is always allowed.
- **A reply's own status**: staff can always choose the status the set gives a staff reply (`StaffReply`) with a reply.
- **A status outside the staff choices**: if the table allows a status that is not in the set's `StaffChoices[]` and
  staff choose it with a reply, the status is not set; the post gets the `StaffReply` status, silently, as it does
  without a table. The table narrows what is allowed; it does not widen the staff choices of a reply.

## Reading the rows: failure and caching

The rows of a queue (and of `*`) are read once per request by the facade `ticketsystemRules`. If a table is missing,
there are no rules. If a table cannot be read, chosen changes are refused with the message "The help desk rules could not
be read; nothing was changed." (fail-closed); automatic statuses still work.

## Which rows apply

- **Specific beats general, per role.** For a role that has rows naming the queue, those rows replace that role's `*`
  rows on tickets of that queue, even when none of them matches the current status. A role with rows only for `*`
  keeps them in every queue.
- **Roles add up.** A person's allowed changes are the union over all their roles, directly and through groups.
- **Wildcards.** `*` in `queue` means every queue; `*` in `from_status` means any current status. `to_status` is always a
  status.
- **Stale rows are ignored.** A row that names a status the status set does not have (for example after switching the
  set) allows nothing. It still counts as a rule for its queue, so a governed queue stays governed.

## Reading the result: the service

The service of a signed-in person exposes the decisions, so a view or another package does not need to repeat them:

- `statusChoices( $ticket )` returns the changes the person may choose now, as arrays of `id`, `label` and `action`
  (`set`, `resolve` or `reopen`). Without a table it equals today's offer; in a governed queue it lists the allowed
  targets in the order of the set, never the current status. It is empty when the person cannot read the ticket or the
  rules cannot be read.
- `mayChangeStatus( $ticket, $action, $status )` tells whether one change would be accepted now.
- `changeStatus( $ticket, $action, $status )` makes the change. Its result is an array with `ok`, `message` and
  `errors`; a refusal has `ok` false, the reason in `message` and, for a table refusal, in `errors['status']` (also when the table cannot be read).

A request for a change that is not among these choices is refused by the service, whatever form it came from.

## What this feature does not evaluate

Who holds which role is not decided here. The roles come from the kernel as they are, for the signed-in person directly
and through their groups; assigning roles, and which role a customer or an agent should have, stays with the kernel's
role administration ([permissions.md](permissions.md)).
