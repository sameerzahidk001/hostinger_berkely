<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\Request;
use App\Models\InstallmentRequest;
use Barryvdh\DomPDF\Facade\Pdf as PDF;
use App\Models\Installment;
use App\Models\CourseFee;
use App\Models\Payment;
use App\Models\Course;
use App\Models\Page;
use App\Models\PageFeePackage;
use App\Models\User;
use App\Models\Email;
use App\Mail\UserMail;
use App\Services\InvoiceService;
use App\Services\PageFeeStructureService;
use App\Services\PaymentCrmDispatcher;
use App\Services\ZohoCrmOAuthService;
use App\Services\ZohoCrmSyncService;
use Illuminate\Support\Facades\Schema;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        Payment::ensureAuditColumns();
        \App\Models\InvoiceTermsTemplate::ensureTable();
        // Fix receipt rows stuck as "partial" from FX pennies (invoice can still be Partial overall).
        installment_normalize_fx_dust_paid();
        $installments = Installment::get();
        $payments = Payment::with('user.countryarray', 'course', 'courseFee', 'page', 'pageFeeService', 'pageFeePackage', 'installments', 'installment_request', 'createdBy', 'updatedBy')
            ->orderByDesc('created_at')
            ->get();

        // Ensure Plan modal JSON shows Paid + RC- even before a second page load.
        foreach ($payments as $payment) {
            foreach ($payment->installments as $inst) {
                if (installment_is_effectively_paid($inst)) {
                    $inst->setAttribute('status', 'paid');
                    $inst->setAttribute('remaining_amount', 0);
                }
            }
        }

        $filter = $request->query('status');
        if (in_array($filter, ['pending', 'partial'], true)) {
            $payments = $payments
                ->filter(function (Payment $payment) use ($filter) {
                    $status = payment_invoice_status($payment);

                    return $filter === 'pending'
                        ? $status === 'Pending'
                        : $status === 'Partial';
                })
                ->values();
        }

        $listTitle = match ($filter) {
            'pending' => 'Pending Invoices',
            'partial' => 'Partial Paid Invoices',
            default => 'Invoices List',
        };

        return view('admin.payments.index', compact('payments', 'installments', 'listTitle', 'filter'));
    }

    public function receipt(Request $request)
    {
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));

        installment_normalize_fx_dust_paid();

        // Receipts = any installment with a paid amount (includes FX-dust "partial" rows).
        $query = Installment::with(['payment.user.countryarray', 'payment.course', 'payment.courseFee', 'user.countryarray'])
            ->where('paid_amount', '>', 0);

        if ($dateFrom !== '' || $dateTo !== '') {
            $query->where(function ($q) use ($dateFrom, $dateTo) {
                $q->where(function ($paid) use ($dateFrom, $dateTo) {
                    $paid->whereNotNull('paid_date');
                    if ($dateFrom !== '') {
                        $paid->whereDate('paid_date', '>=', $dateFrom);
                    }
                    if ($dateTo !== '') {
                        $paid->whereDate('paid_date', '<=', $dateTo);
                    }
                })->orWhere(function ($created) use ($dateFrom, $dateTo) {
                    $created->whereNull('paid_date');
                    if ($dateFrom !== '') {
                        $created->whereDate('created_at', '>=', $dateFrom);
                    }
                    if ($dateTo !== '') {
                        $created->whereDate('created_at', '<=', $dateTo);
                    }
                });
            });
        }

        $installments = $query->orderByDesc('paid_date')->orderByDesc('id')->get();

        if ($request->query('export') === 'pdf') {
            $admin = Auth::guard('admin')->user();

            return PDF::loadView('admin.payments.receipts-list-pdf', [
                'installments' => $installments,
                'dateFrom' => $dateFrom,
                'dateTo' => $dateTo,
                'username' => $admin->name ?? 'Admin',
                'generatedAt' => now()->format('Y-m-d H:i'),
            ])->setPaper('a4', 'landscape')->download('receipts_list_' . now()->format('Ymd_His') . '.pdf');
        }

        return view('admin.payments.receipt-list', compact('installments', 'dateFrom', 'dateTo'));
    }

    public function create()
    {
        $pageFees = app(PageFeeStructureService::class);
        $pageFees->ensureTables();
        $pageFees->ensureTermsConditionsColumn();
        CourseFee::ensureTermsColumn();
        // Link PAYTC1 to packages still missing a template, then load packages for the form.
        \App\Models\InvoiceTermsTemplate::ensureTable();

        $users = User::with('roles')->whereHas('roles', function ($query) {
            $query->where('name', 'student');
        })->orderByDesc('created_at')->get();
        $courses = Course::orderByDesc('created_at')->get();
        $packages = CourseFee::with(['course', 'invoiceTermsTemplate'])
            ->whereHas('course', function ($query) {
                $query->where('status', 1);
            })
            ->orderBy('package_name')
            ->get();

        $pageFeePackages = collect();
        if (Schema::hasTable('page_fee_packages')) {
            $pageFeePackages = PageFeePackage::with(['category.service.page', 'invoiceTermsTemplate'])
                ->where('status', true)
                ->orderBy('package_name')
                ->get();
        }

        return view('admin.payments.create', compact('users', 'courses', 'packages', 'pageFeePackages'));
    }

    public function store(Request $request)
    {
        app(PageFeeStructureService::class)->ensureTables();

        $invoiceSource = $request->input('invoice_source', 'course') === 'page' ? 'page' : 'course';

        $rules = [
            'student' => 'required|exists:users,id',
            'total_amount' => 'required|numeric|min:1',
            'due_date' => 'required|array|min:1',
            'due_date.*' => 'required|date',
            'amount' => 'required|array|min:1',
            'amount.*' => 'required|numeric|min:1',
        ];

        if ($invoiceSource === 'page') {
            $rules['page_fee_package'] = 'required|exists:page_fee_packages,id';
        } else {
            $rules['course'] = 'required|exists:courses,id';
            $rules['package'] = 'required|exists:course_fees,id';
        }

        $validator = Validator::make($request->all(), $rules);

        // Custom validation for matching total
        $validator->after(function ($validator) use ($request, $invoiceSource) {
            $expectedTotal = floatval($request->total_amount);
            $sumOfAmounts = collect($request->amount)->sum(function ($val) {
                return floatval($val);
            });

            if (round($sumOfAmounts, 2) !== round($expectedTotal, 2)) {
                $validator->errors()->add('amount', 'The sum of all installment amounts must equal the total amount.');
            }

            if ($invoiceSource === 'course' && $request->filled('package') && $request->filled('course')) {
                $packageCourseId = CourseFee::where('id', $request->package)->value('courses_id');
                if ((string) $packageCourseId !== (string) $request->course) {
                    $validator->errors()->add('package', 'Selected package does not belong to the selected course.');
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            if ($invoiceSource === 'page') {
                $package = PageFeePackage::with(['category.service.page', 'invoiceTermsTemplate'])->findOrFail($request->page_fee_package);
            } else {
                $package = CourseFee::with('invoiceTermsTemplate')->findOrFail($request->package);
            }

            $displayCurrency = package_currency_code($package->currency);
            $totalSettling = round(package_settling_amount($request->total_amount, $displayCurrency), 2);

            // Convert each installment to settling currency, then absorb FX rounding
            // pennies into the last row (350+350 USD can disagree by 0.01 AED after round()).
            $installmentAmounts = collect($request->amount)->map(function ($val) use ($displayCurrency) {
                return round(package_settling_amount($val, $displayCurrency), 2);
            })->values();

            $settlingSum = round($installmentAmounts->sum(), 2);
            $settlingDiff = round($totalSettling - $settlingSum, 2);
            if (abs($settlingDiff) > 0.05) {
                return redirect()->back()
                    ->withErrors(['amount' => 'Installment amounts must equal the total amount.'])
                    ->withInput();
            }
            if (abs($settlingDiff) >= 0.01 && $installmentAmounts->isNotEmpty()) {
                $last = $installmentAmounts->count() - 1;
                $installmentAmounts[$last] = round($installmentAmounts[$last] + $settlingDiff, 2);
            }

            $payment = new Payment();
            $payment->user_id = $request->student;
            if ($invoiceSource === 'page') {
                $payment->course_id = null;
                $payment->package_id = null;
                if (Schema::hasColumn('payments', 'page_fee_package_id')) {
                    $payment->page_id = $package->category?->service?->page_id;
                    $payment->page_fee_service_id = $package->category?->service_id;
                    $payment->page_fee_category_id = $package->category_id;
                    $payment->page_fee_package_id = $package->id;
                }
            } else {
                $payment->course_id = $request->course;
                $payment->package_id = $request->package;
            }
            $payment->price = $totalSettling;
            $payment->currency = $displayCurrency;
            $payment->payment_method = 'invoice';
            $payment->total_installment = count($request->amount);
            $payment->terms_conditions = $package->resolvedTermsHtml() ?: null;
            $payment->status = 'Inactive';
            $payment->source = 'admin';
            $payment->save();

            foreach ($installmentAmounts as $i => $amount) {
                Installment::create([
                    'name' => 'Installment ' . ($i + 1),
                    'duration_months' => $i + 1,
                    'remaining_amount' => $amount,
                    'paid_amount' => 0,
                    'installment_number' => $i + 1,
                    'due_date' => $request->due_date[$i],
                    'payment_id' => $payment->id,
                    'user_id' => $request->student,
                    'status' => 'pending',
                ]);
            }

            $payment->load(['user', 'course', 'page', 'pageFeeService', 'pageFeePackage', 'installments']);
            record_panel_activity(
                'Invoice Created',
                $this->paymentActivityLabel($payment),
                route('admin.payments.edit', $payment->id),
                $request
            );

            PaymentCrmDispatcher::syncPayment($payment);

            return redirect()->route('admin.payments.index')->with('success', 'Invoice created in inactive mode. Click Send to email the student.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('fail', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function edit($id)
    {
        $payment = Payment::with('installments', 'user.countryarray', 'course', 'courseFee', 'page', 'pageFeePackage')->findOrFail($id);
        $users = User::with('roles')->whereHas('roles', function ($query) {
            $query->where('name', 'student');
        })->get();
        $courses = Course::where('status', 1)->get();
        $packages = CourseFee::with('course')
            ->whereHas('course', function ($query) {
                $query->where('status', 1);
            })
            ->orderBy('package_name')
            ->get();

        return view('admin.payments.edit', compact('payment', 'users', 'courses', 'packages'));
    }

    public function show($id)
    {
        return redirect()->route('admin.payments.edit', $id);
    }

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'student' => 'required|exists:users,id',
            'course' => 'required|exists:courses,id',
            'package' => 'required|exists:course_fees,id',
            'total_amount' => 'required|numeric|min:1',
            'due_date' => 'required|array|min:1',
            'due_date.*' => 'required|date',
            'amount' => 'required|array|min:1',
            'amount.*' => 'required|numeric|min:1',
            'installment_id' => 'nullable|array',
            'installment_id.*' => 'nullable|integer',
        ]);

        $validator->after(function ($validator) use ($request, $id) {
            $expectedTotal = floatval($request->total_amount);
            $sumOfAmounts = collect($request->amount)->sum(function ($val) {
                return floatval($val);
            });

            if (round($sumOfAmounts, 2) !== round($expectedTotal, 2)) {
                $validator->errors()->add('amount', 'The sum of all installment amounts must equal the total amount.');
            }

            if ($request->filled('package') && $request->filled('course')) {
                $packageCourseId = CourseFee::where('id', $request->package)->value('courses_id');
                if ((string) $packageCourseId !== (string) $request->course) {
                    $validator->errors()->add('package', 'Selected package does not belong to the selected course.');
                }
            }

            $payment = Payment::with('installments')->find($id);
            if (! $payment) {
                return;
            }

            $rawInstallmentIds = collect($request->input('installment_id', []));
            $keptIds = $rawInstallmentIds
                ->filter(function ($value) {
                    return filled($value);
                })
                ->map(function ($value) {
                    return (int) $value;
                })
                ->values()
                ->all();

            $existingById = $payment->installments->keyBy('id');
            foreach ($keptIds as $submittedId) {
                if (! $existingById->has($submittedId)) {
                    $validator->errors()->add('installment_id', 'One or more installments do not belong to this invoice.');
                    break;
                }
            }

            $removedPaid = $payment->installments
                ->filter(function ($installment) use ($keptIds) {
                    $hasReceipt = (float) $installment->paid_amount > 0
                        || in_array($installment->status, ['paid', 'partial'], true);

                    return $hasReceipt && ! in_array((int) $installment->id, $keptIds, true);
                });

            if ($removedPaid->isNotEmpty()) {
                $validator->errors()->add(
                    'installment_id',
                    'Paid installments with receipts cannot be removed. Keep those rows or clear the receipt first.'
                );
            }

            $package = CourseFee::find($request->package);
            $displayCurrency = $package ? package_currency_code($package->currency) : 'AED';
            foreach ($rawInstallmentIds as $index => $rawId) {
                if (! filled($rawId)) {
                    continue;
                }

                $existing = $existingById->get((int) $rawId);
                if (! $existing) {
                    continue;
                }

                $paid = round((float) $existing->paid_amount, 2);
                $hasReceipt = $paid > 0 || in_array($existing->status, ['paid', 'partial'], true);
                $lockedTotal = round($paid + (float) $existing->remaining_amount, 2);
                $newTotal = package_settling_amount($request->amount[$index] ?? 0, $displayCurrency);

                // Paid rows are locked in UI; if tampered, reject amount/due-date changes.
                if ($hasReceipt) {
                    if (round($newTotal, 2) !== round($lockedTotal > 0 ? $lockedTotal : $paid, 2)) {
                        $validator->errors()->add(
                            "amount.$index",
                            'Paid installment amounts cannot be edited (receipt kept). Adjust unpaid installments only.'
                        );
                    }
                    $submittedDue = (string) ($request->due_date[$index] ?? '');
                    $existingDue = $existing->due_date
                        ? \Carbon\Carbon::parse($existing->due_date)->format('Y-m-d')
                        : '';
                    $submittedDueNorm = $submittedDue !== ''
                        ? \Carbon\Carbon::parse($submittedDue)->format('Y-m-d')
                        : '';
                    if ($submittedDueNorm !== '' && $existingDue !== '' && $submittedDueNorm !== $existingDue) {
                        $validator->errors()->add(
                            "due_date.$index",
                            'Paid installment due dates cannot be edited (receipt kept).'
                        );
                    }
                    continue;
                }

                if ($paid > 0 && round($newTotal, 2) < $paid) {
                    $validator->errors()->add(
                        "amount.$index",
                        'Installment amount cannot be lower than the already paid receipt amount.'
                    );
                }
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            $package = CourseFee::findOrFail($request->package);
            $displayCurrency = package_currency_code($package->currency);
            $totalSettling = package_settling_amount($request->total_amount, $displayCurrency);

            $installmentAmounts = collect($request->amount)->map(function ($val) use ($displayCurrency) {
                return package_settling_amount($val, $displayCurrency);
            });

            $payment = Payment::with('installments')->findOrFail($id);
            $payment->user_id = $request->student;
            $payment->course_id = $request->course;
            $payment->package_id = $request->package;
            $payment->price = $totalSettling;
            $payment->currency = $displayCurrency;
            $payment->total_installment = count($request->amount);
            $payment->terms_conditions = $request->terms_conditions;
            $payment->save();

            $existingById = $payment->installments->keyBy('id');
            $existingOrdered = $payment->installments->sortBy('installment_number')->values();
            $submittedIds = collect($request->input('installment_id', []));
            $hasExplicitIds = $submittedIds->contains(function ($value) {
                return filled($value);
            });
            $keptIds = [];

            foreach ($installmentAmounts as $i => $amount) {
                $installmentId = (int) ($submittedIds[$i] ?? 0);
                $dueDate = $request->due_date[$i];
                $number = $i + 1;

                $installment = null;
                if ($installmentId > 0 && $existingById->has($installmentId)) {
                    $installment = $existingById->get($installmentId);
                } elseif (! $hasExplicitIds && $existingOrdered->has($i)) {
                    $installment = $existingOrdered->get($i);
                }

                if ($installment) {
                    $paid = round((float) $installment->paid_amount, 2);
                    $hasReceipt = $paid > 0 || in_array($installment->status, ['paid', 'partial'], true);

                    // Paid / partial rows with receipts: never change due date, planned amount, or paid_amount.
                    if ($hasReceipt) {
                        $lockedTotal = round($paid + (float) $installment->remaining_amount, 2);
                        $amount = $lockedTotal > 0 ? $lockedTotal : $paid;
                        $dueDate = $installment->due_date;
                    }

                    $remaining = round(max($amount - $paid, 0), 2);

                    $installment->name = 'Installment ' . $number;
                    $installment->duration_months = $number;
                    $installment->installment_number = $number;
                    if (! $hasReceipt) {
                        $installment->due_date = $dueDate;
                        $installment->remaining_amount = $remaining;
                    }
                    $installment->payment_id = $payment->id;
                    $installment->user_id = $request->student;

                    if ($hasReceipt) {
                        // Keep receipt fields untouched (paid_amount, paid_date, payment_method, notes).
                        // Absorb FX penny dust so rows stay "paid" and visible in All Receipts.
                        $lockedRemaining = round((float) $installment->remaining_amount, 2);
                        if ($paid > 0 && $lockedRemaining <= 0.05) {
                            $installment->remaining_amount = 0;
                            $installment->status = 'paid';
                        } elseif ($paid > 0) {
                            $installment->status = 'partial';
                        }
                    } elseif ($remaining <= 0.05 && $paid > 0) {
                        $installment->status = 'paid';
                        $installment->remaining_amount = 0;
                    } elseif ($paid > 0) {
                        $installment->status = 'partial';
                    } elseif (! in_array($installment->status, ['paid', 'partial'], true)) {
                        $installment->status = 'pending';
                    }

                    $installment->save();
                    $keptIds[] = $installment->id;
                    continue;
                }

                $created = Installment::create([
                    'name' => 'Installment ' . $number,
                    'duration_months' => $number,
                    'remaining_amount' => $amount,
                    'paid_amount' => 0,
                    'installment_number' => $number,
                    'due_date' => $dueDate,
                    'payment_id' => $payment->id,
                    'user_id' => $request->student,
                    'status' => 'pending',
                ]);
                $keptIds[] = $created->id;
            }

            Installment::where('payment_id', $payment->id)
                ->whereNotIn('id', $keptIds)
                ->where(function ($query) {
                    $query->where('paid_amount', '<=', 0)
                        ->where(function ($inner) {
                            $inner->whereNull('status')
                                ->orWhereNotIn('status', ['paid', 'partial']);
                        });
                })
                ->delete();

            DB::commit();
            return redirect()->route('admin.payments.index')->with('success', 'Payment updated successfully. Existing receipts were kept.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('fail', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            $payment = Payment::findOrFail($id);
            PaymentCrmDispatcher::cancelPayment($payment);
            Installment::where('payment_id', $id)->delete();
            $payment->delete();

            DB::commit();
            return redirect()->route('admin.payments.index')->with('success', 'Payment deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()->with('fail', 'Something went wrong: ' . $e->getMessage());
        }
    }

    public function pushToCrm($id)
    {
        $oauth = app(ZohoCrmOAuthService::class);
        if ($blocked = $oauth->blockedReason()) {
            return redirect()->back()->with('fail', $blocked);
        }

        $payment = Payment::with('installments', 'user.countryarray', 'course', 'courseFee', 'page', 'pageFeePackage')->findOrFail($id);
        $ok = app(ZohoCrmSyncService::class)->syncPayment($payment);
        $payment->refresh();

        if (! $ok || ($payment->zoho_crm_sync_status ?? null) === 'failed') {
            return redirect()->back()->with('fail', 'CRM push failed: ' . ($payment->zoho_crm_last_error ?: 'unknown error'));
        }

        return redirect()->back()->with('success', 'Invoice pushed to Zoho CRM (INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT) . ').');
    }

    public function pushReceiptToCrm($id)
    {
        $oauth = app(ZohoCrmOAuthService::class);
        if ($blocked = $oauth->blockedReason()) {
            return redirect()->back()->with('fail', $blocked);
        }

        $installment = Installment::with('payment.user.countryarray', 'payment.course', 'payment.courseFee', 'user.countryarray')->findOrFail($id);
        $ok = app(ZohoCrmSyncService::class)->upsertReceipt($installment);
        $installment->refresh();

        if (! $ok || ($installment->zoho_crm_sync_status ?? null) === 'failed') {
            return redirect()->back()->with('fail', 'CRM receipt push failed: ' . ($installment->zoho_crm_last_error ?: 'unknown error'));
        }

        return redirect()->back()->with('success', 'Receipt pushed to Zoho CRM (RC-' . str_pad((string) $installment->id, 6, '0', STR_PAD_LEFT) . ').');
    }

    public function getPaymentDetails(Request $request)
    {
        $user = User::find($request->user_id);
        $course = Course::find($request->course_id);
        $payment = Payment::where('user_id', $user->id)->where('course_id', $course->id)->first();

        if ($payment) {
            return response()->json([
                'success' => true,
                'student_name' => $user->name,
                'course_name' => $course->name,
                'amount_due' => number_format($payment->amount, 2)
            ]);
        }

        return response()->json(['success' => false]);
    }

    public function processPayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'payment_id' => 'required|exists:payments,id',
            'student_id' => 'required|exists:users,id',
            'course_id' => 'required|exists:courses,id',
            'package_id' => 'required|exists:course_fees,id',
            'total_amount' => 'required|numeric|min:1',
            'installment_dates' => 'required|array|min:1',
            'installment_dates.*' => 'required|date|after:today',
            'installment_amounts' => 'required|array|min:1',
            'installment_amounts.*' => 'required|numeric|min:1',
        ]);

        // Custom validation for matching total
        $validator->after(function ($validator) use ($request) {
            $expectedTotal = floatval($request->total_amount);
            $sumOfAmounts = collect($request->installment_amounts)->sum(function ($val) {
                return floatval($val);
            });

            if (round($sumOfAmounts, 2) !== round($expectedTotal, 2)) {
                $validator->errors()->add('amount', 'The sum of all installment amounts must equal the total amount.');
            }
        });

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $payment = Payment::findOrFail($request->payment_id);
        $payment->total_installment = $request->installments ?? 1;
        $payment->terms_conditions = $request->terms_conditions;
        $payment->save();

        // dd($payment->toArray());

        // Step 2: Generate Installments Based on Payment Plan
        $installment_amounts = $request->installment_amounts;
        $installment_dates = $request->installment_dates;
        for ($i = 0; $i < $payment->total_installment; $i++) {
            Installment::create([
                'name' => "Installment " . ($i + 1),
                'duration_months' => $i + 1,
                'remaining_amount' => $installment_amounts[$i],
                'paid_amount' => 0,
                'installment_number' => $i + 1,
                'due_date' => $installment_dates[$i], // Ensure Correct Format
                'payment_id' => $payment->id,
                'user_id' => $request->student_id,
                'status' => 'pending'
            ]);
        }

        return redirect()->back()->with('success', 'Payment and Installments created successfully.');
    }

    public function manualPay(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'installment_id' => 'required|exists:installments,id',
            'amount' => 'required|numeric|min:0.01',
            'paid_date' => 'nullable|date',
            'payment_type' => 'nullable|string|in:bank,cash,card,cheque',
            'notes' => 'nullable|string',
            'is_edit' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $isEdit  = (bool) ($data['is_edit'] ?? false);

        try {
            $installment = DB::transaction(function () use ($data, $isEdit) {

                $installment = Installment::with(['payment.courseFee'])
                    ->whereKey($data['installment_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $payment = $installment->payment;
                $displayAmount = round((float) $data['amount'], 2);
                $amount = payment_aed_from_display_amount($payment, $displayAmount);
                $paid = round((float) $installment->paid_amount, 2);
                $remaining = round((float) $installment->remaining_amount, 2);
                $total = round($paid + $remaining, 2);
                $currency = payment_display_currency($payment);

                if ($total <= 0) {
                    throw ValidationException::withMessages([
                        'amount' => 'This installment is already fully paid.',
                    ]);
                }

                if ($isEdit) {
                    $totalDisplay = payment_display_amount_from_aed($payment, $total);

                    if ($displayAmount > $totalDisplay) {
                        throw ValidationException::withMessages([
                            'amount' => 'You cannot set paid amount more than the total installment amount (' . $currency . ' ' . number_format($totalDisplay, 2) . ').',
                        ]);
                    }

                    $installment->paid_amount = $amount;
                    $installment->remaining_amount = round($total - $amount, 2);
                } else {
                    $remainingDisplay = payment_display_amount_from_aed($payment, $remaining);

                    if ($displayAmount > $remainingDisplay) {
                        throw ValidationException::withMessages([
                            'amount' => 'You cannot pay more than the remaining amount (' . $currency . ' ' . number_format($remainingDisplay, 2) . ').',
                        ]);
                    }

                    $installment->paid_amount = round($paid + $amount, 2);
                    $installment->remaining_amount = round($remaining - $amount, 2);
                }

                if (isset($data['paid_date'])) $installment->paid_date = $data['paid_date'];
                if (isset($data['payment_type'])) $installment->payment_method = $data['payment_type'];
                if (isset($data['notes'])) $installment->notes = $data['notes'];

                // Absorb FX penny dust (same threshold as invoice create settling).
                if ((float) $installment->remaining_amount <= 0.05 && (float) $installment->paid_amount > 0) {
                    $installment->remaining_amount = 0.00;
                    $installment->status = 'paid';
                } elseif ($installment->remaining_amount <= 0) {
                    $installment->remaining_amount = 0.00;
                    $installment->status = 'paid';
                } elseif ($installment->paid_amount > 0) {
                    $installment->status = 'partial';
                } else {
                    $installment->status = 'pending';
                }

                $installment->save();

                return $installment->fresh();
            });
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $e->errors(),
            ], 422);
        }

        $emailTemplate = Email::where('name', 'fees-paid')->first();
        if ($emailTemplate) {
            $installment->loadMissing('payment.courseFee');
            $paidDisplay = format_payment_aed_amount($installment->payment, (float) $installment->paid_amount);

            $emailBody = str_replace(
                ['{name}', '{email}', '{fees-paid}', '{fees-installment}'],
                [
                    $installment->user->name,
                    $installment->user->email,
                    $paidDisplay,
                    $installment->installment_number
                ],
                $emailTemplate->body
            );

            $ccEmails = $emailTemplate->cc ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
            $bccEmails = $emailTemplate->bcc ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

            // Tip: usually payer ko email
            Mail::to($installment->user->email)
                ->cc($ccEmails)
                ->bcc($bccEmails)
                ->send(
                    new UserMail(
                        $installment->user,
                        $emailTemplate->subject,
                        normalize_payment_email_body($emailBody, $paidDisplay)
                    )
                );

            record_panel_activity(
                'Receipt Email Sent',
                $this->receiptActivityLabel($installment),
                route('admin.payments.index'),
                $request
            );
        }

        if ($installment->payment && in_array($installment->status, ['paid', 'partial'], true)) {
            app(\App\Services\StudyMaterialService::class)->tryGrantAccessForPaidPayment($installment->payment);
        }

        PaymentCrmDispatcher::syncReceipt($installment->fresh(['payment.installments', 'payment.user', 'user']));

        return response()->json([
            'success' => true,
            'message' => $installment->status === 'paid' ? 'Installment fully paid.' : 'Payment applied.',
            'remaining' => $installment->remaining_amount,
            'status' => $installment->status,
        ]);
    }

    public function manualPayDelete($id)
    {
        $installment = Installment::findOrFail($id);

        $paid = round((float) $installment->paid_amount, 2);
        $remaining = round((float) $installment->remaining_amount, 2);
        $total = round($paid + $remaining, 2);

        $installment->remaining_amount = $total;
        $installment->paid_amount = 0;
        $installment->paid_date = null;
        $installment->payment_method = null;
        $installment->notes = null;
        $installment->status = 'pending';
        $installment->save();

        if ($installment->payment) {
            PaymentCrmDispatcher::syncPayment($installment->payment->fresh(['installments', 'user', 'course', 'courseFee']));
        }

        return redirect()->back()->with('success', 'Receipt deleted successfully!');
    }

    public function sendInvoice($id)
    {
        $payment = Payment::with(['user.roles', 'course', 'courseFee', 'installments'])->findOrFail($id);

        $totalPaid = (float) $payment->installments->sum('paid_amount');
        $price = (float) $payment->price;

        if ($price > 0 && $totalPaid >= $price) {
            return redirect()->back()->with('fail', 'This invoice is already fully paid.');
        }

        if (!$payment->user?->email) {
            return redirect()->back()->with('fail', 'This invoice has no student email address.');
        }

        $invoiceService = app(InvoiceService::class);
        $sent = $invoiceService->sendInvoiceEmail($payment);

        if (!$sent) {
            return redirect()->back()->with(
                'fail',
                'Invoice could not be emailed. Check Admin → Emails for a "Send Invoice" template and verify SMTP settings.'
            );
        }

        if ($payment->status !== 'Active') {
            $payment->status = 'Active';
            $payment->save();

            $installmentRequest = InstallmentRequest::where('payment_id', $payment->id)->first();
            if ($installmentRequest) {
                $installmentRequest->status = 1;
                $installmentRequest->save();
            }
        }

        record_panel_activity(
            'Invoice Issued',
            $this->paymentActivityLabel($payment),
            route('admin.payments.index')
        );

        PaymentCrmDispatcher::syncPayment($payment->fresh(['installments', 'user', 'course', 'courseFee', 'page', 'pageFeePackage']));

        return redirect()->back()->with('success', 'Invoice emailed to the student successfully.');
    }

    public function sendReceipt($id)
    {
        $installment = Installment::with(['payment.course', 'payment.courseFee', 'user.countryarray'])->findOrFail($id);

        $pdf = PDF::loadView('admin.payments.receipt-pdf', compact('installment'))
            ->setPaper('a4');

        $filename = 'RC-' . str_pad($installment->id, 6, '0', STR_PAD_LEFT) . '.pdf';

        if (!$emailTemplate) {
            return redirect()->back()->with(
                'fail',
                'Receipt could not be emailed. Check Admin → Emails for a "send-receipt" template and verify SMTP settings.'
            );
        }

        $user = $installment->user;

        $emailBody = str_replace(
            ['{name}', '{email}', '{role}'],
            [$user->name, $user->email, ucfirst($user->roles->first()->name ?? '')],
            $emailTemplate->body
        );

        $ccEmails = !empty($emailTemplate->cc) ? array_filter(array_map('trim', explode(',', $emailTemplate->cc))) : [];
        $bccEmails = !empty($emailTemplate->bcc) ? array_filter(array_map('trim', explode(',', $emailTemplate->bcc))) : [];

        Mail::to($user->email)
            ->cc($ccEmails)
            ->bcc($bccEmails)
            ->send(
                (new UserMail($user, $emailTemplate->subject, $emailBody))
                    ->attachData($pdf->output(), $filename, ['mime' => 'application/pdf'])
            );

        record_panel_activity(
            'Receipt Issued',
            $this->receiptActivityLabel($installment),
            route('admin.payments.index')
        );

        return redirect()->back()->with('success', 'Receipt sent successfully.');
    }

    public function updateStatus(Request $request)
    {
        $payment = Payment::findOrFail($request->payment_id);
        $payment->status = $request->status;
        $payment->save();

        return response()->json(['success' => true]);
    }

    private function paymentActivityLabel(Payment $payment): string
    {
        $student = $payment->user?->name ?? $payment->user?->email ?? 'Student';
        $program = $payment->programTitle();
        $invoiceNo = 'INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);

        return $program . ' — ' . $student . ' (' . $invoiceNo . ')';
    }

    private function receiptActivityLabel(Installment $installment): string
    {
        $installment->loadMissing(['user', 'payment.course', 'payment.page', 'payment.pageFeeService']);

        $student = $installment->user?->name ?? $installment->user?->email ?? 'Student';
        $program = $installment->payment?->programTitle() ?? 'Program';
        $invoiceNo = 'INV-' . str_pad((string) $installment->payment_id, 6, '0', STR_PAD_LEFT);
        $receiptNo = 'RC-' . str_pad((string) $installment->id, 6, '0', STR_PAD_LEFT);

        return $program . ' — ' . $student . ' (' . $invoiceNo . ', ' . $receiptNo . ')';
    }
}