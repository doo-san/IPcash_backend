# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

This repository serves the IPCash public marketing site (Laravel Blade, `resources/views/site`), the API and the staff back-office. The product truth below is shared with the Flutter app (`ip_cash/PRODUCT.md`); the site is a Persuade surface whose job is to explain IPCash honestly while the service is not yet open to the public.

## Public site commitments

- The site never implies availability, licensing, partnerships, customers, ratings or awards. The service status (published by INTERPREST SARL, candidate to the BCEAO Financial Innovation Lab, not yet open to the public) is stated in the FAQ and on the legal notice; the owner removed the site-wide status bar and the hero and footer status lines on 2 December 2026.
- Store badges stay non-clickable "Bientôt" until real store links exist; services that depend on an unsigned partner carry a "Bientôt" mark.
- Owner's design rules: no purple or blue-violet gradients, no pill-shaped buttons, no fake reviews or invented metrics, concrete hero copy, SVG icons (never emoji), no em or en dashes in copy, no exaggerated scroll animation, no "made with AI" tag, no AI-generated photos, a real privacy policy page.
- Visual reference chosen by the owner (December 2026): the structure and restraint of Revolut's marketing site (large centred grotesk headings, full-bleed alternating sections, product UI as the hero material, segmented controls under visuals), adapted to IPCash's green identity, without Revolut's logo, photos, copy or exact trade dress.

## Users

Primary: individuals in Senegal who already use mobile money (Wave, Orange Money, Mixx by Yas) and juggle several apps and accounts to move, pay and keep their money. They use IPCash on their phone, often on the move, sometimes on modest devices and connections, and need to know at every moment where their money is and whether an operation went through.

Secondary audiences named in the product documents: under-banked people opening a first digital account, and the diaspora sending money home or holding foreign currency. Not the launch priority.

## Product Purpose

IPCash (INTERPREST SARL) is a mobile financial app for the UEMOA zone, Senegal first. One account gathers the everyday money jobs that are scattered today: deposit and withdraw through mobile money, send to other users, pay, save in pockets, hold a virtual prepaid card, convert into foreign currency, buy airtime, insure a car or motorbike, buy an eSIM.

Success means users stop switching between operator apps for routine operations, and trust the app's account of their money.

## Positioning

- **A bridge between operators:** one account that moves money between Wave, Orange Money, Mixx, cards and banks (XChange), where each operator app only serves its own network.
- **More than a wallet:** savings pockets, virtual card, car and motorbike insurance with a QR attestation, eSIM, foreign-currency sub-accounts in the same app.
- **Trust by construction:** an operation is never shown as successful before the server confirms it, a timeout is never presented as a failure, fees and the amount received are shown before validation.
- **Diaspora and currencies:** foreign-currency sub-accounts and international transfers (CashChange), subject to the regulatory framework.

## Operating Context

- Regulatory: the app is a candidate to the BCEAO Financial Innovation Lab (LIF-BCEAO). INTERPREST SARL is not licensed; no partnership with a financial institution is established yet. Payment services cannot be offered to the public outside the LIF or a licensed partner.
- Identity verification (KYC) is mandatory before any money movement: ID document front/back and selfie, reviewed manually by staff in the back-office.
- Sign-up by phone number and one-time code; a 6-digit PIN confirms sensitive operations; biometrics can unlock the app.
- A staff back-office (Filament, in `ipcash_backend`) validates KYC files and insurance contracts and handles pending operations.
- Development runs on fake data (`Env.useFakeData`) with simulated latency; third-party integrations not yet built return an explicit "integration pending" error.

## Capabilities and Constraints

- Currency: XOF (franc CFA), zero decimals. Amounts are integers in the `Money` type; the only exception is foreign-currency sub-accounts (`ForeignBalance`), still in integer minor units.
- Every money-moving request carries an idempotency key; three operation states: pending, confirmed, failed.
- All displayed text goes through l10n: French (default) and English; Wolof considered for a later phase.
- Never log PAN, CVV, PIN, tokens or ID numbers; secrets only in secure storage.
- Integrations not live: Wave and Orange Money server code exists but is not validated in production; Mixx, Visa/Mastercard, Revolut, PayPal, banks, bills, merchants and airtime providers are not integrated. No card issuer is integrated; the ephemeral card shows deliberately invalid demo numbers.
- Account limits: three tiers, each with two separate caps set in the back-office: the balance held (account, pockets, cards, foreign sub-accounts converted to XOF), 200 000, 2 000 000 and 4 000 000 XOF by default and never above the BCEAO legal ceiling of 4 000 000 XOF per identified client (Instruction n° 020, since 2 November 2026); and the calendar-month volume of operations, 200 000, 2 000 000 and 10 000 000 XOF by default and never above the legal 15 000 000 XOF of monthly top-ups. New accounts start at tier 1; the client requests the next tier in the app and a super_admin grants it in the back-office.
- Undecided: insurance model (distribution for a licensed insurer or intermediation under a CIMA licence); production hosting and data location.

## Brand Commitments

- Name: IPCash (also written IPCASH in older documents). Carrier company: INTERPREST SARL.
- Service names used in the app: IPchange (hub), XChange (operator-to-operator exchange), CashChange (foreign-currency sub-accounts).
- Voice in errors: say what happened and what the user can do next; never a raw technical code.

## Evidence on Hand

- Real partner and operator logos in `assets/logos/`, bank logos in `assets/bank/`, service icons in `assets/icone/`.
- Regulatory dossier documents (presentation, technical file, security and compliance) prepared for the LIF-BCEAO.
- No real users, testimonials, usage metrics or partnerships exist yet. Future work must not invent them.

## Product Principles

1. **Money truth first.** The screen never claims more than the server confirmed; pending is a first-class state, not an error.
2. **One place for everyday money.** Routine operations should not require leaving IPCash for an operator app.
3. **Show the cost before the commitment.** Fees, exchange rates and the amount received are visible before the user confirms.
4. **Honest about what is not ready.** A service that depends on an unintegrated partner says so plainly instead of simulating success.
5. **Security without friction for the routine.** Strong checks (KYC, PIN) at the moments that move money; the rest stays quick.

## Accessibility & Inclusion

- Touch targets at least 48 dp; WCAG AA contrast minimum; layouts must hold with text enlarged up to 200 %.
- Debit and credit never rely on red/green alone: always a sign (− / +) and an icon, for colour-blind users.
- Empty states invite an action rather than saying "no data".
- Users may be on modest phones and slow connections: loading, pending and offline states must stay readable.
