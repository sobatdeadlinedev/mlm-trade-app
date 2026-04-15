<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BinanceService
{
    protected string $baseUrl = 'https://api.binance.com/api/v3';

    /**
     * Get current price for a pair
     */
    public function getPrice(string $pair): float
    {
        $response = Http::timeout(5)->get("{$this->baseUrl}/ticker/price", [
            'symbol' => strtoupper($pair),
        ]);

        if ($response->failed()) {
            Log::error('Binance getPrice failed', ['pair' => $pair, 'status' => $response->status()]);
            throw new \Exception("Failed to fetch price for {$pair}");
        }

        return (float) $response->json('price');
    }

    /**
     * Get 24hr stats for a pair
     */
    public function get24hrStats(string $pair): array
    {
        $response = Http::timeout(5)->get("{$this->baseUrl}/ticker/24hr", [
            'symbol' => strtoupper($pair),
        ]);

        if ($response->failed()) {
            throw new \Exception("Failed to fetch 24hr stats for {$pair}");
        }

        return $response->json();
    }

    /**
     * Get prices for multiple pairs at once
     */
    public function getPrices(array $pairs): array
    {
        $response = Http::timeout(5)->get("{$this->baseUrl}/ticker/price");

        if ($response->failed()) {
            throw new \Exception("Failed to fetch prices");
        }

        $all = collect($response->json())->keyBy('symbol');

        $result = [];
        foreach ($pairs as $pair) {
            $symbol = strtoupper($pair);
            $result[$symbol] = $all->has($symbol)
                ? (float) $all[$symbol]['price']
                : null;
        }

        return $result;
    }

    /**
     * Available trading pairs
     */
    public static function getAvailablePairs(): array
    {
        return [
            'BTCUSDT'  => ['label' => 'BTC/USDT',  'name' => 'Bitcoin',    'color' => '#f7931a', 'abbr' => 'BTC'],
            'ETHUSDT'  => ['label' => 'ETH/USDT',  'name' => 'Ethereum',   'color' => '#627eea', 'abbr' => 'ETH'],
            'XRPUSDT'  => ['label' => 'XRP/USDT',  'name' => 'Ripple',     'color' => '#00aae4', 'abbr' => 'XRP'],
            'BNBUSDT'  => ['label' => 'BNB/USDT',  'name' => 'BNB',        'color' => '#f3ba2f', 'abbr' => 'BNB'],
            'SOLUSDT'  => ['label' => 'SOL/USDT',  'name' => 'Solana',     'color' => '#9945ff', 'abbr' => 'SOL'],
            'DOGEUSDT' => ['label' => 'DOGE/USDT', 'name' => 'Dogecoin',   'color' => '#c2a633', 'abbr' => 'DOGE'],
            'DOTUSDT'  => ['label' => 'DOT/USDT',  'name' => 'Polkadot',   'color' => '#e6007a', 'abbr' => 'DOT'],
            'LTCUSDT'  => ['label' => 'LTC/USDT',  'name' => 'Litecoin',   'color' => '#345d9d', 'abbr' => 'LTC'],
            'LINKUSDT' => ['label' => 'LINK/USDT', 'name' => 'Chainlink',  'color' => '#2a5ada', 'abbr' => 'LINK'],
            'BCHUSDT'  => ['label' => 'BCH/USDT',  'name' => 'Bitcoin Cash','color' => '#8dc351', 'abbr' => 'BCH'],
        ];
    }
}
