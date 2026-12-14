<?php

namespace App\Http\Controllers\Apps;

use App\Http\Controllers\Controller;
use App\Services\ExchangeRateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CurrencyController extends Controller
{
    private const POPULAR_COUNT = 14;

    public function __construct(private ExchangeRateService $exchangeRates) {}

    public function index(Request $request): View
    {
        $exchange = $this->exchangeRates->latest();
        $currencies = $this->available($exchange);
        $codes = array_keys($currencies);
        $popular = array_slice($codes, 0, self::POPULAR_COUNT);
        $base = $request->query('base');
        $base = is_string($base) && in_array($base, $codes, true) ? $base : 'IDR';

        return view('apps.currency', compact('exchange', 'currencies', 'popular', 'base'));
    }

    public function convert(Request $request): RedirectResponse
    {
        $exchange = $this->exchangeRates->latest();
        if (! $exchange) {
            return back()->withInput()->withErrors(['amount' => 'Kurs belum bisa diambil. Coba lagi beberapa saat.']);
        }

        $codes = array_keys($this->available($exchange));
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'from' => ['required', 'string', Rule::in($codes)],
            'to' => ['required', 'string', Rule::in($codes)],
        ]);
        $rate = $exchange['rates'][$data['to']] / $exchange['rates'][$data['from']];

        return back()->withInput()->with('result', [
            'amount' => (float) $data['amount'],
            'from' => $data['from'],
            'to' => $data['to'],
            'rate' => $rate,
            'converted' => $data['amount'] * $rate,
        ]);
    }

    /** Mata uang yang punya nama negara sekaligus tersedia kursnya. */
    private function available(?array $exchange): array
    {
        return array_intersect_key(config('currencies'), $exchange['rates'] ?? []);
    }
}
