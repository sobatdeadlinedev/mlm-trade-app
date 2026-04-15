<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Jobs\CloseTradeJob;
use App\Models\Trade;
use App\Models\TradingSignal;
use App\Services\BinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TradeController extends Controller
{
    public function __construct(protected BinanceService $binance) {}

    // ── Defaults (overridden by TradingSignal config if available) ──
    private const DEFAULT_PROFIT_RATE = 80;
    private const DEFAULT_MIN_AMOUNT  = 10;
    private const DEFAULT_MAX_AMOUNT  = 1000;

    /**
     * Get trade config for a pair from TradingSignal if admin has set one,
     * otherwise fall back to defaults.
     */
    private function getTradeConfig(string $pair): array
    {
        $signal = TradingSignal::where('coin', $pair)
            ->where('status', 'open')
            ->latest()
            ->first();

        return [
            'profit_rate' => $signal?->rate_of_return ?? self::DEFAULT_PROFIT_RATE,
            'min_amount'  => $signal?->bet_value ?? self::DEFAULT_MIN_AMOUNT,
            'max_amount'  => self::DEFAULT_MAX_AMOUNT,
        ];
    }

    /**
     * Main trading page
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user  = auth()->user();
        $pairs = BinanceService::getAvailablePairs();
        $pair  = strtoupper($request->get('pair', 'BTCUSDT'));

        if (!array_key_exists($pair, $pairs)) {
            $pair = 'BTCUSDT';
        }

        $config     = $this->getTradeConfig($pair);
        $profitRate = $config['profit_rate'];
        $minAmount  = $config['min_amount'];
        $maxAmount  = $config['max_amount'];

        // Active (open) trade for this user — only one at a time
        $activeTrade = Trade::forUser($user->id)->open()->latest()->first();

        return view('member.pages.invest.index', compact(
            'user', 'pairs', 'pair',
            'profitRate', 'minAmount', 'maxAmount',
            'activeTrade'
        ));
    }

    /**
     * Open a new trade
     */
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user   = auth()->user();
        $config = $this->getTradeConfig(strtoupper($request->pair ?? 'BTCUSDT'));

        $profitRate = $config['profit_rate'];
        $minAmount  = $config['min_amount'];
        $maxAmount  = $config['max_amount'];
        $pairs      = array_keys(BinanceService::getAvailablePairs());

        $request->validate([
            'pair'      => 'required|in:' . implode(',', $pairs),
            'direction' => 'required|in:call,put',
            'amount'    => "required|numeric|min:{$minAmount}|max:{$maxAmount}",
        ], [
            'pair.required'      => 'Pair wajib dipilih.',
            'direction.required' => 'Pilih CALL atau PUT.',
            'amount.required'    => 'Masukkan jumlah trade.',
            'amount.min'         => "Minimum trade adalah {$minAmount} USDT.",
            'amount.max'         => "Maximum trade adalah {$maxAmount} USDT.",
        ]);

        // Only one active trade at a time
        if (Trade::forUser($user->id)->open()->exists()) {
            return back()->with('error', 'Kamu masih punya trade yang sedang berjalan.');
        }

        // Check balance
        if ($user->trade_balance < $request->amount) {
            return back()->with('error', 'Trade Balance tidak cukup. Balance kamu: ' . number_format($user->trade_balance, 2) . ' USDT.');
        }

        try {
            $entryPrice = $this->binance->getPrice($request->pair);
        } catch (\Exception) {
            return back()->with('error', 'Gagal mengambil harga dari Binance. Coba lagi.');
        }

        DB::transaction(function () use ($user, $request, $entryPrice, $profitRate) {
            $user->deductTradeBalance($request->amount);

            $trade = Trade::create([
                'user_id'     => $user->id,
                'pair'        => $request->pair,
                'direction'   => $request->direction,
                'amount'      => $request->amount,
                'entry_price' => $entryPrice,
                'profit_rate' => $profitRate,
                'status'      => 'open',
                'expires_at'  => now()->addMinute(),
            ]);

            CloseTradeJob::dispatch($trade->id)->delay(now()->addMinute());

            Log::info('Trade opened', [
                'trade_id'    => $trade->id,
                'user_id'     => $user->id,
                'pair'        => $trade->pair,
                'direction'   => $trade->direction,
                'amount'      => $trade->amount,
                'entry_price' => $entryPrice,
                'expires_at'  => $trade->expires_at,
            ]);
        });

        return redirect()->route('member.invest.index', ['pair' => $request->pair])
            ->with('success', 'Trade berhasil dibuka! Tunggu 1 menit untuk hasil.');
    }

    /**
     * AJAX: get current price (proxied from Binance)
     */
    public function price(string $pair)
    {
        if (!array_key_exists(strtoupper($pair), BinanceService::getAvailablePairs())) {
            return response()->json(['error' => 'Invalid pair'], 422);
        }

        try {
            $price = $this->binance->getPrice($pair);
            return response()->json(['price' => $price, 'pair' => strtoupper($pair)]);
        } catch (\Exception) {
            return response()->json(['error' => 'Failed to fetch price'], 500);
        }
    }

    /**
     * AJAX: check trade status (polling while timer is running)
     */
    public function status(Trade $trade)
    {
        if ($trade->user_id !== auth()->id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        return response()->json([
            'status'            => $trade->status,
            'result'            => $trade->result,
            'close_price'       => $trade->close_price,
            'profit_amount'     => $trade->profit_amount,
            'pnl'               => $trade->pnl,
            'seconds_remaining' => $trade->secondsRemaining(),
        ]);
    }

    /**
     * Trade history
     */
    public function history()
    {
        /** @var \App\Models\User $user */
        $user = auth()->user();

        $trades = Trade::forUser($user->id)->latest()->paginate(20);

        $totalTrades = Trade::forUser($user->id)->closed()->count();
        $totalWins   = Trade::forUser($user->id)->closed()->where('result', 'win')->count();
        $totalLoses  = Trade::forUser($user->id)->closed()->where('result', 'lose')->count();
        $totalPnl    = Trade::forUser($user->id)->closed()
            ->selectRaw('SUM(CASE WHEN result = "win" THEN profit_amount ELSE -amount END) as pnl')
            ->value('pnl') ?? 0;
        $winRate = $totalTrades > 0 ? ($totalWins / $totalTrades) * 100 : 0;

        return view('member.pages.invest.history', compact(
            'trades', 'totalTrades', 'totalWins', 'totalLoses', 'totalPnl', 'winRate'
        ));
    }
}
