<?php

namespace App\Http\Controllers;

use App\Services\WilayahIndonesiaService;
use Illuminate\Http\JsonResponse;

class WilayahController extends Controller
{
    /**
     * Ambil daftar seluruh provinsi Indonesia beserta zona visit penjadwalan (Dalam/Luar Pulau Jawa).
     */
    public function provinsi(): JsonResponse
    {
        return response()->json([
            'data' => WilayahIndonesiaService::provinces(),
        ]);
    }

    /**
     * Ambil daftar kabupaten/kota berdasarkan kode provinsi.
     */
    public function kabupaten(string $provinsiKode): JsonResponse
    {
        $province = WilayahIndonesiaService::findProvince($provinsiKode);

        if ($province === null) {
            return response()->json([
                'message' => 'Provinsi tidak ditemukan.',
                'data' => [],
            ], 404);
        }

        return response()->json([
            'provinsi' => $province,
            'data' => WilayahIndonesiaService::regenciesByProvince($provinsiKode),
        ]);
    }
}
