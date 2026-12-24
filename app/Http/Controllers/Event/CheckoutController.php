<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventApplication;
use App\Services\EventMembershipService;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class CheckoutController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function show(string $id)
    {
        $application = EventApplication::query()
            ->with(['event', 'package'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        if ($application->payment_status === 'free' || (float) $application->amount <= 0) {
            $application->payment_status = 'free';
            $application->save();

            return redirect()->route('events.dashboard')
                ->with('success', 'No payment required. Registration confirmed at ' . $application->feeLabel());
        }

        if ($application->payment_status === 'paid') {
            return redirect()->route('events.dashboard')
                ->with('status', 'This registration is already paid.');
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(
            EventMembershipService::quotesForAmount((float) $application->amount, (string) ($application->currency ?: 'AED'))
        );
        $payCurrency = strtoupper(trim((string) request()->query('currency', '')));
        $clientSecret = null;
        $publishableKey = $payCurrency !== '' ? $stripe->publishableKeyForCurrency($payCurrency) : $stripe->publishableKey();
        $checkoutError = null;

        if (in_array($payCurrency, \App\Models\Event::CURRENCIES, true)) {
            try {
                $session = $this->createEmbeddedEventSession($application, $payCurrency, $stripe);
                $clientSecret = $session['client_secret'] ?? null;
                if (! $clientSecret || ! $publishableKey) {
                    $checkoutError = 'Stripe checkout could not be opened inside the login window.';
                }
            } catch (\Throwable $e) {
                Log::warning('Event Stripe checkout failed: ' . $e->getMessage());
                $checkoutError = 'Card checkout unavailable right now. Please choose pay later or contact the events team.';
            }
        }

        return view('events.public.checkout', [
            'application' => $application,
            'event' => $application->event,
            'package' => $application->package,
            'stripeReady' => $stripe->anyEventCurrencyEnabled(),
            'quotes' => $quotes,
            'payCurrency' => $payCurrency,
            'publishableKey' => $publishableKey,
            'clientSecret' => $clientSecret,
            'checkoutError' => $checkoutError,
        ]);
    }

    public function pay(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $application = EventApplication::query()
            ->with(['event', 'package'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        if ((float) $application->amount <= 0) {
            $application->payment_status = 'free';
            $application->save();
            EventRegistrationMailer::sendConfirmation($application);

            return redirect()->route('events.dashboard')->with('success', 'Registration confirmed (free).');
        }

        $payCurrency = strtoupper(trim((string) $request->input('pay_currency', '')));
        if ($payCurrency !== '' && ! $stripe->isEnabledForCurrency($payCurrency)) {
            return back()->withErrors(['pay' => 'Card checkout is unavailable right now. Please choose pay later or contact the events team.']);
        }
        if ($payCurrency !== '' && $stripe->isEnabledForCurrency($payCurrency)) {
            if (! in_array($payCurrency, \App\Models\Event::CURRENCIES, true)) {
                return back()->withErrors(['pay' => 'Choose to pay in USD, AED, SAR, GBP, OMR, or QAR.']);
            }
            $quotes = $stripe->applyEventCheckoutAvailability(
                EventMembershipService::quotesForAmount((float) $application->amount, (string) ($application->currency ?: 'AED'))
            );
            if (empty($quotes[$payCurrency]['available'])) {
                return back()->withErrors(['pay' => $payCurrency . ' payment is not available right now.']);
            }
            $application->payment_status = 'pending';
            $application->save();

            return redirect()->route('events.checkout.show', ['id' => $application->id, 'currency' => $payCurrency]);
        }

        $application->payment_status = 'unpaid';
        $application->save();

        return redirect()->route('events.dashboard')
            ->with('success', 'Registration saved. Amount due: ' . $application->feeLabel() . '.');
    }

    public function returnFromGateway(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $application = EventApplication::query()
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        $sessionId = trim((string) $request->query('session_id', ''));
        $paid = $application->payment_status === 'paid';

        $returnCurrency = strtoupper(trim((string) $request->query('currency', '')));
        if (! $paid && $sessionId !== '') {
            try {
                $session = $stripe->retrieveCheckoutSession($sessionId, $returnCurrency !== '' ? $returnCurrency : null);
                $paid = ($session->payment_status ?? '') === 'paid'
                    && (string) ($session->metadata->user_id ?? '') === (string) Auth::id()
                    && (string) ($session->metadata->event_application_id ?? '') === (string) $application->id;
            } catch (\Throwable $e) {
                Log::warning('Event Stripe return failed: ' . $e->getMessage());
            }
        }

        if (! $paid) {
            return redirect()->route('events.checkout.show', $application->id)
                ->withErrors(['pay' => 'Payment was not confirmed. Please try again.']);
        }

        if ($application->payment_status !== 'paid' && (float) $application->amount > 0) {
            $application->payment_status = 'paid';
            $application->save();
            $application->approveAndIssueIfPaid();
            EventRegistrationMailer::sendConfirmation($application, true);
        } elseif ($application->payment_status === 'paid') {
            $application->approveAndIssueIfPaid();
        }

        return redirect()->route('events.dashboard')
            ->with('success', 'Payment received. Registration confirmed.');
    }

    /**
     * @return array{client_secret: ?string, session_id: string}
     */
    private function createEmbeddedEventSession(EventApplication $application, string $payCurrency, StripeCheckoutService $stripe): array
    {
        if (! $stripe->isEnabledForCurrency($payCurrency)) {
            throw new \RuntimeException('Stripe is not configured.');
        }

        $quotes = $stripe->applyEventCheckoutAvailability(
            EventMembershipService::quotesForAmount((float) $application->amount, (string) ($application->currency ?: 'AED'))
        );
        $quote = $quotes[$payCurrency] ?? null;
        if (! is_array($quote) || empty($quote['available'])) {
            throw new \RuntimeException($payCurrency . ' payment is not available right now.');
        }

        $amount = (float) $quote['amount'];
        $cents = $stripe->stripeUnitAmount($amount, $payCurrency);
        $minCents = $stripe->stripeUnitAmount($stripe->stripeMinAmount($payCurrency), $payCurrency);
        if ($cents < $minCents) {
            throw new \RuntimeException($payCurrency . ' amount is too small to charge on Stripe.');
        }

        $client = $stripe->clientForCurrency($payCurrency);
        $session = $client->checkout->sessions->create([
            'mode' => 'payment',
            'ui_mode' => 'embedded',
            'return_url' => route('events.checkout.return', $application->id) . '?session_id={CHECKOUT_SESSION_ID}&currency=' . rawurlencode($payCurrency),
            'redirect_on_completion' => 'always',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payCurrency),
                    'unit_amount' => $cents,
                    'product_data' => [
                        'name' => trim((optional($application->event)->title ?: 'Berkeley Event') . (optional($application->package)->name ? ' — ' . $application->package->name : '')),
                    ],
                ],
            ]],
            'metadata' => [
                'event_application_id' => (string) $application->id,
                'user_id' => (string) Auth::id(),
                'charge_currency' => $payCurrency,
                'charge_amount' => (string) $amount,
            ],
        ]);

        return [
            'client_secret' => $session->client_secret ?? null,
            'session_id' => (string) $session->id,
        ];
    }
}
