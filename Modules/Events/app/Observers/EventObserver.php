<?php

namespace Modules\Events\Observers;

use Illuminate\Support\Facades\Cache;
use Modules\Events\Models\Event;

class EventObserver
{
    private function clearEventCache(Event $event): void
    {
        Cache::forget('events.index');
        Cache::forget('events.upcoming');
        Cache::forget("events.show.{$event->id}");
    }

    public function created(Event $event): void
    {
        $this->clearEventCache($event);
    }

    public function updated(Event $event): void
    {
        $this->clearEventCache($event);
    }

    public function deleted(Event $event): void
    {
        $this->clearEventCache($event);
    }
}
