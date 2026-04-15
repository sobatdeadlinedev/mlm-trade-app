@extends('member.layouts.app')

@section('content')
<div class="scrollable-content">
<div class="content-section" style="padding:14px 16px 100px;">

    {{-- Flash Messages --}}
    @if(session('success'))
    <div style="background:rgba(38,222,129,.08);border:1px solid rgba(38,222,129,.25);border-left:3px solid #26de81;border-radius:14px;padding:11px 14px;margin-bottom:12px;display:flex;align-items:center;gap:10px;">
        <i class="bi bi-check-circle-fill" style="color:#26de81;font-size:14px;flex-shrink:0;"></i>
        <span style="font-size:12px;color:#26de81;">{{ session('success') }}</span>
    </div>
    @endif
    @if(session('error'))
    <div style="background:rgba(240,79,90,.08);border:1px solid rgba(240,79,90,.25);border-left:3px solid #f04f5a;border-radius:14px;padding:11px 14px;margin-bottom:12px;display:flex;align-items:center;gap:10px;">
        <i class="bi bi-exclamation-triangle-fill" style="color:#f04f5a;font-size:14px;flex-shrink:0;"></i>
        <span style="font-size:12px;color:#f04f5a;">{{ session('error') }}</span>
    </div>
    @endif

    {{-- Pair Selector --}}
    <div style="display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:14px;scrollbar-width:none;">
        @foreach($pairs as $symbol => $info)
        <a href="{{ route('member.invest.index', ['pair' => $symbol]) }}"
           style="flex-shrink:0;padding:6px 14px;border-radius:99px;font-size:11px;font-weight:700;text-decoration:none;transition:all .2s;
                  {{ $pair === $symbol
                      ? 'background:rgba(0,210,230,.15);border:1.5px solid #00d2e6;color:#00d2e6;'
                      : 'background:rgba(255,255,255,.04);border:1.5px solid #1a2238;color:#8892a4;' }}">
            {{ $info['abbr'] }}/USDT
        </a>
        @endforeach
    </div>

    {{-- Price Card --}}
    <div style="background:linear-gradient(135deg,#0d1528 0%,#0a1020 100%);border:1px solid #1a2238;border-radius:20px;padding:18px;margin-bottom:14px;position:relative;overflow:hidden;">
        <div style="position:absolute;top:-40px;right:-40px;width:180px;height:180px;border-radius:50%;background:radial-gradient(circle,rgba(0,210,230,.08) 0%,transparent 65%);pointer-events:none;"></div>

        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:38px;height:38px;border-radius:12px;background:rgba({{ $pairs[$pair]['color'] ?? '0,210,230' }},0.15);display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:{{ $pairs[$pair]['color'] ?? '#00d2e6' }};">
                    {{ $pairs[$pair]['abbr'] }}
                </div>
                <div>
                    <div style="font-size:13px;font-weight:700;color:#e2eaf8;">{{ $pairs[$pair]['label'] }}</div>
                    <div style="font-size:10px;color:#8892a4;">{{ $pairs[$pair]['name'] }}</div>
                </div>
            </div>
            <div style="display:inline-flex;align-items:center;gap:5px;background:rgba(38,222,129,.07);border:1px solid rgba(38,222,129,.18);border-radius:99px;padding:3px 10px;font-size:10px;font-weight:700;color:#26de81;">
                <span style="width:5px;height:5px;border-radius:50%;background:#26de81;display:inline-block;animation:xi-blink 1.2s infinite;"></span>
                LIVE
            </div>
        </div>

        {{-- Price Display --}}
        <div style="margin-bottom:8px;">
            <div id="current-price" style="font-family:monospace;font-size:34px;font-weight:800;color:#e2eaf8;letter-spacing:-1px;line-height:1;">
                <span style="font-size:16px;color:#8892a4;font-weight:600;">$</span>
                <span id="price-value">--</span>
            </div>
            <div style="display:flex;align-items:center;gap:8px;margin-top:4px;">
                <span id="price-change-badge" style="font-size:11px;font-weight:700;padding:2px 8px;border-radius:6px;font-family:monospace;">--</span>
                <span style="font-size:11px;color:#2a3355;">24h change</span>
            </div>
        </div>

        {{-- Mini price chart placeholder --}}
        <canvas id="mini-chart" height="48" style="width:100%;opacity:.7;"></canvas>
    </div>

    {{-- Active Trade (if any) --}}
    @if($activeTrade)
    <div id="active-trade-card" style="background:#0d1120;border:1.5px solid #00d2e6;border-radius:18px;padding:16px;margin-bottom:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <span style="font-size:12px;font-weight:700;color:#00d2e6;letter-spacing:.5px;">TRADE AKTIF</span>
            <span id="countdown-badge" style="font-family:monospace;font-size:13px;font-weight:800;color:#f5c518;background:rgba(245,197,24,.1);padding:3px 10px;border-radius:8px;">
                00:{{ str_pad($activeTrade->secondsRemaining(), 2, '0', STR_PAD_LEFT) }}
            </span>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:12px;">
            <div style="background:rgba(255,255,255,.03);border-radius:10px;padding:10px;text-align:center;">
                <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:4px;">Pair</div>
                <div style="font-size:12px;font-weight:700;color:#e2eaf8;">{{ $activeTrade->pair_label }}</div>
            </div>
            <div style="background:rgba(255,255,255,.03);border-radius:10px;padding:10px;text-align:center;">
                <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:4px;">Arah</div>
                <div style="font-size:12px;font-weight:800;color:{{ $activeTrade->direction === 'call' ? '#26de81' : '#f04f5a' }};">
                    {{ strtoupper($activeTrade->direction) }}
                    <i class="bi bi-arrow-{{ $activeTrade->direction === 'call' ? 'up' : 'down' }}-circle-fill" style="font-size:11px;"></i>
                </div>
            </div>
            <div style="background:rgba(255,255,255,.03);border-radius:10px;padding:10px;text-align:center;">
                <div style="font-size:9px;color:#2a3355;letter-spacing:.5px;text-transform:uppercase;margin-bottom:4px;">Amount</div>
                <div style="font-family:monospace;font-size:12px;font-weight:700;color:#e2eaf8;">${{ number_format($activeTrade->amount, 2) }}</div>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0 0;border-top:1px solid #1a2238;">
            <div>
                <div style="font-size:9px;color:#2a3355;letter-spacing:.3px;">Entry Price</div>
                <div style="font-family:monospace;font-size:13px;font-weight:700;color:#e2eaf8;">${{ number_format($activeTrade->entry_price, 4) }}</div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:9px;color:#2a3355;letter-spacing:.3px;">Potential Profit</div>
                <div style="font-family:monospace;font-size:13px;font-weight:700;color:#26de81;">
                    +${{ number_format($activeTrade->amount * ($activeTrade->profit_rate / 100), 2) }}
                </div>
            </div>
        </div>

        {{-- Progress bar --}}
        <div style="margin-top:12px;">
            <div style="background:rgba(255,255,255,.05);border-radius:99px;height:4px;overflow:hidden;">
                <div id="progress-bar" style="height:100%;border-radius:99px;background:linear-gradient(90deg,#00d2e6,#26de81);transition:width .5s linear;width:0%;"></div>
            </div>
        </div>
    </div>
    @endif

    {{-- Result Modal (hidden, shown via JS) --}}
    <div id="result-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.7);z-index:999;align-items:center;justify-content:center;">
        <div style="background:#0d1120;border:1px solid #1a2238;border-radius:24px;padding:28px 24px;margin:20px;width:100%;max-width:340px;text-align:center;">
            <div id="result-icon" style="font-size:52px;margin-bottom:12px;"></div>
            <div id="result-title" style="font-size:20px;font-weight:800;margin-bottom:6px;"></div>
            <div id="result-pnl" style="font-family:monospace;font-size:28px;font-weight:800;margin-bottom:4px;"></div>
            <div id="result-detail" style="font-size:12px;color:#8892a4;margin-bottom:20px;"></div>
            <button onclick="document.getElementById('result-overlay').style.display='none';location.reload();"
                style="width:100%;padding:13px;background:linear-gradient(135deg,#00d2e6,#00b8cc);border:none;border-radius:14px;color:#090d1a;font-weight:800;font-size:14px;cursor:pointer;">
                Lanjut Trading
            </button>
        </div>
    </div>

    {{-- Open Trade Form (hidden if active trade) --}}
    @if(!$activeTrade)
    <div class="card-dark" style="padding:18px;margin-bottom:12px;">
        <div style="font-size:13px;font-weight:700;color:#e2eaf8;margin-bottom:14px;display:flex;align-items:center;gap:8px;">
            <i class="bi bi-lightning-charge-fill" style="color:#00d2e6;"></i>
            Open Trade
        </div>

        <form action="{{ route('member.invest.store') }}" method="POST" id="trade-form">
            @csrf
            <input type="hidden" name="pair" value="{{ $pair }}">

            {{-- Amount --}}
            <div style="margin-bottom:14px;">
                <label style="font-size:11px;color:#8892a4;letter-spacing:.4px;display:block;margin-bottom:6px;">JUMLAH (USDT)</label>
                <div style="position:relative;">
                    <span style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#00d2e6;font-size:14px;font-weight:700;">$</span>
                    <input type="number" name="amount" id="amount-input"
                        step="0.01" min="{{ $minAmount }}" max="{{ $maxAmount }}"
                        placeholder="{{ $minAmount }}"
                        value="{{ old('amount') }}"
                        class="form-control-dark with-icon"
                        style="padding-left:32px;" required />
                </div>
                @error('amount')
                    <div style="font-size:11px;color:#f04f5a;margin-top:4px;">{{ $message }}</div>
                @enderror
                <div style="display:flex;justify-content:space-between;margin-top:5px;">
                    <span style="font-size:10px;color:#2a3355;">Min: ${{ number_format($minAmount, 0) }} | Max: ${{ number_format($maxAmount, 0) }}</span>
                    <span style="font-size:10px;color:#8892a4;">Balance: <span style="color:#26de81;font-weight:700;">${{ number_format($user->trade_balance, 2) }}</span></span>
                </div>
            </div>

            {{-- Quick amount buttons --}}
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:7px;margin-bottom:16px;">
                @foreach([10, 50, 100, 500] as $quick)
                <button type="button" onclick="document.getElementById('amount-input').value={{ $quick }}"
                    style="padding:9px 6px;background:rgba(0,210,230,.07);border:1px solid rgba(0,210,230,.2);border-radius:9px;color:#00d2e6;font-size:12px;font-weight:700;cursor:pointer;transition:all .2s;"
                    onmouseover="this.style.background='rgba(0,210,230,.15)'"
                    onmouseout="this.style.background='rgba(0,210,230,.07)'">${{ $quick }}</button>
                @endforeach
            </div>

            {{-- Profit info --}}
            <div style="background:rgba(38,222,129,.05);border:1px solid rgba(38,222,129,.15);border-radius:12px;padding:11px 14px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;">
                <div style="display:flex;align-items:center;gap:7px;">
                    <i class="bi bi-graph-up-arrow" style="color:#26de81;font-size:13px;"></i>
                    <span style="font-size:11px;color:#8892a4;">Profit Rate</span>
                </div>
                <span style="font-size:13px;font-weight:800;color:#26de81;">+{{ number_format($profitRate, 0) }}%</span>
            </div>

            {{-- CALL / PUT buttons --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <button type="submit" name="direction" value="call"
                    onclick="setDirection('call')"
                    style="padding:14px;background:linear-gradient(135deg,rgba(38,222,129,.9),rgba(31,196,112,.9));border:none;border-radius:14px;color:#090d1a;font-weight:800;font-size:14px;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px;"
                    onmouseover="this.style.opacity='.88';this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.opacity='1';this.style.transform='translateY(0)'">
                    <i class="bi bi-arrow-up-circle-fill" style="font-size:16px;"></i>
                    CALL
                </button>
                <button type="submit" name="direction" value="put"
                    onclick="setDirection('put')"
                    style="padding:14px;background:linear-gradient(135deg,rgba(240,79,90,.9),rgba(200,50,60,.9));border:none;border-radius:14px;color:#fff;font-weight:800;font-size:14px;cursor:pointer;transition:all .2s;display:flex;align-items:center;justify-content:center;gap:7px;"
                    onmouseover="this.style.opacity='.88';this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.opacity='1';this.style.transform='translateY(0)'">
                    <i class="bi bi-arrow-down-circle-fill" style="font-size:16px;"></i>
                    PUT
                </button>
            </div>
        </form>
    </div>

    {{-- Trade Duration Info --}}
    <div style="background:rgba(0,210,230,.04);border:1px solid rgba(0,210,230,.12);border-radius:14px;padding:12px 14px;display:flex;align-items:center;gap:10px;">
        <i class="bi bi-clock-history" style="color:#00d2e6;font-size:18px;flex-shrink:0;"></i>
        <div>
            <div style="font-size:12px;font-weight:700;color:#e2eaf8;">Durasi Trade: 1 Menit</div>
            <div style="font-size:11px;color:#8892a4;margin-top:2px;">Hasil ditentukan otomatis dari harga Binance</div>
        </div>
    </div>
    @else
    <div style="background:rgba(0,210,230,.04);border:1px solid rgba(0,210,230,.12);border-radius:14px;padding:12px 14px;display:flex;align-items:center;gap:10px;">
        <i class="bi bi-info-circle" style="color:#00d2e6;font-size:16px;flex-shrink:0;"></i>
        <span style="font-size:12px;color:#8892a4;">Trade baru bisa dibuka setelah trade aktif selesai.</span>
    </div>
    @endif

</div>
</div>

<script>
const PAIR       = '{{ $pair }}';
const PRICE_URL  = '{{ route("member.invest.price", ":pair") }}'.replace(':pair', PAIR);
@if($activeTrade)
const TRADE_ID   = {{ $activeTrade->id }};
const STATUS_URL = '{{ route("member.invest.status", ":trade") }}'.replace(':trade', TRADE_ID);
const EXPIRES_AT = {{ $activeTrade->expires_at->timestamp * 1000 }};
@endif

// ── Price Polling ──────────────────────────────────────────────
let lastPrice = null;
const priceHistory = [];

async function fetchPrice() {
    try {
        const r = await fetch(PRICE_URL);
        const d = await r.json();
        if (!d.price) return;

        const price = parseFloat(d.price);
        const el    = document.getElementById('price-value');
        if (el) el.textContent = price.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 6});

        // Change badge
        const badge = document.getElementById('price-change-badge');
        if (badge && lastPrice !== null) {
            const diff = price - lastPrice;
            const pct  = ((diff / lastPrice) * 100).toFixed(3);
            const up   = diff >= 0;
            badge.textContent   = (up ? '+' : '') + pct + '%';
            badge.style.color   = up ? '#26de81' : '#f04f5a';
            badge.style.background = up ? 'rgba(38,222,129,.12)' : 'rgba(240,79,90,.12)';
        }

        lastPrice = price;
        priceHistory.push(price);
        if (priceHistory.length > 40) priceHistory.shift();
        drawMiniChart();
    } catch(e) {}
}

// ── Mini Chart ─────────────────────────────────────────────────
function drawMiniChart() {
    const canvas = document.getElementById('mini-chart');
    if (!canvas || priceHistory.length < 2) return;
    const ctx = canvas.getContext('2d');
    canvas.width = canvas.offsetWidth;
    const w = canvas.width, h = canvas.height;
    const min = Math.min(...priceHistory), max = Math.max(...priceHistory);
    const range = max - min || 1;
    ctx.clearRect(0, 0, w, h);

    const isUp = priceHistory[priceHistory.length-1] >= priceHistory[0];
    const color = isUp ? '#26de81' : '#f04f5a';

    // Gradient fill
    const grad = ctx.createLinearGradient(0, 0, 0, h);
    grad.addColorStop(0, isUp ? 'rgba(38,222,129,.3)' : 'rgba(240,79,90,.3)');
    grad.addColorStop(1, 'rgba(0,0,0,0)');

    ctx.beginPath();
    priceHistory.forEach((p, i) => {
        const x = (i / (priceHistory.length - 1)) * w;
        const y = h - ((p - min) / range) * h * .85 - h * .05;
        i === 0 ? ctx.moveTo(x, y) : ctx.lineTo(x, y);
    });
    ctx.strokeStyle = color;
    ctx.lineWidth = 1.8;
    ctx.stroke();

    // Fill
    ctx.lineTo(w, h); ctx.lineTo(0, h); ctx.closePath();
    ctx.fillStyle = grad; ctx.fill();
}

fetchPrice();
setInterval(fetchPrice, 2000);

// ── Trade Countdown + Status Polling ──────────────────────────
@if($activeTrade)
function updateCountdown() {
    const remaining = Math.max(0, Math.floor((EXPIRES_AT - Date.now()) / 1000));
    const el = document.getElementById('countdown-badge');
    const pb = document.getElementById('progress-bar');
    if (el) {
        const m = Math.floor(remaining / 60).toString().padStart(2, '0');
        const s = (remaining % 60).toString().padStart(2, '0');
        el.textContent = m + ':' + s;
    }
    if (pb) {
        const elapsed = 60 - remaining;
        pb.style.width = Math.min(100, (elapsed / 60) * 100) + '%';
    }
    return remaining;
}

async function pollTradeStatus() {
    try {
        const r = await fetch(STATUS_URL, {headers: {'X-Requested-With': 'XMLHttpRequest'}});
        const d = await r.json();
        if (d.status === 'closed') {
            showResult(d);
        }
    } catch(e) {}
}

function showResult(d) {
    const isWin = d.result === 'win';
    document.getElementById('result-icon').textContent   = isWin ? '🎉' : '😞';
    document.getElementById('result-title').textContent  = isWin ? 'MENANG!' : 'KALAH';
    document.getElementById('result-title').style.color  = isWin ? '#26de81' : '#f04f5a';
    document.getElementById('result-pnl').textContent    = isWin ? '+$' + parseFloat(d.profit_amount).toFixed(2) : '-$' + Math.abs(parseFloat(d.pnl)).toFixed(2);
    document.getElementById('result-pnl').style.color    = isWin ? '#26de81' : '#f04f5a';
    document.getElementById('result-detail').textContent = 'Close price: $' + parseFloat(d.close_price).toFixed(4);
    const overlay = document.getElementById('result-overlay');
    overlay.style.display = 'flex';
}

const countdownInterval = setInterval(() => {
    const rem = updateCountdown();
    if (rem <= 0) clearInterval(countdownInterval);
}, 1000);

// Poll status every 3s after timer expires
let pollingInterval;
const timeToExpiry = Math.max(0, EXPIRES_AT - Date.now());
setTimeout(() => {
    pollingInterval = setInterval(async () => {
        await pollTradeStatus();
    }, 3000);
}, timeToExpiry + 1000);

updateCountdown();
@endif

function setDirection(dir) {
    // visual feedback before submit
}
</script>
@endsection
