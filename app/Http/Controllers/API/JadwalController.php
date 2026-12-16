<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Anak;
use App\Models\JadwalPosyandu;
use App\Models\Notifikasi;
use App\Models\OrangTua;
use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class JadwalController extends Controller
{
    /**
     * List jadwal — filter by posyandu aktif
     */
    public function index(Request $request)
    {
        $user       = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');

        $query = JadwalPosyandu::with('posyandu');

        if ($user && method_exists($user, 'isBidan') && $user->isBidan()) {
            $idPosyanduBinaan = $user->bidan
                ? $user->bidan->posyandu()->pluck('id_posyandu')
                : collect();

            if ($idPosyanduBinaan->isNotEmpty()) {
                $query->whereIn('id_posyandu', $idPosyanduBinaan);
            } elseif ($idPosyandu) {
                $query->where('id_posyandu', $idPosyandu);
            }
        } elseif ($idPosyandu) {
            $query->where('id_posyandu', $idPosyandu);
        }

        if ($request->filled('filter')) {
            match ($request->filter) {
                'upcoming' => $query->where('tgl_kegiatan', '>=', today()),
                'past'     => $query->where('tgl_kegiatan', '<', today()),
                default    => null,
            };
        }

        return response()->json([
            'success' => true,
            'data'    => $query->orderBy('tgl_kegiatan', 'asc')->paginate(15),
        ]);
    }

    /**
     * KF-008: Buat jadwal baru
     */
    public function store(Request $request)
    {
        $request->validate([
            'tgl_kegiatan' => 'required|date|after_or_equal:today',
            'lokasi'       => 'required|string|max:255',
            'agenda'       => 'nullable|string',
            'id_posyandu'  => 'sometimes|required|integer|exists:posyandu,id_posyandu',
        ]);

        $user       = $request->user();
        $idPosyandu = $user?->getPosyanduAktifId()
            ?? $user?->id_posyandu
            ?? $request->input('id_posyandu');

        if (! $idPosyandu) {
            return response()->json([
                'success' => false,
                'message' => 'ID Posyandu tidak ditemukan pada akun atau permintaan.',
            ], 422);
        }

        $jadwalAttributes = [
            'id_posyandu'  => $idPosyandu,
            'tgl_kegiatan' => $request->tgl_kegiatan,
            'lokasi'       => $request->lokasi,
            'agenda'       => $request->agenda,
        ];

        if (Schema::hasColumn('jadwal_posyandu', 'id_kader')) {
            $idKader = $this->resolveKaderId($user, $idPosyandu);

            if (! $idKader) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID Kader tidak ditemukan untuk jadwal ini.',
                ], 422);
            }

            $jadwalAttributes['id_kader'] = $idKader;
        }

        $jadwal = JadwalPosyandu::create($jadwalAttributes);

        // KF-009: Broadcast notifikasi ke semua OrangTua di posyandu ini
        $this->kirimNotifikasiJadwal($jadwal, $idPosyandu);

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dibuat dan notifikasi dikirim.',
            'data'    => $jadwal->load('posyandu'),
        ], 201);
    }

    /**
     * Detail jadwal
     */
    public function show($id)
    {
        $jadwal = JadwalPosyandu::with('posyandu')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data'    => $jadwal,
        ]);
    }

    /**
     * Update jadwal
     */
    public function update(Request $request, $id)
    {
        $jadwal = JadwalPosyandu::findOrFail($id);

        $request->validate([
            'tgl_kegiatan' => 'sometimes|date',
            'lokasi'       => 'sometimes|string|max:255',
            'agenda'       => 'nullable|string',
        ]);

        $jadwal->update($request->only(['tgl_kegiatan', 'lokasi', 'agenda']));

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil diperbarui.',
            'data'    => $jadwal->fresh('posyandu'),
        ]);
    }

    /**
     * Hapus jadwal
     */
    public function destroy($id)
    {
        JadwalPosyandu::findOrFail($id)->delete();

        return response()->json([
            'success' => true,
            'message' => 'Jadwal berhasil dihapus.',
        ]);
    }

private function kirimNotifikasiJadwal(JadwalPosyandu $jadwal, ?int $idPosyandu): void
    {
        if (! $idPosyandu) return;

        // Ambil semua anak di posyandu beserta nama orang tua
        $anakList = Anak::where('id_posyandu', $idPosyandu)
            ->whereNotNull('nama_ayah')
            ->get();

        // Ambil pengguna posyandu yang terdaftar untuk notifikasi
        $posyanduUsers = Pengguna::where('id_posyandu', $idPosyandu)
            ->whereIn('role', ['SuperAdmin', 'Bidan', 'Posyandu'])
            ->get();

        $tgl    = $jadwal->tgl_kegiatan->format('d/m/Y');
        $notifs = collect();

        // Buat notifikasi untuk setiap anak (menggunakan nama ayah/ibu dari data anak)
        foreach ($anakList as $anak) {
            $notifs->push([
                'nik_anak'    => $anak->nik_anak,
                'pesan'       => "Jadwal Posyandu: {$tgl} di {$jadwal->lokasi}."
                               . ($jadwal->agenda ? " Agenda: {$jadwal->agenda}" : ''),
                'tgl_kirim'   => now(),
                'status'      => 'Belum Dibaca',
                'jenis_notif' => 'Posyandu',
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        }

        if (! empty($notifs)) {
            Notifikasi::insert($notifs->toArray());
        }
    }

    private function resolveKaderId(?Pengguna $user, int|string $idPosyandu): int|string|null
    {
        if ($user?->id_kader) {
            return $user->id_kader;
        }

        if (Schema::hasTable('kader')) {
            if ($user?->id_user && Schema::hasColumn('kader', 'id_user')) {
                $idKader = DB::table('kader')
                    ->where('id_user', $user->id_user)
                    ->value('id_kader');

                if ($idKader) {
                    return $idKader;
                }
            }

            if (Schema::hasColumn('kader', 'id_posyandu')) {
                $idKader = DB::table('kader')
                    ->where('id_posyandu', $idPosyandu)
                    ->value('id_kader');

                if ($idKader) {
                    return $idKader;
                }
            }

            $idKader = DB::table('kader')->value('id_kader');

            if ($idKader) {
                return $idKader;
            }
        }

        return $user?->id ?? $user?->id_user;
    }
}