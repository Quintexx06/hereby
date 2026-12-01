# Demo opens: does a prospect look at its demo?

**Roadmap:** 0.5 (pitch venues). **Asked by:** the founder, 2026-12-01, before
the next batch of ~30 pitch mails: about 12 venues were mailed in Oct/Nov
without a reply, and we can't tell whether anyone even looked.

## Problem

Each prospect venue gets its own signed demo link (`venues.demo`, 90 days) in
the pitch mail. We don't know whether it was opened, so we can't learn which
mails, lines or houses work, or when a follow-up call makes sense.

## Users

The team in «Partner» (`/admin/partner`). The venue itself never sees any of
this.

## Scope

- Per partner: first opened, last opened, number of opens, and whether the
  visitor sent a reply in the demo («Jetzt antworten» → reply form → send).
- Each row in `/admin/partner` says «Demo noch nicht geöffnet» or
  «Demo 3× geöffnet · zuletzt 2. Dezember, 14:05», plus «Antwort
  ausprobiert». A line above the list counts how many demos were opened and
  can put the opened ones first.
- The links already in mails keep working; nothing about them changes.

**Non-goals:** per-mail or per-batch attribution, open pixels, IP addresses,
devices, locations, a timeline of every visit.

## How an open is counted

A **link scanner** (Microsoft Safe Links, Proofpoint, Mimecast, Barracuda,
Outlook's existence check) fetches the mailed link with GET or HEAD the
moment the mail arrives. Counting on the server would count those. So:

1. The demo page renders as today. For anyone but a signed-in admin its
   `demo` prop carries a **signed beacon URL** (`venues.demo.seen`, same
   expiry as the mailed link).
2. In the browser, once the page has been **visible for 2 s**, the demo
   banner POSTs to that URL once. Scanners rarely run JavaScript, and those
   that do rarely keep a visible page open.
3. The server ignores the beacon when the signature is invalid or expired
   (403), the visitor is a signed-in admin, or the user agent is empty or a
   known bot/headless/scanner/HTTP library.
4. **One open per browser session:** the first beacon in a session counts
   (`demo_opens + 1`); later ones in the same session (switching templates,
   coming back from the reply form) only move «zuletzt».
5. A demo reply (PUT `venues.demo.reply.update`, which scanners never send)
   sets `demo_replied_at`, again not for admins.

No server-view fallback for now: if the beacon turns out unreliable we add it
later.

## Plain links from pitch mails («?von=»)

Added the same evening: the December batch links to `hereby.ch/?von=<ref>`
(one ref per venue) instead of a demo. Any page that opens with a `von`
matching `[a-z0-9-]{2,60}` waits for the same two visible seconds, POSTs to
`/besuch?von=<ref>` (`visits.store`, CSRF, throttled) and then drops `von`
from the address bar (`history.replaceState`) so it doesn't travel on when
shared. Same noise rules, one browser session per ref. Table `link_visits`
(`ref` unique, `opens`, `first_opened_at`, `last_opened_at`), seeded with
the 30 refs of 2026-12-01 so the team sees «X von 30 Links geöffnet» and
which are still unopened; a ref we didn't expect is still noted.

## Data model

`partners`: `demo_opens` (unsigned int, 0), `demo_first_opened_at`,
`demo_last_opened_at`, `demo_replied_at` (nullable timestamps). Hidden from
serialisation like `pitch_note`; written without touching `updated_at`. No IP,
no user agent, no person.

## Privacy

The prospect paragraph in the privacy policy gains one sentence: we see
whether, when and how often the example site was opened, without IP address
or personal details. Deleting a prospect deletes this with it.

## Edge cases

- Signed-in admin opens «Demo ansehen»: no beacon in the props, and a beacon
  sent anyway is ignored.
- Expired link: 403 on the page and the beacon; nothing recorded.
- Photographer or planner slug: 404, nothing recorded.
- Two people at one venue: two sessions, two opens.

## Acceptance

- Feature tests: a beacon from a browser records first/last/count; the same
  session counts once; admin, bots and HEAD/GET scanners record nothing; an
  invalid or expired signature records nothing; a demo reply sets
  `demo_replied_at`; the admin page carries `demo_seen` per partner.
- `/admin/partner` shows the line per row and the count above the list.
- `composer ci:check` green.
