<?php

namespace App\Http\Controllers\Web\Posyandu;

use App\Http\Controllers\Controller;
use App\Models\JadwalPosyandu;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        $monthInput = $request->input('month', now()->format('Y-m'));

        if (!preg_match('/^\d{4}-\d{2}$/', $monthInput)) {
            abort(404);
        }

        $monthNumber = (int) substr($monthInput, 5, 2);

        if ($monthNumber < 1 || $monthNumber > 12) {
            abort(404);
        }

        $month = Carbon::createFromFormat('!Y-m', $monthInput);

        $idPosyandu = $user->id_posyandu;
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        $schedules = JadwalPosyandu::where('id_posyandu', $idPosyandu)
            ->whereBetween('tgl_kegiatan', [
                $monthStart->toDateString(),
                $monthEnd->toDateString(),
            ])
            ->orderBy('tgl_kegiatan')
            ->orderBy('id_jadwal')
            ->get();

        $schedulesByDate = $schedules->groupBy(
            fn($schedule) => $schedule->tgl_kegiatan->toDateString()
        );

        $selectedDateInput = $request->input(
            'date',
            now()->toDateString()
        );

        try {
            $selectedDate = Carbon::parse($selectedDateInput)->startOfDay();
        } catch (\Throwable $exception) {
            $selectedDate = now()->startOfDay();
        }

        $selectedDate = $selectedDate->between($monthStart, $monthEnd)
            ? $selectedDate
            : $monthStart->copy();

        $selectedSchedules = $schedulesByDate->get(
            $selectedDate->toDateString(),
            collect()
        );

        $editingSchedule = null;

        if ($request->filled('edit')) {
            $editingSchedule = JadwalPosyandu::where(
                'id_posyandu',
                $idPosyandu
            )
                ->where('id_jadwal', $request->integer('edit'))
                ->first();

            abort_if(!$editingSchedule, 404);
        }

        $calendarStart = $monthStart->copy()
            ->startOfWeek(Carbon::MONDAY);

        $calendarEnd = $monthEnd->copy()
            ->endOfWeek(Carbon::SUNDAY);

        $calendarDays = collect();

        for (
            $day = $calendarStart->copy();
            $day->lte($calendarEnd);
            $day->addDay()
        ) {
            $date = $day->toDateString();

            $calendarDays->push([
                'date' => $day->copy(),
                'in_month' => $day->month === $month->month,
                'is_today' => $date === today()->toDateString(),
                'is_selected' => $date === $selectedDate->toDateString(),
                'events' => $schedulesByDate->get($date, collect()),
            ]);
        }

        $upcomingSchedules = JadwalPosyandu::where(
            'id_posyandu',
            $idPosyandu
        )
            ->whereDate('tgl_kegiatan', '>=', today())
            ->orderBy('tgl_kegiatan')
            ->orderBy('waktu')
            ->limit(5)
            ->get();

        $unreadNotifications = Notifikasi::where(
            'status',
            'Belum Dibaca'
        )
            ->whereHas('anak', function ($query) use ($idPosyandu) {
                $query->where('id_posyandu', $idPosyandu);
            })
            ->count();

        $unit = $user->posyandu;

        $bidan = $unit?->bidan
            ? collect([$unit->bidan])
            : collect();

        return view('posyandu.jadwal.index', compact(
            'month',
            'calendarDays',
            'schedules',
            'selectedDate',
            'selectedSchedules',
            'editingSchedule',
            'upcomingSchedules',
            'unreadNotifications',
            'bidan',
            'unit'
        ));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        abort_unless(
            $user->id_posyandu,
            403,
            'Akun belum terhubung dengan Posyandu.'
        );

        $validated = $request->validate([
            'tgl_kegiatan' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'waktu' => [
                'required',
                'date_format:H:i',
            ],
            'lokasi' => [
                'required',
                'string',
                'max:255',
            ],
            'agenda' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'id_jadwal' => [
                'nullable',
                'integer',
                Rule::exists('jadwal_posyandu', 'id_jadwal')
                    ->where('id_posyandu', $user->id_posyandu),
            ],
        ]);

        $scheduleData = [
            'tgl_kegiatan' => $validated['tgl_kegiatan'],
            'waktu' => $validated['waktu'],
            'lokasi' => $validated['lokasi'],
            'agenda' => $validated['agenda'] ?? null,
        ];

        if (!empty($validated['id_jadwal'])) {
            $schedule = JadwalPosyandu::where(
                'id_posyandu',
                $user->id_posyandu
            )
                ->where('id_jadwal', $validated['id_jadwal'])
                ->firstOrFail();

            $schedule->update($scheduleData);

            $message = 'Jadwal Posyandu berhasil diperbarui.';
        } else {
            JadwalPosyandu::create([
                ...$scheduleData,
                'id_posyandu' => $user->id_posyandu,
            ]);

            $message = 'Jadwal Posyandu berhasil ditambahkan.';
        }

        return redirect()
            ->route('posyandu.jadwal.index', [
                'month' => Carbon::parse(
                    $validated['tgl_kegiatan']
                )->format('Y-m'),
                'date' => $validated['tgl_kegiatan'],
            ])
            ->with('success', $message);
    }
}
