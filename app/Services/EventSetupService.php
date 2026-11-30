<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Models\EventApplication;
use App\Models\EventSpeaker;
use App\Services\EventRoleService;

class EventSetupService
{
    public function ensureAll(): void
    {
        Event::ensureTable();
        EventSpeaker::ensureTable();
        EventAgendaSession::ensureTable();
        EventApplication::ensureTable();
        EventRoleService::ensureRoles();
    }
}
