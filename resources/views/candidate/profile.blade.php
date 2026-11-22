@extends('layouts.candidate')

@section('title', 'My profile')

@section('content')
@php $locked = optional($candidate->poll)->status !== 'inactive'; @endphp
<form method="POST" action="{{ route('profile.candidate.update') }}" enctype="multipart/form-data" class="mx-auto grid max-w-4xl gap-6 lg:grid-cols-2">
    @csrf
    <x-ui.section title="Ballot profile" :description="$locked ? 'Locked: voting has started, so your ballot details can no longer change.' : 'This is what voters see on the ballot.'">
        <div class="space-y-4">
            <div class="flex items-center gap-4">
                <img data-preview src="{{ asset('storage/'.$candidate->image_path) }}" alt="" class="h-24 w-24 rounded-2xl bg-slate-100 object-cover" onerror="this.src='{{ asset('images/ucc.png') }}'">
                <div class="flex-1"><label class="label-ucc" for="photo">Photo</label><input id="photo" name="photo" type="file" accept="image/*" @disabled($locked) class="input-ucc py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-ucc-navy file:px-3 file:py-1.5 file:text-white"></div>
            </div>
            <div><label class="label-ucc" for="teaser">Campaign slogan</label><input id="teaser" name="teaser" value="{{ old('teaser', $candidate->teaser) }}" maxlength="160" @disabled($locked) class="input-ucc"></div>
            <div><label class="label-ucc" for="biography">Biography</label><textarea id="biography" name="biography" rows="5" @disabled($locked) class="input-ucc">{{ old('biography', $candidate->biography) }}</textarea></div>
        </div>
    </x-ui.section>

    <x-ui.section title="Change password">
        <div class="space-y-4">
            <div><label class="label-ucc" for="current_password">Current password</label><input id="current_password" type="password" name="current_password" class="input-ucc"></div>
            <div><label class="label-ucc" for="password">New password</label><input id="password" type="password" name="password" class="input-ucc"></div>
            <div><label class="label-ucc" for="password_confirmation">Repeat new password</label><input id="password_confirmation" type="password" name="password_confirmation" class="input-ucc"></div>
        </div>
    </x-ui.section>

    <div class="flex justify-end lg:col-span-2"><button class="btn-ucc-gold px-8">Save</button></div>
</form>
@endsection

@push('scripts')
<script>
    document.getElementById('photo')?.addEventListener('change', (e) => {
        const f = e.target.files[0];
        if (f) document.querySelector('[data-preview]').src = URL.createObjectURL(f);
    });
</script>
@endpush
