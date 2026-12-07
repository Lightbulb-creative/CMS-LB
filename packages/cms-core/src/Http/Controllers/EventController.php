<?php

declare(strict_types=1);

namespace Cms\Core\Http\Controllers;

use Cms\Core\Models\Category;
use Cms\Core\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class EventController
{
    public function index(Request $request): View
    {
        abort_unless(config('cms.features.events', true), 404);

        $showPast = $request->boolean('archiwum');
        $query = Event::query()->published()->with(['category', 'media']);

        if ($showPast) {
            $query->where('starts_at', '<', now()->startOfDay())->orderByDesc('starts_at');
        } else {
            $query->where(function ($q): void {
                $q->where('starts_at', '>=', now()->startOfDay())
                    ->orWhere('ends_at', '>=', now());
            })->orderBy('starts_at');
        }

        return view('cms::events.index', [
            'events' => $query->paginate(12)->withQueryString(),
            'categories' => Category::query()->forEvents()->get(),
            'showPast' => $showPast,
        ]);
    }

    public function show(string $slug): View
    {
        abort_unless(config('cms.features.events', true), 404);

        $event = Event::query()
            ->published()
            ->with(['category', 'media'])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('cms::events.show', ['event' => $event, 'isPreview' => false]);
    }

    public function preview(Event $event): View
    {
        abort_unless(auth()->check(), 403);

        $event->load(['category', 'media']);

        return view('cms::events.show', ['event' => $event, 'isPreview' => true]);
    }

    public function ics(string $slug): Response
    {
        abort_unless(config('cms.features.events', true), 404);

        $event = Event::query()->published()->where('slug', $slug)->firstOrFail();

        $start = $event->starts_at->utc()->format('Ymd\THis\Z');
        $end = ($event->ends_at ?? $event->starts_at->copy()->addHours(2))->utc()->format('Ymd\THis\Z');
        $summary = str_replace(["\r", "\n"], ' ', (string) $event->title);
        $location = str_replace(["\r", "\n"], ' ', trim("{$event->location_name} {$event->location_address}"));

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//CMS Core//Events//PL',
            'BEGIN:VEVENT',
            'UID:event-'.$event->id.'@'.parse_url((string) config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$start,
            'DTEND:'.$end,
            'SUMMARY:'.$summary,
            'LOCATION:'.$location,
            'END:VEVENT',
            'END:VCALENDAR',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }
}
