<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class ExchangeRateService
{
    private const CACHE_KEY = 'currency.rates';

    private const STALE_KEY = 'currency.rates.last';

    /**
     * Kurs berbasis USD: ['rates' => ['IDR' => ...], 'updated_at' => timestamp, 'stale' => bool].
     * Mengembalikan null jika API gagal dan belum ada kurs tersimpan.
     */
    public function latest(): ?array
    {
        if ($cached = Cache::get(self::CACHE_KEY)) {
            return $cached;
        }

        try {
            $data = Http::acceptJson()->timeout(8)->get(config('services.exchange_rate.url'))->throw()->json();

            if (($data['result'] ?? null) !== 'success' || empty($data['rates']['IDR'])) {
                throw new \RuntimeException('Respons API kurs tidak valid.');
            }

            $result = ['rates' => $data['rates'], 'updated_at' => $data['time_last_update_unix'], 'stale' => false];

            // Simpan sampai jadwal pembaruan berikutnya dari penyedia, minimal 1 jam.
            $ttl = max(3600, ($data['time_next_update_unix'] ?? 0) - time());
            Cache::put(self::CACHE_KEY, $result, $ttl);
            Cache::forever(self::STALE_KEY, $result);

            return $result;
        } catch (Throwable $e) {
            report($e);

            if (! $last = Cache::get(self::STALE_KEY)) {
                return null;
            }

            $last['stale'] = true;
            Cache::put(self::CACHE_KEY, $last, 300);

            return $last;
        }
    }
}
