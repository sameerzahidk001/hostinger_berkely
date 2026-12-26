<?php

namespace App\Services;

use App\Mail\UserMail;
use App\Models\Email;
use App\Models\EventApplication;
use App\Models\EventMembershipType;
use App\Models\Installment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NoonCheckoutService
{
    public const SESSION_KEY = 'noon_pending_checkout';

    public function isConfigured(): bool
    {
        return $this->authKey() !== '';
    }

    public function storePendingCheckout(int $installmentId, string $orderId, string $amount, string $reference, ?int $userId = null): void
    {
        $payload = [
            'installment_id' => $installmentId,
            'order_id' => $orderId,
            'amount' => $amount,
            'reference' => $reference,
            'user_id' => $userId ?? Auth::id(),
        ];

        session([self::SESSION_KEY => $payload]);
        Cache::put($this->cacheKey('order', $orderId), $payload, now()->addHours(12));
        Cache::put($this->cacheKey('reference', $reference), $payload, now()->addHours(12));
    }

    public function pendingCheckout(): ?array
    {
        $pending = session(self::SESSION_KEY);

        return is_array($pending) ? $pending : null;
    }

    public function clearPendingCheckout(?string $orderId = null, ?string $reference = null): void
    {
        $pending = $this->pendingCheckout();
        $orderId = $orderId ?: (string) ($pending['order_id'] ?? '');
        $reference = $reference ?: (string) ($pending['reference'] ?? '');

        session()->forget(self::SESSION_KEY);

        if ($orderId !== '') {
            Cache::forget($this->cacheKey('order', $orderId));
        }

        if ($reference !== '') {
            Cache::forget($this->cacheKey('reference', $reference));
        }
    }

    public function makeMerchantReference(int $installmentId): string
    {
        return 'INST-' . $installmentId . '-' . Str::lower(Str::random(8));
    }

    public function initiateCheckout(Installment $installment, string $chargeAmount, string $returnUrl, Request $request): array
    {
        $currency = strtoupper((string) config('services.noon.currency', 'AED'));
        $reference = $this->makeMerchantReference((int) $installment->id);
        $orderName = $this->orderName($installment);
        $user = $installment->user ?? Auth::user();

        $payload = [
            'apiOperation' => 'INITIATE',
            'order' => [
                'amount' => (float) $chargeAmount,
                'currency' => $currency,
                'channel' => (string) config('services.noon.channel', 'web'),
                'category' => (string) config('services.noon.category', 'pay'),
                'name' => $orderName,
                'reference' => $reference,
                'ipAddress' => $this->clientIp($request),
            ],
            'configuration' => [
                'locale' => 'en',
                'returnUrl' => $returnUrl,
                'paymentAction' => (string) config('services.noon.payment_action', 'SALE'),
                'allowedRetries' => 2,
                'webhookUrl' => url('/noon/webhook'),
            ],
        ];

        if ($user) {
            [$firstName, $lastName] = $this->splitName((string) $user->name);

            $payload['billing'] = [
                'address' => [
                    'country' => 'AE',
                ],
                'contact' => array_filter([
                    'firstName' => $firstName,
                    'lastName' => $lastName,
                    'email' => $this->billingEmail($user->email),
                ]),
            ];
        }

        $response = $this->http()->post($this->apiUrl('order'), $payload);
        $data = $response->json() ?? [];

        $resultCode = data_get($data, 'resultCode', data_get($data, 'result.code'));
        $checkoutUrl = (string) data_get($data, 'result.checkoutData.postUrl', data_get($data, 'checkoutData.postUrl', ''));
        $orderId = (string) data_get($data, 'result.order.id', data_get($data, 'order.id', ''));
        $apiFailed = $resultCode !== null && $resultCode !== '' && (int) $resultCode !== 0;

        if (! $response->successful() || $apiFailed || $checkoutUrl === '' || $orderId === '') {
            Log::warning('Noon INITIATE failed', [
                'status' => $response->status(),
                'installment_id' => $installment->id,
                'reference' => $reference,
                'response' => $data,
            ]);

            $apiMessage = (string) (
                data_get($data, 'message')
                ?: data_get($data, 'result.description')
                ?: data_get($data, 'resultCodeMessage')
                ?: 'Payment session could not be started.'
            );

            if ((int) $resultCode === 1505 || stripos($apiMessage, 'not authorized') !== false) {
                $apiMessage = 'Noon rejected payment credentials (error 1505). Check live Application roles include order INITIATE/SALE, and that NOON_* keys match the live portal.';
            }

            throw new \RuntimeException($apiMessage);
        }

        $this->storePendingCheckout(
            (int) $installment->id,
            $orderId,
            $chargeAmount,
            $reference,
            (int) $installment->user_id
        );

        return [
            'order_id' => $orderId,
            'reference' => $reference,
            'checkout_url' => $checkoutUrl,
            'currency' => $currency,
        ];
    }

    public function makeEventReference(int $applicationId): string
    {
        return 'EVT-' . $applicationId . '-' . Str::lower(Str::random(8));
    }

    public function makeMembershipReference(int $typeId): string
    {
        return 'MEM-' . $typeId . '-' . Str::lower(Str::random(8));
    }

    public function makeJournalSubscriptionReference(int $typeId): string
    {
        return 'JSUB-' . $typeId . '-' . Str::lower(Str::random(8));
    }

    public function makeJournalPublishingReference(int $manuscriptId): string
    {
        return 'JPUB-' . $manuscriptId . '-' . Str::lower(Str::random(8));
    }

    /**
     * @param  array<string, mixed>  $pending
     * @return array{order_id: string, reference: string, checkout_url: string, currency: string}
     */
    public function initiatePortalCheckout(float $amount, string $orderName, string $reference, string $returnUrl, Request $request, array $pending): array
    {
        $currency = strtoupper((string) config('services.noon.currency', 'AED'));
        $user = Auth::user();
        $orderName = trim(preg_replace('/\s+/', ' ', $orderName) ?? $orderName);
        $orderName = Str::limit($orderName !== '' ? $orderName : 'Berkeley Events', 50, '');

        $payload = [
            'apiOperation' => 'INITIATE',
            'order' => [
                'amount' => (float) number_format($amount, 2, '.', ''),
                'currency' => $currency,
                'channel' => (string) config('services.noon.channel', 'web'),
                'category' => (string) config('services.noon.category', 'pay'),
                'name' => $orderName,
                'reference' => $reference,
                'ipAddress' => $this->clientIp($request),
            ],
            'configuration' => [
                'locale' => 'en',
                'returnUrl' => $returnUrl,
                'paymentAction' => (string) config('services.noon.payment_action', 'SALE'),
                'allowedRetries' => 2,
                'webhookUrl' => url('/noon/webhook'),
            ],
        ];

        if ($user) {
            [$firstName, $lastName] = $this->splitName((string) $user->name);

            $payload['billing'] = [
                'address' => [
                    'country' => 'AE',
                ],
                'contact' => array_filter([
                    'firstName' => $firstName,
                    'lastName' => $lastName,
                    'email' => $this->billingEmail($user->email),
                ]),
            ];
        }

        $response = $this->http()->post($this->apiUrl('order'), $payload);
        $data = $response->json() ?? [];

        $resultCode = data_get($data, 'resultCode', data_get($data, 'result.code'));
        $checkoutUrl = (string) data_get($data, 'result.checkoutData.postUrl', data_get($data, 'checkoutData.postUrl', ''));
        $orderId = (string) data_get($data, 'result.order.id', data_get($data, 'order.id', ''));
        $apiFailed = $resultCode !== null && $resultCode !== '' && (int) $resultCode !== 0;

        if (! $response->successful() || $apiFailed || $checkoutUrl === '' || $orderId === '') {
            Log::warning('Noon portal INITIATE failed', [
                'status' => $response->status(),
                'reference' => $reference,
                'response' => $data,
            ]);

            $apiMessage = (string) (
                data_get($data, 'message')
                ?: data_get($data, 'result.description')
                ?: data_get($data, 'resultCodeMessage')
                ?: 'Payment session could not be started.'
            );

            throw new \RuntimeException($apiMessage);
        }

        $pending['order_id'] = $orderId;
        $pending['amount'] = number_format($amount, 2, '.', '');
        $pending['reference'] = $reference;
        $pending['user_id'] = $pending['user_id'] ?? Auth::id();
        $this->storePendingPortalCheckout($pending);

        return [
            'order_id' => $orderId,
            'reference' => $reference,
            'checkout_url' => $checkoutUrl,
            'currency' => $currency,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function storePendingPortalCheckout(array $payload): void
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $reference = (string) ($payload['reference'] ?? '');

        session([self::SESSION_KEY => $payload]);
        if ($orderId !== '') {
            Cache::put($this->cacheKey('order', $orderId), $payload, now()->addHours(12));
        }
        if ($reference !== '') {
            Cache::put($this->cacheKey('reference', $reference), $payload, now()->addHours(12));
        }
    }

    public function isPortalPending(?array $pending): bool
    {
        $kind = (string) ($pending['kind'] ?? '');

        return in_array($kind, ['event_application', 'membership', 'journal_subscription', 'journal_publishing'], true);
    }

    public function fetchOrder(string $orderId): ?array
    {
        if ($orderId === '' || ! $this->isConfigured()) {
            return null;
        }

        try {
            $response = $this->http()->get($this->apiUrl('order/' . $orderId));

            if (! $response->successful()) {
                Log::warning('Noon GET ORDER failed', [
                    'order_id' => $orderId,
                    'status' => $response->status(),
                    'body' => $response->json(),
                ]);

                return null;
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error('Noon GET ORDER exception: ' . $e->getMessage(), ['order_id' => $orderId]);

            return null;
        }
    }

    public function isOrderPaid(?array $orderData): bool
    {
        if (! is_array($orderData)) {
            return false;
        }

        $status = strtoupper((string) data_get(
            $orderData,
            'result.order.status',
            data_get($orderData, 'order.status', '')
        ));

        return in_array($status, ['CAPTURED', 'PARTIALLY_CAPTURED', 'AUTHORIZED'], true);
    }

    public function orderStatus(?array $orderData): string
    {
        return strtoupper((string) data_get(
            $orderData,
            'result.order.status',
            data_get($orderData, 'order.status', '')
        ));
    }

    public function verifyOrderPaid(string $orderId): bool
    {
        return $this->isOrderPaid($this->fetchOrder($orderId));
    }

    public function markInstallmentPaid(Installment $installment, float $amount, Request $request): Installment
    {
        if ($installment->status === 'paid') {
            return $installment;
        }

        $installment->update([
            'paid_amount' => $amount,
            'remaining_amount' => 0,
            'paid_date' => now(),
            'status' => 'paid',
            'payment_method' => $installment->payment_method ?: 'noon',
        ]);

        $installment->loadMissing(['payment.course', 'payment.courseFee']);

        $user = $installment->user ?? Auth::user();
        $emailTemplate = Email::where('name', 'fees-paid')->first();

        if ($emailTemplate && $user) {
            $paidDisplay = format_payment_aed_amount($installment->payment, $amount);

            $emailBody = str_replace(
                ['{name}', '{email}', '{fees-paid}', '{fees-installment}'],
                [$user->name, $user->email, $paidDisplay, $installment->installment_number],
                $emailTemplate->body
            );

            $ccEmails = $emailTemplate->cc ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
            $bccEmails = $emailTemplate->bcc ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

            try {
                Mail::to($user->email)
                    ->cc($ccEmails)
                    ->bcc($bccEmails)
                    ->send(new UserMail($user, $emailTemplate->subject, normalize_payment_email_body($emailBody)));
            } catch (\Throwable $e) {
                Log::warning('Installment paid email failed: ' . $e->getMessage(), [
                    'installment_id' => $installment->id,
                ]);
            }
        }

        $courseName = $installment->payment?->course?->title ?? 'Installment #' . $installment->installment_number;

        record_user_activity(
            'Receipt Recorded',
            'Receipt recorded for ' . $courseName . ' — ' . format_payment_aed_amount($installment->payment, $amount),
            route('user.home'),
            'student',
            $user?->id,
            null,
            $request
        );

        if ($installment->payment && class_exists(\App\Services\StudyMaterialService::class)) {
            try {
                app(\App\Services\StudyMaterialService::class)->tryGrantAccessForPaidPayment($installment->payment);
            } catch (\Throwable $e) {
                Log::warning('Study material grant after Noon payment failed: ' . $e->getMessage(), [
                    'installment_id' => $installment->id,
                ]);
            }
        }

        PaymentCrmDispatcher::syncReceipt($installment->fresh(['payment.installments', 'payment.user', 'user']));

        return $installment->fresh(['payment.course', 'payment.courseFee']);
    }

    public function completeOrder(Request $request, ?string $orderId = null, bool $requireAuthenticatedUser = true): ?Installment
    {
        $orderId = $this->normalizeOrderId($orderId ?: (string) $request->query('orderId', $request->input('orderId', '')));
        $pending = $this->pendingFromOrderId($orderId);

        if ($orderId === '') {
            $orderId = (string) ($pending['order_id'] ?? '');
        }

        if ($orderId === '') {
            return null;
        }

        $orderData = $this->fetchOrder($orderId);

        if (! $this->isOrderPaid($orderData)) {
            return null;
        }

        if (! $pending) {
            $reference = (string) data_get(
                $orderData,
                'result.order.reference',
                data_get($orderData, 'order.reference', '')
            );
            $pending = $this->pendingFromReference($reference);
        }

        if ($this->isPortalPending($pending)) {
            return null;
        }

        $installmentId = (int) ($pending['installment_id'] ?? $this->installmentIdFromReference(
            (string) data_get($orderData, 'result.order.reference', data_get($orderData, 'order.reference', ''))
        ));

        if ($installmentId <= 0) {
            return null;
        }

        $installment = Installment::with(['payment.courseFee', 'payment.course', 'user'])
            ->find($installmentId);

        if (! $installment) {
            return null;
        }

        if ($requireAuthenticatedUser && (int) $installment->user_id !== (int) Auth::id()) {
            return null;
        }

        $amount = (float) ($pending['amount'] ?? $installment->remaining_amount);
        $installment = $this->markInstallmentPaid($installment, $amount, $request);
        $this->clearPendingCheckout($orderId, $pending['reference'] ?? null);

        return $installment;
    }

    public function completePendingCheckout(Request $request, ?string $orderId = null): ?Installment
    {
        return $this->completeOrder($request, $orderId, true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function completePortalOrder(Request $request, ?string $orderId = null, bool $requireAuthenticatedUser = true): ?array
    {
        $orderId = $this->normalizeOrderId($orderId ?: (string) $request->query('orderId', $request->input('orderId', '')));
        $pending = $this->pendingFromOrderId($orderId);

        if ($orderId === '') {
            $orderId = (string) ($pending['order_id'] ?? '');
        }

        if ($orderId === '') {
            return null;
        }

        $orderData = $this->fetchOrder($orderId);
        if (! $this->isOrderPaid($orderData)) {
            return null;
        }

        $reference = (string) data_get(
            $orderData,
            'result.order.reference',
            data_get($orderData, 'order.reference', '')
        );

        if (! $pending) {
            $pending = $this->pendingFromReference($reference);
        }

        if (! $this->isPortalPending($pending)) {
            $pending = $this->portalPendingFromReference($reference, $orderId);
        }

        if (! $this->isPortalPending($pending)) {
            return null;
        }

        $userId = (int) ($pending['user_id'] ?? 0);
        if ($requireAuthenticatedUser && $userId > 0 && $userId !== (int) Auth::id()) {
            return null;
        }

        $kind = (string) ($pending['kind'] ?? '');
        if ($kind === 'event_application') {
            $applicationId = (int) ($pending['event_application_id'] ?? 0);
            $application = EventApplication::query()->with(['event', 'user'])->find($applicationId);
            if (! $application) {
                return null;
            }
            if ($requireAuthenticatedUser && (int) $application->user_id !== (int) Auth::id()) {
                return null;
            }
            if ($application->payment_status !== 'paid' && (float) $application->amount > 0) {
                $application->payment_status = 'paid';
                $application->save();
                $application->approveAndIssueIfPaid();
                EventRegistrationMailer::sendConfirmation($application, true);
            } elseif ($application->payment_status === 'paid') {
                $application->approveAndIssueIfPaid();
            }
        } elseif ($kind === 'membership') {
            $typeId = (int) ($pending['membership_type_id'] ?? 0);
            $memberId = $userId > 0 ? $userId : (int) Auth::id();
            $user = User::query()->find($memberId);
            $type = EventMembershipType::query()->where('is_active', true)->find($typeId);
            if (! $user || ! $type) {
                return null;
            }
            if ($requireAuthenticatedUser && (int) $user->id !== (int) Auth::id()) {
                return null;
            }
            $profile = is_array($user->event_profile) ? $user->event_profile : [];
            $current = EventMembershipType::typeForUser($user);
            $alreadyPaid = $current
                && (int) $current->id === (int) $type->id
                && (string) ($profile['membership_payment_reference'] ?? '') === (string) $orderId;
            if (! $alreadyPaid) {
                EventMembershipService::activate($user, $type, [
                    'amount' => (float) ($pending['amount'] ?? ($type->price ?? 0)),
                    'currency' => 'AED',
                    'reference' => $orderId,
                ]);
            }
        } elseif ($kind === 'journal_subscription') {
            $typeId = (int) ($pending['journal_subscription_type_id'] ?? 0);
            $memberId = $userId > 0 ? $userId : (int) Auth::id();
            $user = User::query()->find($memberId);
            $type = \App\Models\JournalSubscriptionType::query()->where('is_active', true)->find($typeId);
            if (! $user || ! $type) {
                return null;
            }
            if ($requireAuthenticatedUser && (int) $user->id !== (int) Auth::id()) {
                return null;
            }
            $alreadyActive = \App\Services\JournalSubscriptionService::activeForUser($user, (int) $type->id);
            $alreadyPaid = $alreadyActive
                && \Illuminate\Support\Facades\Schema::hasColumn('journal_user_subscriptions', 'payment_reference')
                && (string) ($alreadyActive->payment_reference ?? '') === (string) $orderId;
            if (! $alreadyPaid) {
                \App\Services\JournalSubscriptionService::activate($user, $type, [
                    'amount' => (float) ($pending['amount'] ?? ($type->price ?? 0)),
                    'currency' => 'AED',
                    'reference' => $orderId,
                ]);
            }
        } elseif ($kind === 'journal_publishing') {
            $manuscriptId = (int) ($pending['journal_manuscript_id'] ?? 0);
            $memberId = $userId > 0 ? $userId : (int) Auth::id();
            $row = \App\Models\JournalManuscript::query()->find($manuscriptId);
            if (! $row) {
                return null;
            }
            if ($requireAuthenticatedUser && (int) $row->author_user_id !== (int) Auth::id()) {
                return null;
            }
            if ($memberId > 0 && (int) $row->author_user_id !== $memberId) {
                return null;
            }
            $due = method_exists($row, 'duePaymentStage') ? $row->duePaymentStage() : (! $row->isPaid() ? 'submission' : null);
            $knownRefs = [
                (string) ($row->payment_reference ?? ''),
                (string) ($row->submission_payment_reference ?? ''),
                (string) ($row->processing_payment_reference ?? ''),
            ];
            if ($due && ! in_array((string) $orderId, $knownRefs, true)) {
                \App\Services\JournalPublishingPaymentService::markPaid($row, [
                    'amount' => (float) ($pending['amount'] ?? ($row->duePaymentAmount() ?? $row->payment_amount ?? 0)),
                    'currency' => 'AED',
                    'reference' => $orderId,
                ]);
            }
        } else {
            return null;
        }

        $this->clearPendingCheckout($orderId, $pending['reference'] ?? $reference);

        return $pending;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function portalPendingFromReference(string $reference, string $orderId = ''): ?array
    {
        if (preg_match('/^EVT-(\d+)-/i', $reference, $matches)) {
            $application = EventApplication::query()->find((int) $matches[1]);
            if (! $application) {
                return null;
            }

            return [
                'kind' => 'event_application',
                'event_application_id' => (int) $application->id,
                'user_id' => (int) $application->user_id,
                'order_id' => $orderId,
                'reference' => $reference,
                'amount' => (string) $application->amount,
            ];
        }

        if (preg_match('/^MEM-(\d+)-/i', $reference, $matches)) {
            return [
                'kind' => 'membership',
                'membership_type_id' => (int) $matches[1],
                'user_id' => (int) Auth::id(),
                'order_id' => $orderId,
                'reference' => $reference,
            ];
        }

        if (preg_match('/^JSUB-(\d+)-/i', $reference, $matches)) {
            return [
                'kind' => 'journal_subscription',
                'journal_subscription_type_id' => (int) $matches[1],
                'user_id' => (int) Auth::id(),
                'order_id' => $orderId,
                'reference' => $reference,
            ];
        }

        if (preg_match('/^JPUB-(\d+)-/i', $reference, $matches)) {
            $manuscript = \App\Models\JournalManuscript::query()->find((int) $matches[1]);

            return [
                'kind' => 'journal_publishing',
                'journal_manuscript_id' => (int) $matches[1],
                'user_id' => (int) ($manuscript->author_user_id ?? Auth::id()),
                'order_id' => $orderId,
                'reference' => $reference,
            ];
        }

        return null;
    }

    public function pendingFromOrderId(string $orderId): ?array
    {
        if ($orderId !== '') {
            $cached = Cache::get($this->cacheKey('order', $orderId));
            if (is_array($cached)) {
                return $cached;
            }
        }

        $pending = $this->pendingCheckout();
        if ($pending && ($orderId === '' || (string) ($pending['order_id'] ?? '') === $orderId)) {
            return $pending;
        }

        return null;
    }

    public function pendingFromReference(string $reference): ?array
    {
        if ($reference === '') {
            return null;
        }

        $cached = Cache::get($this->cacheKey('reference', $reference));

        return is_array($cached) ? $cached : null;
    }

    public function installmentIdFromReference(string $reference): ?int
    {
        if (preg_match('/^INST-(\d+)-/i', $reference, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function normalizeOrderId(string $orderId): string
    {
        return preg_replace('/\D+/', '', $orderId) ?: $orderId;
    }

    protected function http()
    {
        $client = Http::timeout(30)
            ->acceptJson()
            ->asJson()
            ->withHeaders([
                'Authorization' => $this->authorizationHeader(),
            ]);

        $caBundle = base_path('.tools/php/extras/ssl/cacert.pem');
        if (is_file($caBundle)) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }

        return $client;
    }

    protected function authorizationHeader(): string
    {
        // Official Noon docs: Authorization = "Key " + Base64(BusinessId.AppId:AppKey)
        // Environment is selected by API URL (api vs api-test), not by Key_Live/Key_Test.
        // Legacy Key_Live / Key_Test schemes cause error 1505 on INITIATE.
        $scheme = trim((string) config('services.noon.auth_scheme', 'Key'));
        if ($scheme === '' || preg_match('/^Key([_-]|$)/i', $scheme)) {
            $scheme = 'Key';
        }

        return $scheme . ' ' . $this->authKey();
    }

    protected function authKey(): string
    {
        $preencoded = trim((string) config('services.noon.auth_key', ''));
        if ($preencoded !== '') {
            return $preencoded;
        }

        $businessId = trim((string) config('services.noon.business_id', ''));
        $appId = trim((string) config('services.noon.app_id', ''));
        $appKey = trim((string) config('services.noon.app_key', ''));

        if ($businessId === '' || $appId === '' || $appKey === '') {
            return '';
        }

        return base64_encode($businessId . '.' . $appId . ':' . $appKey);
    }

    protected function apiUrl(string $path): string
    {
        $base = rtrim((string) config('services.noon.api_url'), '/');

        return $base . '/' . ltrim($path, '/');
    }

    protected function cacheKey(string $type, string $value): string
    {
        return 'noon_checkout:' . $type . ':' . $value;
    }

    protected function orderName(Installment $installment): string
    {
        $course = trim((string) ($installment->payment?->course?->title ?: 'Course installment'));
        $name = trim(preg_replace('/\s+/', ' ', $course) ?? $course);

        return Str::limit($name, 50, '');
    }

    protected function splitName(string $fullName): array
    {
        $fullName = trim(preg_replace('/\s+/', ' ', $fullName) ?? $fullName);

        if ($fullName === '') {
            return ['Student', 'Berkeley'];
        }

        $parts = explode(' ', $fullName, 2);

        return [$parts[0], $parts[1] ?? $parts[0]];
    }

    protected function clientIp(Request $request): string
    {
        $ip = (string) $request->ip();

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $ip;
        }

        return '8.8.8.8';
    }

    protected function billingEmail(?string $email): string
    {
        $email = strtolower(trim((string) $email));

        if (
            $email !== ''
            && filter_var($email, FILTER_VALIDATE_EMAIL)
            && ! preg_match('/\.(local|test|invalid)$/i', $email)
        ) {
            return $email;
        }

        return 'operations@berkeleyme.com';
    }
}
