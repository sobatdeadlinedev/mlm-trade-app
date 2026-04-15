<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Trade extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pair',
        'direction',
        'amount',
        'entry_price',
        'close_price',
        'profit_rate',
        'profit_amount',
        'result',
        'status',
        'expires_at',
        'closed_at',
    ];

    protected $casts = [
        'amount'       => 'decimal:2',
        'entry_price'  => 'decimal:8',
        'close_price'  => 'decimal:8',
        'profit_rate'  => 'decimal:2',
        'profit_amount'=> 'decimal:2',
        'expires_at'   => 'datetime',
        'closed_at'    => 'datetime',
    ];

    // ── Relationships ──────────────────────────────────────────

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ── Scopes ────────────────────────────────────────────────

    public function scopeOpen($query)
    {
        return $query->where('status', 'open');
    }

    public function scopeClosed($query)
    {
        return $query->where('status', 'closed');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isExpired(): bool
    {
        return now()->gte($this->expires_at);
    }

    public function secondsRemaining(): int
    {
        return max(0, now()->diffInSeconds($this->expires_at, false));
    }

    public function getPairLabelAttribute(): string
    {
        $map = [
            'BTCUSDT'  => 'BTC/USDT',
            'ETHUSDT'  => 'ETH/USDT',
            'XRPUSDT'  => 'XRP/USDT',
            'BNBUSDT'  => 'BNB/USDT',
            'SOLUSDT'  => 'SOL/USDT',
            'DOGEUSDT' => 'DOGE/USDT',
            'DOTUSDT'  => 'DOT/USDT',
            'LTCUSDT'  => 'LTC/USDT',
            'LINKUSDT' => 'LINK/USDT',
            'BCHUSDT'  => 'BCH/USDT',
        ];
        return $map[$this->pair] ?? $this->pair;
    }

    public function getDirectionColorAttribute(): string
    {
        return $this->direction === 'call' ? '#26de81' : '#f04f5a';
    }

    public function getResultColorAttribute(): string
    {
        if ($this->result === 'win') return '#26de81';
        if ($this->result === 'lose') return '#f04f5a';
        return '#8892a4';
    }

    public function getPnlAttribute(): float
    {
        if ($this->result === 'win') return (float) $this->profit_amount;
        if ($this->result === 'lose') return -(float) $this->amount;
        return 0;
    }
}
