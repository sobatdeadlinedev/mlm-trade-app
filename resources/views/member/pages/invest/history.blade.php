@extends('member.layouts.app')

@section('content')
<div class="scrollable-content">
<div class="content-section" style="padding:14px 16px 100px;">

    {{-- Page Title --}}
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
        <div>
            <div style="font-size:11px;color:#2a3355;letter-spacing:.6px;margin-bottom:2px;">RIWAYAT</div>
            <h5 style="font-size:16px;font-weight:800;color:#e2eaf8;margin:0;">Trading History</h5>
        </div>
        <a href="{{ route('member.invest.index') }}"
           style="display:inline-flex;align-items:center;gap:6px;padding:8px 14px;background:rgba(0,210,230,.08);border:1px solid rgba(0,210,230,.25);border-radius:10px;color:#00d2e6;text-decoration:none;font-size:12px;font-weight:700;">
            <i class="bi bi-lightning-charge-fill"></i> Trade
        </a>
    </div>

    {{-- Stats --}}
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">
        <div style="background:#0d1120;border:1px solid #1a2238;border-radius:16px;padding:14px;">
            <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:6px;">Total PnL</div>
            <div style="font-family:monospace;font-size:20px;font-weight:800;color:{{ $totalPnl >= 0 ? '#26de81' : '#f04f5a' }};">
                {{ $totalPnl >= 0 ? '+' : '' }}${{ number_format(abs($totalPnl), 2) }}
            </div>
        </div>
        <div style="background:#0d1120;border:1px solid #1a2238;border-radius:16px;padding:14px;">
            <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:6px;">Win Rate</div>
            <div style="font-family:monospace;font-size:20px;font-weight:800;color:#00d2e6;">
                {{ number_format($winRate, 1) }}%
            </div>
        </div>
        <div style="background:#0d1120;border:1px solid #1a2238;border-radius:16px;padding:14px;">
            <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:6px;">Total Trades</div>
            <div style="font-size:20px;font-weight:800;color:#e2eaf8;">{{ $totalTrades }}</div>
        </div>
        <div style="background:#0d1120;border:1px solid #1a2238;border-radius:16px;padding:14px;">
            <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:6px;">Win / Lose</div>
            <div style="font-size:16px;font-weight:800;">
                <span style="color:#26de81;">{{ $totalWins }}</span>
                <span style="color:#2a3355;font-size:12px;"> / </span>
                <span style="color:#f04f5a;">{{ $totalLoses }}</span>
            </div>
        </div>
    </div>

    {{-- Trade List --}}
    <div style="background:#0d1120;border:1px solid #1a2238;border-radius:18px;overflow:hidden;">

        @forelse($trades as $trade)
        <div style="padding:14px 16px;border-bottom:1px solid #1a2238;{{ $loop->last ? 'border-bottom:none;' : '' }}">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
                {{-- Pair + direction --}}
                <div style="display:flex;align-items:center;gap:8px;">
                    <div style="width:34px;height:34px;border-radius:10px;display:flex;align-items:center;justify-content:center;
                                background:{{ $trade->direction === 'call' ? 'rgba(38,222,129,.12)' : 'rgba(240,79,90,.12)' }};
                                border:1px solid {{ $trade->direction === 'call' ? 'rgba(38,222,129,.3)' : 'rgba(240,79,90,.3)' }};">
                        <i class="bi bi-arrow-{{ $trade->direction === 'call' ? 'up' : 'down' }}-circle-fill"
                           style="color:{{ $trade->direction === 'call' ? '#26de81' : '#f04f5a' }};font-size:16px;"></i>
                    </div>
                    <div>
                        <div style="font-size:13px;font-weight:700;color:#e2eaf8;">{{ $trade->pair_label }}</div>
                        <div style="font-size:10px;color:#8892a4;">{{ $trade->created_at->format('d M Y, H:i') }}</div>
                    </div>
                </div>

                {{-- Result badge --}}
                @if($trade->status === 'open')
                <span style="font-size:10px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(245,197,24,.1);border:1px solid rgba(245,197,24,.3);color:#f5c518;">OPEN</span>
                @elseif($trade->result === 'win')
                <div style="text-align:right;">
                    <span style="font-size:10px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(38,222,129,.1);border:1px solid rgba(38,222,129,.3);color:#26de81;display:block;margin-bottom:3px;">WIN</span>
                    <span style="font-family:monospace;font-size:12px;font-weight:800;color:#26de81;">+${{ number_format($trade->profit_amount, 2) }}</span>
                </div>
                @else
                <div style="text-align:right;">
                    <span style="font-size:10px;font-weight:700;padding:3px 10px;border-radius:99px;background:rgba(240,79,90,.1);border:1px solid rgba(240,79,90,.3);color:#f04f5a;display:block;margin-bottom:3px;">LOSE</span>
                    <span style="font-family:monospace;font-size:12px;font-weight:800;color:#f04f5a;">-${{ number_format($trade->amount, 2) }}</span>
                </div>
                @endif
            </div>

            {{-- Price detail --}}
            <div style="display:flex;gap:10px;">
                <div style="flex:1;background:rgba(255,255,255,.02);border-radius:8px;padding:7px 10px;">
                    <div style="font-size:9px;color:#2a3355;letter-spacing:.3px;margin-bottom:2px;">Entry</div>
                    <div style="font-family:monospace;font-size:11px;font-weight:700;color:#8892a4;">${{ number_format($trade->entry_price, 4) }}</div>
                </div>
                <div style="flex:1;background:rgba(255,255,255,.02);border-radius:8px;padding:7px 10px;">
                    <div style="font-size:9px;color:#2a3355;letter-spacing:.3px;margin-bottom:2px;">Close</div>
                    <div style="font-family:monospace;font-size:11px;font-weight:700;color:#8892a4;">
                        {{ $trade->close_price ? '$'.number_format($trade->close_price, 4) : '--' }}
                    </div>
                </div>
                <div style="flex:1;background:rgba(255,255,255,.02);border-radius:8px;padding:7px 10px;">
                    <div style="font-size:9px;color:#2a3355;letter-spacing:.3px;margin-bottom:2px;">Amount</div>
                    <div style="font-family:monospace;font-size:11px;font-weight:700;color:#e2eaf8;">${{ number_format($trade->amount, 2) }}</div>
                </div>
            </div>
        </div>
        @empty
        <div style="padding:36px 20px;text-align:center;">
            <i class="bi bi-bar-chart-line" style="font-size:36px;color:#2a3355;display:block;margin-bottom:10px;"></i>
            <div style="font-size:14px;font-weight:600;color:#8892a4;margin-bottom:4px;">Belum ada trade</div>
            <div style="font-size:12px;color:#2a3355;">Mulai trading sekarang!</div>
            <a href="{{ route('member.invest.index') }}"
               style="display:inline-flex;align-items:center;gap:6px;margin-top:14px;padding:10px 20px;background:linear-gradient(135deg,#00d2e6,#00b8cc);border-radius:12px;color:#090d1a;font-weight:800;font-size:13px;text-decoration:none;">
                <i class="bi bi-lightning-charge-fill"></i> Open Trade
            </a>
        </div>
        @endforelse
    </div>

    {{-- Pagination --}}
    @if($trades->hasPages())
    <div style="margin-top:14px;display:flex;justify-content:center;gap:6px;">
        @if($trades->onFirstPage())
            <span style="padding:7px 12px;background:rgba(255,255,255,.03);border:1px solid #1a2238;border-radius:8px;color:#2a3355;font-size:12px;">‹</span>
        @else
            <a href="{{ $trades->previousPageUrl() }}" style="padding:7px 12px;background:#0d1120;border:1px solid #1a2238;border-radius:8px;color:#8892a4;font-size:12px;text-decoration:none;">‹</a>
        @endif

        <span style="padding:7px 14px;background:rgba(0,210,230,.1);border:1px solid rgba(0,210,230,.3);border-radius:8px;color:#00d2e6;font-size:12px;font-weight:700;">
            {{ $trades->currentPage() }} / {{ $trades->lastPage() }}
        </span>

        @if($trades->hasMorePages())
            <a href="{{ $trades->nextPageUrl() }}" style="padding:7px 12px;background:#0d1120;border:1px solid #1a2238;border-radius:8px;color:#8892a4;font-size:12px;text-decoration:none;">›</a>
        @else
            <span style="padding:7px 12px;background:rgba(255,255,255,.03);border:1px solid #1a2238;border-radius:8px;color:#2a3355;font-size:12px;">›</span>
        @endif
    </div>
    @endif

</div>
</div>
@endsection
