<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Models\EventApplication;
use App\Models\EventGalleryItem;
use App\Models\EventGallerySection;
use App\Models\EventCertificate;
use App\Models\EventLivestream;
use App\Models\EventPackage;
use App\Models\EventCompany;
use App\Models\EventPartner;
use App\Models\EventReview;
use App\Models\EventSpeaker;
use App\Models\EventMembershipType;
use App\Models\EventTicketType;
use App\Models\EventTestimonial;
use App\Models\EventTopic;
use App\Models\EventType;

class EventSetupService
{
    public function ensureAll(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        Event::ensureTable();
        EventSpeaker::ensureTable();
        EventAgendaSession::ensureTable();
        EventApplication::ensureTable();
        EventTopic::ensureTable();
        EventType::ensureTable();
        EventPackage::ensureTable();
        EventPartner::ensureTable();
        if (class_exists(EventCompany::class)) {
            EventCompany::ensureTable();
        }
        EventGalleryItem::ensureTable();
        if (class_exists(EventGallerySection::class)) {
            EventGallerySection::ensureTable();
        }
        EventLivestream::ensureTable();
        EventCertificate::ensureTable();
        EventReview::ensureTable();
        EventTestimonial::ensureTable();
        EventTicketType::ensureTable();
        EventMembershipType::ensureTable();
        EventRoleService::ensureRoles();
        try {
            EventRegistrationMailer::ensureTemplates();
        } catch (\Throwable $e) {
            // Email table may be unavailable during early boot
        }
    }
}
