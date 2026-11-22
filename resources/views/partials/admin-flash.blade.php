@if (session('success'))
    <div class="mb-4 flex items-start gap-3 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-green-900" role="status">
        <svg class="mt-0.5 h-5 w-5 flex-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span>{{ session('success') }}</span>
    </div>
@endif
@if (session('error'))
    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900" role="alert">{{ session('error') }}</div>
@endif
@foreach ($errors->all() as $error)
    <div class="mb-2 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-900" role="alert">{{ $error }}</div>
@endforeach
