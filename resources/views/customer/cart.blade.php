<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Keranjang - {{ config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { font-family: 'Inter', sans-serif; background: #f8f9ff; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="{{ route('customer.index') }}">
                <i class="fas fa-store"></i> {{ config('app.name') }}
            </a>
            <a href="{{ route('customer.index') }}" class="btn btn-outline-primary btn-sm">
                <i class="fas fa-arrow-left"></i> Lanjut Belanja
            </a>
        </div>
    </nav>

    <div class="container py-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <h4 class="mb-4">Keranjang Belanja</h4>

        @if(empty($cart))
            <div class="text-center py-5">
                <i class="fas fa-shopping-cart fa-3x text-muted"></i>
                <p class="mt-3 text-muted">Keranjang Anda kosong.</p>
                <a href="{{ route('customer.index') }}" class="btn btn-primary">Mulai Belanja</a>
            </div>
        @else
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm mb-4">
                        <div class="card-body">
                            @foreach($cart as $item)
                                <div class="d-flex align-items-center border-bottom py-3">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-1">{{ $item['name'] }}</h6>
                                        <p class="text-muted small mb-0">Rp {{ number_format($item['selling_price'], 0, ',', '.') }} x {{ $item['quantity'] }}</p>
                                    </div>
                                    <div class="text-end me-3">
                                        <strong>Rp {{ number_format($item['selling_price'] * $item['quantity'], 0, ',', '.') }}</strong>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <form action="{{ route('customer.cart.update', $item['product_id']) }}" method="post" class="d-flex">
                                            @csrf
                                            @method('post')
                                            <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" class="form-control form-control-sm" style="width: 60px;">
                                            <button type="submit" class="btn btn-sm btn-outline-primary ms-1">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <form action="{{ route('customer.cart.remove', $item['product_id']) }}" method="delete">
                                            @csrf
                                            @method('delete')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach

                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <form action="{{ route('customer.cart.clear') }}" method="delete">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="btn btn-link text-danger">Kosongkan Keranjang</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title">Ringkasan Pesanan</h5>
                            <hr>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal ({{ count($cart) }} items)</span>
                                <span>Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Diskon</span>
                                <span>Rp {{ number_format($totals['discount'] ?? 0, 0, ',', '.') }}</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>Total</strong>
                                <strong class="text-primary">Rp {{ number_format($totals['subtotal'], 0, ',', '.') }}</strong>
                            </div>

                            <h6 class="mt-4">Data Pemesan</h6>
                            <form action="{{ route('customer.checkout') }}" method="post" id="checkoutForm">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_name" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Nomor WhatsApp <span class="text-danger">*</span></label>
                                    <input type="text" name="customer_phone" class="form-control" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Metode Pengambilan <span class="text-danger">*</span></label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="delivery_method" id="delivery_diambil" value="diambil" checked onchange="toggleDeliveryOptions()">
                                        <label class="form-check-label" for="delivery_diambil">
                                            <i class="fas fa-store"></i> Ambil Sendiri
                                        </label>
                                    </div>
                                    @if($deliveryEnabled)
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="delivery_method" id="delivery_diantar" value="diantar" onchange="toggleDeliveryOptions()">
                                            <label class="form-check-label" for="delivery_diantar">
                                                <i class="fas fa-motorcycle"></i> Diantar (Rp {{ number_format(config('midtrans.store.shipping_cost', 1000), 0, ',', '.') }})
                                            </label>
                                        </div>
                                    @else
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="delivery_method" id="delivery_diantar" value="diantar" disabled>
                                            <label class="form-check-label text-muted" for="delivery_diantar">
                                                <i class="fas fa-motorcycle"></i> Diantar (Tidak tersedia)
                                            </label>
                                        </div>
                                    @endif
                                </div>

                                <div id="deliveryOptions" class="d-none">
                                    <div class="mb-3">
                                        <label class="form-label">Alamat Lengkap</label>
                                        <textarea name="customer_address" class="form-control" rows="2"></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Keterangan (Opsional)</label>
                                        <textarea name="customer_note" class="form-control" rows="2" placeholder="Catatan pesanan..."></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Lokasi Pengiriman <span class="text-danger">*</span></label>
                                        <button type="button" class="btn btn-outline-primary btn-sm" onclick="getLocation()">
                                            <i class="fas fa-map-marker-alt"></i> Dapatkan Lokasi Saya
                                        </button>
                                        <input type="hidden" name="latitude" id="latitude">
                                        <input type="hidden" name="longitude" id="longitude">
                                        <div id="locationStatus" class="form-text"></div>
                                        <div id="distanceInfo" class="form-text text-success"></div>
                                    </div>
                                </div>

                                <input type="hidden" name="payment_method" value="midtrans">

                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fab fa-midtrans"></i> Bayar dengan Midtrans
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const STORE_CONFIG = {
            latitude: {{ config('midtrans.store.latitude', -6.200000) }},
            longitude: {{ config('midtrans.store.longitude', 106.816666) }},
            maxRadiusKM: {{ config('midtrans.store.max_radius_km', 1.0) }},
            shippingCost: {{ config('midtrans.store.shipping_cost', 1000) }}
        };

        function toggleDeliveryOptions() {
            const deliveryMethod = document.querySelector('input[name="delivery_method"]:checked').value;
            const deliveryOptions = document.getElementById('deliveryOptions');
            if (deliveryMethod === 'diantar') {
                deliveryOptions.classList.remove('d-none');
            } else {
                deliveryOptions.classList.add('d-none');
            }
            updateTotal();
        }

        function updateTotal() {
            const deliveryMethod = document.querySelector('input[name="delivery_method"]:checked').value;
            let total = {{ $totals['subtotal']}};
            if (deliveryMethod === 'diantar') {
                total += STORE_CONFIG.shippingCost;
            }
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
                        statusEl.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Lokasi valid!</span>';
                        distanceEl.innerHTML = `Jarak: ${distance.toFixed(2)} KM dari toko (dalam radius ${STORE_CONFIG.maxRadiusKM} KM)`;
                    } else {
                        statusEl.innerHTML = '<span class="text-danger"><i class="fas fa-times-circle"></i> Lokasi di luar jangkauan!</span>';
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
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                }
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

        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const deliveryMethod = document.querySelector('input[name="delivery_method"]:checked').value;

            if (deliveryMethod === 'diantar') {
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
                    return;
                }
            }
        });
    </script>
</body>
</html>