# Pre-launch checklist

Work through this before the redesign goes live. An automated check
(`php artisan olami:prelaunch`, added in a later stage) will cover the items
marked *auto*.

## Content the client must confirm

- [ ] Client has confirmed the homepage copy, especially the words
      "vetted" and "across South Africa".
- [ ] Client has approved each "Who it suits" text (Admin → Services → tick
      "Approved"). Unapproved texts stay hidden on the live site.
- [ ] Client has confirmed the experience names: Private dining, Villa
      residencies, Private chef placement, Celebrations, Corporate and private
      events, Holiday culinary experiences, Bespoke catering, Culinary teams
      for larger events.
- [ ] Draft dishes, FAQs and sample menus are approved, or left as drafts
      (drafts never show on the live site).

## Legal

- [ ] Privacy notice reviewed by a qualified adviser against POPIA, every
      [PLACEHOLDER] filled in, then `privacy_approved` set to `true` in
      `config/olami.php`. Until then /privacy is a 404 on the live site.
- [ ] Information officer registered with the Information Regulator.

## No draft text on the live site (*auto*)

- [ ] No `[PLACEHOLDER]`, "Draft" badge or `data-placeholder` on any public
      page as production would show it (`?as=live` locally).

## Email

- [ ] An email provider is connected and tested before any page tells
      guests to "check your email". Until then, the confirmation page shows
      only the reference number and a tracking link.

## Production safety

- [ ] Production database backed up, and the rollback plan read, before
      deploying.
- [ ] Photo upload survives a redeploy (tested only with permission).
