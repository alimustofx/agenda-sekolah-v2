<?php

namespace App\Listeners;

use App\Models\AgendaDay;
use App\Models\SchoolSetting;
use App\Support\SiaTime;
use Illuminate\Routing\Events\RouteMatched;
use Inertia\Inertia;

/**
 * Halaman login/lupa sandi milik Fortify tidak melewati middleware Sia. Listener ini (terdeteksi otomatis
 * lewat type-hint RouteMatched) membagikan identitas sekolah dan ringkasan agenda hari ini
 * (data yang sama dengan website publik) ke halaman-halaman tersebut.
 */
class ShareBrandOnAuthPages
{
    public function handle(RouteMatched $event): void
    {
        $name = (string) $event->route->getName();
        if (! preg_match('/^(login|register|password\.|two-factor\.|verification\.)/', $name)) {
            return;
        }

        Inertia::share('sia', fn () => [
            'school' => (function () {
                $s = SchoolSetting::current();

                return [
                    'name' => $s->school_name,
                    'tagline' => $s->tagline,
                    'logo_url' => $s->school_logo ? asset('storage/' . $s->school_logo) : null,
                ];
            })(),
            'today' => (function () {
                $today = SiaTime::today();
                $day = AgendaDay::query()->publishedFor('website')
                    ->whereDate('agenda_date', $today->toDateString())
                    ->with('items.schedules')->latest('updated_at')->first();
                $items = $day ? $day->items : collect();

                return [
                    'label' => SiaTime::longDate($today),
                    'total' => $items->count(),
                    'items' => $items->take(6)->map(fn ($i) => ['time' => $i->timeLabel(), 'title' => $i->title])->values()->all(),
                ];
            })(),
        ]);
    }
}
