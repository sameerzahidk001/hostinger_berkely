<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventMembershipType;
use App\Services\EventMembershipService;
use App\Services\EventSetupService;
use App\Services\NoonCheckoutService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class MembershipController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
        EventMembershipType::ensureTable();
    }

    public function publicIndex()
    {
        if (Auth::check()) {
            return redirect()->route('events.membership');
        }

        EventMembershipType::ensureTable();
        $types = EventMembershipType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $allCmsSections = $this->membershipCmsSections();
        $membershipCard = $allCmsSections->first(function ($section) {
            return ($section->section_type ?? '') === 'event-memberships';
        });
        $cmsSections = $allCmsSections->reject(function ($section) {
            return ($section->section_type ?? '') === 'event-memberships';
        })->values();
        $hasCmsBanner = $cmsSections->contains(function ($section) {
            return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
        });
        $membershipHeading = trim((string) data_get($membershipCard, 'data.title', ''));
        if ($membershipHeading === '') {
            $membershipHeading = trim((string) ($membershipCard->title ?? ''));
        }
        $membershipIntro = (string) data_get($membershipCard, 'data.description', '');
        if (trim(strip_tags($membershipIntro)) === '') {
            $membershipIntro = (string) ($membershipCard->description ?? '');
        }

        return view('events.public.memberships', [
            'types' => $types,
            'cmsSections' => $cmsSections,
            'hasCmsBanner' => $hasCmsBanner,
            'membershipHeading' => $membershipHeading,
            'membershipIntro' => $membershipIntro,
        ]);
    }

    private function membershipCmsSections()
    {
        if (! function_exists('resolve_public_page_by_path')) {
            return collect();
        }

        $fallback = collect();
        foreach (['events/memberships', 'events/membership'] as $path) {
            $sections = $this->decodedMembershipPageSections($path);
            if ($sections->isEmpty()) {
                continue;
            }
            $hasBanner = $sections->contains(function ($section) {
                return in_array($section->section_type ?? '', ['banner', 'hero-banner'], true);
            });
            if ($hasBanner) {
                return $sections;
            }
            if ($fallback->isEmpty()) {
                $fallback = $sections;
            }
        }

        return $fallback;
    }

    private function decodedMembershipPageSections(string $path)
    {
        $page = resolve_public_page_by_path($path);
        if (! $page) {
            return collect();
        }

        $page->load('sections');
        if ($page->sections->isEmpty()) {
            return collect();
        }

        return $page->sections->map(function ($section) {
            $decoded = is_string($section->data) ? json_decode($section->data, true) : $section->data;
            $section->data = is_array($decoded) ? $decoded : [];
            if (empty($section->section_type)) {
                $section->section_type = $section->data['section_type'] ?? null;
            }
            if (! empty($section->section_type) && is_string($section->section_type) && function_exists('normalize_section_type_key')) {
                $section->section_type = normalize_section_type_key($section->section_type) ?? $section->section_type;
            }

            return $section;
        })->values();
    }

    public function index()
    {
        $user = Auth::user();
        EventMembershipService::sync($user);
        $user->refresh();

        $current = EventMembershipType::typeForUser($user);
        $types = EventMembershipType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
        $otherTypes = $types->filter(function ($type) use ($current) {
            return ! $current || (int) $type->id !== (int) $current->id;
        })->values();
        $upgradeTypes = $otherTypes->filter(function ($type) use ($current) {
            return ! $current || EventMembershipService::compareTypes($type, $current) > 0;
        })->values();
        $downgradeTypes = $otherTypes->filter(function ($type) use ($current) {
            return $current && EventMembershipService::compareTypes($type, $current) < 0;
        })->values();
        $isHighest = EventMembershipService::isHighestType($current);

        return view('events.portal.membership', [
            'user' => $user,
            'current' => $current,
            'types' => $types,
            'otherTypes' => $otherTypes,
            'upgradeTypes' => $upgradeTypes,
            'downgradeTypes' => $downgradeTypes,
            'isHighest' => $isHighest,
            'startedLabel' => EventMembershipService::startedLabel($user),
            'expiryLabel' => EventMembershipService::expiryLabel($user),
            'needsRenewal' => EventMembershipService::needsRenewalReminder($user),
            'payment' => EventMembershipService::paymentDetails($user, $current),
            'historyRows' => EventMembershipService::historyRows($user),
        ]);
    }

    public function upgrade(Request $request, string $id)
    {
        $user = Auth::user();
        EventMembershipService::sync($user);
        $user->refresh();
        $type = EventMembershipType::query()->where('is_active', true)->findOrFail($id);
        $current = EventMembershipType::typeForUser($user);
        $amount = (float) ($type->price ?? 0);
        $isDowngrade = $current && EventMembershipService::compareTypes($type, $current) < 0;
        $isSame = $current && (int) $current->id === (int) $type->id;

        $this->rememberUpgradeReturn($request);

        if ($isSame) {
            if ($amount <= 0) {
                return $this->upgradeReturnRedirect('');
            }
        } elseif ($isDowngrade || $amount <= 0) {
            EventMembershipService::activate($user, $type);

            $message = $isDowngrade
                ? 'Your membership is now ' . $type->name . '.'
                : $type->name . ' is now active' . (EventMembershipService::isPaidType($type) ? ' for 1 year.' : '.');

            return $this->upgradeReturnRedirect($message);
        }

        $profile = is_array($user->event_profile) ? $user->event_profile : [];
        $profile['membership_pending_type_id'] = (int) $type->id;
        $profile['membership_pending_amount'] = $amount;
        $profile['membership_pending_currency'] = strtoupper((string) ($type->currency ?: 'AED'));
        $user->event_profile = $profile;
        $user->save();

        return redirect()->route('events.membership.checkout', $type->id);
    }

    public function checkout(string $id)
    {
        $user = Auth::user();
        EventMembershipService::sync($user);
        $user->refresh();
        $type = EventMembershipType::query()->where('is_active', true)->findOrFail($id);
        $current = EventMembershipType::typeForUser($user);
        $amount = (float) ($type->price ?? 0);
        if ($amount <= 0 || ($current && EventMembershipService::compareTypes($type, $current) < 0)) {
            return redirect()->route('events.membership');
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(EventMembershipService::checkoutQuotes($type));
        $payCurrency = strtoupper(trim((string) request()->query('currency', '')));
        $clientSecret = null;
        $publishableKey = $payCurrency !== '' && $payCurrency !== 'AED' ? $stripe->publishableKeyForCurrency($payCurrency) : $stripe->publishableKey();
        $checkoutError = null;

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout(request(), $user, $type);
        }

        if (in_array($payCurrency, \App\Models\Event::CURRENCIES, true)) {
            try {
                $session = $this->createEmbeddedMembershipSession($user, $type, $payCurrency, $stripe);
                $clientSecret = $session['client_secret'] ?? null;
                if (! $clientSecret || ! $publishableKey) {
                    $checkoutError = 'Stripe checkout could not be opened inside the login window.';
                }
            } catch (\Throwable $e) {
                Log::warning('Membership Stripe checkout failed: ' . $e->getMessage());
                $checkoutError = 'Card checkout unavailable right now. Please contact the events team.';
            }
        }

        return view('events.portal.membership-checkout', [
            'user' => $user,
            'type' => $type,
            'feeLabel' => EventMembershipService::feeLabel($type),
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
        EventMembershipService::sync($user);
        $user->refresh();
        $type = EventMembershipType::query()->where('is_active', true)->findOrFail($id);
        $current = EventMembershipType::typeForUser($user);
        $amount = (float) ($type->price ?? 0);
        if ($current && EventMembershipService::compareTypes($type, $current) < 0) {
            return redirect()->route('events.membership');
        }
        if ($amount <= 0) {
            EventMembershipService::activate($user, $type);

            return $this->upgradeReturnRedirect($type->name . ' is now active for 1 year.');
        }

        $payCurrency = strtoupper(trim((string) $request->input('pay_currency', '')));
        if (! $stripe->isEventCurrencyEnabled($payCurrency)) {
            return back()->withErrors(['pay' => $payCurrency === 'AED'
                ? 'AED payment is unavailable right now. Please contact the events team.'
                : 'Card checkout is unavailable right now. Please contact the events team.']);
        }

        if (! in_array($payCurrency, \App\Models\Event::CURRENCIES, true)) {
            return back()->withErrors(['pay' => 'Choose to pay in USD, AED, SAR, GBP, OMR, or QAR.']);
        }

        $quotes = $stripe->applyEventCheckoutAvailability(EventMembershipService::checkoutQuotes($type));
        if (empty($quotes[$payCurrency]['available'])) {
            return back()->withErrors(['pay' => $payCurrency . ' payment is not available right now.']);
        }

        $profile = is_array($user->event_profile) ? $user->event_profile : [];
        $profile['membership_pending_type_id'] = (int) $type->id;
        $profile['membership_pending_amount'] = (float) $quotes[$payCurrency]['amount'];
        $profile['membership_pending_currency'] = $payCurrency;
        $user->event_profile = $profile;
        $user->save();

        if ($payCurrency === 'AED') {
            return $this->startNoonCheckout($request, $user, $type);
        }

        return redirect()->route('events.membership.checkout', ['id' => $type->id, 'currency' => $payCurrency]);
    }

    public function returnFromGateway(Request $request, string $id, StripeCheckoutService $stripe)
    {
        $user = Auth::user();
        $type = EventMembershipType::query()->where('is_active', true)->findOrFail($id);
        $sessionId = trim((string) $request->query('session_id', ''));
        $paid = false;

        $returnCurrency = strtoupper(trim((string) $request->query('currency', '')));
        if ($sessionId !== '') {
            try {
                $session = $stripe->retrieveCheckoutSession($sessionId, $returnCurrency !== '' ? $returnCurrency : null);
                $paid = ($session->payment_status ?? '') === 'paid'
                    && (string) ($session->metadata->user_id ?? '') === (string) $user->id
                    && (string) ($session->metadata->membership_type_id ?? '') === (string) $type->id;
            } catch (\Throwable $e) {
                Log::warning('Membership Stripe return failed: ' . $e->getMessage());
            }
        }

        if (! $paid) {
            return redirect()->route('events.membership.checkout', $type->id)
                ->withErrors(['pay' => 'Payment was not confirmed. Please try again.']);
        }

        $profile = is_array($user->event_profile) ? $user->event_profile : [];
        $paidAmount = (float) ($profile['membership_pending_amount'] ?? ($type->price ?? 0));
        $paidCurrency = strtoupper((string) ($profile['membership_pending_currency'] ?? ($type->currency ?: 'AED')));

        EventMembershipService::activate($user, $type, [
            'amount' => $paidAmount,
            'currency' => $paidCurrency !== '' ? $paidCurrency : 'AED',
            'reference' => $sessionId,
        ]);

        return $this->upgradeReturnRedirect('Payment received. ' . $type->name . ' is active for 1 year.');
    }

    private function startNoonCheckout(Request $request, $user, EventMembershipType $type)
    {
        $noon = app(NoonCheckoutService::class);
        if (! $noon->isConfigured()) {
            return redirect()->route('events.membership.checkout', $type->id)
                ->withErrors(['pay' => 'AED payment is unavailable right now. Please contact the events team.']);
        }

        $stripe = app(StripeCheckoutService::class);
        $quotes = $stripe->applyEventCheckoutAvailability(EventMembershipService::checkoutQuotes($type));
        if (empty($quotes['AED']['available'])) {
            return redirect()->route('events.membership.checkout', $type->id)
                ->withErrors(['pay' => 'AED payment is not available right now.']);
        }

        $amount = (float) ($quotes['AED']['amount'] ?? ($type->price ?? 0));
        $returnUrl = rtrim($request->getSchemeAndHttpHost(), '/') . '/events/noon/return';

        try {
            $session = $noon->initiatePortalCheckout(
                $amount,
                $type->name . ' membership',
                $noon->makeMembershipReference((int) $type->id),
                $returnUrl,
                $request,
                [
                    'kind' => 'membership',
                    'membership_type_id' => (int) $type->id,
                    'user_id' => (int) $user->id,
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Membership Noon checkout failed: ' . $e->getMessage());

            return redirect()->route('events.membership.checkout', $type->id)
                ->withErrors(['pay' => $e->getMessage() ?: 'AED payment could not be started. Please try again.']);
        }

        return redirect()->away($session['checkout_url']);
    }

    /**
     * @return array{client_secret: ?string, session_id: string}
     */
    private function createEmbeddedMembershipSession($user, EventMembershipType $type, string $payCurrency, StripeCheckoutService $stripe): array
    {
        if ($payCurrency === 'AED' || ! $stripe->isEnabledForCurrency($payCurrency)) {
            throw new \RuntimeException('Stripe is not configured.');
        }

        $quotes = $stripe->applyEventCheckoutAvailability(EventMembershipService::checkoutQuotes($type));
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
            'return_url' => route('events.membership.checkout.return', $type->id) . '?session_id={CHECKOUT_SESSION_ID}&currency=' . rawurlencode($payCurrency),
            'redirect_on_completion' => 'always',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => strtolower($payCurrency),
                    'unit_amount' => $cents,
                    'product_data' => [
                        'name' => $type->name . ' membership (1 year)',
                    ],
                ],
            ]],
            'metadata' => [
                'membership_type_id' => (string) $type->id,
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

    private function rememberUpgradeReturn(Request $request): void
    {
        $returnTo = $this->safeEventsReturnUrl($request->input('return_to'));
        if ($returnTo) {
            session(['membership_upgrade_return' => $returnTo]);
        }
    }

    private function upgradeReturnRedirect(string $message)
    {
        $returnTo = $this->safeEventsReturnUrl(session('membership_upgrade_return'));
        session()->forget('membership_upgrade_return');
        $redirect = $returnTo
            ? redirect()->to($returnTo)
            : redirect()->route('events.membership');

        return $message !== '' ? $redirect->with('success', $message) : $redirect;
    }

    private function safeEventsReturnUrl($value): ?string
    {
        $url = trim((string) $value);
        if ($url === '') {
            return null;
        }

        $eventsBase = rtrim(url('/events'), '/');
        if (str_starts_with($url, $eventsBase) || str_starts_with($url, '/events')) {
            return $url;
        }

        return null;
    }
}
