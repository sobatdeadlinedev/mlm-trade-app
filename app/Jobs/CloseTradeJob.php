<?php

namespace App\Jobs;

use App\Models\Trade;
use App\Services\BinanceService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CloseTradeJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(public readonly int $tradeId)
    {
    }

    public function handle(BinanceService $binance): void
    {
        $trade = Trade::with('user')->find($this->tradeId);

        if (!$trade || $trade->status !== 'open') {
            Log::info('CloseTradeJob: trade already closed or not found', ['trade_id' => $this->tradeId]);
            return;
        }

        try {
            $closePrice = $binance->getPrice($trade->pair);
        } catch (\Exception $e) {
            Log::error('CloseTradeJob: failed to fetch price', [
                'trade_id' => $this->tradeId,
                'error'    => $e->getMessage(),
            ]);
            throw $e; // retry
        }

        $isWin = ($trade->direction === 'call')
            ? $closePrice > $trade->entry_price
            : $closePrice < $trade->entry_price;

        $profitAmount = $isWin
            ? round($trade->amount * ($trade->profit_rate / 100), 2)
            : 0;

        DB::transaction(function () use ($trade, $closePrice, $isWin, $profitAmount) {
            $trade->update([
                'close_price'   => $closePrice,
                'result'        => $isWin ? 'win' : 'lose',
                'profit_amount' => $profitAmount,
                'status'        => 'closed',
                'closed_at'     => now(),
            ]);

            $user = $trade->user;

            if ($isWin) {
                // Return original bet + profit
                $user->addTradeBalance($trade->amount + $profitAmount);
            }
            // If lose: amount was already deducted when trade opened — nothing to return

            Log::info('CloseTradeJob: trade settled', [
                'trade_id'     => $trade->id,
                'user_id'      => $user->id,
                'pair'         => $trade->pair,
                'direction'    => $trade->direction,
                'entry_price'  => $trade->entry_price,
                'close_price'  => $closePrice,
                'result'       => $isWin ? 'win' : 'lose',
                'profit_amount'=> $profitAmount,
            ]);
        });
    }
}
