@extends('layouts.customer')

@section('title', 'Pembayaran Pesanan - Marmoyo Smart-Dine')

@section('content')
<div class="space-y-4 pb-6">
    <!-- Header with Table & Order ID -->
    <div class="bg-stone-50 border border-stone-200 rounded-xl p-3 flex items-center justify-between text-xs">
        <div>
            <p class="text-stone-500 text-[10px]">Ringkasan Pesanan</p>
            <p class="font-extrabold text-stone-900">#{{ $order->order_number }}</p>
        </div>
        <div class="text-right">
            <span class="inline-block bg-amber-100 text-amber-800 font-bold px-2 py-0.5 rounded text-[10px]">
                Meja {{ $order->table->table_number ?? '08' }}
            </span>
            <p class="text-xs font-black text-red-600 mt-0.5">Rp{{ number_format($order->final_amount, 0, ',', '.') }}</p>
        </div>
    </div>

    @if($order->payment_method === 'qris')
        @php
            $qrImageSrc = !empty($payment->qris_url) && !str_contains($payment->qris_url, 'mock-')
                ? $payment->qris_url
                : 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($payment->qris_payload ?? 'QRIS_MARMOYO_'.$order->order_number);
            $remainingSeconds = $payment && $payment->expires_at ? max(0, (int) now()->diffInSeconds($payment->expires_at, false)) : 900;
        @endphp

        <!-- ==================== QRIS INSTAN MIDTRANS TAB ==================== -->
        <div id="qris-card" class="bg-white border-2 border-red-500 rounded-2xl p-5 shadow-lg text-center space-y-4">
            <div class="flex items-center justify-between border-b border-stone-100 pb-2">
                <div class="flex items-center space-x-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs font-extrabold text-stone-900">QRIS Instan (Midtrans)</span>
                </div>
                <!-- Countdown Timer -->
                <div class="bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded-full text-[11px] font-black flex items-center space-x-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="countdown">15:00</span>
                </div>
            </div>

            <p class="text-[11px] text-stone-500">Pindai QR ini memakai GoPay, OVO, ShopeePay, BCA, atau aplikasi mobile banking berlogo QRIS:</p>

            <!-- Dynamic QR Canvas / Display -->
            <div class="bg-stone-50 p-4 rounded-xl border border-stone-200 inline-block shadow-inner">
                <img src="{{ $qrImageSrc }}" alt="QRIS Code Midtrans" class="w-48 h-48 mx-auto rounded-lg shadow-xs bg-white p-1">
                <div class="flex items-center justify-center space-x-2 mt-2">
                    <span class="inline-block bg-stone-200 text-stone-700 text-[9px] font-bold px-1.5 py-0.5 rounded uppercase">QRIS Nasional</span>
                    <span class="text-[9px] text-stone-400 font-mono tracking-wider">MIDTRANS</span>
                </div>
            </div>

            <div>
                <p class="text-xs text-stone-500">Total Tagihan:</p>
                <p class="text-xl font-black text-stone-900">Rp{{ number_format($order->final_amount, 0, ',', '.') }}</p>
                @if($payment && $payment->transaction_id)
                    <p class="text-[10px] text-stone-400 font-mono mt-0.5">Ref: {{ substr($payment->transaction_id, 0, 18) }}...</p>
                @endif
            </div>

            <!-- Guarded Verification Button (Strictly Verified with Bank/Gateway) -->
            <form id="form-verify-qris" action="{{ route('customer.verify-qris', ['orderNumber' => $order->order_number]) }}" method="POST" onsubmit="handleVerifySubmit(this)">
                @csrf
                <button type="submit" id="btn-verify-qris" class="w-full bg-red-600 hover:bg-red-700 disabled:bg-stone-400 disabled:cursor-not-allowed text-white text-xs font-black py-3.5 rounded-xl shadow-md active:scale-95 transition flex items-center justify-center space-x-2">
                    <svg id="icon-verify" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="text-verify">Saya Sudah Membayar</span>
                </button>
                <div class="mt-2.5 p-2 bg-stone-50 border border-stone-200/80 rounded-xl text-[10px] text-stone-500 text-center space-y-0.5">
                    <p class="font-bold text-stone-700 flex items-center justify-center space-x-1">
                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        <span>Verifikasi Otomatis Terhubung ke Bank</span>
                    </p>
                    <p>Sistem memverifikasi mutasi bank/e-wallet secara real-time. Pesanan baru akan diproses jika pembayaran telah tercatat sah.</p>
                </div>
            </form>

            @if(config('payment.simulation_enabled'))
                <form action="{{ route('customer.payment.simulate-confirmation', ['orderNumber' => $order->order_number]) }}" method="POST" class="border border-dashed border-amber-400 bg-amber-50 rounded-xl p-3 space-y-2">
                    @csrf
                    <p class="text-[10px] font-bold text-amber-800">Mode testing — tidak memproses pembayaran sungguhan</p>
                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-black py-3 rounded-xl shadow-sm transition">
                        Simulasikan Konfirmasi Pembayaran QRIS
                    </button>
                </form>
            @endif

            <script>
                function handleVerifySubmit(form) {
                    const btn = document.getElementById('btn-verify-qris');
                    const text = document.getElementById('text-verify');
                    const icon = document.getElementById('icon-verify');
                    if (btn && text) {
                        btn.disabled = true;
                        text.innerText = 'Memeriksa Mutasi Bank...';
                        if (icon) {
                            icon.classList.add('animate-spin');
                        }
                        // Fallback re-enable if page does not redirect within 6 seconds
                        setTimeout(() => {
                            btn.disabled = false;
                            text.innerText = 'Saya Sudah Membayar';
                            if (icon) icon.classList.remove('animate-spin');
                        }, 6000);
                    }
                }
            </script>

            <div class="pt-2 border-t border-stone-100 flex items-center justify-between text-[11px]">
                <form action="{{ route('customer.payment.switch', ['orderNumber' => $order->order_number]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="method" value="cash">
                    <button type="submit" class="text-stone-500 hover:text-red-600 font-semibold underline">
                        Ganti ke Pembayaran Tunai di Kasir
                    </button>
                </form>
                <a href="{{ route('customer.cart') }}" class="text-stone-400 hover:text-stone-600">Ubah Pesanan</a>
            </div>
        </div>

        <script>
            let duration = {{ $remainingSeconds }};
            const timerDisplay = document.getElementById('countdown');

            function updateCountdown() {
                if (duration <= 0) {
                    timerDisplay.textContent = "00:00 (Kedaluwarsa)";
                    return;
                }
                let minutes = Math.floor(duration / 60);
                let seconds = duration % 60;
                minutes = minutes < 10 ? "0" + minutes : minutes;
                seconds = seconds < 10 ? "0" + seconds : seconds;
                timerDisplay.textContent = minutes + ":" + seconds;
                duration--;
            }

            updateCountdown();
            const timerInterval = setInterval(function() {
                updateCountdown();
                if (duration < 0) {
                    clearInterval(timerInterval);
                }
            }, 1000);
        </script>

    @else
        <!-- ==================== TUNAI DI KASIR TAB (Page 29 SRS) ==================== -->
        <div class="bg-white border border-stone-200 rounded-2xl p-5 shadow-lg text-center space-y-4">
            <div class="bg-amber-50 border border-amber-200 rounded-xl p-2.5 text-center">
                <span class="text-amber-700 text-xs font-bold">Menunggu Pembayaran di Kasir</span>
                <p class="text-[10px] text-amber-600">Pesanan segera disiapkan setelah pembayaran divalidasi kasir</p>
            </div>

            @php 
                $cashCode = $payment->payment_code ?? ('TUNAI-' . str_replace('MRM-', '', $order->order_number)); 
            @endphp

            <!-- Genuine Scannable QR Code for Cashier Camera Scanner -->
            <div class="bg-stone-50 p-4 rounded-2xl border border-stone-200 inline-block shadow-inner">
                <div class="bg-white p-2.5 rounded-xl shadow-xs border border-stone-100 inline-block">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=180x180&data={{ urlencode($cashCode) }}" alt="QR Kode Bayar Tunai" class="w-40 h-40 mx-auto">
                </div>
                <p class="text-[10px] text-stone-500 font-bold mt-2.5 text-center">
                    Arahkan QR ini ke kamera scan kasir
                </p>
            </div>

            <div>
                <p class="text-[10px] uppercase font-bold text-stone-400 tracking-wider">KODE ANTREAN TUNAI</p>
                <div class="mt-1 py-2.5 px-4 bg-stone-900 text-white rounded-xl font-mono text-lg font-black tracking-widest shadow-md flex items-center justify-center space-x-2">
                    <span>{{ $cashCode }}</span>
                </div>
                <p class="text-[10px] text-stone-400 mt-1">Dapat disebutkan ke kasir jika tidak membawa HP</p>
            </div>

            <!-- 3 Langkah Bayar Tunai (Page 29 SRS) -->
            <div class="text-left bg-stone-50 rounded-xl p-3.5 border border-stone-200 space-y-2 text-xs">
                <p class="font-extrabold text-stone-800 text-[11px]">3 Langkah Mudah Bayar Tunai:</p>
                <div class="flex items-start space-x-2.5">
                    <span class="w-5 h-5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">1</span>
                    <p class="text-stone-600 text-[11px]"><strong class="text-stone-900">Menuju Meja Kasir:</strong> Bawa HP Anda dan tunjukkan kode di atas.</p>
                </div>
                <div class="flex items-start space-x-2.5">
                    <span class="w-5 h-5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">2</span>
                    <p class="text-stone-600 text-[11px]"><strong class="text-stone-900">Serahkan Uang:</strong> Siapkan Rp{{ number_format($order->final_amount, 0, ',', '.') }} (uang pas/kembalian).</p>
                </div>
                <div class="flex items-start space-x-2.5">
                    <span class="w-5 h-5 rounded-full bg-red-600 text-white text-[10px] font-bold flex items-center justify-center shrink-0">3</span>
                    <p class="text-stone-600 text-[11px]"><strong class="text-stone-900">Validasi POS:</strong> Kasir men-scan kode untuk memvalidasi pembayaran Anda.</p>
                </div>
            </div>

            @if(config('payment.simulation_enabled'))
                <form action="{{ route('customer.payment.simulate-confirmation', ['orderNumber' => $order->order_number]) }}" method="POST" class="border border-dashed border-amber-400 bg-amber-50 rounded-xl p-3 space-y-2">
                    @csrf
                    <p class="text-[10px] font-bold text-amber-800">Mode testing — tidak memproses pembayaran sungguhan</p>
                    <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white text-xs font-black py-3 rounded-xl shadow-sm transition">
                        Simulasikan Konfirmasi Pembayaran Tunai
                    </button>
                </form>
            @endif

            <!-- Switch to QRIS Button -->
            <div class="pt-2 border-t border-stone-100 flex items-center justify-between text-[11px]">
                <form action="{{ route('customer.payment.switch', ['orderNumber' => $order->order_number]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="method" value="qris">
                    <button type="submit" class="text-stone-500 hover:text-red-600 font-semibold underline">
                        Ganti ke Pembayaran QRIS Instan
                    </button>
                </form>
                <a href="{{ route('customer.order-status', ['orderNumber' => $order->order_number]) }}" class="text-red-600 font-bold hover:underline">
                    Pantau Status
                </a>
            </div>
        </div>
    @endif

    <!-- Rincian Pesanan Singkat -->
    <div class="bg-white border border-stone-200 rounded-xl p-3.5 space-y-2 text-xs">
        <h4 class="font-extrabold text-stone-900">Rincian Menu ({{ $order->items->count() }})</h4>
        <div class="divide-y divide-stone-100">
            @foreach($order->items as $item)
                <div class="py-1.5 flex justify-between items-center">
                    <div>
                        <p class="font-bold text-stone-800">{{ $item->quantity }}x {{ $item->menu_name }}</p>
                        @if(!empty($item->spice_level))
                            <span class="text-[10px] text-stone-500">{{ $item->spice_level }}</span>
                        @endif
                    </div>
                    <span class="font-bold text-stone-900">Rp{{ number_format($item->subtotal_price, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Realtime Payment Success Modal Overlay -->
    <div id="payment-success-modal" class="fixed inset-0 z-50 bg-stone-950/80 backdrop-blur-sm flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl p-6 text-center max-w-sm w-full shadow-2xl space-y-4 transform transition-all">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto shadow-inner">
                <svg class="w-9 h-9" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
            <div>
                <h3 class="text-base font-extrabold text-stone-900">Pembayaran Berhasil!</h3>
                <p class="text-xs text-stone-600 mt-1">Pembayaran Anda telah berhasil dikonfirmasi. Mengalihkan ke status pesanan...</p>
            </div>
            <div class="w-full bg-stone-100 rounded-full h-1.5 overflow-hidden">
                <div class="bg-emerald-500 h-1.5 rounded-full animate-pulse w-full"></div>
            </div>
        </div>
    </div>
</div>

<script>
    // Realtime Auto-Detection: Polls payment status with Serverless & Battery-Saver Efficiency
    (function() {
        const statusApiUrl = '{{ route("customer.payment.status-api", ["orderNumber" => $order->order_number]) }}';
        let isRedirecting = false;
        let isPolling = false;
        let pollTimer = null;
        let pollCount = 0;
        const maxPolls = 150; // Cease polling after ~6 minutes to prevent zombie lambda executions

        const checkPaymentStatus = async () => {
            if (isRedirecting || isPolling) return;
            if (pollCount++ > maxPolls) return;
            isPolling = true;

            try {
                const response = await fetch(statusApiUrl, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });

                if (!response.ok) return;
                const data = await response.json();

                if (data.is_paid && !isRedirecting) {
                    isRedirecting = true;
                    if (pollTimer) clearTimeout(pollTimer);

                    // Show success modal overlay
                    const modal = document.getElementById('payment-success-modal');
                    if (modal) {
                        modal.classList.remove('hidden');
                    }

                    // Seamless redirect to tracking view
                    setTimeout(() => {
                        window.location.href = data.redirect_url;
                    }, 1200);
                    return;
                }
            } catch (err) {
                // Silently continue polling on transient network hiccup
            } finally {
                isPolling = false;
                scheduleNextPoll();
            }
        };

        function scheduleNextPoll() {
            if (isRedirecting) return;
            if (pollTimer) clearTimeout(pollTimer);

            // Serverless efficiency: slow down interval to 10s when phone is locked / tab in background
            const interval = document.hidden ? 10000 : 2500;
            pollTimer = setTimeout(checkPaymentStatus, interval);
        }

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden && !isRedirecting) {
                checkPaymentStatus();
            }
        });

        scheduleNextPoll();
    })();
</script>
@endsection

