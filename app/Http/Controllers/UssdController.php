<?php

namespace App\Http\Controllers;

use App\Jobs\ChargeContestMobileMoney;
use App\Models\Contest;
use App\Models\ContestNominee;
use App\Models\ContestPayment;
use App\Services\Payments\Paystack;
use App\Services\Sms\PhoneNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * USSD for paid voting (Arkesel USSD request/response format).
 * Give Arkesel this callback URL: POST https://<domain>/api/ussd
 *
 *   1. Vote          nominee code → number of votes → confirm → mobile money prompt
 *   2. Standings     pick a contest (and category) → top nominees with votes
 *   3. Check nominee nominee code → their votes and position
 */
class UssdController extends Controller
{
    /** Phones show about 160 characters per screen. */
    private const MAX_CHARS = 160;

    public function handle(Request $request)
    {
        $key = config('services.ussd.webhook_key');
        abort_if(filled($key) && ! hash_equals((string) $key, (string) $request->query('key')), 403);

        $sessionId = (string) $request->input('sessionID');
        $msisdn = (string) $request->input('msisdn');
        $new = $request->boolean('newSession');
        $cacheKey = 'ussd:'.sha1($sessionId);

        $state = $new ? [] : Cache::get($cacheKey, []);
        $input = $new ? '' : trim((string) $request->input('userData'));

        [$message, $continue, $state] = $this->step($state, $input, $msisdn, (string) $request->input('network'));

        $continue ? Cache::put($cacheKey, $state, now()->addMinutes(5)) : Cache::forget($cacheKey);

        return response()->json([
            'sessionID' => $sessionId,
            'userID' => $request->input('userID'),
            'msisdn' => $msisdn,
            'message' => $message,
            'continueSession' => $continue,
        ]);
    }

    /** @return array{0: string, 1: bool, 2: array} message, keep session open, new state */
    private function step(array $state, string $input, string $msisdn, string $network): array
    {
        return match ($state['step'] ?? 'start') {
            'start' => $this->menu(),
            'menu' => $this->chooseMenu($input),
            'code' => $this->enterCode($input, $state),
            'votes' => $this->enterVotes($input, $state),
            'confirm' => $this->confirm($input, $state, $msisdn, $network),
            'pick_contest' => $this->pickContest($input, $state),
            'pick_category' => $this->pickCategory($input, $state),
            'check_code' => $this->checkNominee($input, $state),
            default => $this->menu(),
        };
    }

    // ---- Main menu ----

    private function menu(): array
    {
        if (! Contest::public()->exists()) {
            return ["UCC e-Vote\nThere is no paid voting right now.", false, []];
        }

        return ["UCC e-Vote\n1. Vote for a nominee\n2. See standings\n3. Check a nominee", true, ['step' => 'menu']];
    }

    private function chooseMenu(string $input): array
    {
        return match ($input) {
            '1' => Contest::open()->exists()
                ? ["Enter the nominee's code\n(shown on their poster or online):", true, ['step' => 'code']]
                : ['No contest is taking votes right now. Dial again and choose 2 to see standings.', false, []],
            '2' => $this->contestList(),
            '3' => ["Enter the nominee's code:", true, ['step' => 'check_code']],
            default => ["Choose 1, 2 or 3.\n1. Vote for a nominee\n2. See standings\n3. Check a nominee", true, ['step' => 'menu']],
        };
    }

    // ---- 1. Vote ----

    private function enterCode(string $input, array $state): array
    {
        $nominee = $this->findNominee($input);

        if (! $nominee || ! $nominee->contest->isOpen()) {
            return ["Code not found or voting closed.\nEnter the nominee's code:", true, $state];
        }

        $contest = $nominee->contest;

        return [
            $this->fit(Str::limit($nominee->name, 30)."\n".Str::limit($contest->title, 30)."\n".$contest->priceLabel()." per vote.\nHow many votes? (1-{$contest->max_votes_per_payment})"),
            true,
            ['step' => 'votes', 'nominee' => $nominee->id],
        ];
    }

    private function enterVotes(string $input, array $state): array
    {
        $nominee = $this->openNominee($state);

        if (! $nominee) {
            return ['Voting for this contest has closed.', false, []];
        }

        $contest = $nominee->contest;
        $votes = ctype_digit($input) ? (int) $input : 0;

        if ($votes < 1 || $votes > $contest->max_votes_per_payment) {
            return ["Enter a number from 1 to {$contest->max_votes_per_payment}:", true, $state];
        }

        return [
            $this->fit('Pay '.Contest::money($votes * $contest->vote_price)." for {$votes} vote(s) for ".Str::limit($nominee->name, 30)."?\n1. Confirm\n2. Cancel"),
            true,
            array_merge($state, ['step' => 'confirm', 'votes' => $votes]),
        ];
    }

    private function confirm(string $input, array $state, string $msisdn, string $network): array
    {
        if ($input !== '1') {
            return ['Cancelled. No money was taken.', false, []];
        }

        $nominee = $this->openNominee($state);

        if (! $nominee) {
            return ['Voting for this contest has closed. No money was taken.', false, []];
        }

        $contest = $nominee->contest;
        $phone = PhoneNumber::toGhanaMsisdn($msisdn);

        if (! $phone || (! Paystack::providerFor($network) && ! app(Paystack::class)->fake())) {
            return ["Mobile money is not available on this line.\nVote online: ".route('contests.show', $contest), false, []];
        }

        $payment = ContestPayment::create([
            'contest_id' => $contest->id,
            'contest_nominee_id' => $nominee->id,
            'reference' => ContestPayment::newReference(),
            'channel' => 'ussd',
            'votes' => $state['votes'],
            'amount' => $state['votes'] * $contest->vote_price,
            'email' => $phone.'@ussd.vote.ucc.edu.gh', // Paystack needs an email; this one is never mailed.
            'phone' => $phone,
            'network' => strtoupper($network) ?: null,
        ]);

        // Charge after the USSD reply is sent so the menu does not time out.
        ChargeContestMobileMoney::dispatchAfterResponse($payment->id);

        return ['Approve the '.Contest::money($payment->amount)." mobile money prompt on your phone.\nYour votes count once payment is confirmed. Thank you!", false, []];
    }

    // ---- 2. Standings ----

    /** Contests to choose from: open ones first, then recently closed. */
    private function contests()
    {
        return Contest::public()
            ->orderByRaw("CASE WHEN status = 'live' THEN 0 ELSE 1 END")
            ->latest('ends_at')->take(5)->get();
    }

    private function contestList(): array
    {
        $contests = $this->contests();

        if ($contests->count() === 1) {
            return $this->pickContest('1', ['ids' => [$contests->first()->id]]);
        }

        $lines = $contests->values()->map(fn ($c, $i) => ($i + 1).'. '.Str::limit($c->title, 28));

        return ["See standings for:\n".$lines->implode("\n"), true, ['step' => 'pick_contest', 'ids' => $contests->pluck('id')->all()]];
    }

    private function pickContest(string $input, array $state): array
    {
        $id = $state['ids'][(int) $input - 1] ?? null;
        $contest = $id ? Contest::public()->find($id) : null;

        if (! $contest) {
            return ['Choose a number from the list.', false, []];
        }

        if (! $contest->show_tally) {
            return [$this->fit("{$contest->title}\nThe vote counts are hidden until the results are announced."), false, []];
        }

        $categories = $contest->nominees()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category');

        if ($categories->count() > 1) {
            $lines = $categories->values()->map(fn ($c, $i) => ($i + 1).'. '.Str::limit($c, 28));

            return [$this->fit("{$contest->title}\nChoose a category:\n".$lines->implode("\n")), true, ['step' => 'pick_category', 'contest' => $contest->id, 'categories' => $categories->all()]];
        }

        return [$this->standings($contest), false, []];
    }

    private function pickCategory(string $input, array $state): array
    {
        $contest = Contest::public()->find($state['contest'] ?? 0);
        $category = $state['categories'][(int) $input - 1] ?? null;

        if (! $contest || ! $category) {
            return ['Choose a number from the list.', false, []];
        }

        return [$this->standings($contest, $category), false, []];
    }

    /** Top nominees, as many as fit on one screen. */
    private function standings(Contest $contest, ?string $category = null): string
    {
        $nominees = $contest->nominees()
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderByDesc('votes')->orderBy('name')->take(6)->get();

        $text = Str::limit($category ?: $contest->title, 30).($contest->isOpen() ? '' : ' (final)');

        foreach ($nominees as $i => $n) {
            $line = "\n".($i + 1).'. '.Str::limit($n->name, 18, '').' '.number_format($n->votes);

            if (mb_strlen($text.$line) > self::MAX_CHARS) {
                break;
            }

            $text .= $line;
        }

        return $text;
    }

    // ---- 3. Check one nominee ----

    private function checkNominee(string $input, array $state): array
    {
        $nominee = $this->findNominee($input);

        if (! $nominee || $nominee->contest->status === 'draft') {
            return ["Code not found.\nEnter the nominee's code:", true, $state];
        }

        $contest = $nominee->contest;

        if (! $contest->show_tally) {
            return [$this->fit("{$nominee->name}\n{$contest->title}\nVote counts are hidden until the results are announced."), false, []];
        }

        $rivals = $contest->nominees()->where('category', $nominee->category);
        $position = (clone $rivals)->where('votes', '>', $nominee->votes)->count() + 1;
        $total = $rivals->count();
        $state = $contest->isOpen() ? 'Voting is open: choose 1 on the main menu to vote.' : 'Voting has closed.';

        return [$this->fit("{$nominee->name}".($nominee->category ? " ({$nominee->category})" : '')."\n".number_format($nominee->votes)." votes, position {$position} of {$total}.\n{$state}"), false, []];
    }

    // ---- Helpers ----

    private function findNominee(string $code): ?ContestNominee
    {
        return $code === '' ? null : ContestNominee::with('contest')->where('code', strtoupper($code))->first();
    }

    private function openNominee(array $state): ?ContestNominee
    {
        $nominee = ContestNominee::with('contest')->find($state['nominee'] ?? 0);

        return $nominee && $nominee->contest->isOpen() ? $nominee : null;
    }

    private function fit(string $text): string
    {
        return mb_strlen($text) > self::MAX_CHARS ? mb_substr($text, 0, self::MAX_CHARS - 1).'…' : $text;
    }
}
