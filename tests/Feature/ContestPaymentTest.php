<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\ContestNominee;
use App\Models\ContestPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ContestPaymentTest extends TestCase
{
    use RefreshDatabase;

    private Contest $contest;

    private ContestNominee $nominee;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.paystack.secret_key' => 'sk_test_secret', 'services.paystack.fake' => false, 'services.ussd.short_code' => '*928*55#']);

        $this->contest = Contest::create([
            'title' => 'Mr UCC', 'slug' => 'mr-ucc', 'vote_price' => 150, 'status' => 'live', 'featured' => true, 'show_tally' => true,
            'starts_at' => now()->subHour(), 'ends_at' => now()->addDay(),
        ]);
        $this->nominee = $this->contest->nominees()->create(['name' => 'Kwesi Mensah', 'code' => 'K12']);
    }

    private function signed(array $event): array
    {
        $body = json_encode($event);

        return [$body, ['HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, 'sk_test_secret'), 'CONTENT_TYPE' => 'application/json']];
    }

    public function test_landing_and_contest_pages_feature_the_contest(): void
    {
        $this->get('/')->assertOk()->assertSee('Vote for your favourite')->assertSee('Mr UCC')->assertSee('*928*55#');
        $this->get(route('contests.index'))->assertOk()->assertSee('Mr UCC');
        $this->get(route('contests.show', $this->contest))->assertOk()->assertSee('Kwesi Mensah')->assertSee('K12')->assertSee('Pay and vote');
    }

    public function test_draft_contest_is_hidden(): void
    {
        $this->contest->update(['status' => 'draft']);
        $this->get(route('contests.show', $this->contest))->assertNotFound();
        $this->get('/')->assertDontSee('Mr UCC');
    }

    public function test_web_payment_counts_votes_once_after_verification(): void
    {
        Http::fake([
            'api.paystack.co/transaction/initialize' => Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.com/abc']]),
            'api.paystack.co/transaction/verify/*' => Http::response(['status' => true, 'data' => ['status' => 'success', 'amount' => 1500, 'currency' => 'GHS']]),
        ]);

        $this->post(route('contests.pay', $this->contest), ['nominee' => $this->nominee->id, 'votes' => 10, 'email' => 'fan@example.com'])
            ->assertRedirect('https://checkout.paystack.com/abc');

        $payment = ContestPayment::sole();
        $this->assertSame(1500, $payment->amount); // set by the server: 10 × GH₵1.50
        $this->assertSame('pending', $payment->status);
        Http::assertSent(fn ($r) => str_contains($r->url(), 'initialize') && $r['amount'] === 1500 && $r['reference'] === $payment->reference);

        $this->get(route('contests.callback', ['reference' => $payment->reference]))->assertRedirect(route('contests.show', $this->contest))->assertSessionHas('success');
        $this->get(route('contests.callback', ['reference' => $payment->reference]))->assertSessionHas('success');

        $this->assertSame(10, $this->nominee->fresh()->votes);
        $this->assertSame('paid', $payment->fresh()->status);
    }

    public function test_underpaid_transaction_adds_no_votes(): void
    {
        $payment = $this->contest->payments()->create(['contest_nominee_id' => $this->nominee->id, 'reference' => 'R1', 'channel' => 'web', 'votes' => 10, 'amount' => 1500, 'email' => 'a@b.c']);
        Http::fake(['api.paystack.co/transaction/verify/*' => Http::response(['data' => ['status' => 'success', 'amount' => 100, 'currency' => 'GHS']])]);

        $this->get(route('contests.callback', ['reference' => 'R1']))->assertSessionHas('error');

        $this->assertSame(0, $this->nominee->fresh()->votes);
        $this->assertSame('failed', $payment->fresh()->status);
    }

    public function test_webhook_requires_valid_signature_and_is_idempotent(): void
    {
        $this->contest->payments()->create(['contest_nominee_id' => $this->nominee->id, 'reference' => 'R2', 'channel' => 'ussd', 'votes' => 4, 'amount' => 600, 'email' => 'x@y.z']);
        $event = ['event' => 'charge.success', 'data' => ['reference' => 'R2', 'status' => 'success', 'amount' => 600, 'currency' => 'GHS']];

        $this->call('POST', route('webhooks.paystack'), [], [], [], ['HTTP_X_PAYSTACK_SIGNATURE' => 'forged', 'CONTENT_TYPE' => 'application/json'], json_encode($event))->assertStatus(401);
        $this->assertSame(0, $this->nominee->fresh()->votes);

        [$body, $headers] = $this->signed($event);
        $this->call('POST', route('webhooks.paystack'), [], [], [], $headers, $body)->assertOk();
        $this->call('POST', route('webhooks.paystack'), [], [], [], $headers, $body)->assertOk();

        $this->assertSame(4, $this->nominee->fresh()->votes);
    }

    public function test_closed_contest_rejects_payment(): void
    {
        $this->contest->update(['ends_at' => now()->subMinute()]);

        $this->post(route('contests.pay', $this->contest), ['nominee' => $this->nominee->id, 'votes' => 1, 'email' => 'fan@example.com'])->assertStatus(422);
        $this->assertSame(0, ContestPayment::count());
    }

    public function test_ussd_flow_sends_mobile_money_prompt_then_webhook_counts_votes(): void
    {
        Http::fake(['api.paystack.co/charge' => Http::response(['status' => true, 'data' => ['status' => 'pay_offline', 'display_text' => 'Approve on phone']])]);
        $base = ['sessionID' => 'S1', 'userID' => 'u', 'msisdn' => '233241234567', 'network' => 'MTN'];

        $this->postJson(route('ussd.contests'), $base + ['newSession' => true, 'userData' => '*928*55#'])
            ->assertJson(['continueSession' => true])->assertJsonFragment(['sessionID' => 'S1'])->assertSee('See standings');
        $this->assertStringEndsWith('/api/ussd', route('ussd.contests'));
        $this->postJson(route('ussd.contests'), $base + ['newSession' => false, 'userData' => '1'])->assertSee('nominee');
        $this->postJson(route('ussd.contests'), $base + ['newSession' => false, 'userData' => 'zz9'])->assertJson(['continueSession' => true])->assertSee('Code not found');
        $this->postJson(route('ussd.contests'), $base + ['newSession' => false, 'userData' => 'k12'])->assertSee('Kwesi Mensah');
        $this->postJson(route('ussd.contests'), $base + ['newSession' => false, 'userData' => '20'])->assertSee('30.00');
        $this->postJson(route('ussd.contests'), $base + ['newSession' => false, 'userData' => '1'])->assertJson(['continueSession' => false])->assertSee('Approve');

        $payment = ContestPayment::sole();
        $this->assertSame(['ussd', 3000, '233241234567', 'pending'], [$payment->channel, $payment->amount, $payment->phone, $payment->status]);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/charge') && $r['mobile_money'] === ['phone' => '0241234567', 'provider' => 'mtn'] && $r['amount'] === 3000);
        $this->assertSame(0, $this->nominee->fresh()->votes);

        [$body, $headers] = $this->signed(['event' => 'charge.success', 'data' => ['reference' => $payment->reference, 'status' => 'success', 'amount' => 3000, 'currency' => 'GHS']]);
        $this->call('POST', route('webhooks.paystack'), [], [], [], $headers, $body)->assertOk();
        $this->assertSame(20, $this->nominee->fresh()->votes);
    }

    public function test_ussd_standings_and_nominee_check(): void
    {
        $this->nominee->update(['category' => 'Mr UCC', 'votes' => 40]);
        $this->contest->nominees()->create(['name' => 'Yaw Ofori', 'code' => 'Y20', 'category' => 'Mr UCC', 'votes' => 90]);
        $this->contest->nominees()->create(['name' => 'Esi Badu', 'code' => 'E30', 'category' => 'Miss UCC', 'votes' => 15]);
        Contest::create(['title' => 'Hall Awards', 'slug' => 'hall-awards', 'vote_price' => 100, 'status' => 'closed', 'show_tally' => false]);
        $base = ['sessionID' => 'S3', 'userID' => 'u', 'msisdn' => '233241234567', 'network' => 'MTN'];
        $ussd = fn (string $in, bool $new = false) => $this->postJson(route('ussd.contests'), $base + ['newSession' => $new, 'userData' => $in]);

        // Standings: contest → category → ranked list, ends the session.
        $ussd('', true);
        $ussd('2')->assertSee('Mr UCC')->assertSee('Hall Awards');
        $ussd('1')->assertSee('Choose a category');
        $res = $ussd('2')->assertJson(['continueSession' => false]); // categories sorted: Miss UCC, Mr UCC
        $this->assertMatchesRegularExpression('/1\. Yaw Ofori 90\n2\. Kwesi Mensah 40/', $res->json('message'));
        $this->assertLessThanOrEqual(160, mb_strlen($res->json('message')));

        // Hidden tallies stay hidden on USSD too.
        $ussd('', true);
        $ussd('2');
        $ussd('2')->assertSee('hidden');

        // Check one nominee by code.
        $ussd('', true);
        $ussd('3');
        $ussd('k12')->assertSee('40 votes, position 2 of 2')->assertJson(['continueSession' => false]);
    }

    public function test_ussd_cancel_and_webhook_key(): void
    {
        $base = ['sessionID' => 'S2', 'userID' => 'u', 'msisdn' => '233241234567', 'network' => 'MTN'];
        $this->postJson(route('ussd.contests'), $base + ['newSession' => true, 'userData' => ''])->assertOk();
        $this->postJson(route('ussd.contests'), $base + ['userData' => '1']);
        $this->postJson(route('ussd.contests'), $base + ['userData' => 'K12']);
        $this->postJson(route('ussd.contests'), $base + ['userData' => '2']);
        $this->postJson(route('ussd.contests'), $base + ['userData' => '2'])->assertSee('Cancelled')->assertJson(['continueSession' => false]);
        $this->assertSame(0, ContestPayment::count());

        config(['services.ussd.webhook_key' => 'k3y']);
        $this->postJson(route('ussd.contests'), $base + ['newSession' => true])->assertForbidden();
        $this->postJson(route('ussd.contests', ['key' => 'k3y']), $base + ['newSession' => true])->assertOk();
    }

    public function test_admin_manages_contest_and_nominees(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('contests.admin.index'))->assertOk()->assertSee('Mr UCC');
        $this->actingAs($admin)->post(route('contests.admin.store'), [
            'title' => 'Hall Week Awards', 'price' => '2.50', 'max_votes_per_payment' => 500, 'status' => 'draft', 'featured' => '1', 'show_tally' => '0',
        ])->assertRedirect();

        $contest = Contest::where('title', 'Hall Week Awards')->sole();
        $this->assertSame([250, 'hall-week-awards', true, false], [$contest->vote_price, $contest->slug, $contest->featured, $contest->show_tally]);

        $this->actingAs($admin)->post(route('contests.admin.nominees.store', $contest->id), ['name' => 'Ama Serwaa', 'category' => 'Best Dressed'])->assertRedirect();
        $nominee = $contest->nominees()->sole();
        $this->assertMatchesRegularExpression('/^[A-Z]\d{2,3}$/', $nominee->code);
        $this->actingAs($admin)->get(route('contests.admin.show', $contest->id))->assertOk()->assertSee('Ama Serwaa')->assertSee($nominee->code);

        // Hidden tallies stay hidden.
        $contest->update(['status' => 'live']);
        $this->getJson(route('contests.tally', $contest))->assertNotFound();

        $voter = User::factory()->create(['role' => 'voter']);
        $this->actingAs($voter)->get(route('contests.admin.index'))->assertForbidden();
    }

    public function test_fake_mode_counts_votes_without_paystack_locally(): void
    {
        config(['services.paystack.fake' => true, 'services.paystack.secret_key' => null]);
        Http::fake();

        $this->post(route('contests.pay', $this->contest), ['nominee' => $this->nominee->id, 'votes' => 3, 'email' => 'fan@example.com'])
            ->assertRedirect(route('contests.show', $this->contest))->assertSessionHas('success');

        $this->assertSame(3, $this->nominee->fresh()->votes);
        Http::assertNothingSent();
    }
}
