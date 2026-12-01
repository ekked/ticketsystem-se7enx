# Projects of tickets (1.3)

A ticket can belong to a **project**: a board, a product, a customer engagement. ticketsystem does not keep a list of
projects. Another extension that knows them (a project board, a portal) tells ticketsystem through a **project
resolver**, and ticketsystem then

- numbers the tickets of a project with the project's own prefix and counter (EXP-1, EXP-2 ... or EXP-2026-00001),
- lets the users the resolver names read, reply to and open the tickets of that project (the policy limitation
  Scope **Project**),
- keeps everything else as it is: tickets stay below the opener's user node in the Users section, every post is
  mailed to the followers, notes stay internal, staff (Scope All) see every ticket.

Without a resolver there are no projects: every ticket has the project key `''`, numbers come from
`[NumberSettings]`, and Scope Project reaches nothing.

## The resolver

A class that implements `ticketsystemProjectResolver`, named in `ticketsystem.ini`:

```ini
[ProjectSettings]
Resolvers[]=myProjectResolver
```

| Method | Answers |
|---|---|
| `projectKeysFor( $userId, $function )` | the project keys whose tickets the user may use with `read`, `reply` or `create` |
| `numberingFor( $projectKey )` | `array( 'prefix' => 'EXP', 'format' => '%prefix-%seq', 'digits' => 1 )`, or null for an unknown project |

`ticketsystemProject` merges the answers of every resolver. A project key is lower case: a letter, then letters,
digits, `_`, `.`, `:` or `-`, at most 32 characters; anything else is dropped. A format always has `%seq` (else
`%prefix-%seq` is used); without `%year` the project has one counter for all years (year 0 in
`ticketsystem_counter`), with `%year` one per year, as the site's numbers.

## Opening a ticket in a project

`ticketsystemService::open()` and `openFor()` take `project_key`. The opener (for `openFor()`, the staff member)
must be granted `create` in that project by a resolver, and a resolver must know its numbering; otherwise the
ticket is refused ("You cannot open tickets in this project." / "This project cannot take tickets right now.").
The project is kept in `ticketsystem_ticket.project_key`; it does not change afterwards.

## Scope Project

The limitation Scope of `ticketsystem/read` and `ticketsystem/reply` has the value 4, **Project**. A user whose
policy has it reaches the tickets of the projects `projectKeysFor( $userId, 'read' )` (or `'reply'`) returns, in
addition to what Own or Account give. It is not a step of the Own < Account < All scale: a policy with only Project
reaches no other ticket. (Before 1.3 an unknown value above 3 counted as All; 1.3 counts only 1, 2 and 3 on the scale,
so a role can never get All by a value it was not given.)

The lists, the search, the reports and the ticket views read the same rule
(`ticketsystemAccess::listConditions()`, `canRead()`, `canReply()`).

## Numbers

| Where | Accepts |
|---|---|
| `ticketsystem/view/<number>`, the desk's ticket lookup | `7X-2026-00042` and `EXP-123` |
| The search box | `7X-2026-00042` exactly; `EXP-123` as the number or as words of a subject |
| Reply by e-mail references | both forms |
| A number in the subject of a reply mail (without a reference) | the site's prefix only |

## Upgrade

Run `bin/php/install.php`: it adds `ticketsystem_ticket.project_key` (default `''`) and its index
`ticketsystem_ticket_project` on every database. Existing tickets keep the project `''`.
