@php
    $c = $contest ?? null;
    $dt = fn ($v) => $v ? $v->format('Y-m-d\TH:i') : '';
@endphp
<form method="POST" action="{{ $c ? route('contests.admin.update', $c->id) : route('contests.admin.store') }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if ($c) @method('PUT') @endif
    <div>
        <label class="label-ucc" for="title">Title</label>
        <input id="title" name="title" value="{{ old('title', $c?->title) }}" required class="input-ucc" placeholder="e.g. Mr & Miss UCC 2026">
    </div>
    <div>
        <label class="label-ucc" for="description">Short description <span class="font-normal text-slate-400">(optional)</span></label>
        <textarea id="description" name="description" rows="3" class="input-ucc">{{ old('description', $c?->description) }}</textarea>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label-ucc" for="price">Price per vote (GH₵)</label>
            <input id="price" name="price" type="number" step="0.01" min="0.1" value="{{ old('price', $c ? $c->vote_price / 100 : '1.00') }}" required class="input-ucc">
        </div>
        <div>
            <label class="label-ucc" for="max_votes_per_payment">Most votes per payment</label>
            <input id="max_votes_per_payment" name="max_votes_per_payment" type="number" min="1" value="{{ old('max_votes_per_payment', $c?->max_votes_per_payment ?? 1000) }}" required class="input-ucc">
        </div>
        <div>
            <label class="label-ucc" for="starts_at">Opens <span class="font-normal text-slate-400">(optional)</span></label>
            <input id="starts_at" name="starts_at" type="datetime-local" value="{{ old('starts_at', $dt($c?->starts_at)) }}" class="input-ucc">
        </div>
        <div>
            <label class="label-ucc" for="ends_at">Closes <span class="font-normal text-slate-400">(optional)</span></label>
            <input id="ends_at" name="ends_at" type="datetime-local" value="{{ old('ends_at', $dt($c?->ends_at)) }}" class="input-ucc">
        </div>
    </div>
    <div>
        <label class="label-ucc" for="status">Status</label>
        <select id="status" name="status" class="input-ucc">
            @foreach (['draft' => 'Draft (hidden)', 'live' => 'Live (taking votes between open and close)', 'closed' => 'Closed (results only)'] as $v => $l)
                <option value="{{ $v }}" @selected(old('status', $c?->status ?? 'draft') === $v)>{{ $l }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="label-ucc" for="banner">Banner image <span class="font-normal text-slate-400">(optional, wide picture)</span></label>
        <input id="banner" name="banner" type="file" accept="image/*" class="input-ucc">
    </div>
    <div class="space-y-2 text-sm">
        <input type="hidden" name="featured" value="0">
        <label class="flex items-center gap-2"><input type="checkbox" name="featured" value="1" @checked(old('featured', $c?->featured ?? true)) class="rounded"> Feature on the home page</label>
        <input type="hidden" name="show_tally" value="0">
        <label class="flex items-center gap-2"><input type="checkbox" name="show_tally" value="1" @checked(old('show_tally', $c?->show_tally ?? true)) class="rounded"> Show live vote counts to the public</label>
    </div>
    <button class="btn-ucc w-full">{{ $c ? 'Save contest' : 'Create contest' }}</button>
</form>
