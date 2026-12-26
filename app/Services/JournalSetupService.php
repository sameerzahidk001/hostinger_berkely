<?php

namespace App\Services;

use App\Models\JournalBoardMember;
use App\Models\JournalDiscipline;
use App\Models\JournalIssue;
use App\Models\JournalManuscript;
use App\Models\JournalManuscriptType;
use App\Models\JournalResearchMethodology;
use App\Models\JournalResearchMethodologyGroup;
use App\Models\JournalNewsItem;
use App\Models\JournalPeerReview;
use App\Models\JournalPublishingPackage;
use App\Models\JournalPolicy;
use App\Models\JournalSubject;
use App\Models\JournalSubSubject;
use App\Models\JournalSubscriptionType;
use App\Models\JournalUserSubscription;

class JournalSetupService
{
    /**
     * Ensure journal roles + all additive tables exist (safe on GitHub pull).
     */
    public function ensureAll(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        JournalRoleService::ensureRoles();
        if (class_exists(JournalUserMailer::class)) {
            JournalUserMailer::ensureTemplates();
        }
        JournalDiscipline::ensureTable();
        JournalSubject::ensureTable();
        JournalSubSubject::ensureTable();
        JournalManuscriptType::ensureTable();
        JournalResearchMethodologyGroup::ensureTable();
        JournalResearchMethodology::ensureTable();
        JournalPolicy::ensureDefaults();
        JournalNewsItem::ensureTable();
        JournalIssue::ensureTable();
        JournalBoardMember::ensureTable();
        JournalManuscript::ensureTable();
        JournalPublishingPackage::ensureTable();
        JournalPeerReview::ensureTable();
        JournalSubscriptionType::ensureTable();
        JournalUserSubscription::ensureTable();
        app(JournalTaxonomyImportService::class)->importOnce();
        app(JournalMethodologyImportService::class)->importOnce();
    }
}
