<?php

namespace App\Http\Controllers\Admin\Journal;

use App\Http\Controllers\Controller;
use App\Models\JournalBoardMember;
use App\Models\JournalDiscipline;
use App\Models\JournalIssue;
use App\Models\JournalManuscript;
use App\Models\JournalPolicy;
use App\Models\JournalPublishingPackage;
use App\Models\JournalSubject;
use App\Models\JournalSubscriptionType;
use App\Services\JournalSetupService;

class OverviewController extends Controller
{
    public function index(JournalSetupService $setup)
    {
        $setup->ensureAll();

        $counts = [
            'disciplines' => JournalDiscipline::query()->count(),
            'subjects' => JournalSubject::query()->count(),
            'subscriptions' => JournalSubscriptionType::query()->count(),
            'publishing_packages' => class_exists(JournalPublishingPackage::class) ? JournalPublishingPackage::query()->count() : 0,
            'policies' => JournalPolicy::query()->count(),
            'issues' => JournalIssue::query()->count(),
            'board' => JournalBoardMember::query()->count(),
            'manuscripts' => JournalManuscript::query()->count(),
            'published' => JournalManuscript::query()->where('status', 'published')->count(),
            'submitted' => JournalManuscript::query()->where('status', 'submitted')->count(),
        ];

        return view('admin.journal.overview', compact('counts'));
    }
}
