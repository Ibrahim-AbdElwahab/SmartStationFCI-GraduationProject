@verbatim
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Smart Station API — Live Test Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="/vendor/leaflet/leaflet.css" />
    <script src="/vendor/leaflet/leaflet.js"></script>
    <style>
        body {
            background-color: #050505;
            color: #e2e8f0;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        }

        .glass {
            background: rgba(20, 20, 28, 0.75);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(139, 92, 246, 0.2);
        }

        .grad-btn {
            background: linear-gradient(135deg, #7c3aed 0%, #2563eb 100%);
        }

        .grad-btn:hover {
            opacity: 0.92;
        }

        #map {
            height: 400px;
            border-radius: 0.75rem;
            z-index: 1;
        }
    </style>
</head>

<body class="min-h-screen p-4 md:p-6">

    <!-- Header & Quick Role Switcher -->
    <header class="glass rounded-2xl p-4 mb-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold bg-gradient-to-r from-purple-400 to-blue-400 bg-clip-text text-transparent">
                Smart Station — لوحة اختبار الـ Backend & PostGIS
            </h1>
            <p class="text-xs text-slate-400 mt-1">اضغط على أي دور لتسجيل الدخول تلقائياً وتجربة الصلاحيات والـ
                Endpoints</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button onclick="quickLogin('driver@smartstation.eg')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-emerald-600/20 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-600/30">
                🚗 دخول Driver
            </button>
            <button onclick="quickLogin('operator@smartstation.eg')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-amber-600/20 text-amber-300 border border-amber-500/30 hover:bg-amber-600/30">
                ⚡ دخول Operator
            </button>
            <button onclick="quickLogin('investor@smartstation.eg')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-blue-600/20 text-blue-300 border border-blue-500/30 hover:bg-blue-600/30">
                📊 دخول Investor
            </button>
            <button onclick="quickLogin('admin@smartstation.eg')"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-purple-600/20 text-purple-300 border border-purple-500/30 hover:bg-purple-600/30">
                🛡️ دخول Admin
            </button>
            <button onclick="logoutUser()"
                class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 text-rose-300 border border-rose-500/30 hover:bg-rose-600/30">
                خروج
            </button>
        </div>
    </header>

    <!-- Active Session Bar -->
    <div class="glass rounded-xl px-4 py-2.5 mb-6 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div>
            <span class="text-slate-400">الحساب النشط:</span>
            <strong id="activeUser" class="text-white mr-1">زائر (بدون تسجيل دخول)</strong>
            <span id="activeRole" class="px-2 py-0.5 rounded bg-slate-800 text-purple-300 mr-2">Guest</span>
        </div>
        <div class="text-slate-400 truncate max-w-md" dir="ltr">
            Token: <span id="tokenPreview" class="text-slate-300 font-mono">None</span>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

        <!-- Left Column: Interactive PostGIS Map & Station Cards -->
        <div class="lg:col-span-7 space-y-6">
            <div class="glass rounded-2xl p-4">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <h2 class="font-bold text-sm text-purple-300">🗺️ خريطة البحث المكاني (PostGIS ST_DWithin)</h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <select id="typeFilter" onchange="loadStations()"
                            class="bg-slate-900 border border-slate-700 rounded-lg px-2.5 py-1.5 text-slate-200">
                            <option value="">كل الأنواع (EV + CNG + Hybrid)</option>
                            <option value="EV">EV فقط</option>
                            <option value="CNG">CNG فقط</option>
                            <option value="Hybrid">Hybrid فقط</option>
                        </select>
                        <input id="radiusInput" type="number" value="15" min="1" max="100"
                            class="w-16 bg-slate-900 border border-slate-700 rounded-lg px-2 py-1.5 text-center text-slate-200"
                            title="نطاق البحث بالكيلومتر" />
                        <span class="text-slate-400">كم</span>
                        <button onclick="loadStations()"
                            class="grad-btn text-white px-3 py-1.5 rounded-lg font-semibold">
                            بحث مكاني
                        </button>
                    </div>
                </div>

                <p class="text-xs text-slate-400 mb-2">
                    💡 اضغط في أي مكان على الخريطة لتغيير موقعك وحساب المسافات الفعلية من PostGIS.
                </p>
                <div id="map"></div>
            </div>

            <!-- Stations List -->
            <div class="glass rounded-2xl p-4">
                <h2 class="font-bold text-sm text-blue-300 mb-3">🔌 المحطات الموثقة القريبة (<span
                        id="stationsCount">0</span>)</h2>
                <div id="stationsList" class="space-y-3"></div>
            </div>
        </div>

        <!-- Right Column: Role Actions & Live API Console -->
        <div class="lg:col-span-5 space-y-6">

            <!-- Driver Bookings -->
            <div class="glass rounded-2xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-sm text-emerald-300">🎟️ حجوزات السائق (Booking Tokens)</h2>
                    <button onclick="loadMyBookings()"
                        class="text-xs bg-slate-800 hover:bg-slate-700 px-2.5 py-1 rounded-lg">تحديث</button>
                </div>
                <div id="bookingsList" class="space-y-2 text-xs text-slate-300">
                    <p class="text-slate-500">سجّل دخول كـ Driver واضغط "احجز دور" على أي محطة.</p>
                </div>
            </div>

            <!-- Operator Queue Control -->
            <div class="glass rounded-2xl p-4">
                <h2 class="font-bold text-sm text-amber-300 mb-3">⚡ لوحة المشغّل: تحديث حالة الطابور لايف</h2>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                    <select id="opStationSelect"
                        class="bg-slate-900 border border-slate-700 rounded-lg px-2 py-2 text-slate-200"></select>
                    <select id="queueCategory"
                        class="bg-slate-900 border border-slate-700 rounded-lg px-2 py-2 text-slate-200">
                        <option value="Empty">Empty (فاضي)</option>
                        <option value="Medium">Medium (متوسط)</option>
                        <option value="Crowded">Crowded (مزدحم)</option>
                    </select>
                    <input id="waitMins" type="number" value="5" min="0" placeholder="دقائق الانتظار"
                        class="bg-slate-900 border border-slate-700 rounded-lg px-2 py-2 text-slate-200" />
                </div>
                <button onclick="updateQueueStatus()"
                    class="mt-3 w-full bg-amber-600 hover:bg-amber-500 text-white font-semibold py-2 rounded-lg text-xs">
                    نشر حالة الطابور الآن
                </button>
            </div>

            <!-- Admin Verification Queue -->
            <div class="glass rounded-2xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-sm text-purple-300">🛡️ لوحة الأدمن: محطات تنتظر التوثيق</h2>
                    <button onclick="loadPendingStations()"
                        class="text-xs bg-slate-800 hover:bg-slate-700 px-2.5 py-1 rounded-lg">جلب المعلّق</button>
                </div>
                <div id="pendingList" class="space-y-2 text-xs">
                    <p class="text-slate-500">سجّل دخول كـ Admin واضغط "جلب المعلّق" لتوثيق محطة R7.</p>
                </div>
            </div>

            <!-- Investor GIS & Market Summary -->
            <div class="glass rounded-2xl p-4">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold text-sm text-blue-300">📈 تحليلات المستثمرين ومواقع الـ GIS</h2>
                    <button onclick="loadGisAndAnalytics()"
                        class="text-xs bg-slate-800 hover:bg-slate-700 px-2.5 py-1 rounded-lg">عرض التحليل</button>
                </div>
                <div id="analyticsBox" class="text-xs text-slate-300 space-y-2">
                    <p class="text-slate-500">سجّل دخول كـ Investor أو Admin لعرض مواقع الـ GIS وإحصائيات السوق.</p>
                </div>
            </div>

            <!-- Live API Response Inspector -->
            <div class="glass rounded-2xl p-4">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="font-bold text-xs text-slate-300">🖥️ آخر رد من السيرفر (Live JSON Inspector)</h2>
                    <span id="lastStatus"
                        class="text-xs font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-400">Ready</span>
                </div>
                <pre id="apiConsole" dir="ltr"
                    class="bg-black/70 border border-slate-800 rounded-xl p-3 text-[11px] text-emerald-300 overflow-x-auto max-h-56 font-mono">{ "status": "Waiting for request..." }</pre>
            </div>

        </div>
    </div>

    <script>
        const API_BASE = '/api/v1';
        let authToken = localStorage.getItem('ss_token') || '';
        let currentUser = JSON.parse(localStorage.getItem('ss_user') || 'null');
        let userLat = 30.0150;
        let userLng = 31.7350;

        // Initialize Leaflet Map (New Administrative Capital)
        const map = L.map('map').setView([userLat, userLng], 13);
        L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            attribution: '&copy; OpenStreetMap & CartoDB'
        }).addTo(map);

        let userMarker = L.marker([userLat, userLng]).addTo(map).bindPopup('📍 موقعك الحالي').openPopup();
        let markersLayer = L.layerGroup().addTo(map);

        map.on('click', (e) => {
            userLat = Number(e.latlng.lat.toFixed(5));
            userLng = Number(e.latlng.lng.toFixed(5));
            userMarker.setLatLng([userLat, userLng]).setPopupContent(`📍 موقع البحث: ${userLat}, ${userLng}`).openPopup();
            loadStations();
        });

        async function apiFetch(endpoint, options = {}) {
            const headers = {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                ...(authToken ? { 'Authorization': `Bearer ${authToken}` } : {}),
                ...(options.headers || {})
            };

            const res = await fetch(`${API_BASE}${endpoint}`, { ...options, headers });
            const data = await res.json();

            const statusBadge = document.getElementById('lastStatus');
            statusBadge.textContent = `${options.method || 'GET'} ${endpoint} → ${res.status}`;
            statusBadge.className = `text-xs font-mono px-2 py-0.5 rounded ${res.ok ? 'bg-emerald-900/50 text-emerald-300' : 'bg-rose-900/50 text-rose-300'}`;
            document.getElementById('apiConsole').textContent = JSON.stringify(data, null, 2);

            return { ok: res.ok, status: res.status, data };
        }

        function updateSessionUI() {
            document.getElementById('activeUser').textContent = currentUser ? currentUser.full_name : 'زائر (بدون تسجيل دخول)';
            document.getElementById('activeRole').textContent = currentUser ? currentUser.role : 'Guest';
            document.getElementById('tokenPreview').textContent = authToken ? `${authToken.slice(0, 18)}...` : 'None';
        }

        async function quickLogin(email) {
            // Passwordless demo login (server returns 404 unless DEMO_MODE=true)
            const res = await apiFetch('/auth/demo-login', {
                method: 'POST',
                body: JSON.stringify({ email })
            });

            if (res.ok) {
                authToken = res.data.data.token;
                currentUser = res.data.data.user;
                localStorage.setItem('ss_token', authToken);
                localStorage.setItem('ss_user', JSON.stringify(currentUser));
                updateSessionUI();

                if (currentUser.role === 'Driver') loadMyBookings();
                if (currentUser.role === 'System_Admin') { loadPendingStations(); loadGisAndAnalytics(); }
                if (currentUser.role === 'Investor') loadGisAndAnalytics();
            }
        }

        async function logoutUser() {
            if (authToken) {
                await apiFetch('/auth/logout', { method: 'POST' });
            }
            authToken = '';
            currentUser = null;
            localStorage.removeItem('ss_token');
            localStorage.removeItem('ss_user');
            updateSessionUI();
        }

        async function loadStations() {
            const type = document.getElementById('typeFilter').value;
            const radius = document.getElementById('radiusInput').value || 15;
            const params = new URLSearchParams({ lat: userLat, lng: userLng, radius });
            if (type) params.append('type', type);

            const res = await apiFetch(`/stations?${params.toString()}`);
            if (!res.ok) return;

            const stations = res.data.data;
            document.getElementById('stationsCount').textContent = stations.length;
            markersLayer.clearLayers();

            const listEl = document.getElementById('stationsList');
            const opSelect = document.getElementById('opStationSelect');
            listEl.innerHTML = '';
            opSelect.innerHTML = '';

            stations.forEach(st => {
                // Add to map
                if (st.latitude && st.longitude) {
                    L.circleMarker([st.latitude, st.longitude], {
                        radius: 9,
                        fillColor: st.station_type === 'EV' ? '#3b82f6' : (st.station_type === 'CNG' ? '#10b981' : '#a855f7'),
                        color: '#fff',
                        weight: 2,
                        fillOpacity: 0.9
                    }).addTo(markersLayer).bindPopup(`<b>${st.name}</b><br>${st.station_type} • ${st.distance_km} كم`);
                }

                // Populate Operator dropdown
                opSelect.innerHTML += `<option value="${st.station_id}">${st.name}</option>`;

                const queue = st.latest_queue_status;
                const queueText = queue ? `${queue.queue_category} (${queue.estimated_wait_mins ?? 0} د)` : 'غير محدد';

                listEl.innerHTML += `
                    <div class="bg-slate-900/80 border border-slate-800 rounded-xl p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-white text-sm">${st.name}</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-purple-500/20 text-purple-300">${st.station_type}</span>
                                <span class="text-[11px] px-2 py-0.5 rounded bg-blue-500/20 text-blue-300">${st.distance_km} كم</span>
                            </div>
                            <p class="text-xs text-slate-400 mt-1">${st.address}</p>
                            <div class="flex flex-wrap gap-3 mt-2 text-[11px] text-slate-300">
                                <span>🚦 الطابور: <strong class="text-amber-300">${queueText}</strong></span>
                                <span>🔌 الوحدات: <strong>${st.charger_pumps.length}</strong></span>
                            </div>
                        </div>
                        <div class="flex sm:flex-col gap-2">
                            ${st.supports_booking
                        ? `<button onclick="bookQueueToken('${st.station_id}')" class="grad-btn text-white text-xs px-3 py-1.5 rounded-lg font-semibold whitespace-nowrap">احجز دور (Token)</button>`
                        : `<span class="text-[11px] text-slate-500">لا تدعم الحجز</span>`
                    }
                            <button onclick="sendQuickRating('${st.station_id}')" class="bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs px-3 py-1.5 rounded-lg whitespace-nowrap">⭐ تقييم 5/5</button>
                        </div>
                    </div>
                `;
            });
        }

        async function bookQueueToken(stationId) {
            const res = await apiFetch('/bookings', {
                method: 'POST',
                body: JSON.stringify({ station_id: stationId, booking_mode: 'queue_token' })
            });
            if (res.ok) {
                loadMyBookings();
            }
        }

        async function loadMyBookings() {
            const res = await apiFetch('/bookings/my');
            if (!res.ok) return;

            const box = document.getElementById('bookingsList');
            if (!res.data.data.length) {
                box.innerHTML = '<p class="text-slate-500">لا توجد حجوزات حالية.</p>';
                return;
            }

            box.innerHTML = res.data.data.map(b => `
                <div class="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 flex items-center justify-between">
                    <div>
                        <span class="font-mono font-bold text-emerald-400 text-sm">${b.token_code}</span>
                        <span class="text-slate-400 mr-2">${b.station?.name || ''}</span>
                        <div class="text-[11px] text-slate-500">الحالة: ${b.status}</div>
                    </div>
                    ${['Pending', 'Confirmed'].includes(b.status)
                    ? `<button onclick="cancelBooking('${b.booking_id}')" class="text-rose-400 hover:underline text-xs">إلغاء</button>`
                    : ''
                }
                </div>
            `).join('');
        }

        async function cancelBooking(bookingId) {
            const res = await apiFetch(`/bookings/${bookingId}/cancel`, { method: 'PATCH' });
            if (res.ok) loadMyBookings();
        }

        async function sendQuickRating(stationId) {
            await apiFetch('/feedbacks', {
                method: 'POST',
                body: JSON.stringify({
                    station_id: stationId,
                    category: 'Rating',
                    rating: 5,
                    comment_text: 'محطة ممتازة وسرعة شحن عالية!'
                })
            });
        }

        async function updateQueueStatus() {
            const stationId = document.getElementById('opStationSelect').value;
            const queue_category = document.getElementById('queueCategory').value;
            const estimated_wait_mins = Number(document.getElementById('waitMins').value);

            const res = await apiFetch(`/stations/${stationId}/queue-status`, {
                method: 'POST',
                body: JSON.stringify({ queue_category, estimated_wait_mins })
            });

            if (res.ok) loadStations();
        }

        async function loadPendingStations() {
            const res = await apiFetch('/admin/stations/pending');
            if (!res.ok) return;

            const box = document.getElementById('pendingList');
            if (!res.data.data.length) {
                box.innerHTML = '<p class="text-emerald-400">كل المحطات موثقة حالياً ✅</p>';
                return;
            }

            box.innerHTML = res.data.data.map(st => `
                <div class="bg-slate-900/90 border border-slate-800 rounded-lg p-2.5 flex items-center justify-between">
                    <div>
                        <div class="font-bold text-white">${st.name} (${st.station_type})</div>
                        <div class="text-[11px] text-slate-400">${st.address}</div>
                    </div>
                    <button onclick="verifyStation('${st.station_id}')" class="bg-emerald-600 hover:bg-emerald-500 text-white px-3 py-1 rounded-lg font-semibold">
                        توثيق ✓
                    </button>
                </div>
            `).join('');
        }

        async function verifyStation(stationId) {
            const res = await apiFetch(`/admin/stations/${stationId}/verify`, {
                method: 'PATCH',
                body: JSON.stringify({ verification_status: 'Verified' })
            });
            if (res.ok) {
                loadPendingStations();
                loadStations();
            }
        }

        async function loadGisAndAnalytics() {
            const [summaryRes, sitesRes] = await Promise.all([
                apiFetch('/analytics/summary'),
                apiFetch('/gis-sites')
            ]);

            if (!summaryRes.ok || !sitesRes.ok) return;

            const s = summaryRes.data.data;
            const sites = sitesRes.data.data;

            // Plot GIS Candidate Sites on Map as golden stars/circles
            sites.forEach(site => {
                if (site.latitude && site.longitude) {
                    L.circleMarker([site.latitude, site.longitude], {
                        radius: 8,
                        fillColor: '#f59e0b',
                        color: '#fef08a',
                        weight: 2,
                        fillOpacity: 0.85
                    }).addTo(markersLayer).bindPopup(`⭐ <b>GIS Site:</b> ${site.site_name}<br>AHP Score: ${site.ahp_suitability_score}`);
                }
            });

            document.getElementById('analyticsBox').innerHTML = `
                <div class="grid grid-cols-3 gap-2 text-center mb-3">
                    <div class="bg-slate-900 p-2 rounded-lg border border-slate-800">
                        <div class="text-lg font-bold text-blue-400">${s.stations.total_verified}</div>
                        <div class="text-[10px] text-slate-400">محطة موثقة</div>
                    </div>
                    <div class="bg-slate-900 p-2 rounded-lg border border-slate-800">
                        <div class="text-lg font-bold text-amber-400">${s.gis_opportunities.total_candidate_sites}</div>
                        <div class="text-[10px] text-slate-400">موقع GIS مرشح</div>
                    </div>
                    <div class="bg-slate-900 p-2 rounded-lg border border-slate-800">
                        <div class="text-lg font-bold text-emerald-400">${s.demand_metrics.total_bookings}</div>
                        <div class="text-[10px] text-slate-400">إجمالي الحجوزات</div>
                    </div>
                </div>
                <div class="space-y-1.5">
                    ${sites.map(site => `
                        <div class="bg-slate-900/80 border border-slate-800 rounded-lg px-2.5 py-2 flex justify-between items-center">
                            <span>⭐ ${site.site_name}</span>
                            <span class="font-mono text-amber-300">AHP: ${site.ahp_suitability_score}</span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        // Initial Load
        updateSessionUI();
        loadStations();
    </script>
</body>

</html>
@endverbatim
