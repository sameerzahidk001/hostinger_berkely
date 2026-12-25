<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;
use App\Services\JournalSetupService;
use App\Services\JournalSubscriptionService;
use App\Services\NoonCheckoutService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function index()
    {
        $user = Auth::user();
        $types = JournalSubscriptionType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
        $current = JournalUserSubscription::query()
            ->with('type')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get();

        return view('journal.subscriptions', compact('user', 'types', 'current'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'subscription_type_id' => 'required|integer',
        ]);
        $type = JournalSubscriptionType::query()->where('is_active', true)->findOrFail($data['subscription_type_id']);

        return redirect()->route('journal.subscriptions.checkout', $type->id);
    }

    public function checkout(string $id)
    {
        $user = Auth::user();
        $type = JournalSubscriptionType::query()->where('is_active', true)->findOrFail($id);
        $active = JournalSubscriptionService::activeForUser($user, (int) $type->id);
        if ($active) {
            return redirect()->route('journal.subscriptions.index')
                ->with('status', $type->name . ' is already active until ' . optional($active->ends_at)->format('d M Y') . '.');
        }

        $amount = (float) ($type->price ?? 0);
        if ($amount <= 0) {
            JournalSubscriptionService::activate($user, $type, [
                'amount' => 0,
                'currency' => strtoupper((string) ($type->currency ?: 'GBP')),
                'notes' => 'Free journal subscription.',
            ]);

            return redirect()->route('journal.subscriptions.index')
                ->with('status', $type->name . ' is now active.');
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(JournalSubscriptionService::checkoutQuotes($type));
        $payCurrency = strtoupper(trim((string) request()->query('currency', '')));
        $clientSecret = null;
        $publishableKey = $payCurrency !== '' && $payCurrency !== 'AED' ? $stripe->publishableKeyForCurrency($payCurrency) : $stripe->publishableKey();
        $checkoutError = null;

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout(request(), $user, $type);
        }

        if (in_array($payCurrency, JournalSubscriptionService::currencies(), true)) {
            try {
                $session = $this->createEmbeddedSubscriptionSession($user, $type, $payCurrency, $stripe);
                $clientSecret = $session['client_secret'] ?? null;
                if (! $clientSecret || ! $publishableKey) {
                    $checkoutError = 'Stripe checkout could not be opened.';
                }
            } catch (\Throwable $e) {
                Log::warning('Journal subscription Stripe checkout failed: ' . $e->getMessage());
                $checkoutError = 'Card checkout unavailable right now. Please contact the journal office.';
            }
        }

        return view('journal.subscription-checkout', [
            'user' => $user,
            'type' => $type,
            'feeLabel' => JournalSubscriptionService::feeLabel($type),
            'quotes' => $quotes,
            'payCurrency' => $payCurrency,
            'stripeReady' => $stripe->anyEventCurrencyEnabled(),
            'publishableKey' => $publishableKey,
            'clientSecret' => $clientSecret,
            'checkoutError' => $checkoutError,
        ]);
    }

    public function pay(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $user = Auth::user();
        $type = JournalSubscriptionType::query()->where('is_active', true)->findOrFail($id);
        if (JournalSubscriptionService::activeForUser($user, (int) $type->id)) {
            return redirect()->route('journal.subscriptions.index')
                ->with('status', $type->name . ' is already active.');
        }

        $amount = (float) ($type->price ?? 0);
        if ($amount <= 0) {
            JournalSubscriptionService::activate($user, $type, [
                'amount' => 0,
                'currency' => strtoupper((string) ($type->currency ?: 'GBP')),
                'notes' => 'Free journal subscription.',
            ]);

            return redirect()->route('journal.subscriptions.index')
                ->with('status', $type->name . ' is now active.');
        }

        $payCurrency = strtoupper(trim((string) $request->input('pay_currency', '')));
        if (! $stripe->isEventCurrencyEnabled($payCurrency)) {
            return back()->withErrors(['pay' => $payCurrency === 'AED'
                ? 'AED payment is unavailable right now. Please contact the journal office.'
                : 'Card checkout is unavailable right now. Please contact the journal office.']);
        }

        if (! in_array($payCurrency, JournalSubscriptionService::currencies(), true)) {
            return back()->withErrors(['pay' => 'Choose to pay in USD, AED, SAR, GBP, OMR, or QAR.']);
        }

        $quotes = $stripe->applyEventCheckoutAvailability(JournalSubscriptionService::checkoutQuotes($type));
        if (empty($quotes[$payCurrency]['available'])) {
            return back()->withErrors(['pay' => $payCurrency . ' payment is not available right now.']);
        }

        session([
            'journal_subscription_pending_type_id' => (int) $type->id,
            'journal_subscription_pending_amount' => (float) $quotes[$payCurrency]['amount'],
            'journal_subscription_pending_currency' => $payCurrency,
        ]);

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout($request, $user, $type);
        }

        return redirect()->route('journal.subscriptions.checkout', ['id' => $type->id, 'currency' => $payCurrency]);
    }

    public function returnFromGateway(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $user = Auth::user();
        $type = JournalSubscriptionType::query()->where('is_active', true)->findOrFail($id);
        $sessionId = trim((string) $request->query('session_id', ''));
        $paid = false;

        $returnCurrency = strtoupper(trim((string) $request->query('currency', '')));
        if ($sessionId !== '') {
            try {
                $session = $stripe->retrieveCheckoutSession($sessionId, $returnCurrency !== '' ? $returnCurrency : null);
                $paid = ($session->payment_status ?? '') === 'paid'
                    && (string) ($session->metadata->user_id ?? '') === (string) $user->id
                    && (string) ($session->metadata->journal_subscription_type_id ?? '') === (string) $type->id;
            } catch (\Throwable $e) {
                Log::warning('Journal subscription Stripe return failed: ' . $e->getMessage());
            }
        }

        if (! $paid) {
            return redirect()->route('journal.subscriptions.checkout', $type->id)
                ->withErrors(['pay' => 'Payment was not confirmed. Please try again.']);
        }

        $paidAmount = (float) session('journal_subscription_pending_amount', $type->price ?? 0);
        $paidCurrency = strtoupper((string) session('journal_subscription_pending_currency', $type->currency ?: 'GBP'));
        session()->forget([
            'journal_subscription_pending_type_id',
            'journal_subscription_pending_amount',
            'journal_subscription_pending_currency',
        ]);

        JournalSubscriptionService::activate($user, $type, [
            'amount' => $paidAmount,
            'currency' => $paidCurrency !== '' ? $paidCurrency : 'GBP',
            'reference' => $sessionId,
        ]);

        return redirect()->route('journal.subscriptions.index')
            ->with('status', 'Payment received. ' . $type->name . ' is active.');
    }

    public function returnFromNoon(Request $request, NoonCheckoutService $checkout)
    {
        $orderId = $checkout->normalizeOrderId((string) $request->query('orderId', $request->query('order_id', '')));
        $orderData = $orderId !== '' ? $checkout->fetchOrder($orderId) : null;
        $reportedStatus = $checkout->orderStatus($orderData);
        $pending = $checkout->pendingFromOrderId($orderId) ?: $checkout->pendingCheckout();

        if (in_array($reportedStatus, ['CANCELLED', 'CANCELED', 'FAILED', 'EXPIRED', 'REJECTED'], true)) {
            $checkout->clearPendingCheckout($orderId ?: null);
            $typeId = (int) ($pending['journal_subscription_type_id'] ?? 0);

            return $typeId > 0
                ? redirect()->route('journal.subscriptions.checkout', $typeId)->withErrors(['pay' => 'Payment was not completed. Please try again.'])
                : redirect()->route('journal.subscriptions.index')->withErrors(['pay' => 'Payment was not completed. Please try again.']);
        }

        $completed = $checkout->completePortalOrder($request, $orderId !== '' ? $orderId : (string) ($pending['order_id'] ?? ''), true);
        if ($completed && (string) ($completed['kind'] ?? '') === 'journal_subscription') {
            $type = JournalSubscriptionType::query()->find((int) ($completed['journal_subscription_type_id'] ?? 0));
            $name = $type?->name ?: 'Journal subscription';

            return redirect()->route('journal.subscriptions.index')
                ->with('status', 'Payment received. ' . $name . ' is active.');
        }

        $typeId = (int) ($pending['journal_subscription_type_id'] ?? 0);
        if ($typeId > 0 && JournalSubscriptionService::activeForUser(Auth::user(), $typeId)) {
            return redirect()->route('journal.subscriptions.index')
                ->with('status', 'Payment received. Journal subscription is active.');
        }

        return $typeId > 0
            ? redirect()->route('journal.subscriptions.checkout', $typeId)->withErrors(['pay' => 'Payment could not be confirmed automatically. If your card was charged, please contact the journal office.'])
            : redirect()->route('journal.subscriptions.index')->withErrors(['pay' => 'Payment could not be confirmed automatically. If your card was charged, please contact the journal office.']);
    }

    public function publicIndex()
    {
        $types = JournalSubscriptionType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('journal.public.subscriptions', compact('types'));
    }

    private function startNoonCheckout(Request $request, $user, JournalSubscriptionType $type)
    {
        $noon = app(NoonCheckoutService::class);
        if (! $noon->isConfigured()) {
            return redirect()->route('journal.subscriptions.checkout', $type->id)
                ->withErrors(['pay' => 'AED payment is unavailable right now. Please contact the journal office.']);
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(JournalSubscriptionService::checkoutQuotes($type));
        if (empty($quotes['AED']['available'])) {
            return redirect()->route('journal.subscriptions.checkout', $type->id)
                ->withErrors(['pay' => 'AED payment is not available right now.']);
        }

        $amount = (float) ($quotes['AED']['amount'] ?? ($type->price ?? 0));
        $returnUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/journal/noon/return';

        try {
            $session = $noon->initiatePortalCheckout(
                $amount,
                $type->name . ' subscription',
                $noon->makeJournalSubscriptionReference((int) $type->id),
                $returnUrl,
                $request,
                [
                    'kind' => 'journal_subscription',
                    'journal_subscription_type_id' => (int) $type->id,
                    'user_id' => (int) $user->id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Journal subscription Noon checkout failed: ' . $e->getMessage());

            return redirect()->route('journal.subscriptions.checkout', $type->id)
                ->withErrors(['pay' => $e->getMessage() ?: 'AED payment could not be started. Please try again.']);
        }

        return redirect()->away($session['checkout_url']);
    }

    /**
     * @return array{client_secret: ?string, session_id: string}
     */
    private function createEmbeddedSubscriptionSession($user, JournalSubscriptionType $type, string $payCurrency, StripeCheckoutService $stripe): array
    {
        if ($payCurrency === 'AED' || ! $stripe->isEnabledForCurrency($payCurrency)) {
            throw new \RuntimeException('Stripe is not configured.');
        }

        $quotes = $stripe->applyEventCheckoutAvailability(JournalSubscriptionService::checkoutQuotes($type));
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
        $days = (int) ($type->duration_days ?: 365);
        $session = $client->checkout->sessions->create([
            'mode' => 'payment',
            'ui_mode' => 'embedded',
            'return_url' => route('journal.subscriptions.checkout.return', $type->id) . '?session_id={CHECKOUT_SESSION_ID}&currency=' . rawurlencode($payCurrency),
            'redirect_on_completion' => 'always',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payCurrency),
                    'unit_amount' => $cents,
                    'product_data' => [
                        'name' => $type->name . ' (' . $days . ' days)',
                    ],
                ],
            ]],
            'metadata' => [
                'journal_subscription_type_id' => (string) $type->id,
                'user_id' => (string) $user->id,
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
