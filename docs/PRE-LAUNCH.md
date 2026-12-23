# Pre-launch checklist

Work through this before the redesign goes live. An automated check
(`php artisan olami:prelaunch`, added in a later stage) will cover the items
marked *auto*.

## Content the client must confirm

- [ ] Client has confirmed the homepage copy, especially the words
      "vetted" and "across South Africa".
- [ ] Client has approved each "Who it suits" text (Admin → Experiences →
      Edit → "Approve"). All eight are unapproved and hidden today.
- [ ] Client has confirmed the experience names: Private dining, Villa
      residencies, Private chef placement, Celebrations, Corporate and private
      events, Holiday culinary experiences, Bespoke catering, Culinary teams
      for larger events.
- [ ] Draft dishes, FAQs and sample menus are approved, or left as drafts
      (drafts never show on the live site).
- [ ] Private dining photo replaced. It is a stock photo of two people
      cooking (used on the Private dining page header and its homepage panel);
      swap it for a real photo, or a food-only one, before launch.
- [ ] Budget bands: write real bands in Admin → Settings and approve them if
      you want to ask about budget. Until they are approved the question is
      hidden on the live site.
- [ ] Real chefs added in Admin → Chefs (with their agreement) and approved.
- [ ] Real event photos uploaded in Admin → Gallery, with the consent box
      ticked for each, and approved. Stock photos never go in the gallery.
- [ ] Contact details in Admin → Homepage and contact: real email, phone and
      WhatsApp number. Anything still a placeholder is hidden on the live site.
      On 22/12/2026 production has none set (email, phone, WhatsApp, Instagram
      and LinkedIn are all blank), so guests can only use the booking and
      contact forms, which are stored and shown in admin. Decide the domain
      first: the admin account uses olamichef.co.za, and a local test copy had
      olamichefcollective.co.za. Neither is confirmed, and neither appears on
      the live site.
- [ ] Until email is connected, nobody is told about a new booking or enquiry:
      check Admin → Bookings and Enquiries daily (the dashboard shows the new count).

## Legal (launch blockers)

- [ ] **Blocker:** an approved privacy notice. The booking form collects
      contact details, dietary preferences and allergies (allergies can be
      health information under POPIA), so the site must not launch without
      it. Steps: a qualified adviser reviews /privacy against POPIA, every
      [PLACEHOLDER] is filled in, then `privacy_approved` is set to `true` in
      `config/olami.php`. Until then /privacy is a 404 on the live site and
      the consent box on the booking form has no link to follow.
- [ ] The adviser also approves the booking consent wording (step 4, "I agree
      that Olami Chef Collective may use these details, including any dietary
      and allergy information, to reply to my enquiry and plan your booking")
      and how long booking details are kept. Until the notice is approved the
      wording does not mention it.
- [ ] Decide how long bookings are kept, then use Admin → booking → Anonymise
      (or Delete) for older ones.
- [ ] Information officer registered with the Information Regulator.

## No draft text on the live site (*auto*)

- [x] No `[PLACEHOLDER]`, "Draft" badge or `data-placeholder` on any public
      page as production would show it (`?as=live` locally).

## Email

- [ ] An email provider is connected and tested before any page tells
      guests to "check your email". Until then, the confirmation page shows
      only the reference number and a tracking link.
- [x] Until a provider is connected, the site sends no emails at all
      (MAIL_MAILER is "array" on Railway, treated as "no provider"). Admin
      shows "Email is off" and a plain Save button.
- [ ] Before MAIL_MAILER was set to "array", the old code may have written
      booking emails (with guests' details) into the Railway logs: check them
      and decide whether to clear them.
- [x] Logs: guest emails and phone numbers are removed from every log line,
      and database errors never include the values being saved.
- [x] Web server logs: the project `Caddyfile` logs warnings and errors only
      (Railpack's default logged every request at DEBUG). Admin search, CSV
      export and Track send guest details by POST only, so they are never in
      an address, which server error logs and Railway's HTTP logs record.
      Railway's HTTP logs keep the path only. Debug lines written before
      22/12/2026 20:00 UTC stay in Railway until its log retention removes them.
- [x] Logging out of admin clears a saved booking search; it also clears
      itself when the session ends.

## Production safety

- [x] Production database backed up and checked, and the rollback plan read,
      before deploying (docs/DEPLOY.md).
- [x] Photo upload survives a redeploy (tested 22-23/12/2026 with permission: a draft test photo kept the same bytes across two redeploys, then was deleted).
- [ ] Owner sets their own admin password (Settings → Change your password,
      or `php artisan admin:set-password`). Keep the `ADMIN_PASSWORD`
      variable and the `admin:reset-owner-password` part of Railway's
      pre-deploy command while a rollback to the old code is still possible
      (the old code needs both). Later, remove that part of the command
      first, then delete the variable.
- [x] Remove any admin account that looks like a test (Admin → Settings lists them). On 23/12/2026 there is one account, owner@olamichef.co.za.
