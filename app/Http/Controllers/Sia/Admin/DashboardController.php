<?php

namespace App\Http\Controllers\Sia\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgendaDay;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\DisplaySetting;
use App\Models\RunningText;
use App\Models\SchoolActivity;
use App\Models\YoutubeSetting;
use App\Models\YoutubeSource;
use App\Support\SiaTime;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $now = SiaTime::now();
        $todayStr = $now->toDateString();
        $tomorrowStr = $now->copy()->addDay()->toDateString();
        $hour = (int) $now->format('H');
        $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));

        $todayAgenda = AgendaDay::query()->whereDate('agenda_date', $todayStr)->whereIn('status', ['draft', 'published'])
            ->with('items.category')->orderByRaw("CASE status WHEN 'published' THEN 0 ELSE 1 END")->latest('updated_at')->first();
        $tomorrow = AgendaDay::query()->whereDate('agenda_date', $tomorrowStr)->whereIn('status', ['draft', 'published'])
            ->orderByRaw("CASE status WHEN 'published' THEN 0 ELSE 1 END")->first();

        // Linimasa hari ini. Aturan sama dengan TV: tanpa jam selesai, kegiatan berstatus "berlangsung" sampai akhir hari.
        $nowHm = $now->format('H:i');
        $nextFound = false;
        $items = $todayAgenda ? $todayAgenda->items->map(function ($i) use ($nowHm, &$nextFound) {
            $start = SiaTime::hm($i->start_time);
            $end = SiaTime::hm($i->end_time);
            if ($start === null && $end === null) {
                $status = 'none';
            } elseif ($end !== null && $end < $nowHm) {
                $status = 'done';
            } elseif ($start !== null && $start <= $nowHm) {
                $status = 'now';
            } elseif (! $nextFound) {
                $status = 'next';
                $nextFound = true;
            } else {
                $status = 'later';
            }

            return [
                'id' => $i->id, 'title' => $i->title, 'time_label' => $i->timeLabel(), 'status' => $status,
                'category' => $i->category ? ['name' => $i->category->name, 'color' => $i->category->color] : null,
                'location' => $i->location,
            ];
        })->values() : collect();

        // Hal yang perlu ditindaklanjuti admin, diurutkan dari yang paling mendesak.
        $attention = [];
        if (! $todayAgenda) {
            $attention[] = ['level' => 'danger', 'title' => 'Belum ada agenda untuk hari ini', 'detail' => 'TV menampilkan pesan kosong sampai agenda diterbitkan.', 'href' => '/admin/agenda/create', 'action' => 'Buat agenda'];
        } elseif ($todayAgenda->status === 'draft') {
            $attention[] = ['level' => 'danger', 'title' => 'Agenda hari ini masih draft', 'detail' => 'Belum tampil di website dan TV Display.', 'href' => "/admin/agenda/{$todayAgenda->id}/edit", 'action' => 'Buka & terbitkan'];
        }
        $ending = Announcement::query()->active()->whereNotNull('end_at')->where('end_at', '<=', $now->copy()->addDay()->toDateTimeString())->count();
        if ($ending) {
            $attention[] = ['level' => 'warn', 'title' => "{$ending} pengumuman berakhir dalam 24 jam", 'detail' => 'Perpanjang periode tayang bila masih relevan.', 'href' => '/admin/pengumuman', 'action' => 'Tinjau'];
        }
        if (! $tomorrow) {
            $attention[] = ['level' => 'info', 'title' => 'Belum ada agenda untuk besok', 'detail' => 'Siapkan lebih awal agar TV tidak kosong esok pagi.', 'href' => '/admin/agenda/create', 'action' => 'Buat agenda'];
        } elseif ($tomorrow->status === 'draft') {
            $attention[] = ['level' => 'info', 'title' => 'Agenda besok masih draft', 'detail' => 'Terbitkan sebelum jam kegiatan pertama.', 'href' => "/admin/agenda/{$tomorrow->id}/edit", 'action' => 'Buka'];
        }
        $otherDrafts = AgendaDay::query()->where('status', 'draft')->whereNotIn('agenda_date', [$todayStr, $tomorrowStr])->count();
        if ($otherDrafts) {
            $attention[] = ['level' => 'info', 'title' => "{$otherDrafts} draft agenda lain menunggu", 'detail' => 'Draft tidak tampil di mana pun sampai diterbitkan.', 'href' => '/admin/agenda?status=draft', 'action' => 'Lihat draft'];
        }
        $activeVideos = YoutubeSource::query()->where('is_active', true)->count();
        if (! $activeVideos) {
            $attention[] = ['level' => 'info', 'title' => 'Belum ada video aktif untuk TV', 'detail' => 'Panel kanan TV hanya menampilkan identitas dan informasi sekolah.', 'href' => '/admin/youtube', 'action' => 'Tambah video'];
        }

        $display = DisplaySetting::current();
        $activeTexts = RunningText::query()->active()->count();

        $logs = AuditLog::query()->with('user:id,name')->latest('id')->limit(6)->get()->map(fn ($l) => [
            'id' => $l->id, 'description' => $l->description, 'user' => $l->user?->name ?? 'Sistem', 'module' => $l->module,
            'time' => $l->created_at->setTimezone(SiaTime::tz())->format('d/m H.i'),
        ]);

        return Inertia::render('Sia/Admin/Dashboard', [
            'greeting' => $greeting,
            'todayLabel' => SiaTime::longDate($now),
            'todayAgenda' => $todayAgenda ? [
                'id' => $todayAgenda->id, 'title' => $todayAgenda->title, 'status' => $todayAgenda->status,
                'total' => $items->count(), 'done' => $items->where('status', 'done')->count(), 'now' => $items->where('status', 'now')->count(),
            ] : null,
            'items' => $items,
            'attention' => $attention,
            'tv' => [
                'agenda_items' => $todayAgenda && $todayAgenda->status === 'published' && $todayAgenda->show_on_tv ? $todayAgenda->items->count() : 0,
                'announcements' => Announcement::query()->active('tv')->count(),
                'running_texts' => $display->running_text_enabled ? $activeTexts : 0,
                'videos' => ($display->video_panel_enabled && YoutubeSetting::current()->playback_enabled) ? $activeVideos : 0,
                'panel' => (bool) $display->video_panel_enabled,
            ],
            'overview' => [
                'upcoming' => AgendaDay::query()->where('status', 'published')->whereDate('agenda_date', '>', $todayStr)->count(),
                'drafts' => AgendaDay::query()->where('status', 'draft')->count(),
                'announcements' => Announcement::query()->active()->count(),
                'ongoing_activities' => SchoolActivity::query()->get()->filter(fn ($a) => $a->effectiveStatus() === 'ongoing')->count(),
            ],
            'logs' => $logs,
        ]);
    }
}
