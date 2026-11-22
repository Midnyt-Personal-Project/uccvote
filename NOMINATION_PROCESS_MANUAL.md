# UCC e-Vote Nomination Process Manual

## Overview
This document explains the complete nomination process for UCC e-Vote, separated for Students, Staff, and Nominees. The system uses Laravel jobs with chunked processing to safely sync data from the external API.

---

## 📚 TABLE OF CONTENTS
1. [Student Nomination Process](#student-nomination-process)
2. [Staff Nomination Process](#staff-nomination-process)
3. [Nominee Process](#nominee-process)
4. [PDF Voucher Generation](#pdf-voucher-generation)
5. [Technical Details](#technical-details)
6. [Job Processing Details](#job-processing-details)

---

## 1. STUDENT NOMINATION PROCESS

### How Students Get Nominated:

#### Step 1: Data Sync (Admin Action)
- Admin clicks **"Sync all student data"** on the database page
- Triggers `FetchStudentsJob` queued job
- Job fetches student records from `bsapi.ucc.edu.gh/api/studdata_ind_reg_stud_all`
- **Chunked processing**: 50 students per chunk with offset pagination
- Each student's profile synced to local database via `User::syncFromRecords()`
- ✅ **Only syncs user data** - no vouchers, PDFs, or emails created during sync
- Logs: created/updated/failed stats per chunk

#### Step 2: Create Nomination
- Admin navigates to Nominations page
- Selects a student from the synced list
- Clicks **"Issue a voucher"**
- System creates a **Ticket** (nomination form record)
- Ticket stores: student ID, voucher status, election info

#### Step 3: Voucher Generation
- Admin fills voucher details (holder name, team, election)
- System generates unique voucher code (e.g., `UCC-EVOTE-PWLWF`)
- PDF voucher generated using dompdf/openspout (A4 letter format)
- Voucher includes:
  - UCC logo and "VOUCHER" heading
  - Holder name, index number, team, election
  - Issue date and expiry date (5 days)
  - Signature lines for returning officer
  - Generation footer

#### Step 4: Voucher Email
- System sends email to student's API-recorded email
- Email contains voucher code and PDF attachment
- Email template renders voucher details professionally

#### Step 5: Student Uses Voucher
- Student receives email with voucher code
- Student logs into nomination portal
- Enters voucher code to verify eligibility
- Fills nomination form (name, team, portfolio)
- Submits nomination → becomes **"aspirant"** candidate
- Election process proceeds

---

## 👨‍🏫 2. STAFF NOMINATION PROCESS

### How Staff Get Nominated:

#### Step 1: Data Sync (Admin Action)
- Admin clicks **"Sync all staff data"** on the database page
- Triggers `FetchStaffsJob` queued job
- Job fetches staff records from `bsapi.ucc.edu.gh/api/staff_url_all`
- **Chunked processing**: 50 staff per chunk with offset pagination
- Each staff member's profile synced to local database
- ✅ **Only syncs user data** - no vouchers, PDFs, or emails created during sync
- Logs: created/updated/failed stats per chunk
- Note: Staff hall set to "SPECIAL" in the system

#### Step 2: Create Nomination
- Admin navigates to Staff Nominations
- Selects a staff member from the synced list
- Clicks **"Issue voucher"**
- System creates a **Ticket** for the staff member

#### Step 3: Voucher Generation
- Same PDF generation process as students
- Staff receives voucher via email
- Staff uses voucher to access nomination portal

#### Step 4: Staff Nominates
- Staff logs into the system
- Accesses nomination section
- Selects portfolio/election
- Submits nomination with voucher code
- Becomes nominee for the election

---

## 🏆 3. NOMINEE PROCESS

### Once Someone Is Nominated:

#### Step 1: Receive Voucher
- Nominee (student or staff) receives email with:
  - Voucher code (e.g., `UCC-EVOTE-AM1PV`)
  - PDF attachment of the voucher letter
  - Election details and expiry date (5 days valid)
  - Sender: admin/returning officer

#### Step 2: Access Nomination Portal
- Nominee logs into `https://uccvote.test/`
- Navigates to nomination section
- Enters voucher code to verify eligibility
- System validates:
  - Voucher is not expired (within 5 days)
  - Voucher code is valid
  - Nominee has not already nominated

#### Step 2: Fill Nomination Form
- Nominee provides:
  - Full name (as on ID)
  - Team/slate name
  - Index number (students) or staff number
  - Program of study / Department
  - Election portfolio selection

#### Step 3: Submit Nomination
- Form validates voucher eligibility
- Nomination recorded in system
- Nominee status changes to **"aspirant"**
- Nominee can now:
  - Campaign and explain their platform
  - Attend debates and forums
  - Receive votes from eligible voters

#### Step 4: Election Process
- Voting period opens
- Eligible voters vote for preferred nominee
- Votes tallied per portfolio/hall
- Results published:
  - If elected: nominee becomes **"candidate"**
  - If not elected: nomination ends, new cycle begins

#### Step 5: Final Status Progression
```
Student/Staff → Aspirant → Candidate → Elected Official
```

---

## 📄 4. PDF VOUCHER GENERATION

### What the PDF Contains:

**Front Page:**
- UCC Logo at top-center
- **"VOUCHER"** heading in large, bold text
- Voucher code (randomly generated, e.g., `UCC-EVOTE-PWLWF`)
- Holder name (large, prominent)
- Index number / Staff number
- Team / Slate name
- Election name
- Issue date (auto-generated)
- Expiry date (5 days from issue, auto-calculated)

**Inside Letter Section:**
- "What this voucher means" - explains purpose and validity
- Voting rights granted by the voucher
- Rules and restrictions

**Signature Lines:**
- Returning Officer name and signature
- Date of issuance
- Verification stamp

**Generation Footer:**
- System information
- Generated at timestamp
- UCC Electoral Commission branding

### PDF Format:
- **Size**: A4 (210 × 297 mm)
- **Orientation**: Portrait
- **Colors**: UCC Navy (#001F3F), White, Accent gold/yellow
- **Font**: Professional serif for headings, sans-serif for body
- **Validity**: 5 days from issuance date only

### PDF Generation Path:
```
Admin clicks "Print voucher"
     ↓
Navigates to /admin/tickets/{ticket}/print route
     ↓
Renders print-voucher.blade.php view
     ↓
Generates PDF via dompdf/openspout
     ↓
Attaches to email OR makes downloadable
     ↓
Student receives and uses voucher
```

---

## 5. TECHNICAL DETAILS

### System Requirements:
- Laravel 11.32.0
- PHP 8.x with GD/openssl extensions
- dompdf/openspout for PDF generation
- External API: bsapi.ucc.edu.gh
- Database: SQLite (tests) / MySQL (production)

### Queue Configuration:
- **QUEUE_CONNECTION**: sync (tests) / database (production)
- Job timeout: 3600 seconds (1 hour max)
- Max attempts: 3 ($tries = 3) for transient failures
- Memory limit: 128MB, handled with chunked processing

### API Endpoints:
| Purpose | URL |
|---------|-----|
| Login/Authenticate | `https://bsapi.ucc.edu.gh/api/login` |
| Get all students | `https://bsapi.ucc.edu.gh/api/studdata_ind_reg_stud_all` |
| Get all staff | `https://bsapi.ucc.edu.gh/api/staff_url_all` |
| Update workplace | `https://bsapi.ucc.edu.gh/api/update_workplace` |

### Chunked Processing:
- **Chunk size**: 50 records per API call
- **Pagination**: offset/limit parameters
- **Loop**: do-while until fewer records than chunk size returned
- **Per-record error handling**: try/catch around each student/staff
- **Stats logging**: created, updated, failed counts

---

## 6. JOB PROCESSING DETAILS

### FetchStudentsJob.php
```php
public $timeout = 3600;
public $tries = 3;  // Allow 3 retry attempts

// Processes in chunks of 50:
// do {
//   Fetch 50 students with offset pagination
//   foreach each student:
//     sync user profile ONLY (no voucher/PDF/email)
//     log created/updated/failed
//   offset += 50;
// } while (got exactly 50 students);  // stop when less returned
```

### FetchStaffsJob.php
```php
public $timeout = 3600;
public $tries = 3;  // Allow 3 retry attempts

// Processes in chunks of 50:
// do {
//   Fetch 50 staff with offset pagination
//   foreach each staff:
//     sync user profile ONLY (no voucher/PDF/email)
//     log created/updated/failed
//   offset += 50;
// } while (got exactly 50 staff);  // stop when less returned
```

### What Each Job DOES:
1. ✅ Authenticate with API (post login credentials)
2. ✅ Fetch data in 50-record chunks (offset pagination)
3. ✅ Sync user profiles to local database
4. ✅ Handle per-record errors (try/catch, continue on failure)
5. ✅ Log comprehensive stats at completion
6. ✅ Do NOT create vouchers, PDFs, or send emails

### What Each Job DOES NOT:
❌ Create nomination vouchers
❌ Generate PDF documents
❌ Send email notifications
❌ Dispatch queue jobs
❌ Process all records at once (memory-safe)

---

## ✅ PROCESS WORKFLOW SUMMARY

```
ADMIN INTERFACE                         DATABASE                        EXTERNAL API
────────                                ────────                        ──────────
[Sync Students]  ──────► FetchStudentsJob ──────► sync 50 students ──────► update profiles
     │                                               │
     │                                               │
     ├─► [Issue Voucher] ──────► Create Ticket ──────► generate PDF ──────► send email ──────► student receives
     │                                               │
     ├─► [Sync Staff] ──────► FetchStaffsJob ──────► sync 50 staff ──────► update profiles
     │
     │
NOMINEE RECEIVES:
     │
     ├─► Email with voucher code + PDF attachment
     │
     ├─► Log into nomination portal
     │
     ├─► Enter voucher code for verification
     │
     ├─► Fill nomination form (name, team, portfolio)
     │
     ├─► Submit → becomes "aspirant"
     │
     ├─► Election voting period
     │
     └─► Results: aspirant → candidate → elected
```

---

## 🔧 CUSTOMIZATION GUIDE

### To Change Voucher Validity:
- Modify the 5-day expiry in ticket creation code
- Typically in the TicketController or voucher generation logic
- Expiry calculated as: `now()->addDays(5)`

### To Change Chunk Size:
- Modify `$chunkSize = 50;` in both FetchStudentsJob.php and FetchStaffsJob.php
- Smaller chunks: less memory, more API calls
- Larger chunks: more memory risk, fewer API calls

### To Add Email Notifications During Sync:
- Would need to dispatch queue jobs instead of synchronous processing
- Currently sync runs synchronously to avoid memory exhaustion
- Would require increasing PHP memory limit beyond 128MB

### To Modify PDF Content:
- Edit `resources/views/print-voucher.blade.php`
- Or the PDF generation controller method
- Can add/remove fields, change layout, add branding

### To Change Job Max Attempts:
- Modify `public $tries = 3;` in both job files
- Higher values: more retries, but longer job failure detection
- Lower values: faster failure, but may miss transient recoveries

---

## ⚠︎ IMPORTANT NOTES

1. **Sync does NOT create vouchers**: The FetchStudentsJob and FetchStaffsJob only sync user profile data. Voucher creation is a separate admin action.

2. **Memory-safe processing**: Both jobs use 50-record chunks with offset pagination to avoid the 128MB PHP memory limit that was previously hit.

3. **3 retry attempts**: `$tries = 3` allows the job to transient API failures without permanent failure.

4. **5-day voucher validity**: All vouchers expire 5 days from issuance - this is enforced in the system.

5. **Separate processes**: Data sync → nomination → voting are three separate workflows that should not be confused.

6. **Student vs Staff**: Similar processes but with different data fields (students have program/hall, staff have "SPECIAL" hall and staff_group/staff_status).

7. **PDF generation timeout**: dompdf/openspout may timeout at 60s if generating many PDFs simultaneously - consider batch generation or increased max_execution_time.

---

## 📞 SUPPORT & TROUBLESHOOTING

### Common Issues:

| Problem | Cause | Solution |
|---------|-------|----------|
| Memory exhaustion during sync | Processing all records at once | Already fixed with chunked 50-record processing |
| Max attempts exceeded | Repeated API failures | Check API connectivity, increase $tries if needed |
| PDF generation timeout | Too many PDFs at once | Generate in batches, increase PHP max_execution_time |
| Emails not sending | Queue configuration issue | Check QUEUE_CONNECTION, ensure queue worker running |
| Voucher not valid | Expired (5 days) or wrong code | Issue new voucher, verify code entry |
| Student can't login | Not synced in database | Run sync, verify user exists with type='student' |
| Staff nomination hidden | Staff not synced or wrong role | Run staff sync, check staff has correct auth role |

### Need to Reset Data:
- Use the ResetDemo artisan command if available
- Or manually clear tickets, users, and re-run sync jobs

### Logs to Check:
- `storage/logs/laravel.log` - job processing, errors, stats
- Herd insights for query performance
- Database tables: users, tickets, votes, portfolios

---

## 📅 VERSION HISTORY

| Version | Date | Changes |
|---------|------|---------|
| 1.0 | 2026-11-16 | Initial manual created |
| 1.1 | 2026-11-17 | Added chunked processing details, removed voucher creation from sync jobs |
| 1.2 | - | Future: may add SMS notifications, change chunk sizes, modify PDF format |

---

## 🙏 ACKNOWLEDGEMENTS

- Built for University of Cape Coast (UCC) Electoral Commission
- Laravel 11.32.0 framework
- External API: bsapi.ucc.edu.gh
- PDF generation: dompdf/openspout
- Job queue: Laravel Queued\Database
- Design: Professional infographic style for administrative use

---
*This manual represents the current nomination process as of November 2026. 
For the latest updates, check the application or contact the system administrator.*