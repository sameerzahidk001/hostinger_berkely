<?php

namespace App\Http\Controllers\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;
use App\Services\JournalSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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

        $existing = JournalUserSubscription::query()
            ->where('user_id', Auth::id())
            ->where('subscription_type_id', $type->id)
            ->whereIn('status', ['pending', 'active'])
            ->orderByDesc('id')
            ->first();
        if ($existing && ($existing->status === 'pending' || $existing->isActive())) {
            return back()->with('status', 'This subscription is already on your account.');
        }

        JournalUserSubscription::create([
            'user_id' => Auth::id(),
            'subscription_type_id' => $type->id,
            'status' => 'pending',
            'notes' => 'Requested from journal dashboard.',
        ]);

        return back()->with('status', 'Subscription request saved. The editorial office will confirm it.');
    }

    public function publicIndex()
    {
        $types = JournalSubscriptionType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        return view('journal.public.subscriptions', compact('types'));
    }
}
