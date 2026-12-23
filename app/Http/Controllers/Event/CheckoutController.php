<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\EventApplication;
use App\Services\EventRegistrationMailer;
use App\Services\EventSetupService;
use App\Services\StripeCheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;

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

        return view('events.public.checkout', [
            'application' => $application,
            'event' => $application->event,
            'package' => $application->package,
            'stripeReady' => app(StripeCheckoutService::class)->isEnabled(),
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

        if ($request->input('method') === 'stripe' && $stripe->isEnabled()) {
            try {
                $client = new StripeClient($stripe->secretKey());
                $amountCents = (int) round(((float) $application->amount) * 100);
                $currency = strtolower((string) ($application->currency ?: 'aed'));
                $session = $client->checkout->sessions->create([
                    'mode' => 'payment',
                    'success_url' => route('events.checkout.return', $application->id) . '?session_id={CHECKOUT_SESSION_ID}',
                    'cancel_url' => route('events.checkout.show', $application->id),
                    'line_items' => [[
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => $currency,
                            'unit_amount' => $amountCents,
                            'product_data' => [
                                'name' => trim((optional($application->event)->title ?: 'Berkeley Event') . (optional($application->package)->name ? ' — ' . $application->package->name : '')),
                            ],
                        ],
                    ]],
                    'metadata' => [
                        'event_application_id' => (string) $application->id,
                        'user_id' => (string) Auth::id(),
                    ],
                ]);
                $application->payment_status = 'pending';
                $application->save();

                return redirect()->away($session->url);
            } catch (\Throwable $e) {
                Log::warning('Event Stripe checkout failed: ' . $e->getMessage());

                return back()->withErrors(['pay' => 'Card checkout unavailable right now. Please choose pay later or contact the events team.']);
            }
        }

        $application->payment_status = 'unpaid';
        $application->save();

        return redirect()->route('events.dashboard')
            ->with('success', 'Registration saved. Amount due: ' . $application->feeLabel() . '.');
    }

    public function returnFromGateway(string $id)
    {
        $application = EventApplication::query()
            ->where('user_id', Auth::id())
            ->findOrFail($id);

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
}
