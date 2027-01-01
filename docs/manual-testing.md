# Manual testing: web and iOS

Covers the work of 31 December 2026 and 1 January 2027 (releases v2026.12.31.1 to .5, plus SCI-153, 155, 156 and 157).

## Where to test

| Tag | Meaning |
| --- | --- |
| **[Staging]** | Test on https://dev.actkind.online only. It creates, hides, closes or deletes data. |
| **[Both]** | Test fully on staging, then repeat as a quick check on https://actkind.online. Each has one box per environment. |
| **[Production]** | Only meaningful on production. |

What each environment was running on 1 January 2027:

| Work | Staging | Production |
| --- | --- | --- |
| Releases v2026.12.31.1 to .5 | Yes | Yes |
| Report API, blocking, account deletion (SCI-153, 155, 156) | Yes | Yes, but see below |
| Rejoin blocking (SCI-157, PR #59) | Yes | No, waits for merge and a release |

- [ ] **[Production]** No GitHub release includes SCI-153, 155 or 156, yet production answers on their routes. It was probably redeployed from `main` when `MODERATION_BLOCKLIST_KEY` was added. Confirm in Laravel Cloud which commit is deployed and whether push-to-deploy is off.

Use throwaway accounts on production, and tidy up afterwards. Reports on production email the real moderators.

## Test accounts

Create them with the command below (SCI-173). It prompts for two base email addresses and a common password:

```bash
php artisan test-accounts:create
```

Where prompts are not available, such as the Laravel Cloud command runner, pass `--email`, `--blocked-email`, `--password` and `--force`.

- The two base addresses must be different mailboxes. Each account gets a `+test-name` address on one of them.
- Ordinary mailbox: `admin`, `moderator`, `member1` to `member3` (automatic hiding needs three), `twofactor`, `delete`, `keep`.
- Blocked mailbox: `suspend`, `close`, `ban`. They count as one address on the blocklist, so run the ban tests one at a time and remove the entry in between.
- It also prints an unused invitation code, and the two-factor secret and recovery codes.
- Running it again resets the accounts.

When testing is finished, remove the accounts and everything they did, including accounts registered with their invitations:

```bash
php artisan test-accounts:remove
```

- **[Both]** Remove the test accounts when done
  - [ ] Staging
  - [ ] Production

## Environment setup

- **[Both]** Queue worker is running (moderation and account emails are queued)
  - [x] Staging
  - [ ] Production
- **[Both]** Mail is delivered
  - [x] Staging
  - [ ] Production
- **[Both]** `MODERATION_BLOCKLIST_KEY` is set (done on 1 January 2027; do not change it later, or old entries stop matching)
  - [x] Staging
  - [x] Production
- **[Both]** Scheduler is on in Laravel Cloud, so expired blocklist entries are pruned (on production, needed once SCI-157 ships)
  - [x] Staging
  - [ ] Production

## Web

### Smoke test after the dependency updates

- **[Both]** Home, act list, an act page, Terms, Privacy Policy and About load signed out
  - [x] Staging
  - [ ] Production
- **[Both]** Log in, dashboard, create an act, comment, appreciate, log out
  - [x] Staging
  - [ ] Production
- **[Both]** Admin panel loads at `/admin`
  - [x] Staging
  - [ ] Production
- **[Both]** Light and dark appearance still look right
  - [x] Staging
  - [ ] Production

### Registration and terms (SCI-151)

- [x] **[Staging]** Register with a valid invitation and the terms box ticked: account is created
- [x] **[Staging]** Register without ticking the box: refused with "Please accept the Terms of Service to create an account."
- [x] **[Staging]** Register with a used or made-up code: refused
- **[Both]** Terms and Privacy Policy links on the form open, and the wording reads correctly
  - [x] Staging
  - [ ] Production

### Reporting (SCI-144, 145, 146, 152)

- **[Both]** A member can report someone else's act and comment, choosing a reason, with optional details
  - [x] Staging
  - [ ] Production
- [x] **[Staging]** No report control on your own act or comment
- [x] **[Staging]** Reporting the same item twice shows a warning, not an error
- [x] **[Staging]** The 11th report within an hour is refused
- [x] **[Staging]** Reporter's name is not shown to the author or to other members
- [x] **[Staging]** Author gets no email or notification when reported
- **[Both]** First report on an item emails moderators and above. The email names nobody, quotes nothing, and its link opens the report
  - [x] Staging
  - [ ] Production

### Hiding and the report queue (SCI-147, 150)

- [ ] **[Staging]** Third report from a different member hides the item, and moderators get an "Urgent" email
- [ ] **[Staging]** A single report from a moderator hides it at once
- [ ] **[Staging]** Hidden item is gone from lists and its page for guests and members (guest pages may be cached for 5 minutes)
- [ ] **[Staging]** Author still sees it, with "Only you can see this", the reason and the appeal address
- [ ] **[Staging]** Flags list shows one row per item, open ones first; the Open/Reviewed filter works
- [ ] **[Staging]** Viewing a report shows the item, author, inviter, all reports on it and earlier reports about the member
- [ ] **[Staging]** Hide with a reason and internal note: reports are closed, and members never see the note
- [ ] **[Staging]** Dismiss, and Restore item: the item is visible again, and it takes three new reports to hide it again

### Suspending and closing accounts (SCI-149, 170)

- [x] **[Staging]** Suspend for 1 day: member gets an email and a notice with date, reason and appeal address
- [x] **[Staging]** Suspended member cannot create or edit acts or comments, or report
- [x] **[Staging]** Lift suspension restores posting
- [x] **[Staging]** A moderator can suspend but is not offered "Permanent" or "Close account"; staff cannot act on someone of equal or higher rank
- [x] **[Staging]** Close an account: member is signed out everywhere and cannot sign in, reset the password or register again
- [x] **[Staging]** "Also hide their acts and comments" hides them; Reopen brings back exactly those
- [x] **[Staging]** A reported, suspended or closed member cannot delete themselves (settings shows the email route), and an admin cannot delete them either

### Blocking (SCI-155)

- **[Both]** Block a member from their act or comment; a confirmation is asked for
  - [x] Staging
  - [ ] Production
- [x] **[Staging]** Their acts and comments disappear for the blocker, and their act pages do not open
- [x] **[Staging]** The blocked member cannot comment on or appreciate the blocker's acts, and is not told about the block
- [x] **[Staging]** Settings, Blocked members lists them; Unblock restores everything

### Deleting your own account (SCI-156)

- [x] **[Staging]** Delete with "Delete them with my account": account, acts, comments and appreciations are gone, and a confirmation email arrives
- [x] **[Staging]** Delete with "Keep them, without my name": posts remain as "Former member"; the old login fails
- [x] **[Staging]** Wrong password is refused
- **[Both]** Privacy Policy wording about deletion is correct
  - [x] Staging
  - [ ] Production

### Keeping banned members out (SCI-157, admin screens not yet seen in a browser)

- [x] **[Staging]** Close an account: an entry appears under Banned Emails with reason, inviter and expiry, and no address or name
- [x] **[Staging]** Searching the full address finds the entry; a partial address does not
- [x] **[Staging]** Registering with that address, a different capitalisation, or a `+tag` version says the email has already been taken
- [x] **[Staging]** No invitation email is sent to that address (the screen may still report success; note if it does)
- [x] **[Staging]** Delete a suspended member: their address is recorded. Delete a member with no record: it is not
- [x] **[Staging]** Reopen the account, or Remove the entry: the address can register again
- [x] **[Staging]** Only administrators can see and remove entries
- [x] **[Staging]** "Stop invitations": member cannot send any, and their unused codes stop working. "Allow invitations" undoes it
- [x] **[Staging]** "Invited by" on a report and "Banned invitees" in Users show the right counts
- **[Both]** Privacy Policy mentions the two-year record (production after release)
  - [x] Staging
  - [ ] Production

## iOS

TestFlight builds start on **Production**. Switch to **Development** (staging) under Profile, Server. Switching signs you out. Install the latest build first.

### Sign-in and launch

- **[Both]** Sign in and sign out
  - [ ] Staging
  - [ ] Production
- **[Both]** Two-factor account: code accepted; wrong code shows an error; a recovery code works once only (SCI-159)
  - [ ] Staging
  - [ ] Production
- [ ] **[Staging]** Several wrong passwords show "Too many attempts. Wait a minute, then try again." (SCI-159)
- **[Both]** "Forgot password?" opens the website (SCI-166)
  - [ ] Staging
  - [ ] Production
- **[Both]** "Create an account on the web", Terms and Privacy Policy links open without a 404 (SCI-160)
  - [ ] Staging
  - [ ] Production
- **[Both]** Launch while signed in with no network: you are told you are still signed in, and Try Again works (SCI-163)
  - [ ] Staging
  - [ ] Production

### Profile and privacy

- **[Both]** Your own email shows on Profile; other members' addresses appear nowhere (SCI-161)
  - [ ] Staging
  - [ ] Production
- **[Both]** Contact Us opens mail to community@actkind.online (SCI-162)
  - [ ] Staging
  - [ ] Production

### Posting

- **[Both]** Feed loads; create, edit and delete your own act; comment and appreciate
  - [ ] Staging
  - [ ] Production
- **[Both]** Edit and delete your own comment (SCI-165)
  - [ ] Staging
  - [ ] Production

### Reporting and moderation

- **[Both]** Report someone else's act (More menu) and comment (comment options); "You reported this" appears and the option goes away (SCI-154)
  - [ ] Staging
  - [ ] Production
- [ ] **[Staging]** Send stays disabled with no reason or with details over 255 characters
- [ ] **[Staging]** The 11th report in an hour shows an understandable message
- [ ] **[Staging]** A hidden act or comment of yours shows the notice, reason and appeal address (SCI-164)
- [ ] **[Staging]** A suspended member trying to post sees why and until when (SCI-172)
- [ ] **[Staging]** Closing a signed-in member's account signs the app out; signing in again shows the closure reason

### Web changes that affect the app

- [ ] **[Staging]** Block someone on the web: their posts disappear from the app, and they cannot comment on or appreciate yours
- [ ] **[Staging]** A member deleted with posts kept appears as "Former member"
## Not testable yet

The app has no screens for blocking or for deleting your account (the remaining iOS parts of SCI-155 and SCI-156). The server side is ready.
