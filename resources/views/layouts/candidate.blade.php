@extends('layouts.ucc')

@section('header-actions')
    @php $me = auth('candidates')->user(); @endphp
    <nav class="flex items-center gap-1 sm:gap-2">
        <a href="{{ route('/camp') }}" class="rounded-lg px-3 py-1.5 font-semibold {{ request()->routeIs('/camp') ? 'bg-white/15' : 'hover:bg-white/10' }}">Dashboard</a>
        <a href="{{ route('/update-candidate-profile') }}" class="rounded-lg px-3 py-1.5 font-semibold {{ request()->routeIs('/update-candidate-profile') ? 'bg-white/15' : 'hover:bg-white/10' }}">Profile</a>
        <form action="{{ route('logout') }}" method="POST">@csrf<button class="rounded-lg border border-white/30 px-3 py-1.5 font-semibold hover:bg-white/10">Log out</button></form>
    </nav>
@endsection
