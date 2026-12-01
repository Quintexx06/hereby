# Plan: demo opens

Spec: [2026-12-01-demo-opens-design](../specs/2026-12-01-demo-opens-design.md).

1. **Migration** `add_demo_opens_to_partners_table`: `demo_opens`,
   `demo_first_opened_at`, `demo_last_opened_at`, `demo_replied_at`. Casts
   and `#[Hidden]` on `Partner`.
2. **Tests first** (`tests/Feature/Partners/DemoOpensTest.php`): beacon
   records; same session once, new session again; admin, empty/bot UA, GET
   and HEAD of the demo record nothing; invalid/expired signature 403 and
   nothing; non-venue 404; demo reply sets `demo_replied_at` (not for
   admins); demo props carry `demo.seen` for visitors, `null` for admins;
   admin index carries `demo_seen`.
3. **`App\Support\DemoVisitor`**: `isNoise(Request)`: signed-in admin, empty
   or bot user agent.
4. **`App\Actions\Partners\RecordDemoVisit`**: `opened()` (once per
   session, moves «zuletzt»), `replied()`. Writes through the base query so
   `updated_at` stays.
5. **Route + controller** `POST demo/{partner:slug}/gesehen`
   (`venues.demo.seen`, signed, throttled, noindex) →
   `VenueDemoSeenController` → 204. `VenueDemoLinks::for()` adds `seen`;
   `VenueDemoController` passes `demo.seen` unless admin;
   `VenueDemoReplyController::update` calls `replied()`.
6. **Front end**: `useDemoSeen(url)` composable (visible 2 s, one POST with
   the XSRF header, errors ignored), called from `PreviewBanner`.
   `InvitationDemo.seen`.
7. **Admin**: `demo_seen` in `PartnersController::index`; `AdminPartner`
   type; `PartnerDemoSeen.vue` line in `PartnerRow`; count and «Geöffnete
   zuerst» toggle in `Partners.vue`; copy in `content/partners.ts`.
8. Privacy sentence in `content/legal.ts`; roadmap log line.
9. `composer ci:check`, rebase on `origin/main`, push.
