# UCC e-Vote: testing guide

Everything you need to try every part of the system with demo accounts: voting, verification, the public room, candidates, nominations, official results, SMS/credentials and staff accounts.

> **Demo data only.** All demo accounts have IDs starting `PS/DEM/` or `DEMO/` and emails ending in `@example.test`, so no real person is ever messaged. `php artisan demo:reset --remove` deletes them without touching real data.

---

## 1. Set up (once)

Run these from the project folder:

```bash
php artisan migrate
```

```bash
php artisan storage:link
```

```bash
npm run build
```

Load the demo data (it prints the logins below):

```bash
php artisan demo:reset --force
```

For everything to work live, keep these running in separate terminals:

| What | Command | Needed for |
|---|---|---|
| Scheduler | `php artisan schedule:work` | Elections opening/closing automatically |
| Queue worker | `php artisan queue:work --queue=notifications,default` | SMS, emails (credentials, guarantors, vote slips) |
| Reverb | `php artisan reverb:start` | Live updates: public room, ticker, ballot "voting ended" prompt |

**Emails while testing:** set `MAIL_MAILER=log` in `.env` to have every email written to `storage/logs/laravel.log` instead of sent, or keep Mailtrap settings to see them in your Mailtrap inbox.

**Reset any time** (re-creates fresh demo data, e.g. after you have voted):

```bash
php artisan demo:reset --force
```

---

## 2. Demo accounts

Site: `http://uccvote.test` (or your domain).

### Staff

| Role | Sign in at | Username | Password | What they see |
|---|---|---|---|---|
| Administrator | `/admin` | `DEMO/ADMIN/01` | `Demo@12345` | Everything |
| Super moderator | `/public-room` | `DEMO/SMOD/01` | `Demo@12345` | Public room for **all halls + general**, real vote counts; reviews nominations (prompted on sign-in) |
| Moderator (Casford) | `/public-room` | `DEMO/MOD/01` | `Demo@12345` | Public room for **general election + Casford hall**, real vote counts |
| Verification officer (Casford) | `/admin` (desk) or `/public-room` | `DEMO/VO/CASFORD` | `Demo@12345` | Verification desk for Casford; public room with **hashed** counts in ballot order |
| Verification officer (Atlantic) | `/admin` | `DEMO/VO/ATL` | `Demo@12345` | Verification desk for Atlantic Hall |

### Voters (password `123456` for all)

| Index number | Situation |
|---|---|
| `PS/DEM/25/0012` | Casford, verified. Already voted SRC; **Casford hall election still open** (two elections at once) |
| `PS/DEM/25/0047` | Valco, verified, has not voted in anything |
| `PS/DEM/25/0005` | Casford, **not verified** (DOB `2003-06-06`), use to test the verification desk |
| `PS/DEM/25/0001` … `0120` | 120 students in 6 halls (every 5th one is unverified) |
| `PS/DEM/ST/001` … `015` | Staff voters (for the staff election, which opens tomorrow at 08:00) |

### Candidates (password `Demo@12345`)

| Username | Who |
|---|---|
| `PS/DEM/C/001` | Kwame Asante, SRC President #1 |
| `PS/DEM/C/002`, `003` … | Other demo candidates |

### Nomination vouchers (password `Demo@12345`)

| Voucher | Stage |
|---|---|
| `UCC-EVOTE-DEMO1` | New: start a nomination from scratch |
| `UCC-EVOTE-DEMO2` | Grace Amponsah, submitted, at **Nominee** stage |
| `UCC-EVOTE-DEMO4` | Michael Ofosu, submitted, at **Aspirant** stage (ready to become a candidate) |
| `UCC-EVOTE-DEMO3` | Samuel Tetteh, approved **Candidate** |

### Elections in the demo

| Election | State |
|---|---|
| SRC Elections (this year) | Open, closes in 2 hours |
| Casford Hall JCRC | Open, **closes 25 minutes after seeding** (shows the red "Closing soon" ticker) |
| Staff Association Elections | Opens tomorrow 08:00 |
| SRC Elections (last year) | Closed, official results **published** |

---

## 3. Things to try

### A. Vote (student)
1. Go to `/voter-login`, sign in as `PS/DEM/25/0047` / `123456`.
2. You see every election you can vote in. Open **SRC Elections**.
3. Pick a candidate for each portfolio, or **Skip this portfolio**. Tap **Review my ballot**, then **Submit vote**.
4. Back on your elections list SRC shows **Voted ✓**. Vote in the rest; after the last one you are signed out automatically.
5. Try again with `PS/DEM/25/0012`: only the Casford hall ballot is left.

**Closing ticker:** within 30 minutes of an election's end, a red news-style ticker runs across the top of every page with a countdown.

**Election ends while voting:** open a ballot and wait for the end time (or have an admin close/pause it). A pop-up says the vote was not submitted and offers **Log out**. Votes after the end time are always refused by the server.

### B. Verify a voter
- **At the desk:** sign in as `DEMO/VO/CASFORD`, search `PS/DEM/25/0005`, enter DOB `2003-06-06`, then **Verify**. The voter's photo appears **blue** on the public room wall.
- **By link:** **Send link** queues an SMS/email with their verification link and password (needs the queue worker).
- **By Google:** `/google-verification` (needs Google OAuth keys in `.env`).

### C. Public room (big screen)
1. Open `/public-room` and sign in as `DEMO/MOD/01`. You see the **general election + Casford** with candidate photos, live counts and **Skipped** per portfolio.
2. In another browser, sign in as a Casford voter. Their photo turns **green** on the wall while voting and **disappears** when they finish.
3. Sign in as `DEMO/VO/CASFORD` at `/public-room`. The same view, but counts are **hashed codes** that change with every vote, and candidates are in **ballot-number order**, so nobody can tell who leads.
4. Sign in as `DEMO/SMOD/01`. **All halls and all elections**.

### D. Candidate portal
1. `/candidate-login`, sign in as `PS/DEM/C/001` / `Demo@12345`.
2. Dashboard: your election, ballot number, rivals, turnout. Your vote count stays hidden until voting closes (unless live results are switched on).
3. **Profile**: change photo/slogan (only before voting opens) and password.

### E. Nominations (aspirant side)
1. `/normination-landing-page`, enter voucher `UCC-EVOTE-DEMO1` / `Demo@12345`.
2. **Start / continue my nomination**. Pick a position from the list, or **Other** and type your own. Fill in details and two guarantors. **Save draft** or **Submit**.
3. Guarantors get an email to approve or decline.
4. Upload documents, then **Submit**.
5. Back on the landing page, use **Check status** (shows Nominee / Aspirant / Candidate) or **Print form**.

### F. Nominations (Electoral Commission side)
1. Sign in as `DEMO/SMOD/01` (or admin). A pop-up says **Nominations need your review**, and a banner stays until they are handled.
2. **Nominations**: open Grace Amponsah (Nominee). Check documents and guarantors, then **Promote to Aspirant**.
3. Open Michael Ofosu (Aspirant). Choose the election, a **ballot number** and optionally a **ballot photo**, then **Make candidate & email login**. He now appears on the ballot with a Skip option, and gets his candidate portal login by email.
4. Candidates' photos can be changed (by them or by you) until voting opens.
5. **Vouchers** (admin): issue a voucher; the code and password are shown once to give the aspirant.

### G. Elections (admin)
1. Sign in as `DEMO/ADMIN/01` → **Elections** → **New election**. Name, type (choose from the list or **+ New type…**), dates, who votes, ballot options.
2. On the election page add portfolios, then **+ Candidate** for each (photo, ballot number). Skip is added automatically.
3. The **Ready to open?** checklist shows what is missing. **Open voting now**, or it opens itself at the start time.
4. **Portfolios** page: positions grouped by election type, with a type filter and the same type dropdown.

### H. Official results
1. Admin → Elections → open **Casford Hall JCRC** → **Close voting**. A pop-up offers **Prepare official results**.
2. The official results page has:
   - a summary page (turnout, winners, voters by hall)
   - **one page per portfolio** with a bar chart and the full table (including skips)
   - after **every page**, a certification sheet with **20 numbered signature lines** and the Commissioner's signature and stamp area
   - the UCC crest as a watermark
3. **Print** (A4), **PDF**, **Excel** (one sheet per portfolio).
4. It stays a **Draft** until you press **Publish to public**; only then does it appear at `/results`. You can **Unpublish** again.

> **PDF button:** it downloads a PDF directly once `barryvdh/laravel-dompdf` is installed (`composer require barryvdh/laravel-dompdf`). Until then it opens the print view, where your browser's **Save as PDF** gives the same document.

### I. Voter credentials & SMS (admin)
**Credentials & SMS**:
1. **Generate tokens**
2. **Download CSV/Excel** for your bulk SMS platform (phone in 233 format, username, password, link, ready SMS text)
3. or **Queue sending** by Arkesel SMS / email, and watch delivery live on the same page.

### J. Staff accounts (admin)
**Staff accounts → Add staff**: pick a role, and a hall for verification officers. The one-time password shows on screen **and is emailed** to them (with their hall). **Reset password** also emails the new password.

### K. Settings and network (admin / moderator)
- **Settings**: voting from anywhere or campus network only; SMS or email for credentials; open/close all elections; publish results.
- **Network access**: campus IP ranges (wildcards like `10.10.*.*`). Your current IP is shown, so you don't lock yourself out.

---

## 4. Automated tests

```bash
php artisan test
```

39 feature tests cover voting rules, security, the public room scopes, results publishing, nominations, emails, the seeder, and that every page renders. They use an in-memory database and never touch your data.

## Paid voting contests (website + USSD)

The demo seeder adds **Mr & Miss UCC** (GH₵ 1.00 per vote, open for 5 days, nominee codes DM101–DM203).
It is featured on the home page under the hero, and listed at `/vote-contests`.

**Admin:** sign in as `DEMO/ADMIN/01`, then go to **Paid voting → Contests & payments**: create a contest, add nominees (each gets a short code), set it to *Live*.

**Try the website flow without real money:** add `PAYSTACK_FAKE=true` to `.env` (works only when `APP_ENV=local`), open the contest, tap **Vote** and pay. The votes are added at once.

**Going live:**
1. Add your Paystack keys to `.env`: `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`, and make sure `PAYSTACK_FAKE=false`.
2. In the Paystack dashboard, set the webhook URL to `https://<your-domain>/api/webhooks/paystack`.
3. Get a USSD short code from Arkesel (or another gateway using the same format) and point its callback to `https://<your-domain>/api/ussd?key=<USSD_WEBHOOK_KEY>`. Put the code in `USSD_SHORT_CODE` (for example `*928*55#`) so it shows on the website.
4. Run a queue worker (`php artisan queue:work`) so mobile money prompts and other jobs run.

**USSD menu:** 1 Vote, 2 See standings (pick a contest and category: top nominees with votes), 3 Check a nominee (votes and position). **Voting:** dial the code → 1 → enter a nominee code → number of votes → `1` to confirm → approve the mobile money prompt. Votes are only added after Paystack confirms the payment (webhook), never before, and never twice.

Try the USSD menu locally with:

```bash
curl -s -X POST https://uccvote.test/api/ussd -H "Content-Type: application/json" -d "{\"sessionID\":\"t1\",\"userID\":\"u\",\"newSession\":true,\"msisdn\":\"233241234567\",\"network\":\"MTN\",\"userData\":\"\"}"
```

Then send the same request with `"newSession":false` and `"userData"` set to `1`, `DM101`, `5`, `1` (vote) or `2`, `1`, `1` (standings).

## Student and staff sync

**Voter database → Sync all students / staff** fetches the records 500 at a time (`BSAPI_PAGE_SIZE`). Each page is its own job, so a big sync never times out. A failed page is retried up to 5 times, then the sync stops and shows the error. Progress shows under the buttons.
For big syncs set `QUEUE_CONNECTION=database` and keep `php artisan queue:work` running. With `QUEUE_CONNECTION=sync` it still works, but runs after the page loads.

## Running the tests

`php artisan test` uses an in-memory database (set in `phpunit.xml`). Never remove those lines: without them the tests wipe your real database.
