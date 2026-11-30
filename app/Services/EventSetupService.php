<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventAgendaSession;
use App\Models\EventSpeaker;

class EventSetupService
{
    public function ensureAll(): void
    {
        Event::ensureTable();
        EventSpeaker::ensureTable();
        EventAgendaSession::ensureTable();
    }
}
