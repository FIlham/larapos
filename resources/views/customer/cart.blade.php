@extends('layouts.customer')

@section('title', 'Keranjang - ' . config('app.name'))

@section('content')
    <div class="lp-page-head">
        <div>
            <h1 class="lp-section-title">Keranjang</h1>
            <p class="lp-muted mb-0 lp-small">Periksa pesananmu sebelum melanjutkan pembayaran.</p>
        </div>
        <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-ghost">
            <i class="fa-solid fa-arrow-left"></i> Lanjut belanja
        </a>
    </div>

    @if(empty($cart))
        <div class="lp-card lp-empty">
            <i class="fa-solid fa-bag-shopping"></i>
            <div>
                <strong>Keranjang Anda kosong.</strong>
                <div class="lp-small mb-3">Tambahkan menu favoritmu terlebih dahulu.</div>
                <a href="{{ route('customer.index') }}" class="lp-btn lp-btn-primary">Mulai Belanja</a>
            </div>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="lp-card">
                    <div class="lp-card-pad d-flex align-items-center justify-content-between">
                        <h2 class="lp-card-title">{{ $totals['total_items'] }} item dalam keranjang</h2>
                        <form action="{{ route('customer.cart.clear') }}" method="post">
                            @csrf
                            @method('delete')
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none">Kosongkan</button>
                        </form>
                    </div>
                    <div class="lp-card-pad pt-0">
                        @foreach($cart as $item)
                            <div class="lp-cart-item py-3">
                                <div class="lp-cart-thumb" style="width: 62px; height: 62px; flex-basis: 62px;">
                                    <i class="fa-solid fa-bowl-food"></i>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <p class="lp-cart-name text-truncate">{{ $item['name'] }}</p>
                                    <div class="lp-cart-meta">
                                        Rp {{ number_format($item['selling_price'], 0, ',', '.') }} / porsi
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold mb-2">
                                        Rp {{ number_format($item['selling_price'] * $item['quantity'], 0, ',', '.') }}
                                    </div>
                                    <div class="d-flex align-items-center justify-content-end gap-2">
                                        <form action="{{ route('customer.cart.update', $item['product_id']) }}" method="post">
                                            @csrf
                                            <div class="lp-cart-qty">
                                                <input type="number" name="quantity" value="{{ $item['quantity'] }}"
                                                       min="1" max="{{ $item['max_stock'] }}" aria-label="Jumlah">
                                                <button type="submit" class="lp-qty-btn" title="Update jumlah">
                                                    <i class="fa-solid fa-check"></i>
                                                </button>
                                            </div>
                                        </form>
                                        <form action="{{ route('customer.cart.remove', $item['product_id']) }}" method="post">
                                            @csrf
                                            @method('delete')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="lp-card lp-card-pad lp-cart">
                    <h2 class="lp-card-title mb-3">Ringkasan Pesanan</h2>

                    <div class="lp-summary-row">
                        <span>Subtotal</span>
                        <span>Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                    </div>
                    <div class="lp-summary-row" id="shippingRow" style="display: none;">
                        <span>Ongkir</span>
                        <span id="shippingAmount">Rp {{ number_format(config('midtrans.store.shipping_cost', 1000), 0, ',', '.') }}</span>
                    </div>
                    <div class="lp-summary-total">
                        <span>Total</span>
                        <span class="lp-price" id="grandTotal">Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                    </div>

                    <hr class="lp-divider">

                    <form action="{{ route('customer.checkout') }}" method="post" id="checkoutForm">
                        @csrf

                        <h3 class="lp-card-title mb-3">Data Pemesan</h3>
                        <div class="mb-3">
                            <label class="form-label" for="customer_name">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="customer_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="customer_phone">Nomor WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="customer_phone" id="customer_phone" class="form-control" required>
                        </div>

                        <label class="form-label">Metode Pengambilan <span class="text-danger">*</span></label>
                        <div class="lp-tabs mb-3">
                            <label class="lp-tab active" id="tab-diambil">
                                <input class="d-none" type="radio" name="delivery_method" id="delivery_diambil" value="diambil" checked onchange="toggleDeliveryOptions()">
                                <i class="fa-solid fa-store me-1"></i> Ambil
                            </label>
                            @if($deliveryEnabled)
                                <label class="lp-tab" id="tab-diantar">
                                    <input class="d-none" type="radio" name="delivery_method" id="delivery_diantar" value="diantar" onchange="toggleDeliveryOptions()">
                                    <i class="fa-solid fa-motorcycle me-1"></i> Antar
                                </label>
                            @else
                                <label class="lp-tab" title="Tidak tersedia">
                                    <input class="d-none" type="radio" disabled>
                                    <i class="fa-solid fa-motorcycle me-1"></i> Antar
                                </label>
                            @endif
                            <label class="lp-tab">
                                <input class="d-none" type="radio" disabled>
                                <i class="fa-solid fa-credit-card me-1"></i> Bayar
                            </label>
                        </div>

                        <div id="deliveryOptions" class="d-none">
                            <div class="mb-3">
                                <label class="form-label" for="customer_address">Alamat Lengkap</label>
                                <textarea name="customer_address" id="customer_address" class="form-control" rows="2"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="customer_note">Keterangan (Opsional)</label>
                                <textarea name="customer_note" id="customer_note" class="form-control" rows="2" placeholder="Catatan pesanan..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Lokasi Pengiriman <span class="text-danger">*</span></label>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <button type="button" class="lp-btn lp-btn-soft" onclick="getLocation()">
                                        <i class="fa-solid fa-location-dot"></i> Dapatkan Lokasi Saya
                                    </button>
                                    <span id="locationStatus" class="lp-small"></span>
                                </div>
                                <input type="hidden" name="latitude" id="latitude">
                                <input type="hidden" name="longitude" id="longitude">
                                <div id="distanceInfo" class="lp-small mt-1"></div>
                            </div>
                        </div>

                        <input type="hidden" name="payment_method" value="midtrans">

                        <div class="d-flex align-items-center gap-2 p-3 mb-3 rounded-3" style="background: var(--lp-soft);">
                            <i class="fa-solid fa-shield-halved" style="color: var(--lp-green);"></i>
                            <div class="lp-small">
                                Pembayaran aman diproses oleh <strong>Midtrans</strong> (QRIS, e-wallet, kartu).
                            </div>
                        </div>

                        <button type="submit" class="lp-btn lp-btn-primary lp-btn-block">
                            <i class="fa-solid fa-lock"></i> Lanjut ke Pembayaran
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        const STORE_CONFIG = {
            latitude: {{ config('midtrans.store.latitude', -6.200000) }},
            longitude: {{ config('midtrans.store.longitude', 106.816666) }},
            maxRadiusKM: {{ config('midtrans.store.max_radius_km', 1.0) }},
            shippingCost: {{ config('midtrans.store.shipping_cost', 1000) }},
            subtotal: {{ $totals['subtotal'] }}
        };

        function toggleDeliveryOptions() {
            const method = document.querySelector('input[name="delivery_method"]:checked').value;
            const deliveryOptions = document.getElementById('deliveryOptions');
            const shippingRow = document.getElementById('shippingRow');

            document.getElementById('tab-diambil').classList.toggle('active', method === 'diambil');
            const tabDiantar = document.getElementById('tab-diantar');
            if (tabDiantar) tabDiantar.classList.toggle('active', method === 'diantar');

            deliveryOptions.classList.toggle('d-none', method !== 'diantar');
            shippingRow.style.display = method === 'diantar' ? 'flex' : 'none';

            const total = STORE_CONFIG.subtotal + (method === 'diantar' ? STORE_CONFIG.shippingCost : 0);
            document.getElementById('grandTotal').textContent = 'Rp ' + total.toLocaleString('id-ID');
        }

        function getLocation() {
            const statusEl = document.getElementById('locationStatus');
            const distanceEl = document.getElementById('distanceInfo');

            if (!navigator.geolocation) {
                statusEl.innerHTML = '<span class="text-danger">Browser tidak mendukung geolocation.</span>';
                return;
            }

            statusEl.innerHTML = '<span class="text-info">Mengambil lokasi...</span>';

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const userLat = position.coords.latitude;
                    const userLng = position.coords.longitude;

                    document.getElementById('latitude').value = userLat;
                    document.getElementById('longitude').value = userLng;

                    const distance = calculateDistance(userLat, userLng, STORE_CONFIG.latitude, STORE_CONFIG.longitude);

                    if (distance <= STORE_CONFIG.maxRadiusKM) {
                        statusEl.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check"></i> Lokasi valid!</span>';
                        distanceEl.innerHTML = `Jarak: ${distance.toFixed(2)} KM dari toko (dalam radius ${STORE_CONFIG.maxRadiusKM} KM)`;
                    } else {
                        statusEl.innerHTML = '<span class="text-danger"><i class="fa-solid fa-circle-xmark"></i> Lokasi di luar jangkauan!</span>';
                        distanceEl.innerHTML = `<span class="text-danger">Jarak: ${distance.toFixed(2)} KM (maksimal ${STORE_CONFIG.maxRadiusKM} KM)</span>`;
                        document.getElementById('latitude').value = '';
                        document.getElementById('longitude').value = '';
                    }
                },
                (error) => {
                    let msg = 'Gagal mendapatkan lokasi.';
                    if (error.code === 1) msg = 'Izin lokasi ditolak.';
                    else if (error.code === 2) msg = 'Lokasi tidak tersedia.';
                    else if (error.code === 3) msg = 'Waktu habis.';
                    statusEl.innerHTML = `<span class="text-danger">${msg}</span>`;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        function calculateDistance(lat1, lon1, lat2, lon2) {
            const R = 6371;
            const dLat = deg2rad(lat2 - lat1);
            const dLon = deg2rad(lon2 - lon1);

            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                      Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) *
                      Math.sin(dLon / 2) * Math.sin(dLon / 2);

            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        function deg2rad(deg) {
            return deg * (Math.PI / 180);
        }

        document.getElementById('checkoutForm').addEventListener('submit', function (e) {
            const method = document.querySelector('input[name="delivery_method"]:checked').value;

            if (method === 'diantar') {
                const lat = document.getElementById('latitude').value;
                const lng = document.getElementById('longitude').value;

                if (!lat || !lng) {
                    e.preventDefault();
                    alert('Silakan dapatkan lokasi Anda terlebih dahulu.');
                    return;
                }

                const distance = calculateDistance(parseFloat(lat), parseFloat(lng), STORE_CONFIG.latitude, STORE_CONFIG.longitude);
                if (distance > STORE_CONFIG.maxRadiusKM) {
                    e.preventDefault();
                    alert(`Lokasi Anda berada di luar jangkauan pengiriman (${distance.toFixed(2)} KM). Maksimal ${STORE_CONFIG.maxRadiusKM} KM.`);
                }
            }
        });
    </script>
@endpush
