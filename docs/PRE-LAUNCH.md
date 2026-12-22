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
- [ ] Private dining photo replaced. It is a stock photo of two people
      cooking (used on the Private dining page header and its homepage panel);
      swap it for a real photo, or a food-only one, before launch.
- [ ] Budget bands: set real bands in Admin → Settings if you want to ask
      about budget. While none are set, the question is hidden on the live
      site.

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
      and allergy information…") and how long booking details are kept.
- [ ] Information officer registered with the Information Regulator.

## No draft text on the live site (*auto*)

- [ ] No `[PLACEHOLDER]`, "Draft" badge or `data-placeholder` on any public
      page as production would show it (`?as=live` locally).

## Email

- [ ] An email provider is connected and tested before any page tells
      guests to "check your email". Until then, the confirmation page shows
      only the reference number and a tracking link.
- [ ] Until a provider is connected, the site sends no guest emails at all
      (the default "log" mailer would copy each email, with the guest's
      contact details and allergies, into the hosting logs). The live site
      today still runs the old code, which sends through "log" whenever
      MAIL_MAILER is not set on Railway: check
      the Railway logs for booking emails already written there, and decide
      whether to clear them.

## Production safety

- [ ] Production database backed up, and the rollback plan read, before
      deploying.
- [ ] Photo upload survives a redeploy (tested only with permission).
