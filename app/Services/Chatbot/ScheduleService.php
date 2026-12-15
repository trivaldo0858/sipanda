<?php

namespace App\Services\Chatbot;

use App\Models\Anak;
use App\Models\Bidan;
use App\Models\JadwalPelayananBidan;
use Carbon\Carbon;

class ScheduleService
{
    public function bidanPendampingUntukAnak(string $nikAnak): ?Bidan
    {
        $anak = Anak::with('posyandu')->where('nik_anak', $nikAnak)->first();
        if (!$anak || !$anak->id_posyandu) {
            return null;
        }

        return Bidan::whereHas('posyandu', function ($query) use ($anak) {
            $query->where('posyandu.id_posyandu', $anak->id_posyandu);
        })->first();
    }

    public function isDalamJamPelayanan(Bidan $bidan, ?Carbon $now = null): bool
    {
        $now = ($now ?: now())->copy()->setTimezone('Asia/Jakarta');
        $hari = (int) $now->isoWeekday(); // 1 Mon - 7 Sun
        $waktu = $now->format('H:i:s');

        return JadwalPelayananBidan::where('nip_bidan', $bidan->nip)
            ->where('hari', $hari)
            ->where('jam_mulai', '<=', $waktu)
            ->where('jam_selesai', '>=', $waktu)
            ->exists();
    }

    public function jadwalBerikutnya(Bidan $bidan, ?Carbon $now = null): ?JadwalPelayananBidan
    {
        $now = ($now ?: now())->copy()->setTimezone('Asia/Jakarta');
        $hari = (int) $now->isoWeekday();
        $waktu = $now->format('H:i:s');

        $hariIni = JadwalPelayananBidan::where('nip_bidan', $bidan->nip)
            ->where('hari', $hari)
            ->where('jam_mulai', '>', $waktu)
            ->orderBy('jam_mulai')
            ->first();
        if ($hariIni) {
            return $hariIni;
        }

        for ($i = 1; $i <= 7; $i++) {
            $h = (($hari - 1 + $i) % 7) + 1;
            $jadwal = JadwalPelayananBidan::where('nip_bidan', $bidan->nip)
                ->where('hari', $h)
                ->orderBy('jam_mulai')
                ->first();
            if ($jadwal) {
                return $jadwal;
            }
        }

        return null;
    }

    public function formatJadwalBerikutnya(?JadwalPelayananBidan $jadwal): ?string
    {
        if (!$jadwal) {
            return null;
        }
        $hariMap = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $hari = $hariMap[$jadwal->hari] ?? (string) $jadwal->hari;
        $mulai = substr((string) $jadwal->jam_mulai, 0, 5);
        $selesai = substr((string) $jadwal->jam_selesai, 0, 5);

        return $hari . ', ' . $mulai . '–' . $selesai . ' WIB';
    }
}
