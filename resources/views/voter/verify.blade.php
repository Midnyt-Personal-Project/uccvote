@extends('layouts.ucc')

@section('title', 'Verify your voter status')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="card-ucc overflow-hidden">
        <div class="grid md:grid-cols-2">
            <div class="flex items-center justify-center bg-ucc-cream p-8">
                <img src="{{ asset('images/finger-print.jpg') }}" alt="" class="h-48 w-48 object-contain mix-blend-multiply">
            </div>
            <div class="p-6 sm:p-8">
                <span class="badge-scheduled">Step 1 of 2</span>
                <h1 class="mt-3 text-2xl font-extrabold text-ucc-navy">Verify that it’s you</h1>
                <p class="mt-2 text-slate-600">Sign in with your <strong>UCC Google account</strong> (the email the university has on record). This confirms your voter status in seconds.</p>
                <a href="{{ route('google.login') }}" class="btn-ucc mt-6 w-full py-3">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M21.35 11.1H12v2.8h5.35c-.23 1.4-1.7 4.1-5.35 4.1a6 6 0 1 1 0-12c1.86 0 3.1.79 3.82 1.47l2.6-2.5C16.83 3.5 14.64 2.5 12 2.5a9.5 9.5 0 1 0 0 19c5.48 0 9.1-3.85 9.1-9.27 0-.62-.07-1.1-.15-1.6Z"/></svg>
                    Continue with Google
                </a>
                <div class="mt-6 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                    <p class="font-semibold text-ucc-navy">Other ways to verify</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        <li>Tap the link in the SMS or email sent to you.</li>
                        <li>Visit your hall’s verification desk with your student ID.</li>
                    </ul>
                </div>
                <p class="mt-6 text-sm text-slate-500">Already verified? <a href="{{ route('/student') }}" class="font-semibold text-ucc-blue">Log in to vote →</a></p>
            </div>
        </div>
    </div>
</div>
@endsection
