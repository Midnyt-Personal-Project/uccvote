<?php

namespace App\Http\Controllers;

use App\Models\Contest;
use App\Models\ContestNominee;
use App\Models\ContestPayment;
use App\Services\Payments\Paystack;
use App\Services\Sms\PhoneNumber;
use App\Support\ContestVotes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Public side of paid voting: browse contests, buy votes, payment callback and webhook. */
class ContestController extends Controller
{
    public function __construct(private Paystack $paystack) {}

    public function index()
    {
        return view('contests.index', [
            'contests' => Contest::public()->withCount('nominees')->withSum('nominees as total_votes', 'votes')
                ->orderByRaw("CASE WHEN status = 'live' THEN 0 ELSE 1 END")->latest('ends_at')->get(),
            'shortCode' => config('services.ussd.short_code'),
        ]);
    }

    public function show(Contest $contest)
    {
        abort_unless(in_array($contest->status, ['live', 'closed'], true), 404);

        $nominees = $contest->nominees()->orderByDesc($contest->show_tally ? 'votes' : 'name')->orderBy('name')->get();

        return view('contests.show', [
            'contest' => $contest,
            'groups' => $nominees->groupBy(fn ($n) => $n->category ?: 'Nominees'),
            'totalVotes' => $nominees->sum('votes'),
            'shortCode' => config('services.ussd.short_code'),
            'canPay' => $this->paystack->configured() || $this->paystack->fake(),
        ]);
    }

    public function pay(Request $request, Contest $contest)
    {
        abort_unless($contest->isOpen(), 422, 'Voting for this contest is closed.');

        $data = $request->validate([
            'nominee' => 'required|integer',
            'votes' => 'required|integer|min:1|max:'.$contest->max_votes_per_payment,
            'email' => 'required|email:filter|max:150',
            'phone' => 'nullable|string|max:20',
        ]);

        $nominee = $contest->nominees()->findOrFail($data['nominee']);

        $payment = ContestPayment::create([
            'contest_id' => $contest->id,
            'contest_nominee_id' => $nominee->id,
            'reference' => ContestPayment::newReference(),
            'channel' => 'web',
            'votes' => $data['votes'],
            'amount' => $data['votes'] * $contest->vote_price,
            'email' => strtolower($data['email']),
            'phone' => PhoneNumber::toGhanaMsisdn($data['phone'] ?? null),
        ]);

        if ($this->paystack->fake()) {
            ContestVotes::settle($payment->reference, ['status' => 'success', 'amount' => $payment->amount, 'currency' => 'GHS']);

            return redirect()->route('contests.show', $contest)->with('success', "Test mode: {$payment->votes} vote(s) added for {$nominee->name}. No money was taken.");
        }

        try {
            $url = $this->paystack->initialize($payment->email, $payment->amount, $payment->reference, route('contests.callback'), [
                'contest' => $contest->title,
                'nominee' => $nominee->name,
                'votes' => $payment->votes,
            ]);
        } catch (\Throwable $e) {
            report($e);
            $payment->update(['status' => 'failed', 'gateway_message' => mb_substr($e->getMessage(), 0, 250)]);

            return back()->withInput()->with('error', 'Online payment is not available right now. Please try again shortly'.($this->shortCodeHint()).'.');
        }

        return redirect()->away($url);
    }

    /** Paystack sends the payer back here. We check the payment with Paystack ourselves. */
    public function callback(Request $request)
    {
        $reference = (string) $request->query('reference', $request->query('trxref', ''));
        $payment = ContestPayment::with(['contest', 'nominee'])->where('reference', $reference)->first();

        abort_unless($payment, 404);

        try {
            $paid = ContestVotes::settle($reference, $this->paystack->verify($reference));
        } catch (\Throwable $e) {
            report($e);
            $paid = false;
        }

        $payment->refresh();

        return redirect()->route('contests.show', $payment->contest)->with(
            $paid ? 'success' : 'error',
            $paid
                ? "Thank you! {$payment->votes} vote(s) for {$payment->nominee->name} have been counted."
                : ($payment->status === 'failed'
                    ? 'The payment did not go through, so no votes were added.'
                    : 'We are still waiting for the payment to be confirmed. Your votes will be added as soon as it is.')
        );
    }

    /** Server-to-server notice from Paystack. Signed with our secret key. */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();

        if (! $this->paystack->validSignature($payload, $request->header('x-paystack-signature'))) {
            Log::warning('[Contest] Paystack webhook with a bad signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $event = json_decode($payload, true) ?: [];

        if (($event['event'] ?? null) === 'charge.success' && filled($event['data']['reference'] ?? null)) {
            ContestVotes::settle($event['data']['reference'], (array) $event['data']);
        }

        return response()->json(['ok' => true]);
    }

    /** Live numbers for the landing page and contest page (respects hidden tallies). */
    public function tally(Contest $contest)
    {
        abort_unless($contest->status !== 'draft' && $contest->show_tally, 404);

        return response()->json($contest->nominees()->pluck('votes', 'id'));
    }

    private function shortCodeHint(): string
    {
        return ($code = config('services.ussd.short_code')) ? ", or dial {$code} to vote with mobile money" : '';
    }
}
