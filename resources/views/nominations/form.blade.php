@auth('ticket')
@php
  $runningMateDraft = $draftNominee?->runningMate;
  $supportersDraft = $draftNominee?->supporters ?? collect();
  $supporterOneDraft = $supportersDraft->get(0);
  $supporterTwoDraft = $supportersDraft->get(1);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title id="pageTitle">UCC SRC/Local NUGS Elections Nomination Form</title>
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <link rel="icon" href="/images/logo60.jpg" type="image/x-icon" class=" rounded-full w-16 h-16">
  @vite(["resources/css/app.css", "resources/js/app.js"])
  <style>
    @media print {
      body * { visibility: hidden; }
      #printableForm, #printableForm * { visibility: visible; }
      #printableForm { position: absolute; left: 0; top: 0; width: 100%; padding: 20px; background: white; }
      .no-print { display: none !important; }
    }
    .form-line { display: flex; margin-bottom: 15px; }
    .form-label { width: 200px; font-weight: 500; }
    .form-input { flex: 1; border-bottom: 1px solid #000; min-height: 20px; }
    .signature-line { width: 150px; border-bottom: 1px solid #000; display: inline-block; margin-right: 20px; }
    .declaration-box { border: 1px solid #000; padding: 15px; margin-top: 20px; }
  </style>
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
  @include('nominations.partials.header', ['subtitle' => 'Nomination form'])

  <div class="max-w-4xl mx-auto card-ucc mt-6 mb-10 p-5 sm:p-8 no-print">
    @include('nominations.partials.flash')
    <div class="mb-8 flex items-center justify-between gap-4">
      <div>
        <p class="text-xs font-bold uppercase tracking-wider text-ucc-red">Step 1 of 2</p>
        <h1 class="text-2xl font-extrabold text-ucc-navy">Nomination form</h1>
        <p class="text-sm text-slate-500" id="formSubtitle">UCC Nomination Form</p>
      </div>
      {{-- Set by the Electoral Commission when the voucher was issued --}}
      <span class="flex-none rounded-full bg-ucc-navy px-3 py-1 text-xs font-bold uppercase tracking-wide text-ucc-gold">
        {{ ['student' => 'Student', 'staff' => 'Staff', 'other' => 'Other'][$voucherType] ?? 'Student' }} voucher
      </span>
    </div>
    @if ($voucherType !== 'student')
      <p class="mb-4 rounded-xl bg-blue-50 p-3 text-sm text-blue-900">This is a {{ $voucherType }} voucher, so no CGPA is needed.</p>
    @endif
    <div class="mb-6 rounded-xl bg-ucc-cream p-4 text-sm text-ucc-navy">
      <h2 class="text-lg font-bold text-ucc-navy mb-2">INSTRUCTIONS</h2>
      <p class="text-sm">
        Please, write your full name clearly against the post for which you wish to contest and provide the requested information. Falsification of any information leads to automatic disqualification.
        <strong>Vouchers are valid for 5 days from the date of acquisition. After this period, the voucher will automatically expire and cannot be used.</strong>
        <strong><h3 class="text-red-500">NB: NOTE ALL REGISTRATION NUMBERS SHOULD BE CAPITAL LETTERS</h3></strong>
        <strong><h3 class="text-red-500">NB: PLEASE PRINT THE FORM BEFORE YOU SUBMIT. THE FORM WILL NOT BE AVAILABLE FOR PRINTING AFTER SUBMISSION</h3></strong>
      </p>
    </div>

    <form id="nominationForm" class="space-y-4" method="POST" action="{{ route('nominee.store') }}">
      @csrf
      <input type="hidden" id="nominee_cgpa" name="nominee_cgpa" value="">
      <input type="hidden" id="running_mates_cgpa" name="running_mates_cgpa" value="">
      <input type="hidden" id="running_mates_full_name" name="running_mates_full_name" value="">
      <input type="hidden" id="running_mates_hall" name="running_mates_hall" value="">

      <div>
        <label class="label-ucc">Portfolio:</label>
        <select name="position" id="portfolio" class="input-ucc" required>
          <option value="">Select Portfolio</option>

          @if ($configured && $positionGroups->isNotEmpty())
            {{-- Positions configured by the Electoral Commission (Elections → Nomination positions) --}}
            @foreach ($positionGroups as $group => $positions)
              <optgroup label="{{ $group }}">
                @foreach ($positions as $position)
                  <option value="{{ $position->name }}">{{ $position->name }}</option>
                @endforeach
              </optgroup>
            @endforeach
          @elseif ($configured)
            <option value="" disabled>No portfolios are open for {{ $electionTitle ?: 'this election' }} yet</option>
          @else

          <optgroup label="UCC Primary School South PTA">
            <option value="PTA Chairman">Chairman</option>
            <option value="PTA Vice Chairman">Vice Chairman</option>
            <option value="PTA Treasurer">Treasurer</option>
            <option value="PTA Financial secretary">Financial Secretary</option>
            <option value="PTA executive members">Executive Members</option>
          </optgroup>

          <optgroup label="SRC Positions">
            <option value="SRC President">SRC President</option>
            <option value="SRC Secretary">SRC Secretary</option>
            <option value="SRC Treasurer">SRC Treasurer</option>
            <option value="SRC General Sports Secretary">SRC General Sports Secretary</option>
            <option value="SRC Coordinating Secretary">SRC Coordinating Secretary</option>
            <option value="SRC Public Relations Officer">SRC Public Relations Officer</option>
            <option value="SRC Women's Commissioner">SRC Women's Commissioner</option>
          </optgroup>

          <optgroup label="Local NUGS Positions">
            <option value="Local NUGS President">Local NUGS President</option>
            <option value="Local NUGS Secretary">Local NUGS Secretary</option>
          </optgroup>

          <optgroup label="JCRC Positions">
            <option value="JCRC President">JCRC President</option>
            <option value="JCRC Secretary">JCRC Secretary</option>
            <option value="JCRC Treasurer">JCRC Treasurer</option>
            <option value="JCRC Welfare Chairperson">JCRC Welfare Chairperson</option>
            <option value="JCRC Sport Secretary">JCRC Sport Secretary</option>
            <option value="JCRC Library Chairperson">JCRC Library Chairperson</option>
            <option value="JCRC SRC Representative(s)">JCRC SRC Representative(s)</option>
          </optgroup>

          <optgroup label="GRASAG Positions">
            <option value="GRASAG President">GRASAG President</option>
            <option value="GRASAG Secretary">GRASAG Secretary</option>
            <option value="GRASAG Treasurer">GRASAG Treasurer</option>
            <option value="GRASAG Financial Secretary">GRASAG Financial Secretary</option>
            <option value="GRASAG Organising Secretary">GRASAG Organising Secretary</option>
            <option value="GRASAG Women's Commissioner">GRASAG Women's Commissioner</option>
          </optgroup>
          @endif
          {{-- Manual entry is only for the legacy list, before elections have portfolios. --}}
          @if (! $configured)
            <option value="__other">Other — type the position</option>
          @endif
        </select>
        @if (! $configured)
          <input type="text" name="position_other" id="positionOther" maxlength="120" class="input-ucc mt-2 hidden" placeholder="Type the position you are contesting, e.g. Hall Sports Secretary">
        @endif
      </div>
      <script>
        (() => {
          const select = document.getElementById('portfolio');
          const other = document.getElementById('positionOther');
          const options = [...select.options];
          // A saved draft with a typed-in position: show it in the box (legacy mode only).
          const draft = @json(optional($draftNominee)->position);
          if (draft && !options.some((o) => o.value === draft) && other && options.some((o) => o.value === '__other')) {
            select.value = '__other';
            other.value = draft;
          }
          const sync = () => {
            if (!other) return;
            const on = select.value === '__other';
            other.classList.toggle('hidden', !on);
            other.required = on;
          };
          select.addEventListener('change', sync);
          sync();
        })();
      </script>

      <div class="space-y-3">
        @php
          $idLabel = ['staff' => 'Staff ID', 'other' => 'ID number'][$voucherType] ?? 'Student ID';
          $hallLabel = ['staff' => 'Department / Unit', 'other' => 'Address'][$voucherType] ?? 'Hall';
          $programLabel = ['staff' => 'Position / Rank', 'other' => 'Occupation'][$voucherType] ?? 'Programme of study';
        @endphp
        <div id="regNumberGroup">
          <label id="regNumberLabel" class="label-ucc" for="regNumber">{{ $idLabel }}:</label>
          {{-- The ID comes from the voucher and cannot be changed. --}}
          <input name="reg_number" value="{{ old('reg_number', $voucherId) }}" type="text" id="regNumber" class="input-ucc bg-slate-50 uppercase" readonly />
          <p id="nomineeLookupStatus" class="mt-1 text-xs text-slate-500" aria-live="polite"></p>
        </div>
        <div>
            <label class="label-ucc" for="fullName">Full Name:</label>
            <input name="full_name" type="text" id="fullName" class="input-ucc" value="{{ old('full_name', $voucherName) }}" />
        </div>

        <div>
          <label id="hallLabel" class="label-ucc" for="hall">{{ $hallLabel }}:</label>
          <input name="hall" value="{{ old('hall') }}" type="text" id="hall" class="input-ucc" required />
        </div>

        <div>
          <label id="programLabel" class="label-ucc" for="program">{{ $programLabel }}:</label>
          <input name="program" value="{{ old('program') }}"  type="text" id="program" class="input-ucc" required />
        </div>

        <div>
          <label class="label-ucc" for="phone">Phone Number:</label>
          <input name="phone" value="{{ old('phone') }}" type="tel" id="phone" class="input-ucc" required />
        </div>

        @if ($voucherType === 'student')
          <div id="cgpaGroup">
            <label class="label-ucc" for="nomineeCgpaInput">CGPA:</label>
            <input value="{{ old('nominee_cgpa') }}" type="number" step="0.01" min="0" max="100" id="nomineeCgpaInput" class="input-ucc" placeholder="e.g. 3.25" />
            <p class="mt-1 text-xs text-slate-500">Filled from your records when found. Otherwise type it in; the EC checks it against your transcript.</p>
          </div>
        @endif

        <div>
          <label class="inline-flex items-center">
            <input name="verified" type="checkbox" class="mr-2" />
            I hereby confirm that the information provided above is true and correct.
          </label>
        </div>
      </div>

      {{-- ===================== PTA ASPIRANT SECTION ===================== --}}
      <div id="ptaSection" class="space-y-3 hidden border-t pt-4">
        <h3 class="text-lg font-semibold mb-2">For UCC Primary School South PTA Aspirants Only</h3>
        <p class="text-sm text-gray-600">
          PTA aspirants are parents / guardians of pupils of UCC Primary School (South). Provide your details and those of your child/ward currently enrolled at the school.
        </p>

        <div>
          <label class="label-ucc">Residential Address:</label>
          <input name="pta_address" value="{{ old('pta_address') }}" type="text" id="ptaAddress" class="input-ucc" />
        </div>

        <div>
          <label class="label-ucc">National ID (Optional):</label>
          <input name="pta_national_id" value="{{ old('pta_national_id') }}" type="text" id="ptaNationalId" class="input-ucc" />
        </div>

        <h4 class="text-base font-medium mt-4 mb-2">Child / Ward Information</h4>
        <div>
          <label class="label-ucc">Child/Ward's Full Name:</label>
          <input name="pta_child_name" value="{{ old('pta_child_name') }}" type="text" id="ptaChildName" class="input-ucc" />
        </div>
        <div>
          <label class="label-ucc">Child/Ward's Index / Pupil Number:</label>
          <input name="pta_child_index" value="{{ old('pta_child_index') }}" type="text" id="ptaChildIndex" class="input-ucc" />
        </div>
        <div>
          <label class="label-ucc">Child/Ward's Class / Grade:</label>
          <input name="pta_child_program" value="{{ old('pta_child_program') }}" type="text" id="ptaChildProgram" class="input-ucc" />
        </div>
        <div>
          <label class="label-ucc">Child/Ward's House / Section:</label>
          <input name="pta_child_hall" value="{{ old('pta_child_hall') }}" type="text" id="ptaChildHall" class="input-ucc" />
        </div>
      </div>

      <div id="runningMateSection" class="space-y-3 hidden">
        <h3 class="text-lg font-semibold mb-2">For Running Mates Only</h3>
        <div>
          <label class="label-ucc">Registration No:</label>
          <input name="running_mates_reg_number" value="{{ old('running_mates_reg_number') }}"  type="text" id="mateRegNumber" class="input-ucc" oninput="runningmateSearch(event)" />
          <div id="searchResultsRunningMates" class="mt-2"></div>
        </div>
        <div>
          <label class="label-ucc">Programme of Study:</label>
          <input readonly name="running_mates_program" value="{{ old('running_mates_program') }}" type="text" id="mateProgram" class="input-ucc" />
        </div>
        <div>
          <label class="label-ucc">Phone Number:</label>
          <input readonly  name="running_mates_phone" value="{{ old('running_mates_phone') }}" type="tel" id="matePhone" class="input-ucc" />
        </div>
        <div>
          <label class="inline-flex items-center">
            <input name="running_mates_status" type="checkbox" class="mr-2" />
            I (Running Mate) confirm the accuracy of my details provided above.
          </label>
        </div>
      </div>

      <div class="space-y-3">
        <h3 class="text-lg font-semibold mb-2">
          This nomination is supported by (Name and Address of two (2) persons)
        </h3>

        @foreach ([1 => 'one', 2 => 'two'] as $g => $word)
        <div class="rounded-xl border border-slate-200 p-4" data-guarantor="{{ $g }}">
          <h4 class="text-base font-medium mb-2">Guarantor {{ $word }}</h4>
          <div class="grid gap-3 sm:grid-cols-[150px_1fr]">
            <div>
              <label class="label-ucc" for="guarantor{{ $g }}IdType">ID type:</label>
              <select name="guarantor[{{ $g }}][id_type]" id="guarantor{{ $g }}IdType" class="input-ucc" data-g-type>
                <option value="student" @selected(old("guarantor.$g.id_type") !== 'staff')>Student ID</option>
                <option value="staff" @selected(old("guarantor.$g.id_type") === 'staff')>Staff ID</option>
              </select>
            </div>
            <div>
              <label class="label-ucc" for="guarantor{{ $g }}Reg" data-g-id-label>Student ID:</label>
              <input name="guarantor[{{ $g }}][reg_number]" value="{{ old("guarantor.$g.reg_number") }}" type="text" id="guarantor{{ $g }}Reg" class="input-ucc uppercase" autocomplete="off" data-g-id />
            </div>
          </div>
          <p class="mt-1 text-xs text-slate-500" data-g-status aria-live="polite">Type the ID to fill the details. If it is not found, fill them in yourself.</p>
          <input type="hidden" name="guarantor[{{ $g }}][hall]" id="guarantor{{ $g }}Hall" value="{{ old("guarantor.$g.hall") }}">
          <input type="hidden" name="guarantor[{{ $g }}][program]" id="guarantor{{ $g }}Program" value="{{ old("guarantor.$g.program") }}">
          <div class="mt-3">
            <label class="label-ucc" for="guarantor{{ $g }}Name">Name:</label>
            <input name="guarantor[{{ $g }}][name]" value="{{ old("guarantor.$g.name") }}" type="text" id="guarantor{{ $g }}Name" class="input-ucc" required />
          </div>
          <div>
            <label class="label-ucc" for="guarantor{{ $g }}Dept">Department / Occupation:</label>
            <input name="guarantor[{{ $g }}][department]" value="{{ old("guarantor.$g.department") }}" type="text" id="guarantor{{ $g }}Dept" class="input-ucc" required />
          </div>
          <div>
            <label class="label-ucc" for="guarantor{{ $g }}Phone">Phone Number:</label>
            <input name="guarantor[{{ $g }}][phone]" value="{{ old("guarantor.$g.phone") }}" type="tel" id="guarantor{{ $g }}Phone" class="input-ucc" required />
          </div>
          <div>
            <label class="label-ucc" for="guarantor{{ $g }}Email">Email:</label>
            <input name="guarantor[{{ $g }}][email]" value="{{ old("guarantor.$g.email") }}" type="email" id="guarantor{{ $g }}Email" class="input-ucc" required />
          </div>
          <div>
            <label class="label-ucc" for="guarantor{{ $g }}Date">Date:</label>
            <input name="guarantor[{{ $g }}][date]" value="{{ old("guarantor.$g.date", now()->toDateString()) }}" type="date" id="guarantor{{ $g }}Date" class="input-ucc" />
          </div>
          <div>
            <label class="inline-flex items-center">
              <input name="guarantor[{{ $g }}][verified]" type="checkbox" class="mr-2" @checked(old("guarantor.$g.verified")) />
              I (Guarantor {{ $g }}) support this nomination.
            </label>
          </div>
        </div>
        @endforeach
      </div>

      <div class="mt-6 flex justify-between">
        <button type="button" onclick="generatePrintableForm()" class="btn-ucc-outline m-1">
          Preview & Print Form
        </button>
        <button type="submit" name="action" value="save" class="btn-ucc m-1">
          Save & Continue
        </button>
        <button type="submit" name="action" value="submit" class="btn-ucc-gold m-1">
          Submit Nomination
        </button>
      </div>
    </form>
  </div>

  <!-- Printable Form -->
  <div id="printableForm" class="hidden max-w-4xl mx-auto bg-white p-6">
    <div class="text-center font-bold text-lg mb-4"><span class="currentAcademicYear"></span> <span id="printFormTitle">SRC/LOCAL NUGS ELECTIONS NOMINATION FORM</span></div>

    <div class="mb-6">
      <div class="font-semibold mb-2">INSTRUCTIONS</div>
      <p class="text-sm mb-4">
        Please, write your full name clearly against the post for which you wish to contest and provide the requested information. Falsification of any information leads to automatic disqualification.
        <strong>Note that Voucher expires 30th May, 2025</strong>
      </p>
    </div>

    <!-- Position applied for (any election) -->
    <div class="form-line"><div class="form-label">Position applied for:</div><div class="form-input" id="printGenericPosition"></div></div>

    <!-- SRC / NUGS -->
    <div id="srcPortfolioSection">
      <div class="form-line"><div class="form-label">SRC President:</div><div class="form-input" id="printPresident"></div></div>
      <div class="form-line"><div class="form-label">Running Mate:</div><div class="form-input" id="printRunningMate"></div></div>
      <div class="form-line"><div class="form-label">SRC Secretary:</div><div class="form-input" id="printSecretary"></div></div>
      <div class="form-line"><div class="form-label">SRC Treasurer:</div><div class="form-input" id="printTreasurer"></div></div>
      <div class="form-line"><div class="form-label">General Sports Secretary:</div><div class="form-input" id="printSports"></div></div>
      <div class="form-line"><div class="form-label">SRC Coordinating Secretary:</div><div class="form-input" id="printCoordinating"></div></div>
      <div class="form-line"><div class="form-label">SRC Public Relations Officer:</div><div class="form-input" id="printPRO"></div></div>
      <div class="form-line"><div class="form-label">Local NUGS President:</div><div class="form-input" id="printNUGS"></div></div>
      <div class="form-line"><div class="form-label">Local NUGS Secretary:</div><div class="form-input"></div></div>
      <div class="form-line"><div class="form-label">Women's Commissioner:</div><div class="form-input" id="printWomen"></div></div>
    </div>

    <!-- JCRC -->
    <div id="jcrcPortfolioSection" class="hidden">
      <div class="form-line"><div class="form-label">JCRC President:</div><div class="form-input" id="printJcrcPresident"></div></div>
      <div class="form-line"><div class="form-label">Running Mate:</div><div class="form-input" id="printJcrcRunningMate"></div></div>
      <div class="form-line"><div class="form-label">JCRC Secretary:</div><div class="form-input" id="printJcrcSecretary"></div></div>
      <div class="form-line"><div class="form-label">JCRC Treasurer:</div><div class="form-input" id="printJcrcTreasurer"></div></div>
      <div class="form-line"><div class="form-label">JCRC Welfare Chairperson:</div><div class="form-input" id="printJcrcWelfare"></div></div>
      <div class="form-line"><div class="form-label">JCRC Sport Secretary:</div><div class="form-input" id="printJcrcSports"></div></div>
      <div class="form-line"><div class="form-label">JCRC Library Chairperson:</div><div class="form-input" id="printJcrcLibrary"></div></div>
    </div>

    <!-- GRASAG -->
    <div id="grasagPortfolioSection" class="hidden">
      <div class="form-line"><div class="form-label">GRASAG President:</div><div class="form-input" id="printGrasagPresident"></div></div>
      <div class="form-line"><div class="form-label">Running Mate:</div><div class="form-input" id="printGrasagRunningMate"></div></div>
      <div class="form-line"><div class="form-label">GRASAG Secretary:</div><div class="form-input" id="printGrasagSecretary"></div></div>
      <div class="form-line"><div class="form-label">GRASAG Treasurer:</div><div class="form-input" id="printGrasagTreasurer"></div></div>
      <div class="form-line"><div class="form-label">GRASAG Financial Secretary:</div><div class="form-input" id="printGrasagFinancial"></div></div>
      <div class="form-line"><div class="form-label">GRASAG Organising Secretary:</div><div class="form-input" id="printGrasagOrganising"></div></div>
      <div class="form-line"><div class="form-label">GRASAG Women's Commissioner:</div><div class="form-input" id="printGrasagWomen"></div></div>
    </div>

    <!-- PTA -->
    <div id="ptaPortfolioSection" class="hidden">
      <div class="form-line"><div class="form-label">PTA Chairman:</div><div class="form-input" id="printPtaChairman"></div></div>
      <div class="form-line"><div class="form-label">PTA Vice Chairman:</div><div class="form-input" id="printPtaViceChairman"></div></div>
      <div class="form-line"><div class="form-label">PTA Treasurer:</div><div class="form-input" id="printPtaTreasurer"></div></div>
      <div class="form-line"><div class="form-label">PTA Financial Secretary:</div><div class="form-input" id="printPtaFinancial"></div></div>
      <div class="form-line"><div class="form-label">PTA Executive Member:</div><div class="form-input" id="printPtaExecutive"></div></div>
    </div>

    <div class="flex mt-6 ">
      <div class="w-1/2 pr-4">
        <div class="form-line">
          <div class="form-label" id="printHallLabel">Hall of affiliation:</div>
          <div class="form-input" id="printHall"></div>
        </div>
        <div class="form-line">
          <div class="form-label" id="printProgramLabel">Programme of Study:</div>
          <div class="form-input" id="printProgram"></div>
        </div>
        <div class="form-line">
          <div class="form-label" id="printRegLabel">Registration No:</div>
          <div class="form-input" id="printRegNumber"></div>
        </div>
        <div class="form-line">
          <div class="form-label">Phone Number:</div>
          <div class="form-input" id="printPhone"></div>
        </div>
        <div class="form-line">
          <div class="form-label">Signature:</div>
          <div class="signature-line"></div>
          <div class="form-label">Date:</div>
          <div class="signature-line"></div>
        </div>
      </div>
      <div class="w-1/2 pl-4">
        <div id="runningMatePrintSection">
          <div class="form-line"><div class="form-label">For Running Mates Only</div><div class="form-input"></div></div>
          <div class="form-line"><div class="form-label">Programme of Study:</div><div class="form-input" id="printMateProgram"></div></div>
          <div class="form-line"><div class="form-label">Registration No:</div><div class="form-input" id="printMateRegNumber"></div></div>
          <div class="form-line"><div class="form-label">Phone Number:</div><div class="form-input" id="printMatePhone"></div></div>
          <div class="form-line">
            <div class="form-label">Signature:</div>
            <div class="signature-line"></div>
            <div class="form-label">Date:</div>
            <div class="signature-line"></div>
          </div>
        </div>
        <div id="ptaWardPrintSection" class="hidden">
          <div class="form-line"><div class="form-label font-semibold">Child / Ward Info</div><div class="form-input"></div></div>
          <div class="form-line"><div class="form-label">Full Name:</div><div class="form-input" id="printPtaChildName"></div></div>
          <div class="form-line"><div class="form-label">Index / Pupil No:</div><div class="form-input" id="printPtaChildIndex"></div></div>
          <div class="form-line"><div class="form-label">Class / Grade:</div><div class="form-input" id="printPtaChildProgram"></div></div>
          <div class="form-line"><div class="form-label">House / Section:</div><div class="form-input" id="printPtaChildHall"></div></div>
        </div>
      </div>
    </div>

    <div class="mt-[150px]">
      <p>This nomination is supported by (Name and Address of two (2) persons)</p>

      <!-- Guarantor 1 (print) -->
      <div class="mt-4">
        <div class="form-line"><div class="form-label">1. Name:</div><div class="form-input" id="printGuarantor1Name"></div></div>
        <div class="form-line">
          <div class="form-label">Occupation:</div><div class="form-input" id="printGuarantor1Dept"></div>
          <div class="form-label">Phone Number:</div><div class="form-input" id="printGuarantor1Phone"></div>
        </div>
        <div class="form-line">
          <div class="form-label">Signature:</div><div class="signature-line"></div>
          <div class="form-label">Date:</div><div class="form-input" id="printGuarantor1Date"></div>
        </div>
      </div>

      <!-- Guarantor 2 (print) -->
      <div class="mt-4">
        <div class="form-line"><div class="form-label">2. Name:</div><div class="form-input" id="printGuarantor2Name"></div></div>
        <div class="form-line">
          <div class="form-label">Occupation:</div><div class="form-input" id="printGuarantor2Dept"></div>
          <div class="form-label">Phone Number:</div><div class="form-input" id="printGuarantor2Phone"></div>
        </div>
        <div class="form-line">
          <div class="form-label">Signature:</div><div class="signature-line"></div>
          <div class="form-label">Date:</div><div class="form-input" id="printGuarantor2Date"></div>
        </div>
      </div>
    </div>

    <p class="mt-4"><strong>NB:</strong> All aspirants must attach photocopies of the I.D.'s of their nominees and they must be students in good standing before they can endorse them.</p>

    <div class="mt-8">
      <div class="font-semibold">FOR OFFICE USE</div>
      <div class="form-line"><div class="form-label">Date submitted:</div><div class="form-input"></div></div>
      <div class="form-line"><div class="form-label">Approved [ ]</div><div class="form-label">Not Approved [ ]</div></div>
      <div class="form-line"><div class="form-label">Reason(s):</div><div class="form-input"></div></div>
      <div class="form-line">
        <div class="form-label">Signature (Chairman-Electoral Commission):</div><div class="signature-line"></div>
        <div class="form-label">Date:</div><div class="signature-line"></div>
      </div>
    </div>

    <!-- Declaration -->
    <div class="mt-[260px]">
      <div class="text-center font-bold mb-4">UNIVERSITY OF CAPE COAST</div>
      <div class="text-center font-bold mb-4">OFFICE OF THE DEAN OF STUDENTS</div>
      <div class="font-semibold text-center mb-4">DECLARATION TO ABIDE BY UCC REGULATIONS ON THE CONDUCT OF <span class="currentAcademicYear"> </span> ELECTIONS</div>

      <div class="declaration-box">
        <p>I, <span class="form-input inline-block w-64" id="printDeclareName"></span>,</p>
        <p>an aspirant in the <span id="printElectionType">SRC/L.NUGS/GRASAG/ICRC</span> elections, for the position of <span class="form-input inline-block w-64" id="printDeclarePortfolio"></span></p>
        <p>do hereby pledge to abide by all rules and regulations governing elections and students conduct on UCC campus during the electioneering and voting period, and that should I or any of my polling agents/supporters do contrary, I be disqualified from the said elections.</p>

        <div class="mt-8">
          <div class="form-line"><div class="form-label">Name:</div><div class="form-input" id="printDeclareName2"></div></div>
          <div class="form-line"><div class="form-label">Registration Number:</div><div class="form-input" id="printDeclareReg"></div></div>
          <div class="form-line"><div class="form-label">Signature:</div><div class="signature-line"></div></div>
        </div>
      </div>
    </div>

    <!-- Instructions -->
    <div class="mt-[550px]">
      <div class="font-semibold ">INSTRUCTIONS FOR SUBMISSION OF NOMINATION FORM</div>
      <p>You are to provide the following when submitting your nomination form to the Office of the Dean of Students:</p>
      <ol class="list-decimal pl-5 mt-4 space-y-2">
        <li>The original copy of the nomination form with thirteen (13) photocopies</li>
        <li>Evidence of your most recent CGPA (for medical students, evidence of academic records)</li>
        <li>Receipt of fees paid for the recent academic year</li>
        <li>Curriculum Vitae (All aspirants are expected to provide details (phone contact and e-mail address) of 2 referees (One of whom must be a Lecturer/Head of an Institution)</li>
        <li>Current medical report (from the University Hospital)</li>
        <li>Soft copy of your picture (in JPEG format) to be used throughout the election process (if you pass) to be sent via email students.affairs@ucc.edu.gh<br>Indicate your name, teaser and portfolio in the mail.</li>
        <li>Signed declaration form (see attached)</li>
      </ol>
    </div>

    <div class="no-print mt-8 text-center">
      <button onclick="window.print()" class="btn-ucc mr-3">Print Form</button>
      <button onclick="closePrintView()" class="btn-ucc-outline">Close</button>
    </div>
  </div>

  <script>
    const draftNominee = @json($draftNominee);
    const runningMateDraft = @json($runningMateDraft);
    const supporterOneDraft = @json($supporterOneDraft);
    const supporterTwoDraft = @json($supporterTwoDraft);

    let isPTAFlag = false;
    let isStaffFlag = false;
    let voucherType = 'student'; // default

    function setIfEmpty(id, value) {
      const el = document.getElementById(id);
      if (!el || value === null || value === undefined) return;
      let v = value;
      if (el.type === 'date' && typeof v === 'string' && v.includes('T')) v = v.slice(0, 10);
      if ('value' in el) {
        if (String(el.value).trim() === '') el.value = v;
      } else if (String(el.textContent).trim() === '') {
        el.textContent = v;
      }
    }

    document.addEventListener('DOMContentLoaded', function() {
      if (draftNominee) {
        setIfEmpty('portfolio', draftNominee.position);
        setIfEmpty('regNumber', draftNominee.reg_number);
        setIfEmpty('fullName', draftNominee.full_name);
        setIfEmpty('hall', draftNominee.hall);
        setIfEmpty('program', draftNominee.program);
        setIfEmpty('phone', draftNominee.phone);
        setIfEmpty('nominee_cgpa', draftNominee.nominee_cgpa);
        setIfEmpty('ptaAddress', draftNominee.pta_address);
        setIfEmpty('ptaNationalId', draftNominee.pta_national_id);
        setIfEmpty('ptaChildName', draftNominee.pta_child_name);
        setIfEmpty('ptaChildIndex', draftNominee.pta_child_index);
        setIfEmpty('ptaChildProgram', draftNominee.pta_child_program);
        setIfEmpty('ptaChildHall', draftNominee.pta_child_hall);

        if (runningMateDraft) {
          setIfEmpty('mateRegNumber', runningMateDraft.running_mates_reg_number);
          setIfEmpty('mateProgram', runningMateDraft.running_mates_program);
          setIfEmpty('matePhone', runningMateDraft.running_mates_phone);
          setIfEmpty('running_mates_cgpa', runningMateDraft.running_mates_cgpa);
          setIfEmpty('running_mates_full_name', runningMateDraft.running_mates_full_name);
          setIfEmpty('running_mates_hall', runningMateDraft.running_mates_hall);
          setIfEmpty('printRunningMate', runningMateDraft.running_mates_full_name);
        }

        if (supporterOneDraft) {
          setIfEmpty('guarantor1Reg', supporterOneDraft.reg_number);
          setIfEmpty('guarantor1Name', supporterOneDraft.name);
          setIfEmpty('guarantor1Dept', supporterOneDraft.department);
          setIfEmpty('guarantor1Phone', supporterOneDraft.phone);
          setIfEmpty('guarantor1Email', supporterOneDraft.email);
          setIfEmpty('guarantor1Date', supporterOneDraft.date);
        }

        if (supporterTwoDraft) {
          setIfEmpty('guarantor2Reg', supporterTwoDraft.reg_number);
          setIfEmpty('guarantor2Name', supporterTwoDraft.name);
          setIfEmpty('guarantor2Dept', supporterTwoDraft.department);
          setIfEmpty('guarantor2Phone', supporterTwoDraft.phone);
          setIfEmpty('guarantor2Email', supporterTwoDraft.email);
          setIfEmpty('guarantor2Date', supporterTwoDraft.date);
        }
      }

      const portfolioSelect = document.getElementById('portfolio');
      if (portfolioSelect) portfolioSelect.dispatchEvent(new Event('change'));
    });

    function setReadOnly(ids, readOnly) {
      ids.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.readOnly = readOnly;
      });
    }

    /* ============== PORTFOLIO → SHOW/HIDE + TOGGLE ============== */
    document.getElementById('portfolio').addEventListener('change', function() {
      const val = this.value;
      const isPTA = val.startsWith('PTA');
      const isStaff = !isPTA && val.startsWith('Staff');
      const isPresident = @json($runningMatePositions).includes(val);

      isPTAFlag = isPTA;
      isStaffFlag = isStaff;

      document.getElementById('runningMateSection').classList.toggle('hidden', !isPresident);
      document.getElementById('ptaSection').classList.toggle('hidden', !isPTA);

      // Fields stay editable; a successful ID lookup locks what it filled.
      document.getElementById('regNumberLabel').textContent =
        isPTA ? 'Staff No / National ID (Optional):' : @json($idLabel . ':');
      document.getElementById('programLabel').textContent =
        isPTA ? 'Occupation / Profession:' : @json($programLabel . ':');
      document.getElementById('hallLabel').textContent =
        isPTA ? 'Residential Address:' : @json($hallLabel . ':');
      document.getElementById('cgpaGroup')?.classList.toggle('hidden', isPTA);

      document.getElementById('formSubtitle').textContent =
        isPTA ? 'UCC Primary School South PTA Nomination Form' : 'UCC Nomination Form';
      document.getElementById('pageTitle').textContent =
        isPTA ? 'UCC Primary School South PTA Nomination Form'
              : 'UCC SRC/Local NUGS Elections Nomination Form';

      if (isPTA) {
        ['searchResults','searchResultsRunningMates']
          .forEach(id => { const el = document.getElementById(id); if (el) el.innerHTML = ''; });
      }

      document.getElementById('ptaChildName').required = isPTA;
      document.getElementById('ptaChildIndex').required = isPTA;
    });

    /* ============== ID LOOKUP (nominee, running mate, guarantors) ============== */
    // One lookup for everyone: our voter register first, then the university
    // records. Found → details are filled in and locked; not found → type them in.
    const LOOKUP_URL = @json(route('people.lookup'));
    const VOUCHER_TYPE = @json($voucherType);

    async function lookupPerson(type, id, withCgpa = false) {
      const params = new URLSearchParams({ type, id: id.trim().toUpperCase() });
      if (withCgpa) params.set('cgpa', '1');
      const res = await fetch(`${LOOKUP_URL}?${params}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      if (res.status === 404) return null;
      if (!res.ok) throw new Error(res.statusText);
      return res.json();
    }

    function fill(id, value, lock) {
      const el = document.getElementById(id);
      if (!el || value === null || value === undefined || value === '') return;
      el.value = value;
      if (lock) el.readOnly = true;
    }

    function unlock(ids) {
      ids.forEach((id) => { const el = document.getElementById(id); if (el) el.readOnly = false; });
    }

    function setStatus(el, text, tone) {
      if (!el) return;
      el.textContent = text;
      el.className = 'mt-1 text-xs ' + ({ ok: 'font-semibold text-green-700', warn: 'font-semibold text-amber-700' }[tone] || 'text-slate-500');
    }

    // CGPA: the visible box feeds the hidden field the server reads.
    const cgpaBox = document.getElementById('nomineeCgpaInput');
    cgpaBox?.addEventListener('input', () => { document.getElementById('nominee_cgpa').value = cgpaBox.value; });

    /* ---- Nominee: their ID comes from the voucher ---- */
    async function lookupNominee() {
      const status = document.getElementById('nomineeLookupStatus');
      const id = document.getElementById('regNumber').value;
      if (isPTAFlag || VOUCHER_TYPE === 'other' || !id) {
        setStatus(status, 'Fill in your details below.');
        return;
      }
      setStatus(status, 'Fetching your details…');
      try {
        const p = await lookupPerson(VOUCHER_TYPE, id, VOUCHER_TYPE === 'student');
        if (!p) {
          unlock(['fullName', 'hall', 'program', 'phone']);
          setStatus(status, 'We could not find your record. Fill in your details yourself.', 'warn');
          return;
        }
        fill('fullName', p.name, true);
        fill('hall', VOUCHER_TYPE === 'staff' ? (p.department || p.program) : p.hall, true);
        fill('program', p.program, true);
        fill('phone', p.phone, false); // phone numbers change: keep it editable
        if (VOUCHER_TYPE === 'student' && p.cgpa !== null && cgpaBox) {
          fill('nomineeCgpaInput', p.cgpa, true);
          document.getElementById('nominee_cgpa').value = p.cgpa;
        }
        setStatus(status, 'Details filled from your university record.' + (VOUCHER_TYPE === 'student' && p.cgpa === null ? ' Type your CGPA.' : ''), 'ok');
      } catch (e) {
        unlock(['fullName', 'hall', 'program', 'phone']);
        setStatus(status, 'Records are unavailable right now. Fill in your details yourself.', 'warn');
      }
    }

    document.addEventListener('DOMContentLoaded', () => {
      // A saved draft already has the details; only look up a fresh form.
      if (!document.getElementById('fullName').value || !document.getElementById('program').value) {
        lookupNominee();
      }
      if (cgpaBox && !cgpaBox.value) cgpaBox.value = document.getElementById('nominee_cgpa').value || '';
    });

    /* ---- Guarantors: student ID or staff ID ---- */
    document.querySelectorAll('[data-guarantor]').forEach((box) => {
      const g = box.dataset.guarantor;
      const typeSel = box.querySelector('[data-g-type]');
      const idInput = box.querySelector('[data-g-id]');
      const status = box.querySelector('[data-g-status]');
      const fields = [`guarantor${g}Name`, `guarantor${g}Dept`, `guarantor${g}Email`];
      let last = '';

      async function run() {
        const id = idInput.value.trim().toUpperCase();
        const key = typeSel.value + '|' + id;
        if (id.length < 3 || key === last) return;
        last = key;
        setStatus(status, 'Looking up…');
        try {
          const p = await lookupPerson(typeSel.value, id);
          if (!p) {
            unlock(fields);
            setStatus(status, `No ${typeSel.value} found with that ID. Fill in their details yourself.`, 'warn');
            return;
          }
          fill(`guarantor${g}Name`, p.name, true);
          fill(`guarantor${g}Dept`, p.department || p.program, false);
          fill(`guarantor${g}Phone`, p.phone, false);
          fill(`guarantor${g}Email`, p.email, false);
          document.getElementById(`guarantor${g}Hall`).value = p.hall_name || p.hall || (typeSel.value === 'staff' ? 'Staff' : '');
          document.getElementById(`guarantor${g}Program`).value = p.program || '';
          setStatus(status, `Found: ${p.name}. Check the phone and email.`, 'ok');
        } catch (e) {
          unlock(fields);
          setStatus(status, 'Lookup is unavailable right now. Fill in their details yourself.', 'warn');
        }
      }

      typeSel.addEventListener('change', () => {
        box.querySelector('[data-g-id-label]').textContent = typeSel.value === 'staff' ? 'Staff ID:' : 'Student ID:';
        last = '';
        unlock(fields);
        run();
      });
      idInput.addEventListener('change', run);
      idInput.addEventListener('blur', run);
      box.querySelector('[data-g-id-label]').textContent = typeSel.value === 'staff' ? 'Staff ID:' : 'Student ID:';
    });

    /* ---- Running mate: a student ID ---- */
    let mateTimer;
    function runningmateSearch(event) {
      clearTimeout(mateTimer);
      const resultsDiv = document.getElementById('searchResultsRunningMates');
      const id = event.target.value.trim();
      if (id.length < 3) { resultsDiv.innerHTML = ''; return; }
      mateTimer = setTimeout(async () => {
        resultsDiv.innerHTML = '<p class="text-sm text-slate-500">Looking up…</p>';
        try {
          const p = await lookupPerson('student', id, true);
          if (!p) {
            resultsDiv.innerHTML = '<p class="text-sm font-semibold text-amber-700">No student found with that ID. Check it and try again.</p>';
            return;
          }
          document.getElementById('printRunningMate').textContent = p.name;
          document.getElementById('mateProgram').value = p.program || '';
          document.getElementById('matePhone').value = p.phone || '';
          document.getElementById('running_mates_cgpa').value = p.cgpa ?? '';
          document.getElementById('running_mates_full_name').value = p.name;
          document.getElementById('running_mates_hall').value = p.hall || '';
          resultsDiv.innerHTML = `<p class="text-sm font-semibold text-green-700">Running mate: ${p.name.replace(/[<>&]/g, '')}${p.hall_name ? ' · ' + p.hall_name : ''}</p>`;
        } catch (e) {
          resultsDiv.innerHTML = '<p class="text-sm font-semibold text-amber-700">Lookup is unavailable right now. Try again shortly.</p>';
        }
      }, 500);
    }

    /* ============== ACADEMIC YEAR ============== */
    document.addEventListener('DOMContentLoaded', function() {
      const d = new Date();
      const y = d.getFullYear();
      const m = d.getMonth() + 1;
      const academicYear = (m >= 8) ? `${y}/${y + 1}` : `${y - 1}/${y}`;
      document.querySelectorAll('.currentAcademicYear').forEach(el => el.textContent = academicYear);
    });

    /* ============== PRINTABLE FORM ============== */
    function generatePrintableForm() {
      const portfolioSelect = document.getElementById('portfolio');
      const otherInput = document.getElementById('positionOther');
      const portfolio = portfolioSelect.value === '__other' && otherInput
        ? otherInput.value.trim()
        : portfolioSelect.value;
      const fullName = document.getElementById('fullName').value;
      const regNumber = document.getElementById('regNumber').value;
      const program = document.getElementById('program').value;
      const phone = document.getElementById('phone').value;
      const mateRegNumber = document.getElementById('mateRegNumber').value;
      const mateProgram = document.getElementById('mateProgram').value;
      const runningMateName = document.getElementById('printRunningMate').textContent;
      const matePhone = document.getElementById('matePhone').value;

      const g1 = {
        name: document.getElementById('guarantor1Name').value,
        dept: document.getElementById('guarantor1Dept').value,
        phone: document.getElementById('guarantor1Phone').value,
        date: document.getElementById('guarantor1Date').value,
      };
      const g2 = {
        name: document.getElementById('guarantor2Name').value,
        dept: document.getElementById('guarantor2Dept').value,
        phone: document.getElementById('guarantor2Phone').value,
        date: document.getElementById('guarantor2Date').value,
      };

      ['srcPortfolioSection','jcrcPortfolioSection','grasagPortfolioSection','ptaPortfolioSection']
        .forEach(id => document.getElementById(id).classList.add('hidden'));

      document.getElementById('printHallLabel').textContent = 'Hall of affiliation:';
      document.getElementById('printProgramLabel').textContent = 'Programme of Study:';
      document.getElementById('printRegLabel').textContent = 'Registration No:';
      document.getElementById('runningMatePrintSection').classList.remove('hidden');
      document.getElementById('ptaWardPrintSection').classList.add('hidden');
      document.getElementById('printElectionType').textContent = 'SRC/L.NUGS/GRASAG/ICRC';

      let formTitle = 'UCC ELECTIONS NOMINATION FORM';
      const isPTA = portfolio.startsWith('PTA');
      document.getElementById('printGenericPosition').textContent = portfolio;

      if (isPTA) {
        formTitle = 'UCC PRIMARY SCHOOL SOUTH PTA ELECTIONS NOMINATION FORM';
        document.getElementById('ptaPortfolioSection').classList.remove('hidden');
        document.getElementById('printPtaChairman').textContent     = portfolio === 'PTA Chairman' ? fullName : '';
        document.getElementById('printPtaViceChairman').textContent = portfolio === 'PTA Vice Chairman' ? fullName : '';
        document.getElementById('printPtaTreasurer').textContent    = portfolio === 'PTA Treasurer' ? fullName : '';
        document.getElementById('printPtaFinancial').textContent    = portfolio === 'PTA Financial secretary' ? fullName : '';
        document.getElementById('printPtaExecutive').textContent    = portfolio === 'PTA executive members' ? fullName : '';

        document.getElementById('printHallLabel').textContent = 'Residential Address:';
        document.getElementById('printProgramLabel').textContent = 'Occupation / Profession:';
        document.getElementById('printRegLabel').textContent = 'Staff / National ID:';

        document.getElementById('runningMatePrintSection').classList.add('hidden');
        document.getElementById('ptaWardPrintSection').classList.remove('hidden');
        document.getElementById('printPtaChildName').textContent    = document.getElementById('ptaChildName').value;
        document.getElementById('printPtaChildIndex').textContent   = document.getElementById('ptaChildIndex').value;
        document.getElementById('printPtaChildProgram').textContent = document.getElementById('ptaChildProgram').value;
        document.getElementById('printPtaChildHall').textContent    = document.getElementById('ptaChildHall').value;

        document.getElementById('printHall').textContent = document.getElementById('ptaAddress').value;
        document.getElementById('printElectionType').textContent = 'PTA';

      } else if (portfolio.includes('SRC') || portfolio.includes('NUGS')) {
        formTitle = 'SRC/LOCAL NUGS ELECTIONS NOMINATION FORM';
        document.getElementById('srcPortfolioSection').classList.remove('hidden');
        document.getElementById('printPresident').textContent    = portfolio === 'SRC President' ? fullName : '';
        document.getElementById('printSecretary').textContent    = portfolio === 'SRC Secretary' ? fullName : '';
        document.getElementById('printTreasurer').textContent    = portfolio === 'SRC Treasurer' ? fullName : '';
        document.getElementById('printSports').textContent       = portfolio === 'SRC General Sports Secretary' ? fullName : '';
        document.getElementById('printCoordinating').textContent = portfolio === 'SRC Coordinating Secretary' ? fullName : '';
        document.getElementById('printPRO').textContent          = portfolio === 'SRC Public Relations Officer' ? fullName : '';
        document.getElementById('printNUGS').textContent         = portfolio === 'Local NUGS President' ? fullName : '';
        document.getElementById('printWomen').textContent        = portfolio === "SRC Women's Commissioner" ? fullName : '';
        document.getElementById('printHall').textContent         = document.getElementById('hall')?.value || '';

      } else if (portfolio.includes('JCRC')) {
        formTitle = 'JCRC ELECTIONS NOMINATION FORM';
        document.getElementById('jcrcPortfolioSection').classList.remove('hidden');
        document.getElementById('printJcrcPresident').textContent = portfolio === 'JCRC President' ? fullName : '';
        document.getElementById('printJcrcSecretary').textContent = portfolio === 'JCRC Secretary' ? fullName : '';
        document.getElementById('printJcrcTreasurer').textContent = portfolio === 'JCRC Treasurer' ? fullName : '';
        document.getElementById('printJcrcWelfare').textContent   = portfolio === 'JCRC Welfare Chairperson' ? fullName : '';
        document.getElementById('printJcrcSports').textContent    = portfolio === 'JCRC Sport Secretary' ? fullName : '';
        document.getElementById('printJcrcLibrary').textContent   = portfolio === 'JCRC Library Chairperson' ? fullName : '';
        document.getElementById('printHall').textContent          = document.getElementById('hall')?.value || '';

      } else if (portfolio.includes('GRASAG')) {
        formTitle = 'GRASAG ELECTIONS NOMINATION FORM';
        document.getElementById('grasagPortfolioSection').classList.remove('hidden');
        document.getElementById('printGrasagPresident').textContent  = portfolio === 'GRASAG President' ? fullName : '';
        document.getElementById('printGrasagSecretary').textContent  = portfolio === 'GRASAG Secretary' ? fullName : '';
        document.getElementById('printGrasagTreasurer').textContent  = portfolio === 'GRASAG Treasurer' ? fullName : '';
        document.getElementById('printGrasagFinancial').textContent  = portfolio === 'GRASAG Financial Secretary' ? fullName : '';
        document.getElementById('printGrasagOrganising').textContent = portfolio === 'GRASAG Organising Secretary' ? fullName : '';
        document.getElementById('printGrasagWomen').textContent      = portfolio === "GRASAG Women's Commissioner" ? fullName : '';
        document.getElementById('printHall').textContent             = document.getElementById('hall')?.value || '';
      }

      document.getElementById('printFormTitle').textContent = formTitle;
      document.getElementById('printProgram').textContent = program;
      document.getElementById('printRegNumber').textContent = regNumber;
      document.getElementById('printPhone').textContent = phone;

      if (!isPTA) {
        if (portfolio === 'SRC President') document.getElementById('printRunningMate').textContent = runningMateName;
        if (portfolio === 'JCRC President') document.getElementById('printJcrcRunningMate').textContent = runningMateName;
        if (portfolio === 'GRASAG President') document.getElementById('printGrasagRunningMate').textContent = runningMateName;

        if (portfolio === 'SRC President' || portfolio === 'JCRC President' || portfolio === 'GRASAG President') {
          document.getElementById('printMateProgram').textContent = mateProgram;
          document.getElementById('printMateRegNumber').textContent = mateRegNumber;
          document.getElementById('printMatePhone').textContent = matePhone;
        }
      }

      // Guarantors (only name / occupation / phone / date now)
      document.getElementById('printGuarantor1Name').textContent  = g1.name;
      document.getElementById('printGuarantor1Dept').textContent  = g1.dept;
      document.getElementById('printGuarantor1Phone').textContent = g1.phone;
      document.getElementById('printGuarantor1Date').textContent  = g1.date;

      document.getElementById('printGuarantor2Name').textContent  = g2.name;
      document.getElementById('printGuarantor2Dept').textContent  = g2.dept;
      document.getElementById('printGuarantor2Phone').textContent = g2.phone;
      document.getElementById('printGuarantor2Date').textContent  = g2.date;

      document.getElementById('printDeclareName').textContent = fullName;
      document.getElementById('printDeclareName2').textContent = fullName;
      document.getElementById('printDeclarePortfolio').textContent = portfolio;
      document.getElementById('printDeclareReg').textContent = regNumber;

      document.getElementById('printableForm').classList.remove('hidden');
      document.querySelector('.no-print').classList.add('hidden');
    }

    function closePrintView() {
      document.getElementById('printableForm').classList.add('hidden');
      document.querySelector('.no-print').classList.remove('hidden');
    }
</script>
</body>
</html>
@else
<script>
	window.location.href = "{{ route('/normination-landing-page') }}";
</script>
@endauth