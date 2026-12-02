<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Models\EventApplication;
use App\Models\EventGalleryItem;
use App\Models\EventLivestream;
use App\Models\EventPackage;
use App\Models\EventPartner;
use App\Models\EventSpeaker;
use App\Models\EventTopic;

class EventSetupService
{
    public function ensureAll(): void
    {
        Event::ensureTable();
        EventSpeaker::ensureTable();
        EventAgendaSession::ensureTable();
        EventApplication::ensureTable();
        EventTopic::ensureTable();
        EventPackage::ensureTable();
        EventPartner::ensureTable();
        EventGalleryItem::ensureTable();
        EventLivestream::ensureTable();
        EventRoleService::ensureRoles();
    }
}
