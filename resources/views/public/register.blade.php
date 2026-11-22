@extends(auth()->check() && auth()->user()->hasRole(...\App\Models\User::STAFF_ROLES) ? 'layouts.admin' : 'layouts.ucc')

@section('title', 'Voter register')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 text-center">
        <h1 class="text-3xl font-extrabold text-ucc-navy">Am I registered to vote?</h1>
        <p class="mt-1 text-slate-600">Search with your index number or surname.</p>
    </div>

    <form method="GET" class="card-ucc mb-6 flex flex-col gap-3 p-4 sm:flex-row">
        <div class="relative flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"/>
            <input name="search" value="{{ $search }}" minlength="3" required class="input-ucc py-3 pl-10" placeholder="e.g. PS/ITC/21/0001">
        </div>
        <button class="btn-ucc py-3">Search</button>
    </form>

    <div class="mb-6 grid grid-cols-3 gap-3 text-center text-sm">
        <div class="card-ucc p-3"><p class="text-xs text-slate-500">University email</p><p class="text-xl font-bold text-ucc-navy">{{ number_format($intUsers) }}</p></div>
        <div class="card-ucc p-3"><p class="text-xs text-slate-500">Personal email</p><p class="text-xl font-bold text-ucc-navy">{{ number_format($norUsers) }}</p></div>
        <div class="card-ucc p-3"><p class="text-xs text-slate-500">No email</p><p class="text-xl font-bold text-ucc-navy">{{ number_format($emptyEmailUsers) }}</p></div>
    </div>

    @if ($users->isEmpty())
        @if (strlen((string) $search) >= 3)
            <x-ui.empty title="No match found" icon="search">If you believe you should be on the register, visit your hall’s verification desk.</x-ui.empty>
        @endif
    @else
        <div class="space-y-3">
            @foreach ($users as $user)
                <div class="card-ucc flex items-center gap-4 p-4">
                    <img src="{{ $user->image ?: asset('images/ucc.png') }}" alt="" loading="lazy" class="h-9 w-9 flex-none rounded-full bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold text-ucc-navy">{{ $user->firstName }} {{ $user->middleName }} {{ $user->lastName }}</p>
                        <p class="truncate text-sm text-slate-500">{{ \App\Support\Halls::name($user->hall) }} · {{ $user->email ?: 'No email on record' }}</p>
                    </div>
                    @if (in_array($user->action, ['verified', 'voted']))<span class="badge-live">Verified</span>@else<span class="badge-scheduled">Registered</span>@endif
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
</div>
@endsection
