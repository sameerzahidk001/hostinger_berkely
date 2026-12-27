<?php

namespace App\Http\Controllers\Event;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventApplication;
use App\Models\EventPackage;
use App\Models\Role;
use App\Services\EventRegistrationMailer;
use App\Services\EventRoleService;
use App\Services\EventSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class ApplicationController extends Controller
{
    public function __construct()
    {
        app(EventSetupService::class)->ensureAll();
    }

    public function create(string $slug, string $type)
    {
        $event = $this->publishedEvent($slug);
        $type = $this->validType($type, $event);

        if (! Auth::check()) {
            remember_path_auth_prefix('events');

            return redirect()->guest(path_login_url('events'))
                ->with('status', 'Sign in or create an account to register for this event.');
        }

        ensure_event_portal_access(Auth::user());
        if (! is_event_user(Auth::user())) {
            return redirect()->guest(path_login_url('events'))
                ->with('status', 'Sign in to Berkeley Events to register.');
        }

        if (! $event->membershipMayApply($type, Auth::user())) {
            return redirect()->to(route('events.show', $event->slug) . '?upgrade=' . urlencode($type) . '#register');
        }

        $packages = collect();
        if (in_array($type, ['sponsor', 'exhibit'], true)) {
            $kind = $type === 'sponsor' ? 'sponsor' : 'exhibitor';
            $event->loadMissing('packages');
            $packages = $event->uniqueActivePackages($kind);
        }

        $specialTicketId = 0;
        $specialTicketName = '';
        if ($type === 'special') {
            $specialTicketId = (int) request('ticket', 0);
            $specialFee = $event->specialTicketFee($specialTicketId);
            if (! $specialFee) {
                abort(404);
            }
            $fee = [
                'currency' => $specialFee['currency'],
                'amount' => $specialFee['amount'],
            ];
            $specialTicketName = (string) $specialFee['name'];
            $applyAs = 'special:' . $specialTicketId;
        } else {
            $fee = $event->feeForApplyType($type, Auth::user());
            $applyAs = $type;
        }
        $existing = EventApplication::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('apply_as', $applyAs)
            ->first();

        return view('events.public.apply', [
            'event' => $event,
            'type' => $type,
            'typeLabel' => $specialTicketName !== '' ? $specialTicketName : EventApplication::typeLabel($type),
            'existing' => $existing,
            'applicationsOpen' => $event->applicationsOpen(),
            'packages' => $packages,
            'fee' => $fee,
            'specialTicketId' => $specialTicketId,
            'feeLabel' => $fee['amount'] <= 0
                ? strtoupper($fee['currency']) . ' 0.00 (Free)'
                : strtoupper($fee['currency']) . ' ' . number_format($fee['amount'], 2),
        ]);
    }

    public function store(Request $request, string $slug, string $type)
    {
        $event = $this->publishedEvent($slug);
        $type = $this->validType($type, $event);

        if (! Auth::check()) {
            return redirect()->guest(path_login_url('events'));
        }
        ensure_event_portal_access(Auth::user());
        if (! is_event_user(Auth::user())) {
            return redirect()->guest(path_login_url('events'));
        }

        if (! $event->applicationsOpen() || ! $event->allowsApply($type)) {
            return back()->withErrors(['apply' => 'Registrations are not open for this option.']);
        }

        if (! $event->membershipMayApply($type, Auth::user())) {
            return redirect()->to(route('events.show', $event->slug) . '?upgrade=' . urlencode($type) . '#register');
        }

        $rules = [
            'message' => 'nullable|string|max:5000',
            'organisation' => 'nullable|string|max:180',
            'job_title' => 'nullable|string|max:180',
        ];
        if (in_array($type, ['sponsor', 'exhibit'], true)) {
            $rules['event_package_id'] = 'required|integer|exists:event_packages,id';
        }
        if ($type === 'special') {
            $rules['ticket_type_id'] = 'required|integer';
        }
        $data = $request->validate($rules);

        $package = null;
        $currency = 'AED';
        $amount = 0.0;
        $ticketTypeId = null;
        $applyAs = $type;
        if (in_array($type, ['sponsor', 'exhibit'], true)) {
            $kind = $type === 'sponsor' ? 'sponsor' : 'exhibitor';
            $package = EventPackage::query()
                ->where('event_id', $event->id)
                ->where('kind', $kind)
                ->where('is_active', true)
                ->findOrFail((int) $data['event_package_id']);
            if (method_exists($package, 'isAvailableOnEvent') && ! $package->isAvailableOnEvent()) {
                return back()->withErrors(['apply' => 'This package is not available.']);
            }
            if (method_exists($package, 'applyLibraryValues')) {
                $package->applyLibraryValues();
            }
            $currency = strtoupper((string) $package->currency);
            $amount = (float) $package->amount;
        } elseif (in_array($type, ['attend', 'award', 'speak'], true)) {
            $fee = $event->feeForApplyType($type, Auth::user());
            $currency = $fee['currency'];
            $amount = $fee['amount'];
        } elseif ($type === 'special') {
            $ticketTypeId = (int) $data['ticket_type_id'];
            $specialFee = $event->specialTicketFee($ticketTypeId);
            if (! $specialFee) {
                return back()->withErrors(['apply' => 'This special seat is not available.']);
            }
            $currency = $specialFee['currency'];
            $amount = (float) $specialFee['amount'];
            $applyAs = 'special:' . $ticketTypeId;
        }

        $paymentStatus = $amount <= 0 ? 'free' : 'unpaid';

        $existing = EventApplication::query()
            ->where('event_id', $event->id)
            ->where('user_id', Auth::id())
            ->where('apply_as', $applyAs)
            ->first();

        if ($existing && in_array($existing->status, ['pending', 'approved'], true)) {
            $redirect = redirect()->route('events.apply', [$event->slug, $type]);
            if ($type === 'special' && $ticketTypeId) {
                $redirect = redirect()->to(route('events.apply', [$event->slug, $type]) . '?ticket=' . $ticketTypeId);
            }

            return $redirect->with('status', 'Already registered.');
        }

        $payload = [
            'status' => 'pending',
            'message' => $data['message'] ?? null,
            'organisation' => $data['organisation'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'event_package_id' => $package?->id,
            'currency' => $currency,
            'amount' => $amount,
            'payment_status' => $paymentStatus,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'admin_note' => null,
        ];
        if (Schema::hasColumn('event_applications', 'ticket_type_id')) {
            $payload['ticket_type_id'] = $ticketTypeId;
        }

        if ($existing) {
            $existing->fill($payload)->save();
            $application = $existing;
        } else {
            $application = EventApplication::query()->create(array_merge($payload, [
                'event_id' => $event->id,
                'user_id' => Auth::id(),
                'apply_as' => $applyAs,
            ]));
        }

        $application->setRelation('user', Auth::user());
        $application->assignParticipationRoleIfEligible();
        EventRegistrationMailer::sendConfirmation($application);

        if ($amount > 0 || in_array($type, ['sponsor', 'exhibit'], true)) {
            return redirect()
                ->route('events.checkout.show', $application->id)
                ->with('success', 'Package selected. Complete checkout to finish.');
        }

        return redirect()
            ->route('events.dashboard')
            ->with('success', 'Registration submitted. Fee: ' . $application->feeLabel() . '. Confirmation email sent.');
    }

    public function withdraw(string $id)
    {
        $row = EventApplication::query()
            ->where('user_id', Auth::id())
            ->where('status', 'pending')
            ->findOrFail($id);
        $row->status = 'withdrawn';
        $row->save();

        return back()->with('success', 'Registration withdrawn.');
    }

    private function publishedEvent(string $slug): Event
    {
        return Event::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->firstOrFail();
    }

    private function validType(string $type, Event $event): string
    {
        $type = strtolower(trim($type));
        if ($type !== 'special' && ! in_array($type, EventApplication::TYPES, true)) {
            abort(404);
        }
        if (! $event->allowsApply($type)) {
            abort(404);
        }

        return $type;
    }

    private function ensureApplicantRole($user, string $type): void
    {
        EventRoleService::ensureRoles();
        $roleName = EventApplication::roleForType($type);
        if (! $roleName || ! Schema::hasTable('roles')) {
            return;
        }
        $role = Role::query()->where('name', $roleName)->first();
        if (! $role) {
            return;
        }
        if (! $user->roles()->where('roles.id', $role->id)->exists()) {
            $user->roles()->attach($role->id);
        }
    }
}
