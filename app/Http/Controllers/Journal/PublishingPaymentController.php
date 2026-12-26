<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalManuscript;
use App\Models\JournalPublishingPackage;
use App\Services\JournalPublishingPaymentService;
use App\Services\JournalSetupService;
use App\Services\JournalWorkflow;
use App\Services\NoonCheckoutService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class PublishingPaymentController extends Controller
{
    public function __construct()
    {
        app(JournalSetupService::class)->ensureAll();
    }

    public function checkout(string $id)
    {
        $row = $this->ownedManuscript($id);
        if ($row->isPaid()) {
            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Publishing payment is already paid.');
        }

        $package = $this->packageFor($row);
        if (! $package) {
            return redirect()->route('journal.manuscripts.show', ['id' => $row->id, 'choose_package' => 1])
                ->with('status', 'Choose a publishing package before payment.');
        }

        if ($package->totalAmount() <= 0) {
            JournalPublishingPaymentService::markPaid($row, [
                'amount' => 0,
                'currency' => $package->currencyCode(),
                'reference' => 'FREE',
            ]);

            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Publishing package selected. No payment is due.');
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(JournalPublishingPaymentService::checkoutQuotes($package));
        $payCurrency = strtoupper(trim((string) request()->query('currency', '')));
        $clientSecret = null;
        $publishableKey = $payCurrency !== '' && $payCurrency !== 'AED' ? $stripe->publishableKeyForCurrency($payCurrency) : $stripe->publishableKey();
        $checkoutError = null;

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout(request(), $row, $package);
        }

        if (in_array($payCurrency, JournalPublishingPaymentService::currencies(), true)) {
            try {
                $session = $this->createEmbeddedSession($row, $package, $payCurrency, $stripe);
                $clientSecret = $session['client_secret'] ?? null;
                if (! $clientSecret || ! $publishableKey) {
                    $checkoutError = 'Stripe checkout could not be opened.';
                }
            } catch (\Throwable $e) {
                Log::warning('Journal publishing Stripe checkout failed: ' . $e->getMessage());
                $checkoutError = 'Card checkout unavailable right now. Please contact the journal office.';
            }
        }

        return view('journal.publishing-checkout', [
            'row' => $row,
            'package' => $package,
            'feeLabel' => $package->feeLabel(),
            'quotes' => $quotes,
            'payCurrency' => $payCurrency,
            'stripeReady' => $stripe->anyEventCurrencyEnabled(),
            'publishableKey' => $publishableKey,
            'clientSecret' => $clientSecret,
            'checkoutError' => $checkoutError,
        ]);
    }

    public function choosePackage(Request $request, string $id)
    {
        $row = $this->ownedManuscript($id);
        if ($row->isPaid()) {
            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Publishing payment is already paid.');
        }
        if (method_exists($row, 'canChoosePublishingPackage') && ! $row->canChoosePublishingPackage()) {
            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'A publishing package cannot be chosen for this manuscript.');
        }

        $packageId = (int) $request->input('publishing_package_id', 0);
        $package = $packageId > 0
            ? JournalPublishingPackage::query()->where('is_active', true)->find($packageId)
            : null;
        if (! $package) {
            return back()->withErrors(['publishing_package_id' => 'Select a publishing package.']);
        }

        JournalPublishingPaymentService::applyPackage($row, $package);
        $row->refresh();

        if ($row->isPaymentPending()) {
            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->with('status', 'Publishing package selected. Complete the payment.');
        }

        return redirect()->route('journal.manuscripts.show', $row->id)
            ->with('status', 'Publishing package selected. No payment is due.');
    }

    public function pay(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $row = $this->ownedManuscript($id);
        if ($row->isPaid()) {
            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Publishing payment is already paid.');
        }

        $package = $this->packageFor($row);
        if (! $package) {
            return redirect()->route('journal.manuscripts.show', ['id' => $row->id, 'choose_package' => 1])
                ->withErrors(['pay' => 'Choose a publishing package before payment.']);
        }

        if ($package->totalAmount() <= 0) {
            JournalPublishingPaymentService::markPaid($row, [
                'amount' => 0,
                'currency' => $package->currencyCode(),
                'reference' => 'FREE',
            ]);

            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Publishing package selected. No payment is due.');
        }

        $payCurrency = strtoupper(trim((string) $request->input('pay_currency', '')));
        if (! $stripe->isEventCurrencyEnabled($payCurrency)) {
            return back()->withErrors(['pay' => $payCurrency === 'AED'
                ? 'AED payment is unavailable right now. Please contact the journal office.'
                : 'Card checkout is unavailable right now. Please contact the journal office.']);
        }
        if (! in_array($payCurrency, JournalPublishingPaymentService::currencies(), true)) {
            return back()->withErrors(['pay' => 'Choose to pay in USD, AED, SAR, GBP, OMR, or QAR.']);
        }

        $quotes = $stripe->applyEventCheckoutAvailability(JournalPublishingPaymentService::checkoutQuotes($package));
        if (empty($quotes[$payCurrency]['available'])) {
            return back()->withErrors(['pay' => $payCurrency . ' payment is not available right now.']);
        }

        session([
            'journal_publishing_pending_manuscript_id' => (int) $row->id,
            'journal_publishing_pending_amount' => (float) $quotes[$payCurrency]['amount'],
            'journal_publishing_pending_currency' => $payCurrency,
        ]);

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout($request, $row, $package);
        }

        return redirect()->route('journal.manuscripts.checkout', ['id' => $row->id, 'currency' => $payCurrency]);
    }

    public function returnFromGateway(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $row = $this->ownedManuscript($id);
        $package = $this->packageFor($row);
        $sessionId = trim((string) $request->query('session_id', ''));
        $paid = false;
        $returnCurrency = strtoupper(trim((string) $request->query('currency', '')));

        if ($sessionId !== '') {
            try {
                $session = $stripe->retrieveCheckoutSession($sessionId, $returnCurrency !== '' ? $returnCurrency : null);
                $paid = ($session->payment_status ?? '') === 'paid'
                    && (string) ($session->metadata->user_id ?? '') === (string) Auth::id()
                    && (string) ($session->metadata->journal_manuscript_id ?? '') === (string) $row->id;
            } catch (\Throwable $e) {
                Log::warning('Journal publishing Stripe return failed: ' . $e->getMessage());
            }
        }

        if (! $paid) {
            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->withErrors(['pay' => 'Payment was not confirmed. Please try again.']);
        }

        $paidAmount = (float) session('journal_publishing_pending_amount', $row->payment_amount ?? ($package?->totalAmount() ?? 0));
        $paidCurrency = strtoupper((string) session('journal_publishing_pending_currency', $row->payment_currency ?: ($package?->currencyCode() ?: 'GBP')));
        session()->forget([
            'journal_publishing_pending_manuscript_id',
            'journal_publishing_pending_amount',
            'journal_publishing_pending_currency',
        ]);

        JournalPublishingPaymentService::markPaid($row, [
            'amount' => $paidAmount,
            'currency' => $paidCurrency !== '' ? $paidCurrency : 'GBP',
            'reference' => $sessionId,
        ]);

        return redirect()->route('journal.manuscripts.show', $row->id)
            ->with('status', 'Payment received. Publishing package is paid.');
    }

    public function returnFromNoon(Request $request, string $id, NoonCheckoutService $checkout)
    {
        $row = $this->ownedManuscript($id);
        $orderId = $checkout->normalizeOrderId((string) $request->query('orderId', $request->query('order_id', '')));
        $orderData = $orderId !== '' ? $checkout->fetchOrder($orderId) : null;
        $reportedStatus = $checkout->orderStatus($orderData);
        $pending = $checkout->pendingFromOrderId($orderId) ?: $checkout->pendingCheckout();

        if (in_array($reportedStatus, ['CANCELLED', 'CANCELED', 'FAILED', 'EXPIRED', 'REJECTED'], true)) {
            $checkout->clearPendingCheckout($orderId ?: null);

            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->withErrors(['pay' => 'Payment was not completed. Please try again.']);
        }

        $completed = $checkout->completePortalOrder($request, $orderId !== '' ? $orderId : (string) ($pending['order_id'] ?? ''), true);
        $row->refresh();
        if (($completed && (string) ($completed['kind'] ?? '') === 'journal_publishing') || $row->isPaid()) {
            return redirect()->route('journal.manuscripts.show', $row->id)
                ->with('status', 'Payment received. Publishing package is paid.');
        }

        return redirect()->route('journal.manuscripts.checkout', $row->id)
            ->withErrors(['pay' => 'Payment could not be confirmed automatically. If your card was charged, please contact the journal office.']);
    }

    private function ownedManuscript(string $id): JournalManuscript
    {
        if (! JournalWorkflow::isAuthor(Auth::user())) {
            abort(403, 'Only journal authors can manage manuscript submissions.');
        }

        return JournalManuscript::query()
            ->where('author_user_id', Auth::id())
            ->findOrFail($id);
    }

    private function packageFor(JournalManuscript $row): ?JournalPublishingPackage
    {
        $packageId = (int) ($row->publishing_package_id ?? 0);
        if ($packageId <= 0) {
            return null;
        }

        return JournalPublishingPackage::query()->find($packageId);
    }

    private function startNoonCheckout(Request $request, JournalManuscript $row, JournalPublishingPackage $package)
    {
        $noon = app(NoonCheckoutService::class);
        if (! $noon->isConfigured()) {
            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->withErrors(['pay' => 'AED payment is unavailable right now. Please contact the journal office.']);
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(JournalPublishingPaymentService::checkoutQuotes($package));
        if (empty($quotes['AED']['available'])) {
            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->withErrors(['pay' => 'AED payment is not available right now.']);
        }

        $amount = (float) ($quotes['AED']['amount'] ?? $package->totalAmount());
        $returnUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/journal/manuscripts/' . $row->id . '/noon-return';

        try {
            $session = $noon->initiatePortalCheckout(
                $amount,
                $package->name . ' publishing',
                $noon->makeJournalPublishingReference((int) $row->id),
                $returnUrl,
                $request,
                [
                    'kind' => 'journal_publishing',
                    'journal_manuscript_id' => (int) $row->id,
                    'user_id' => (int) Auth::id(),
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Journal publishing Noon checkout failed: ' . $e->getMessage());

            return redirect()->route('journal.manuscripts.checkout', $row->id)
                ->withErrors(['pay' => $e->getMessage() ?: 'AED payment could not be started. Please try again.']);
        }

        return redirect()->away($session['checkout_url']);
    }

    /**
     * @return array{client_secret: ?string, session_id: string}
     */
    private function createEmbeddedSession(JournalManuscript $row, JournalPublishingPackage $package, string $payCurrency, StripeCheckoutService $stripe): array
    {
        if ($payCurrency === 'AED' || ! $stripe->isEnabledForCurrency($payCurrency)) {
            throw new \RuntimeException('Stripe is not configured.');
        }

        $quotes = $stripe->applyEventCheckoutAvailability(JournalPublishingPaymentService::checkoutQuotes($package));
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
            'return_url' => route('journal.manuscripts.checkout.return', $row->id) . '?session_id={CHECKOUT_SESSION_ID}&currency=' . rawurlencode($payCurrency),
            'redirect_on_completion' => 'always',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payCurrency),
                    'unit_amount' => $cents,
                    'product_data' => [
                        'name' => $package->name . ' (' . $package->paceLabel() . ', ' . (int) $package->publishing_days . ' days)',
                    ],
                ],
            ]],
            'metadata' => [
                'journal_manuscript_id' => (string) $row->id,
                'journal_publishing_package_id' => (string) $package->id,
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
