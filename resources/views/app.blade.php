<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Smart Station — طريقك لطاقة أذكى</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="{{ asset('vendor/vue.global.prod.js') }}"></script>
    <link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}" />
    <script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
    <script>window.SS_DEMO = @json((bool) config('smartstation.demo_mode'));</script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Cairo', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            DEFAULT: '#0E663A',
                            dark: '#094D2B',
                            light: '#EDF6F1',
                            mint: '#E3F2EA',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #F8FAF9;
            color: #1E293B;
        }

        .leaflet-container {
            font-family: 'Cairo', sans-serif;
            z-index: 1;
        }
    </style>
</head>

<body class="min-h-screen flex flex-col">
    <div id="app" class="flex-1 flex flex-col">

        <!-- ==================== 1. CUSTOMER PORTAL NAVBAR ==================== -->
        <header v-if="portal === 'customer'" class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between gap-4">
                <!-- Logo (Right in RTL) -->
                <div @click="goCustomerPage('home')" class="flex items-center gap-2.5 cursor-pointer">
                    <div class="w-10 h-10 rounded-xl bg-brand-light border border-brand/20 flex items-center justify-center text-brand font-extrabold text-xl">
                        📍
                    </div>
                    <div>
                        <div class="font-extrabold text-slate-900 text-lg leading-tight">Smart Station</div>
                        <div class="text-[11px] text-slate-500">طريقك لطاقة أذكى</div>
                    </div>
                </div>

                <!-- Navigation Links -->
                <nav class="hidden md:flex items-center gap-7 text-sm font-semibold text-slate-600">
                    <button @click="goCustomerPage('home')" :class="customerPage === 'home' ? 'text-brand border-b-2 border-brand pb-1 font-bold' : 'hover:text-brand'">الرئيسية</button>
                    <button @click="goCustomerPage('stations')" :class="customerPage === 'stations' ? 'text-brand border-b-2 border-brand pb-1 font-bold' : 'hover:text-brand'">المحطات</button>
                    <button @click="goCustomerPage('map')" :class="customerPage === 'map' ? 'text-brand border-b-2 border-brand pb-1 font-bold' : 'hover:text-brand'">الخريطة</button>
                    <button @click="goCustomerPage('ai')" :class="customerPage === 'ai' ? 'text-brand border-b-2 border-brand pb-1 font-bold' : 'hover:text-brand'">المساعد الذكي</button>
                    <button @click="goCustomerPage('feedback')" :class="customerPage === 'feedback' ? 'text-brand border-b-2 border-brand pb-1 font-bold' : 'hover:text-brand'">التقييمات والبلاغات</button>
                </nav>

                <!-- CTA Button -->
                <div class="flex items-center gap-2.5">
                    <button @click="openReservation(selectedStation || stations[0])" class="bg-brand hover:bg-brand-dark text-white text-sm font-bold px-5 py-2.5 rounded-xl shadow-sm transition flex items-center gap-2">
                        <span>📅</span>
                        <span>احجز دورك</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- ==================== PORTAL HEADER (ADMIN / INVESTOR) ==================== -->
        <header v-else class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-20 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-brand-light border border-brand/20 flex items-center justify-center text-brand font-bold text-xl">📍</div>
                    <div>
                        <div class="font-extrabold text-slate-900 text-lg leading-tight">Smart Station</div>
                        <div class="text-[11px] text-slate-500">طريقك لطاقة أذكى</div>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-slate-600 font-semibold">@{{ currentUser?.full_name || 'مسؤول المنصة' }}</span>
                    <button @click="switchPortal('customer')" class="bg-brand-light hover:bg-brand-mint text-brand font-bold text-sm px-4 py-2 rounded-xl border border-brand/20 transition">
                        ← العودة إلى الموقع
                    </button>
                </div>
            </div>
        </header>

        <!-- ==================== TOAST NOTIFICATION ==================== -->
        <div v-if="toast.show" :class="toast.type === 'error' ? 'bg-rose-600' : 'bg-brand'" class="fixed top-24 left-1/2 -translate-x-1/2 z-50 text-white px-6 py-3 rounded-2xl shadow-xl text-sm font-bold flex items-center gap-2">
            <span>@{{ toast.type === 'error' ? '⚠️' : '✅' }}</span>
            <span>@{{ toast.message }}</span>
        </div>

        <!-- ===================================================================== -->
        <!-- ======================= CUSTOMER PORTAL VIEWS ======================= -->
        <!-- ===================================================================== -->
        <main v-if="portal === 'customer'" class="flex-1">

            <!-- 1. HOME PAGE -->
            <div v-if="customerPage === 'home'" class="max-w-7xl mx-auto px-4 sm:px-6 py-10 space-y-14">
                <!-- Hero Section -->
                <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <!-- Right Side: Headline & Search -->
                    <div class="lg:col-span-6 space-y-6">
                        <span class="inline-block bg-brand-light text-brand text-xs font-bold px-3.5 py-1.5 rounded-full border border-brand/15">
                            تنقّل أذكى، طاقة أنظف.
                        </span>
                        <h1 class="text-4xl sm:text-5xl font-extrabold text-slate-900 leading-tight">
                            محطتك الذكية، في طريقك
                        </h1>
                        <p class="text-slate-600 text-base leading-relaxed">
                            اعرف أقرب محطة غاز طبيعي أو شحن كهربائي، قارن أوقات الانتظار واحجز دورك قبل ما تتحرك. كل ما تحتاجه لرحلة أسهل، في مكان واحد.
                        </p>

                        <!-- Fuel Type Toggle -->
                        <div class="grid grid-cols-2 gap-3">
                            <button @click="filters.type = filters.type === 'CNG' ? '' : 'CNG'; loadStations()"
                                :class="filters.type === 'CNG' ? 'bg-brand-light border-brand text-brand font-bold' : 'bg-white border-slate-200 text-slate-700 hover:border-brand/40'"
                                class="border rounded-xl py-3 px-4 text-sm flex items-center justify-center gap-2 transition">
                                <span>⛽</span>
                                <span>محطات الغاز الطبيعي</span>
                            </button>
                            <button @click="filters.type = filters.type === 'EV' ? '' : 'EV'; loadStations()"
                                :class="filters.type === 'EV' ? 'bg-brand-light border-brand text-brand font-bold' : 'bg-white border-slate-200 text-slate-700 hover:border-brand/40'"
                                class="border rounded-xl py-3 px-4 text-sm flex items-center justify-center gap-2 transition">
                                <span>⚡</span>
                                <span>محطات شحن السيارات الكهربائية</span>
                            </button>
                        </div>

                        <!-- Location Search Box -->
                        <div class="bg-white border border-slate-200 rounded-2xl p-2 flex items-center gap-2 shadow-sm">
                            <span class="pr-3 text-slate-400">📍</span>
                            <input v-model="filters.search" @keyup.enter="loadStations()" type="text" placeholder="الزقازيق، شارع السادات، أو اسم المحطة..." class="flex-1 text-sm outline-none bg-transparent py-2" />
                            <button @click="loadStations()" class="bg-brand hover:bg-brand-dark text-white text-sm font-bold px-5 py-2.5 rounded-xl transition">
                                ابحث بالقرب مني
                            </button>
                        </div>

                        <div class="flex items-center gap-4">
                            <button @click="goCustomerPage('map')" class="bg-brand hover:bg-brand-dark text-white font-bold text-sm px-6 py-3 rounded-xl transition flex items-center gap-2">
                                <span>استكشف المحطات</span>
                                <span>←</span>
                            </button>
                            <span class="text-xs text-slate-500">اختيارات أوضح، وانتظار أقل</span>
                        </div>
                    </div>

                    <!-- Left Side: Interactive Preview Map -->
                    <div class="lg:col-span-6">
                        <div class="bg-white p-3 rounded-3xl border border-slate-200 shadow-sm">
                            <div id="homeMap" class="h-80 sm:h-96 w-full rounded-2xl"></div>
                            <div class="flex flex-wrap items-center justify-between text-xs text-slate-500 mt-3 px-1 gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span> غاز طبيعي</span>
                                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span> شحن كهربائي</span>
                                    <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-600 inline-block"></span> هجين</span>
                                </div>
                                <button @click="goCustomerPage('map')" class="text-brand font-bold hover:underline">اكتشف ما حولك على الخريطة ←</button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Nearby Stations Cards -->
                <section class="space-y-5">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-2xl font-extrabold text-slate-900">محطات قريبة منك</h2>
                            <p class="text-xs text-slate-500 mt-1">اختيارات مرتبة حسب المسافة الفعلية من قاعدة بيانات PostGIS</p>
                        </div>
                        <button @click="goCustomerPage('stations')" class="bg-white hover:bg-slate-50 text-brand border border-slate-200 text-sm font-bold px-4 py-2 rounded-xl transition">
                            عرض كل المحطات ←
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div v-for="st in stations.slice(0, 3)" :key="st.station_id" class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div :class="st.station_type === 'EV' ? 'bg-blue-50 text-blue-600' : (st.station_type === 'Hybrid' ? 'bg-amber-50 text-amber-600' : 'bg-brand-light text-brand')" class="w-11 h-11 rounded-xl flex items-center justify-center text-lg font-bold">
                                        @{{ st.station_type === 'EV' ? '⚡' : (st.station_type === 'Hybrid' ? '🔋' : '⛽') }}
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-900 text-base">@{{ st.name }}</h3>
                                        <p class="text-xs text-slate-500 mt-0.5">@{{ st.address }}</p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100">
                                <span class="text-slate-600 font-semibold">@{{ formatType(st.station_type) }} • @{{ st.distance_km ?? '0.5' }} كم</span>
                                <span :class="crowdBadge(st.latest_queue_status?.queue_category).cls" class="px-2.5 py-1 rounded-full font-bold">
                                    @{{ crowdBadge(st.latest_queue_status?.queue_category).label }}
                                </span>
                            </div>

                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span>🕒 انتظار متوقع: <strong>@{{ st.latest_queue_status?.estimated_wait_mins ?? 0 }} دقائق</strong></span>
                                <span>⭐ <strong>4.8</strong></span>
                            </div>

                            <button @click="openStationDetails(st.station_id)" class="w-full bg-brand-light hover:bg-brand text-brand hover:text-white font-bold text-sm py-2.5 rounded-xl transition">
                                عرض التفاصيل ↗
                            </button>
                        </div>
                    </div>
                </section>

                <!-- How It Works -->
                <section class="bg-white border border-slate-200 rounded-3xl p-8 text-center space-y-8">
                    <h2 class="text-2xl font-extrabold text-slate-900">من البحث لحد المحطة، بخطوات بسيطة</h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-right">
                        <div class="bg-slate-50 rounded-2xl p-5 flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-light text-brand flex items-center justify-center font-bold">📍</div>
                            <div>
                                <h3 class="font-bold text-slate-900 text-base">حدّد وجهتك</h3>
                                <p class="text-xs text-slate-500 mt-1">ابحث بموقعك أو باسم المنطقة ونوع الطاقة.</p>
                            </div>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-5 flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-light text-brand flex items-center justify-center font-bold">⚖️</div>
                            <div>
                                <h3 class="font-bold text-slate-900 text-base">قارن واختار</h3>
                                <p class="text-xs text-slate-500 mt-1">شوف المسافة والازدحام ووقت الانتظار المتوقع.</p>
                            </div>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-5 flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-brand-light text-brand flex items-center justify-center font-bold">📅</div>
                            <div>
                                <h3 class="font-bold text-slate-900 text-base">احجز وانطلق</h3>
                                <p class="text-xs text-slate-500 mt-1">ثبّت دورك واتجه للمحطة في الوقت المناسب.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- AI Assistant Banner -->
                <section class="bg-brand-light border border-brand/20 rounded-3xl p-8 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div>
                        <h2 class="text-2xl font-extrabold text-slate-900">مش عارف تختار؟ خلّي مساعدك يرشّح لك.</h2>
                        <p class="text-sm text-slate-600 mt-1">قل له أنت فين ومحتاج إيه، وهيقترح عليك محطة مناسبة لطريقك.</p>
                    </div>
                    <button @click="goCustomerPage('ai')" class="bg-brand hover:bg-brand-dark text-white font-bold text-sm px-6 py-3.5 rounded-xl transition whitespace-nowrap">
                        ✨ اسأل المساعد الذكي
                    </button>
                </section>
            </div>

            <!-- 2. STATIONS MAP & ALL STATIONS PAGE -->
            <div v-if="customerPage === 'map' || customerPage === 'stations'" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
                <div>
                    <div class="text-xs text-brand font-bold mb-1">الرئيسية / @{{ customerPage === 'map' ? 'الخريطة' : 'المحطات' }}</div>
                    <h1 class="text-3xl font-extrabold text-slate-900">كل المحطات، على خريطتك</h1>
                    <p class="text-sm text-slate-500 mt-1">اختار المحطة الأنسب لمسارك، وقارن وقت الانتظار قبل ما تتحرك.</p>
                </div>

                <!-- Filter Bar -->
                <div class="bg-white border border-slate-200 rounded-2xl p-3 flex flex-wrap items-center gap-3 shadow-sm">
                    <input v-model="filters.search" type="text" placeholder="🔍 ابحث باسم المحطة أو المنطقة..." class="flex-1 min-w-[200px] bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm outline-none" />
                    <select v-model="filters.type" class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold">
                        <option value="">النوع: كل المحطات</option>
                        <option value="CNG">غاز طبيعي (CNG)</option>
                        <option value="EV">شحن كهربائي (EV)</option>
                        <option value="Hybrid">محطة هجينة (Hybrid)</option>
                    </select>
                    <select v-model="filters.radius" class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-semibold">
                        <option :value="5">المسافة: حتى 5 كم</option>
                        <option :value="15">المسافة: حتى 15 كم</option>
                        <option :value="50">المسافة: حتى 50 كم</option>
                    </select>
                    <button @click="loadStations()" class="bg-brand hover:bg-brand-dark text-white font-bold text-sm px-6 py-2.5 rounded-xl transition">
                        تطبيق الفلاتر
                    </button>
                </div>

                <!-- Split Layout: List + Interactive Map -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 space-y-3 max-h-[540px] overflow-y-auto pl-1">
                        <div class="flex items-center justify-between text-xs text-slate-500 px-1">
                            <span class="font-bold text-slate-800 text-sm">@{{ stations.length }} محطات بالقرب منك</span>
                            <span>الأقرب أولاً ↓</span>
                        </div>

                        <div v-for="st in stations" :key="st.station_id" @click="openStationDetails(st.station_id)"
                            class="bg-white border border-slate-200 hover:border-brand rounded-2xl p-4 cursor-pointer transition space-y-3 shadow-sm">
                            <div class="flex items-start justify-between">
                                <div class="flex items-center gap-3">
                                    <div :class="st.station_type === 'EV' ? 'bg-blue-50 text-blue-600' : (st.station_type === 'Hybrid' ? 'bg-amber-50 text-amber-600' : 'bg-brand-light text-brand')" class="w-10 h-10 rounded-xl flex items-center justify-center font-bold">
                                        @{{ st.station_type === 'EV' ? '⚡' : (st.station_type === 'Hybrid' ? '🔋' : '⛽') }}
                                    </div>
                                    <div>
                                        <h3 class="font-bold text-slate-900 text-sm">@{{ st.name }}</h3>
                                        <p class="text-xs text-slate-500">@{{ st.address }}</p>
                                    </div>
                                </div>
                                <span :class="crowdBadge(st.latest_queue_status?.queue_category).cls" class="text-[11px] px-2.5 py-0.5 rounded-full font-bold">
                                    @{{ crowdBadge(st.latest_queue_status?.queue_category).label }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600 pt-2 border-t border-slate-100">
                                <span>@{{ formatType(st.station_type) }} • <strong>@{{ st.distance_km ?? '0.5' }} كم</strong></span>
                                <span>🕒 انتظار متوقع: <strong>@{{ st.latest_queue_status?.estimated_wait_mins ?? 0 }} دقيقة</strong></span>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-7 bg-white p-3 rounded-3xl border border-slate-200 shadow-sm">
                        <div id="fullMap" class="h-[500px] w-full rounded-2xl"></div>
                        <p class="text-[11px] text-slate-500 mt-2 px-1">💡 اضغط في أي مكان على الخريطة لتغيير موقعك وإعادة حساب المسافات من PostGIS.</p>
                    </div>
                </div>
            </div>

            <!-- 3. STATION DETAILS PAGE -->
            <div v-if="customerPage === 'details' && selectedStation" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-xs text-brand font-bold mb-1">الرئيسية / المحطات / @{{ selectedStation.name }}</div>
                        <div class="flex items-center gap-3">
                            <h1 class="text-3xl font-extrabold text-slate-900">@{{ selectedStation.name }}</h1>
                            <span class="bg-brand-light text-brand text-xs font-bold px-3 py-1 rounded-full">@{{ formatType(selectedStation.station_type) }}</span>
                        </div>
                        <p class="text-sm text-slate-500 mt-1">📍 @{{ selectedStation.address }}</p>
                    </div>
                    <div class="text-left">
                        <span class="text-xl font-extrabold text-slate-900">⭐ 4.8</span>
                        <span class="text-xs text-slate-500 mr-1">(@{{ selectedStation.feedbacks?.length || 0 }} تقييم)</span>
                    </div>
                </div>

                <!-- Plan Your Visit Card + Station Visual -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 space-y-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <h2 class="font-extrabold text-lg text-slate-900">خطّط لزيارتك</h2>
                            <span :class="crowdBadge(selectedStation.latest_queue_status?.queue_category).cls" class="text-xs px-3 py-1 rounded-full font-bold">
                                @{{ crowdBadge(selectedStation.latest_queue_status?.queue_category).label }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="bg-brand-light rounded-2xl p-4">
                                <div class="text-xs text-slate-600">الانتظار المتوقع</div>
                                <div class="text-2xl font-extrabold text-brand mt-1">@{{ selectedStation.latest_queue_status?.estimated_wait_mins ?? 0 }} دقائق</div>
                            </div>
                            <div class="bg-slate-50 rounded-2xl p-4">
                                <div class="text-xs text-slate-600">الوصول المتوقع</div>
                                <div class="text-2xl font-extrabold text-slate-900 mt-1">@{{ Math.max(2, Math.round((selectedStation.distance_km || 1) * 3)) }} دقائق</div>
                            </div>
                        </div>

                        <button @click="openReservation(selectedStation)" class="w-full bg-brand hover:bg-brand-dark text-white font-bold py-3.5 rounded-xl transition flex items-center justify-center gap-2">
                            <span>📅</span>
                            <span>احجز دورك</span>
                        </button>

                        <div class="grid grid-cols-2 gap-3">
                            <a :href="`https://www.google.com/maps/search/?api=1&query=${selectedStation.latitude},${selectedStation.longitude}`" target="_blank"
                                class="border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-sm py-2.5 rounded-xl text-center transition">
                                🧭 الاتجاهات
                            </a>
                            <button @click="goCustomerPage('feedback')" class="border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-sm py-2.5 rounded-xl transition">
                                🚩 الإبلاغ عن مشكلة
                            </button>
                        </div>
                    </div>

                    <!-- Station Units & Info Card -->
                    <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 space-y-5 shadow-sm">
                        <h2 class="font-extrabold text-lg text-slate-900">كل ما تحتاجه في محطتك</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            <div v-for="unit in selectedStation.charger_pumps" :key="unit.unit_id" class="bg-slate-50 border border-slate-200/70 rounded-2xl p-4 text-center space-y-1">
                                <div class="text-xl">@{{ unit.unit_category === 'EV_Charger' ? '⚡' : '⛽' }}</div>
                                <div class="font-bold text-sm text-slate-900">@{{ unit.connector_or_nozzle_type }}</div>
                                <div class="text-xs text-brand font-semibold">@{{ unit.power_kw_or_pressure_bar }} @{{ unit.unit_category === 'EV_Charger' ? 'kW' : 'Bar' }} • @{{ unit.availability_status }}</div>
                            </div>
                            <div v-for="srv in selectedStation.services" :key="srv.service_id" class="bg-slate-50 border border-slate-200/70 rounded-2xl p-4 text-center space-y-1">
                                <div class="text-xl">🏪</div>
                                <div class="font-bold text-sm text-slate-900">@{{ srv.service_type }}</div>
                                <div class="text-xs text-slate-500">@{{ srv.details || 'متاح' }}</div>
                            </div>
                        </div>

                        <div class="bg-brand-light/60 rounded-2xl p-4 flex items-center justify-between text-sm">
                            <span>🕒 <strong>مواعيد العمل:</strong> @{{ selectedStation.opening_hours?.daily || 'يومياً على مدار 24 ساعة' }}</span>
                            <span class="bg-emerald-100 text-emerald-800 text-xs font-bold px-3 py-1 rounded-full">• مفتوحة الآن</span>
                        </div>
                    </div>
                </div>

                <!-- Driver Reviews -->
                <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-lg text-slate-900">تجارب السائقين</h2>
                        <button @click="goCustomerPage('feedback')" class="text-brand font-bold text-sm hover:underline">أضف تقييمك ←</button>
                    </div>
                    <div v-if="selectedStation.feedbacks?.length" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div v-for="fb in selectedStation.feedbacks" :key="fb.feedback_id" class="bg-slate-50 rounded-2xl p-4 space-y-2">
                            <div class="flex items-center justify-between">
                                <strong class="text-sm text-slate-900">@{{ fb.user?.full_name || 'سائق' }}</strong>
                                <span class="text-amber-500 text-xs">@{{ '⭐'.repeat(fb.rating || 5) }}</span>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">@{{ fb.comment_text }}</p>
                        </div>
                    </div>
                    <p v-else class="text-xs text-slate-500">لا توجد تقييمات مسجلة بعد على هذه المحطة. كن أول من يضيف تقييمه!</p>
                </div>
            </div>

            <!-- 4. RESERVATION PAGE (2-STEP FLOW) -->
            <div v-if="customerPage === 'reservation'" class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
                <div>
                    <div class="text-xs text-brand font-bold mb-1">المحطات / @{{ bookingStation?.name }} / الحجز</div>
                    <h1 class="text-3xl font-extrabold text-slate-900">دورك محفوظ، ووقتك أهم</h1>
                    <p class="text-sm text-slate-500 mt-1">احجز تذكرة دور فورية في قاعدة البيانات (Booking Token).</p>
                </div>

                <!-- Selected Station Banner -->
                <div v-if="bookingStation" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 rounded-xl bg-brand-light text-brand flex items-center justify-center text-xl">⛽</div>
                        <div>
                            <h3 class="font-bold text-slate-900">@{{ bookingStation.name }}</h3>
                            <p class="text-xs text-slate-500">@{{ formatType(bookingStation.station_type) }} • @{{ bookingStation.address }}</p>
                        </div>
                    </div>
                    <div class="text-left">
                        <div class="text-xs text-slate-500">الانتظار المتوقع</div>
                        <div class="text-lg font-extrabold text-brand">@{{ bookingStation.latest_queue_status?.estimated_wait_mins ?? 0 }} دقائق</div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Step 1: Form -->
                    <div class="lg:col-span-7 bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                        <div class="flex items-center gap-2 text-sm font-bold text-brand">
                            <span class="w-6 h-6 rounded-full bg-brand text-white flex items-center justify-center text-xs">1</span>
                            <span>الخطوة 1 • بيانات الحجز</span>
                        </div>

                        <div class="space-y-3 text-sm">
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">اختر المحطة</label>
                                <select v-model="bookingForm.station_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5">
                                    <option v-for="st in stations" :key="st.station_id" :value="st.station_id">@{{ st.name }}</option>
                                </select>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">الاسم</label>
                                    <input v-model="bookingForm.name" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">رقم الهاتف</label>
                                    <input v-model="bookingForm.phone" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5" />
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">رقم لوحة السيارة</label>
                                    <input v-model="bookingForm.plate" type="text" placeholder="س ب ج 1234" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5" />
                                </div>
                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">نوع الحجز</label>
                                    <div class="w-full bg-emerald-50 border border-emerald-200 text-emerald-800 font-bold rounded-xl px-4 py-2.5 text-sm">تذكرة دور فورية (Queue Token)</div>
                                </div>
                            </div>
                        </div>

                        <button @click="submitBooking()" class="w-full bg-brand hover:bg-brand-dark text-white font-bold py-3.5 rounded-xl transition">
                            📅 تأكيد الحجز وإصدار التذكرة
                        </button>
                    </div>

                    <!-- Step 2: Confirmation Card -->
                    <div class="lg:col-span-5 bg-white border border-slate-200 rounded-3xl p-6 flex flex-col justify-between">
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-500">
                            <span class="w-6 h-6 rounded-full bg-brand-light text-brand flex items-center justify-center text-xs">2</span>
                            <span>الخطوة 2 • بطاقة التأكيد</span>
                        </div>

                        <div v-if="confirmedBooking" class="my-4 text-center space-y-4">
                            <div class="w-12 h-12 rounded-full bg-brand-light text-brand mx-auto flex items-center justify-center text-2xl">✓</div>
                            <div>
                                <h3 class="text-xl font-extrabold text-slate-900">تم تأكيد حجزك بنجاح</h3>
                                <p class="text-xs text-slate-500">تم حفظ التذكرة في PostgreSQL</p>
                            </div>
                            <div class="bg-brand-light border border-brand/20 rounded-2xl p-5">
                                <div class="text-xs text-slate-600">كود تذكرة الدور</div>
                                <div class="text-3xl font-extrabold text-brand tracking-wider mt-1" dir="ltr">@{{ confirmedBooking.token_code }}</div>
                                <div class="text-xs text-brand font-bold mt-2">• الحجز مؤكد (@{{ confirmedBooking.status }})</div>
                            </div>
                            <div class="text-xs text-slate-600 space-y-1.5 text-right bg-slate-50 p-4 rounded-2xl">
                                <div class="flex justify-between"><span>المحطة:</span><strong>@{{ confirmedBooking.station?.name }}</strong></div>
                                <div class="flex justify-between"><span>اللوحة:</span><strong>@{{ bookingForm.plate }}</strong></div>
                                <div class="flex justify-between"><span>صلاحية التذكرة:</span><strong dir="ltr">@{{ new Date(confirmedBooking.expires_at).toLocaleTimeString('ar-EG') }}</strong></div>
                            </div>
                        </div>
                        <div v-else class="my-auto text-center py-12 text-xs text-slate-400">
                            املأ البيانات واضغط "تأكيد الحجز" لإصدار تذكرة دور حقيقية من السيرفر.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. AI ASSISTANT PAGE -->
            <div v-if="customerPage === 'ai'" class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
                <div>
                    <div class="text-xs text-brand font-bold mb-1">الرئيسية / المساعد الذكي</div>
                    <h1 class="text-3xl font-extrabold text-slate-900">اسأل بطريقتك، واختار محطتك</h1>
                    <p class="text-sm text-slate-500 mt-1">مساعدك لاختيار محطة مناسبة حسب موقعك، نوع الطاقة ووقت الانتظار المتوقع.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <!-- Chat Box -->
                    <div class="lg:col-span-8 bg-white border border-slate-200 rounded-3xl p-6 flex flex-col justify-between min-h-[460px]">
                        <div class="space-y-4 overflow-y-auto max-h-80">
                            <div v-for="(msg, i) in aiMessages" :key="i" :class="msg.from === 'user' ? 'flex justify-start' : 'flex justify-end'">
                                <div :class="msg.from === 'user' ? 'bg-brand text-white' : 'bg-slate-50 border border-slate-200 text-slate-800'" class="max-w-lg rounded-2xl p-4 text-sm leading-relaxed">
                                    <p>@{{ msg.text }}</p>
                                    <div v-if="msg.station" class="mt-3 pt-3 border-t border-slate-200 flex gap-2">
                                        <button @click="openStationDetails(msg.station.station_id)" class="bg-brand text-white text-xs font-bold px-3.5 py-2 rounded-xl">عرض تفاصيل المحطة ↗</button>
                                        <button @click="openReservation(msg.station)" class="bg-white border border-slate-300 text-slate-800 text-xs font-bold px-3.5 py-2 rounded-xl">احجز دورك 📅</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3 pt-4 border-t border-slate-100">
                            <div class="flex flex-wrap gap-2">
                                <button @click="askAi('عاوز أقرب محطة غاز ومفيهاش زحمة')" class="text-xs bg-slate-100 hover:bg-brand-light text-slate-700 px-3 py-1.5 rounded-full">فين أقرب محطة غاز؟</button>
                                <button @click="askAi('عاوز محطة شحن كهربائي سريعة')" class="text-xs bg-slate-100 hover:bg-brand-light text-slate-700 px-3 py-1.5 rounded-full">فين أقرب شاحن كهربائي؟</button>
                                <button @click="askAi('إيه أقل محطة في وقت الانتظار؟')" class="text-xs bg-slate-100 hover:bg-brand-light text-slate-700 px-3 py-1.5 rounded-full">إيه أقل وقت انتظار؟</button>
                            </div>
                            <div class="flex gap-2">
                                <input v-model="aiInput" @keyup.enter="askAi(aiInput)" type="text" placeholder="اكتب سؤالك هنا..." class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 text-sm outline-none" />
                                <button @click="askAi(aiInput)" class="bg-brand hover:bg-brand-dark text-white font-bold px-5 rounded-xl">←</button>
                            </div>
                        </div>
                    </div>

                    <!-- Recommended Sidebar -->
                    <div class="lg:col-span-4 space-y-4">
                        <h3 class="font-extrabold text-base text-slate-900">محطات مقترحة لك</h3>
                        <div v-for="st in stations.slice(0, 2)" :key="st.station_id" class="bg-white border-2 border-brand/30 rounded-2xl p-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <strong class="text-sm text-slate-900">@{{ st.name }}</strong>
                                <span class="text-xs bg-brand-light text-brand font-bold px-2.5 py-0.5 rounded-full">@{{ st.distance_km ?? '0.5' }} كم</span>
                            </div>
                            <p class="text-xs text-slate-500">@{{ st.address }}</p>
                            <button @click="openStationDetails(st.station_id)" class="w-full bg-brand-light text-brand font-bold text-xs py-2 rounded-xl">عرض التفاصيل ↗</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. FEEDBACK & REPORTS PAGE -->
            <div v-if="customerPage === 'feedback'" class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
                <div>
                    <div class="text-xs text-brand font-bold mb-1">الرئيسية / التقييمات والبلاغات</div>
                    <h1 class="text-3xl font-extrabold text-slate-900">رأيك يخلّي الطريق أفضل</h1>
                    <p class="text-sm text-slate-500 mt-1">شارك تجربتك أو بلّغ عن مشكلة، وساعد غيرك يختار محطته بثقة.</p>
                </div>

                <!-- Station Selector -->
                <div class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-slate-900 text-sm">أي محطة حابب تشاركنا تجربتك عنها؟</h3>
                        <p class="text-xs text-slate-500">التقييم والبلاغ أدناه مرتبطان بالمحطة المختارة في قاعدة البيانات.</p>
                    </div>
                    <select v-model="feedbackForm.station_id" class="bg-brand-light border border-brand/20 text-brand font-bold text-sm rounded-xl px-4 py-2.5 min-w-[260px]">
                        <option v-for="st in stations" :key="st.station_id" :value="st.station_id">@{{ st.name }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Rating Form -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                        <h2 class="font-extrabold text-lg text-slate-900">⭐ قيّم تجربتك</h2>
                        <div class="bg-slate-50 rounded-2xl p-4 text-center space-y-2">
                            <div class="text-xs text-slate-500">تقييمك للمحطة</div>
                            <div class="flex justify-center gap-2 text-2xl">
                                <button v-for="star in 5" :key="star" @click="feedbackForm.rating = star" :class="star <= feedbackForm.rating ? 'text-amber-400' : 'text-slate-300'">★</button>
                            </div>
                        </div>
                        <textarea v-model="feedbackForm.rating_comment" rows="3" placeholder="اكتب تعليقك على الخدمة..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-sm outline-none"></textarea>
                        <button @click="submitFeedback('Rating')" class="w-full bg-brand hover:bg-brand-dark text-white font-bold py-3 rounded-xl transition">
                            ✓ إرسال التقييم
                        </button>
                    </div>

                    <!-- Report Issue Form -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                        <h2 class="font-extrabold text-lg text-slate-900">🚩 الإبلاغ عن مشكلة</h2>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <button v-for="issue in issueTypes" :key="issue" @click="feedbackForm.issue_type = issue"
                                :class="feedbackForm.issue_type === issue ? 'bg-brand-light border-brand text-brand font-bold' : 'bg-white border-slate-200 text-slate-700'"
                                class="border rounded-xl p-2.5 text-right transition">
                                @{{ feedbackForm.issue_type === issue ? '✓ ' : '○ ' }}@{{ issue }}
                            </button>
                        </div>
                        <textarea v-model="feedbackForm.report_comment" rows="3" placeholder="اكتب وصف المشكلة بالتفصيل..." class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3 text-sm outline-none"></textarea>
                        <button @click="submitFeedback('Complaint')" class="w-full bg-brand hover:bg-brand-dark text-white font-bold py-3 rounded-xl transition">
                            📨 إرسال البلاغ
                        </button>
                    </div>
                </div>
            </div>
        </main>

        <!-- ===================================================================== -->
        <!-- ========================= ADMIN PORTAL VIEWS ======================== -->
        <!-- ===================================================================== -->
        <div v-if="portal === 'admin'" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Sidebar -->
            <aside class="lg:col-span-3 bg-white border border-slate-200 rounded-3xl p-4 h-fit space-y-1.5">
                <div class="px-3 py-2">
                    <div class="font-extrabold text-brand text-base">بوابة الإدارة</div>
                    <div class="text-xs text-slate-400">طاقة أذكى. إدارة أفضل.</div>
                </div>
                <button @click="adminPage = 'dashboard'" :class="adminPage === 'dashboard' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">📊 لوحة التحكم</button>
                <button @click="adminPage = 'stations'; loadAdminData()" :class="adminPage === 'stations' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">📍 إدارة المحطات</button>
                <button @click="adminPage = 'users'; loadAdminData()" :class="adminPage === 'users' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">👥 إدارة المستخدمين</button>
                <button @click="adminPage = 'reports'; loadAdminData()" :class="adminPage === 'reports' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">🚩 إدارة البلاغات</button>
                <button @click="adminPage = 'reservations'; loadAdminData()" :class="adminPage === 'reservations' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm flex items-center gap-2.5">📅 إدارة الحجوزات</button>
            </aside>

            <!-- Content -->
            <main class="lg:col-span-9 space-y-6">
                <!-- Admin Dashboard -->
                <div v-if="adminPage === 'dashboard'" class="space-y-6">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-900">لوحة التحكم</h1>
                        <p class="text-sm text-slate-500">نظرة شاملة على أداء المنصة وبيانات PostgreSQL الحية.</p>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">إجمالي المحطات الموثقة</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ analytics?.stations?.total_verified ?? 0 }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">المستخدمون</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ adminUsers.length }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">إجمالي الحجوزات</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ analytics?.demand_metrics?.total_bookings ?? 0 }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">بانتظار المراجعة</div>
                            <div class="text-3xl font-extrabold text-amber-600 mt-2">@{{ analytics?.stations?.pending_review ?? 0 }}</div>
                        </div>
                    </div>
                </div>

                <!-- Station Management -->
                <div v-if="adminPage === 'stations'" class="space-y-4">
                    <h1 class="text-2xl font-extrabold text-slate-900">إدارة المحطات</h1>
                    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 text-slate-500 text-xs">
                                <tr>
                                    <th class="p-4">اسم المحطة</th>
                                    <th class="p-4">النوع</th>
                                    <th class="p-4">الحالة</th>
                                    <th class="p-4">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="st in adminStations" :key="st.station_id">
                                    <td class="p-4 font-bold">@{{ st.name }}
                                        <div class="text-xs text-slate-400 font-normal">@{{ st.address }}</div>
                                    </td>
                                    <td class="p-4">@{{ formatType(st.station_type) }}</td>
                                    <td class="p-4">
                                        <span :class="st.verification_status === 'Verified' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700'" class="px-2.5 py-1 rounded-full text-xs font-bold">
                                            @{{ st.verification_status }}
                                        </span>
                                    </td>
                                    <td class="p-4 space-x-2 space-x-reverse">
                                        <button v-if="st.verification_status !== 'Verified'" @click="verifyStationAdmin(st.station_id, 'Verified')" class="text-brand font-bold hover:underline text-xs">توثيق ✓</button>
                                        <button v-if="st.verification_status === 'Verified'" @click="verifyStationAdmin(st.station_id, 'Inactive')" class="text-rose-600 font-bold hover:underline text-xs">إيقاف</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- User Management -->
                <div v-if="adminPage === 'users'" class="space-y-4">
                    <h1 class="text-2xl font-extrabold text-slate-900">إدارة المستخدمين</h1>
                    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 text-slate-500 text-xs">
                                <tr>
                                    <th class="p-4">المستخدم</th>
                                    <th class="p-4">الدور</th>
                                    <th class="p-4">الحالة</th>
                                    <th class="p-4">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="u in adminUsers" :key="u.user_id">
                                    <td class="p-4 font-bold">@{{ u.full_name }}
                                        <div class="text-xs text-slate-400 font-normal">@{{ u.email }}</div>
                                    </td>
                                    <td class="p-4">@{{ u.role }}</td>
                                    <td class="p-4">
                                        <span :class="u.account_status === 'Active' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'" class="px-2.5 py-1 rounded-full text-xs font-bold">
                                            @{{ u.account_status }}
                                        </span>
                                    </td>
                                    <td class="p-4">
                                        <button @click="toggleUserStatus(u)" class="text-brand font-bold hover:underline text-xs">
                                            @{{ u.account_status === 'Active' ? 'إيقاف الحساب' : 'تفعيل الحساب' }}
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Reports Management -->
                <div v-if="adminPage === 'reports'" class="space-y-4">
                    <h1 class="text-2xl font-extrabold text-slate-900">إدارة البلاغات والتقييمات</h1>
                    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 text-slate-500 text-xs">
                                <tr>
                                    <th class="p-4">المحطة / السائق</th>
                                    <th class="p-4">التفاصيل</th>
                                    <th class="p-4">الحالة</th>
                                    <th class="p-4">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="fb in adminFeedbacks" :key="fb.feedback_id">
                                    <td class="p-4 font-bold">@{{ fb.station?.name }}
                                        <div class="text-xs text-slate-400 font-normal">@{{ fb.user?.full_name }}</div>
                                    </td>
                                    <td class="p-4">@{{ fb.comment_text }}</td>
                                    <td class="p-4"><span class="bg-brand-light text-brand px-2.5 py-1 rounded-full text-xs font-bold">@{{ fb.ticket_status }}</span></td>
                                    <td class="p-4">
                                        <button v-if="fb.ticket_status !== 'Resolved'" @click="resolveFeedback(fb.feedback_id)" class="text-brand font-bold hover:underline text-xs">رد وإغلاق ✓</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Reservations Management -->
                <div v-if="adminPage === 'reservations'" class="space-y-4">
                    <h1 class="text-2xl font-extrabold text-slate-900">إدارة الحجوزات</h1>
                    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden">
                        <table class="w-full text-right text-sm">
                            <thead class="bg-slate-50 text-slate-500 text-xs">
                                <tr>
                                    <th class="p-4">المستخدم</th>
                                    <th class="p-4">المحطة</th>
                                    <th class="p-4">كود الدور</th>
                                    <th class="p-4">الحالة</th>
                                    <th class="p-4">الإجراء</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="bk in adminBookings" :key="bk.booking_id">
                                    <td class="p-4 font-bold">@{{ bk.user?.full_name }}</td>
                                    <td class="p-4">@{{ bk.station?.name }}</td>
                                    <td class="p-4 font-mono font-bold text-brand" dir="ltr">@{{ bk.token_code }}</td>
                                    <td class="p-4"><span class="bg-amber-100 text-amber-800 px-2.5 py-1 rounded-full text-xs font-bold">@{{ bk.status }}</span></td>
                                    <td class="p-4 space-x-2 space-x-reverse">
                                        <button v-if="bk.status === 'Confirmed'" @click="updateBookingAdmin(bk.booking_id, 'Checked_In')" class="text-brand font-bold hover:underline text-xs">دخول (Check-In)</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>

        <!-- ===================================================================== -->
        <!-- ======================= INVESTOR PORTAL VIEWS ======================= -->
        <!-- ===================================================================== -->
        <div v-if="portal === 'investor'" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-6">
            <aside class="lg:col-span-3 bg-white border border-slate-200 rounded-3xl p-4 h-fit space-y-1.5">
                <div class="px-3 py-2">
                    <div class="font-extrabold text-brand text-base">بوابة المستثمر</div>
                    <div class="text-xs text-slate-400">طاقة أذكى. إدارة أفضل.</div>
                </div>
                <button @click="setInvestorPage('dashboard')" :class="investorPage === 'dashboard' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">📊 لوحة المستثمر</button>
                <button @click="setInvestorPage('opportunities')" :class="investorPage === 'opportunities' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">🗺️ الفرص الاستثمارية (GIS)</button>
                <button @click="setInvestorPage('investments')" :class="investorPage === 'investments' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">💼 استثماراتي (@{{ savedInvestments.length }})</button>
                <button @click="setInvestorPage('reports')" :class="investorPage === 'reports' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">📄 التقارير المالية</button>
            </aside>

            <main class="lg:col-span-9 space-y-6">

                <!-- ==================== 1. تبويب لوحة المستثمر ==================== -->
                <div v-if="investorPage === 'dashboard'" class="space-y-6">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-900">لوحة المستثمر</h1>
                        <p class="text-sm text-slate-500 mt-1">نظرة عامة على المواقع المرشحة في الزقازيق ومقارنتها بالمحطات العاملة حالياً.</p>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">فرص GIS متاحة</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ gisSites.length }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">متوسط معامل AHP</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ investorStats.avgAhp }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">متوسط الإشعاع الشمسي</div>
                            <div class="text-3xl font-extrabold text-brand mt-2">@{{ investorStats.avgSolar }}</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-2xl p-5">
                            <div class="text-xs text-slate-500">محطات عاملة بالزقازيق</div>
                            <div class="text-3xl font-extrabold text-blue-600 mt-2">@{{ stations.length }}</div>
                        </div>
                    </div>

                    <!-- أعلى 3 فرص استثمارية -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-extrabold text-slate-900">🏆 أعلى 3 مواقع مرشحة حسب تقييم AHP</h2>
                            <button @click="setInvestorPage('opportunities')" class="text-xs font-bold text-brand hover:underline">عرض الكل على الخريطة ←</button>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div v-for="site in gisSites.slice(0, 3)" :key="site.site_id" class="border border-slate-200 rounded-2xl p-4 space-y-2 hover:border-brand transition">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-blue-600 bg-blue-50 px-2.5 py-0.5 rounded-full">ترتيب #@{{ site.coverage_gap_rank }}</span>
                                    <span class="font-bold text-brand">AHP: @{{ site.ahp_suitability_score }}</span>
                                </div>
                                <div class="font-extrabold text-slate-900 text-sm">@{{ site.site_name }}</div>
                                <div class="text-xs text-slate-500">النوع المقترح: <strong>@{{ formatType(site.station_type) }}</strong></div>
                                <div class="text-xs text-amber-700 bg-amber-50 rounded-xl p-2">
                                    أقرب محطة شغالة: <strong>@{{ site.nearest_station_name }}</strong>
                                    <span v-if="site.nearest_station_distance_km !== null"> (@{{ site.nearest_station_distance_km }} كم)</span>
                                </div>
                                <button @click="focusCandidateOnMap(site)" class="w-full text-xs font-bold bg-brand-light text-brand py-2 rounded-xl hover:bg-brand hover:text-white transition">
                                    📍 معاينة الموقع والمسافة على الخريطة
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==================== 2. تبويب الفرص الاستثمارية (GIS + الخريطة) ==================== -->
                <div v-show="investorPage === 'opportunities' || investorPage === 'dashboard'" class="space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-2xl font-extrabold text-slate-900">🗺️ خريطة التحليل المكاني (GIS) وفجوة التغطية</h2>
                            <p class="text-xs text-slate-500">اضغط على أي موقع مرشح لرسم خط المسافة بينه وبين أقرب محطة عاملة في الزقازيق.</p>
                        </div>
                        <div class="flex gap-1.5 bg-white border border-slate-200 p-1 rounded-2xl w-fit">
                            <button v-for="t in ['ALL', 'EV', 'CNG', 'Hybrid']" :key="t"
                                @click="investorFilterType = t; renderInvestorMap()"
                                :class="investorFilterType === t ? 'bg-brand text-white font-bold' : 'text-slate-600 hover:bg-slate-50'"
                                class="px-3 py-1.5 rounded-xl text-xs transition">
                                @{{ t === 'ALL' ? 'الكل (' + gisSites.length + ')' : t }}
                            </button>
                        </div>
                    </div>

                    <!-- الخريطة التفاعلية -->
                    <div class="bg-white border border-slate-200 rounded-3xl p-4 space-y-3 shadow-sm">
                        <div id="investorMap" class="w-full h-96 rounded-2xl z-10"></div>
                        <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600 px-1">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-purple-600 inline-block"></span> موقع مرشح (GIS)</span>
                                <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> محطة شغالة حالياً</span>
                                <span class="flex items-center gap-1.5"><span class="w-5 border-t-2 border-dashed border-rose-500 inline-block"></span> المسافة لأقرب محطة شغالة</span>
                            </div>
                            <div v-if="selectedCandidate" class="font-bold text-rose-700 bg-rose-50 px-3 py-1 rounded-full">
                                @{{ selectedCandidate.site_name }} ← @{{ selectedCandidate.nearest_station_name }} (@{{ selectedCandidate.nearest_station_distance_km ?? '-' }} كم)
                            </div>
                        </div>
                    </div>

                    <!-- كروت الفرص الاستثمارية (تظهر بالكامل في تبويب الفرص الاستثمارية) -->
                    <div v-if="investorPage === 'opportunities'" class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2">
                        <div v-for="site in filteredGisSites" :key="site.site_id"
                            :class="selectedCandidate?.site_id === site.site_id ? 'ring-2 ring-brand border-brand' : 'border-slate-200'"
                            class="bg-white border rounded-3xl p-6 space-y-4 shadow-sm transition">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-blue-600 bg-blue-50 px-3 py-1 rounded-full">ترتيب #@{{ site.coverage_gap_rank }} • @{{ site.station_type }}</span>
                                <span class="text-xs font-bold text-brand">AHP: @{{ site.ahp_suitability_score }}</span>
                            </div>
                            <div>
                                <h3 class="text-lg font-extrabold text-slate-900">@{{ site.site_name }}</h3>
                                <p class="text-xs text-slate-500 mt-0.5">@{{ site.corridor || site.study_area }} • (@{{ Number(site.latitude).toFixed(4) }}, @{{ Number(site.longitude).toFixed(4) }})</p>
                            </div>
                            <div class="bg-slate-50 rounded-2xl p-3 space-y-1.5 text-xs">
                                <div class="flex justify-between">
                                    <span class="text-slate-500">أقرب محطة شغالة:</span>
                                    <strong class="text-slate-900">@{{ site.nearest_station_name }}</strong>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-slate-500">المسافة عن أقرب محطة (فجوة التغطية):</span>
                                    <strong class="text-rose-600">@{{ site.nearest_station_distance_km !== null ? site.nearest_station_distance_km + ' كم' : 'غير متوفر' }}</strong>
                                </div>
                            </div>
                            <div class="bg-brand-light rounded-2xl p-3 flex justify-between text-xs">
                                <span>الإشعاع الشمسي: <strong>@{{ site.solar_score }}</strong></span>
                                <span>ملاءمة الأرض: <strong>@{{ site.land_score ?? '-' }}</strong></span>
                                <span>التحليل: <strong>@{{ (site.analysis_date || '').slice(0, 10) }}</strong></span>
                            </div>
                            <div class="flex gap-2 pt-1">
                                <button @click="focusCandidateOnMap(site)" class="flex-1 bg-slate-900 text-white text-xs font-bold py-2.5 rounded-xl hover:bg-slate-800">
                                    📍 حدد على الخريطة
                                </button>
                                <button @click="toggleSaveInvestment(site.site_id)"
                                    :class="isInvestmentSaved(site.site_id) ? 'bg-amber-100 text-amber-800' : 'bg-brand-light text-brand'"
                                    class="px-4 text-xs font-bold py-2.5 rounded-xl">
                                    @{{ isInvestmentSaved(site.site_id) ? '★ محفوظة' : '☆ حفظ الفرصة' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ==================== 3. تبويب استثماراتي ==================== -->
                <div v-if="investorPage === 'investments'" class="space-y-5">
                    <div>
                        <h1 class="text-3xl font-extrabold text-slate-900">💼 استثماراتي (القائمة المختارة للدراسة)</h1>
                        <p class="text-sm text-slate-500 mt-1">المواقع المرشحة التي قمت بحفظها لمتابعة دراسة الجدوى الميدانية والتراخيص.</p>
                    </div>

                    <div v-if="mySavedSites.length === 0" class="bg-white border border-slate-200 rounded-3xl p-10 text-center space-y-3">
                        <div class="text-4xl">📌</div>
                        <div class="font-bold text-slate-800">لم تقم بحفظ أي فرصة استثمارية بعد</div>
                        <p class="text-xs text-slate-500">انتقل إلى تبويب "الفرص الاستثمارية (GIS)" واضغط على "حفظ الفرصة" لإضافتها هنا.</p>
                        <button @click="setInvestorPage('opportunities')" class="bg-brand text-white text-xs font-bold px-5 py-2.5 rounded-xl">استعراض الفرص الـ 11</button>
                    </div>

                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div v-for="site in mySavedSites" :key="site.site_id" class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold bg-emerald-50 text-emerald-700 px-3 py-1 rounded-full">قيد الدراسة الميدانية • #@{{ site.coverage_gap_rank }}</span>
                                <button @click="toggleSaveInvestment(site.site_id)" class="text-xs text-rose-600 hover:underline">إزالة</button>
                            </div>
                            <div>
                                <h3 class="text-lg font-extrabold text-slate-900">@{{ site.site_name }}</h3>
                                <p class="text-xs text-slate-500">@{{ formatType(site.station_type) }} • @{{ site.corridor }}</p>
                            </div>
                            <div class="grid grid-cols-2 gap-3 text-xs bg-slate-50 p-3 rounded-2xl">
                                <div>معامل AHP: <strong class="text-brand">@{{ site.ahp_suitability_score }} / 5</strong></div>
                                <div>أقرب منافس: <strong>@{{ site.nearest_station_distance_km ?? '-' }} كم</strong></div>
                                <div>تقييم الشمس: <strong>@{{ site.solar_score }}</strong></div>
                                <div>تقييم الأرض: <strong>@{{ site.land_score ?? '-' }}</strong></div>
                            </div>
                            <button @click="focusCandidateOnMap(site)" class="w-full bg-brand text-white text-xs font-bold py-2.5 rounded-xl">عرض الموقع على خريطة GIS</button>
                        </div>
                    </div>
                </div>

                <!-- ==================== 4. تبويب التقارير المالية والجدوى ==================== -->
                <div v-if="investorPage === 'reports'" class="space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h1 class="text-3xl font-extrabold text-slate-900">📄 التقارير المالية ومقارنة المواقع</h1>
                            <p class="text-sm text-slate-500 mt-1">جدول المقارنة الشامل لنتائج نموذج AHP وفجوات التغطية في مدينة الزقازيق.</p>
                        </div>
                        <button @click="exportInvestorCsv" class="bg-brand text-white text-xs font-bold px-4 py-3 rounded-xl hover:opacity-95 w-fit">
                            ⬇️ تصدير التقرير (Excel / CSV)
                        </button>
                    </div>

                    <div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 text-xs text-amber-900">
                        <strong>ملاحظة منهجية:</strong> تقييمات الملاءمة (AHP) تعكس أولوية الموقع بناءً على الإشعاع الشمسي، ملاءمة الأرض، والبعد عن المحطات القائمة. التقديرات المالية الفعلية تُحدد بعد المعاينة الهندسية وعروض الأسعار.
                    </div>

                    <div class="bg-white border border-slate-200 rounded-3xl overflow-hidden shadow-sm">
                        <div class="overflow-x-auto">
                            <table class="w-full text-right text-xs">
                                <thead class="bg-slate-900 text-white">
                                    <tr>
                                        <th class="p-3.5">#</th>
                                        <th class="p-3.5">اسم الموقع المرشح</th>
                                        <th class="p-3.5">النوع</th>
                                        <th class="p-3.5">المحور المروري</th>
                                        <th class="p-3.5">AHP</th>
                                        <th class="p-3.5">الشمس</th>
                                        <th class="p-3.5">الأرض</th>
                                        <th class="p-3.5">أقرب محطة شغالة</th>
                                        <th class="p-3.5">البعد (كم)</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <tr v-for="site in gisSites" :key="site.site_id" class="hover:bg-slate-50">
                                        <td class="p-3.5 font-bold text-brand">#@{{ site.coverage_gap_rank }}</td>
                                        <td class="p-3.5 font-bold text-slate-900">@{{ site.site_name }}</td>
                                        <td class="p-3.5">@{{ site.station_type }}</td>
                                        <td class="p-3.5 text-slate-500">@{{ site.corridor }}</td>
                                        <td class="p-3.5 font-extrabold text-brand">@{{ site.ahp_suitability_score }}</td>
                                        <td class="p-3.5">@{{ site.solar_score }}</td>
                                        <td class="p-3.5">@{{ site.land_score ?? '-' }}</td>
                                        <td class="p-3.5">@{{ site.nearest_station_name }}</td>
                                        <td class="p-3.5 font-bold text-rose-600">@{{ site.nearest_station_distance_km ?? '-' }} كم</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </main>
        </div>

        <!-- ==================== OPERATOR PORTAL VIEWS ==================== -->
<div v-if="portal === 'operator'" class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-8 grid grid-cols-1 lg:grid-cols-12 gap-6"><aside class="lg:col-span-3 bg-white border border-slate-200 rounded-3xl p-4 h-fit space-y-1.5"><div class="px-3 py-2"><div class="font-extrabold text-brand text-base">بوابة مشغّل المحطة</div><div class="text-xs text-slate-400">إدارة المحطات والطابور والتذاكر</div></div><button @click="operatorPage = 'stations'" :class="operatorPage === 'stations' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">محطاتي وتسجيل محطة (@{{ operatorStations.length }})</button><button @click="operatorPage = 'operations'" :class="operatorPage === 'operations' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">الوحدات والخدمات والطابور</button><button @click="operatorPage = 'bookings'" :class="operatorPage === 'bookings' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">حجوزات المحطة (@{{ operatorBookings.length }})</button><button @click="operatorPage = 'feedbacks'" :class="operatorPage === 'feedbacks' ? 'bg-brand-light text-brand font-bold' : 'text-slate-600 hover:bg-slate-50'" class="w-full text-right px-4 py-3 rounded-xl text-sm">الشكاوى والتقييمات (@{{ operatorFeedbacks.length }})</button></aside><main class="lg:col-span-9 space-y-6"><div v-if="operatorStations.length" class="bg-white border border-slate-200 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"><div class="text-sm font-bold text-slate-700">المحطة المحددة للإدارة:</div><select v-model="selectedOperatorStationId" @change="loadOperatorStationBookings()" class="bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm font-bold text-slate-800"><option v-for="st in operatorStations" :key="st.station_id" :value="st.station_id">@{{ st.name }} (@{{ st.verification_status === 'Verified' ? 'معتمدة' : 'قيد المراجعة' }})</option></select></div><div v-if="operatorPage === 'stations'" class="space-y-6"><div class="grid grid-cols-1 md:grid-cols-2 gap-4"><div v-for="st in operatorStations" :key="st.station_id" class="bg-white border border-slate-200 rounded-3xl p-5 space-y-3"><div class="flex items-center justify-between"><span class="text-xs font-bold px-3 py-1 rounded-full" :class="st.verification_status === 'Verified' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">@{{ st.verification_status === 'Verified' ? 'معتمدة' : 'قيد اعتماد الإدارة' }}</span><span class="text-xs font-bold text-slate-500">@{{ formatType(st.station_type) }}</span></div><div class="font-extrabold text-lg text-slate-900">@{{ st.name }}</div><div class="text-xs text-slate-500">@{{ st.address }}</div><div class="flex items-center gap-4 text-xs text-slate-600 pt-2 border-t border-slate-100"><span>الوحدات: <b>@{{ (st.charger_pumps || []).length }}</b></span><span>الخدمات: <b>@{{ (st.services || []).length }}</b></span><span>الطابور: <b>@{{ st.latest_queue_status?.queue_category || 'Empty' }}</b></span></div></div></div><div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><h2 class="text-lg font-extrabold text-slate-900">+ تسجيل محطة جديدة</h2><div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm"><div><label class="block text-xs font-bold text-slate-600 mb-1">اسم المحطة</label><input v-model="newStationForm.name" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /></div><div><label class="block text-xs font-bold text-slate-600 mb-1">نوع المحطة</label><select v-model="newStationForm.station_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"><option value="EV">شحن كهربائي (EV)</option><option value="CNG">غاز طبيعي (CNG)</option><option value="Hybrid">محطة هجينة (Hybrid)</option></select></div><div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-600 mb-1">العنوان</label><input v-model="newStationForm.address" type="text" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /></div><div><label class="block text-xs font-bold text-slate-600 mb-1">خط العرض (Latitude)</label><input v-model.number="newStationForm.latitude" type="number" step="0.0001" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /></div><div><label class="block text-xs font-bold text-slate-600 mb-1">خط الطول (Longitude)</label><input v-model.number="newStationForm.longitude" type="number" step="0.0001" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /></div><div><label class="block text-xs font-bold text-slate-600 mb-1">سعة الطابور</label><input v-model.number="newStationForm.queue_capacity" type="number" min="1" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /></div><div class="flex items-center gap-2 pt-5"><input id="opSupBook" v-model="newStationForm.supports_booking" type="checkbox" class="w-4 h-4" /><label for="opSupBook" class="text-xs font-bold text-slate-700">تفعيل حجز تذاكر الطابور الإلكتروني</label></div></div><button @click="createOperatorStation()" class="bg-brand text-white font-bold text-sm px-6 py-2.5 rounded-xl hover:opacity-95">حفظ وإرسال المحطة</button></div></div><div v-if="operatorPage === 'operations' && selectedOperatorStation" class="space-y-6"><div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><div class="flex items-center justify-between"><h2 class="text-lg font-extrabold text-slate-900">تحديث حالة الطابور المباشر</h2><span class="text-xs bg-slate-100 px-3 py-1 rounded-full font-bold text-slate-700">الحالة الحالية: @{{ selectedOperatorStation.latest_queue_status?.queue_category || 'Empty' }} (@{{ selectedOperatorStation.latest_queue_status?.estimated_wait_mins ?? 0 }} دقيقة)</span></div><div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm"><select v-model="queueUpdateForm.queue_category" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"><option value="Empty">فارغ (Empty)</option><option value="Low">خفيف (Low)</option><option value="Medium">متوسط (Medium)</option><option value="Crowded">مزدحم (Crowded)</option></select><input v-model.number="queueUpdateForm.estimated_wait_mins" type="number" min="0" max="300" placeholder="وقت الانتظار بالدقائق" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /><button @click="submitQueueStatus()" class="bg-brand text-white font-bold rounded-xl px-4 py-2">تحديث الطابور الآن</button></div></div><div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><h2 class="text-lg font-extrabold text-slate-900">وحدات الشحن والطلمبات</h2><div class="grid grid-cols-1 sm:grid-cols-4 gap-2 text-sm"><select v-model="newUnitForm.unit_category" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2"><option value="EV_Charger">EV_Charger</option><option value="CNG_Pump">CNG_Pump</option></select><input v-model="newUnitForm.connector_or_nozzle_type" type="text" placeholder="CCS2 / Type 2 / NGV1" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /><input v-model.number="newUnitForm.power_kw_or_pressure_bar" type="number" min="0" placeholder="kW / bar" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /><button @click="addOperatorUnit()" class="bg-slate-900 text-white font-bold rounded-xl px-4 py-2">+ إضافة وحدة</button></div><div class="divide-y divide-slate-100"><div v-for="u in (selectedOperatorStation.charger_pumps || [])" :key="u.unit_id" class="py-3 flex flex-wrap items-center justify-between gap-2 text-sm"><div><span class="font-bold text-slate-800">@{{ u.connector_or_nozzle_type }}</span> <span class="text-xs text-slate-500 mx-2">@{{ u.unit_category }}</span> <span v-if="u.power_kw_or_pressure_bar" class="text-xs text-brand font-bold">@{{ u.power_kw_or_pressure_bar }}</span></div><select :value="u.availability_status" @change="toggleUnitStatus(u.unit_id, $event.target.value)" class="bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 text-xs font-bold"><option value="Available">متاح (Available)</option><option value="Occupied">مشغول (Occupied)</option><option value="Unavailable">خارج الخدمة (Unavailable)</option></select></div></div></div><div class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><h2 class="text-lg font-extrabold text-slate-900">خدمات ومرافق المحطة</h2><div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-sm"><input v-model="newServiceForm.service_type" type="text" placeholder="اسم الخدمة" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /><input v-model="newServiceForm.details" type="text" placeholder="تفاصيل إضافية" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2" /><button @click="addOperatorService()" class="bg-slate-900 text-white font-bold rounded-xl px-4 py-2">+ إضافة خدمة</button></div><div class="flex flex-wrap gap-2"><button v-for="srv in (selectedOperatorStation.services || [])" :key="srv.service_id" @click="toggleServiceAvailability(srv)" :class="srv.is_available ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200'" class="border px-3 py-1.5 rounded-xl text-xs font-bold">@{{ srv.service_type }} (@{{ srv.is_available ? 'متاح' : 'معطّل' }})</button></div></div></div><div v-if="operatorPage === 'bookings'" class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><h2 class="text-lg font-extrabold text-slate-900">تذاكر الحجز للمحطة المحددة</h2><div v-if="!operatorBookings.length" class="text-sm text-slate-500 py-6 text-center">لا توجد حجوزات مسجلة لهذه المحطة حالياً.</div><div v-else class="divide-y divide-slate-100"><div v-for="bk in operatorBookings" :key="bk.booking_id" class="py-3 flex flex-wrap items-center justify-between gap-3 text-sm"><div><span class="font-extrabold text-brand">@{{ bk.token_code }}</span> <span class="text-slate-700 font-bold mx-2">@{{ bk.user?.full_name || 'سائق' }}</span> <span class="text-xs text-slate-400">@{{ bk.user?.phone }}</span></div><div class="flex items-center gap-2"><span class="text-xs font-bold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">@{{ bk.status }}</span><template v-if="bk.status === 'Confirmed' || bk.status === 'Pending'"><button @click="updateOperatorBooking(bk.booking_id, 'Checked_In')" class="bg-emerald-600 text-white text-xs font-bold px-3 py-1.5 rounded-lg">Check-In</button><button @click="updateOperatorBooking(bk.booking_id, 'No_Show')" class="bg-amber-500 text-white text-xs font-bold px-3 py-1.5 rounded-lg">لم يحضر</button><button @click="updateOperatorBooking(bk.booking_id, 'Cancelled')" class="bg-rose-600 text-white text-xs font-bold px-3 py-1.5 rounded-lg">إلغاء</button></template></div></div></div></div><div v-if="operatorPage === 'feedbacks'" class="bg-white border border-slate-200 rounded-3xl p-6 space-y-4"><h2 class="text-lg font-extrabold text-slate-900">شكاوى وتقييمات السائقين على محطاتك</h2><div v-if="!operatorFeedbacks.length" class="text-sm text-slate-500 py-6 text-center">لا توجد شكاوى أو تقييمات مسجلة حتى الآن.</div><div v-else class="space-y-4"><div v-for="fb in operatorFeedbacks" :key="fb.feedback_id" class="border border-slate-200 rounded-2xl p-4 space-y-2 text-sm"><div class="flex flex-wrap items-center justify-between gap-2"><div class="font-bold text-slate-800">@{{ fb.station?.name }} - <span class="text-slate-500">@{{ fb.user?.full_name }}</span></div><span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-blue-50 text-blue-700">@{{ fb.category }} - @{{ fb.ticket_status }}</span></div><p class="text-slate-700">@{{ fb.comment_text }}</p><div v-for="r in (fb.responses || [])" :key="r.response_id" class="bg-emerald-50 text-emerald-900 text-xs p-2.5 rounded-xl"><b>رد المشغّل:</b> @{{ r.response_text }}</div><div class="flex gap-2 pt-1"><input v-model="operatorReplyText[fb.feedback_id]" type="text" placeholder="اكتب ردك على السائق..." class="flex-1 bg-slate-50 border border-slate-200 rounded-xl px-3 py-1.5 text-xs" /><button @click="respondOperatorFeedback(fb.feedback_id)" class="bg-brand text-white text-xs font-bold px-4 py-1.5 rounded-xl">إرسال الرد</button></div></div></div></div></main></div>

        <!-- ==================== FOOTER (EXACT FIGMA STYLE) ==================== -->
        <footer class="bg-[#094D2B] text-white mt-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-white/10 flex items-center justify-center text-xl">📍</div>
                    <div>
                        <div class="font-extrabold text-lg">Smart Station</div>
                        <div class="text-xs text-emerald-200">طريقك لطاقة أذكى</div>
                    </div>
                </div>
                <div class="flex gap-6 text-sm text-emerald-100">
                    <button @click="goCustomerPage('stations')" class="hover:text-white">استكشف المحطات</button>
                    <button @click="goCustomerPage('ai')" class="hover:text-white">المساعد الذكي</button>
                    <button @click="goCustomerPage('feedback')" class="hover:text-white">التقييمات والبلاغات</button>
                </div>
                <div class="text-xs text-emerald-200 text-left">
                    مشروع تخرج • نحو تنقّل أكثر استدامة في مصر
                </div>
            </div>
        </footer>

        <!-- ==================== FLOATING ROLE SWITCHER (DEMO_MODE=true) / LOGIN BOX ==================== -->
        <div v-if="demoMode" class="fixed bottom-4 left-4 z-40 bg-slate-900/95 text-white p-2.5 rounded-2xl shadow-2xl border border-slate-700 flex flex-wrap items-center gap-1.5 text-xs">
            <span class="px-2 text-slate-400 font-bold">🧪 وضع الاختبار (@{{ currentUser?.role || 'Guest' }}):</span>
            <button @click="quickLogin('driver@smartstation.eg', 'customer')" class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 font-bold">سائق (Driver)</button>
            <button @click="quickLogin('admin@smartstation.eg', 'admin')" class="px-2.5 py-1.5 rounded-xl bg-purple-600 hover:bg-purple-500 font-bold">بوابة الإدارة (Admin)</button>
            <button @click="quickLogin('investor@smartstation.eg', 'investor')" class="px-2.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-500 font-bold">بوابة المستثمر (Investor)</button>
            <button @click="quickLogin('operator@smartstation.eg', 'operator')" class="px-2.5 py-1.5 rounded-xl bg-amber-600 hover:bg-amber-500 font-bold">مشغّل محطة (Operator)</button>
        </div>
        <div v-else class="fixed bottom-4 left-4 z-40 bg-white text-slate-800 p-3 rounded-2xl shadow-2xl border border-slate-200 flex flex-wrap items-center gap-2 text-xs">
            <template v-if="currentUser">
                <span class="font-bold">@{{ currentUser.full_name }} (@{{ currentUser.role }})</span>
                <button @click="logout()" class="px-2.5 py-1.5 rounded-xl bg-slate-800 text-white font-bold">تسجيل الخروج</button>
            </template>
            <template v-else>
                <input v-model="loginForm.email" type="email" placeholder="البريد الإلكتروني" class="border border-slate-300 rounded-lg px-2 py-1.5 w-40" />
                <input v-model="loginForm.password" type="password" placeholder="كلمة المرور" class="border border-slate-300 rounded-lg px-2 py-1.5 w-32" @keyup.enter="login()" />
                <button @click="login()" class="px-2.5 py-1.5 rounded-xl bg-brand text-white font-bold">دخول</button>
            </template>
        </div>

    </div>

    <script>
        const {
            createApp
        } = Vue;

        createApp({
            data() {
                return {
                    portal: 'customer',
                    customerPage: 'home',
                    adminPage: 'dashboard',
                                        investorPage: 'dashboard',
                    operatorPage: 'stations',
                    operatorStations: [],
                    selectedOperatorStationId: '',
                    operatorBookings: [],
                    operatorFeedbacks: [],
                    operatorReplyText: {},
                    newStationForm: { name: '', station_type: 'EV', address: '', latitude: 30.5877, longitude: 31.5020, supports_booking: true, queue_capacity: 10 },
                    newUnitForm: { unit_category: 'EV_Charger', connector_or_nozzle_type: 'CCS2', power_kw_or_pressure_bar: 120 },
                    newServiceForm: { service_type: 'كافيه واستراحة', details: '' },
                    queueUpdateForm: { queue_category: 'Low', estimated_wait_mins: 5 },
                    investorFilterType: 'ALL',
                    selectedCandidate: null,
                    savedInvestments: JSON.parse(localStorage.getItem('ss_investor_saved') || '[]'),
                    demoMode: window.SS_DEMO === true,
                    loginForm: { email: '', password: '' },
                    token: localStorage.getItem('ss_token') || '',
                    currentUser: JSON.parse(localStorage.getItem('ss_user') || 'null'),
                    userLat: 30.5850,
                    userLng: 31.5050,
                    stations: [],
                    selectedStation: null,
                    bookingStation: null,
                    confirmedBooking: null,
                    gisSites: [],
                    analytics: null,
                    adminStations: [],
                    adminUsers: [],
                    adminFeedbacks: [],
                    adminBookings: [],
                    filters: {
                        type: '',
                        radius: 50,
                        search: ''
                    },
                    bookingForm: {
                        station_id: '',
                        name: 'إبراهيم عبد الوهاب',
                        phone: '01000000003',
                        plate: 'س ب ج 1234',
                        booking_mode: 'queue_token'
                    },
                    feedbackForm: {
                        station_id: '',
                        rating: 5,
                        rating_comment: '',
                        issue_type: 'ازدحام شديد',
                        report_comment: ''
                    },
                    issueTypes: ['المحطة مغلقة', 'ازدحام شديد', 'عطل في الخدمة', 'مشكلة في شحن السيارة', 'معلومات غير صحيحة', 'مشكلة أخرى'],
                    aiInput: '',
                    aiMessages: [{
                        from: 'ai',
                        text: 'أهلاً بيك في مساعد سمارت ستيشن! اسألني عن أقرب محطة غاز أو شحن كهربائي أو أقل وقت انتظار.'
                    }],
                    toast: {
                        show: false,
                        message: '',
                        type: 'success'
                    },
                    maps: {}
                };
            },
                        computed: {
                selectedOperatorStation() {
                    return this.operatorStations.find(s => s.station_id === this.selectedOperatorStationId) || this.operatorStations[0] || null;
                },
                filteredGisSites() {
                    if (this.investorFilterType === 'ALL') return this.gisSites;
                    return this.gisSites.filter(s => s.station_type === this.investorFilterType);
                },
                mySavedSites() {
                    return this.gisSites.filter(s => this.savedInvestments.includes(s.site_id));
                },
                investorStats() {
                    if (!this.gisSites.length) return {
                        avgAhp: '0',
                        avgSolar: '0'
                    };
                    const sumAhp = this.gisSites.reduce((a, b) => a + Number(b.ahp_suitability_score || 0), 0);
                    const sumSol = this.gisSites.reduce((a, b) => a + Number(b.solar_score || 0), 0);
                    return {
                        avgAhp: (sumAhp / this.gisSites.length).toFixed(3),
                        avgSolar: (sumSol / this.gisSites.length).toFixed(2)
                    };
                }
            },
            mounted() {
                this.loadStations().then(() => {
                    if (this.stations.length) {
                        this.selectedStation = this.stations[0];
                        this.bookingStation = this.stations[0];
                        this.bookingForm.station_id = this.stations[0].station_id;
                        this.feedbackForm.station_id = this.stations[0].station_id;
                    }
                    this.renderMap('homeMap');
                });
            },
            methods: {
                notify(message, type = 'success') {
                    this.toast = {
                        show: true,
                        message,
                        type
                    };
                    setTimeout(() => {
                        this.toast.show = false;
                    }, 3500);
                },
                async api(url, options = {}) {
                    const headers = {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        ...(this.token ? {
                            'Authorization': `Bearer ${this.token}`
                        } : {})
                    };
                    const res = await fetch(`/api/v1${url}`, {
                        ...options,
                        headers
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.notify(json.message || 'حدث خطأ في الطلب', 'error');
                        throw new Error(json.message);
                    }
                    return json;
                },
                async quickLogin(email, targetPortal) {
                    // Demo only: the server refuses (404) unless DEMO_MODE=true
                    const res = await this.api('/auth/demo-login', {
                        method: 'POST',
                        body: JSON.stringify({ email })
                    });
                    this.setSession(res.data);
                    this.notify(`تم تسجيل الدخول كـ ${this.currentUser.full_name}`);
                    this.switchPortal(targetPortal);
                },
                setSession(data) {
                    this.token = data.token;
                    this.currentUser = data.user;
                    localStorage.setItem('ss_token', this.token);
                    localStorage.setItem('ss_user', JSON.stringify(this.currentUser));
                },
                async login() {
                    const res = await this.api('/auth/login', {
                        method: 'POST',
                        body: JSON.stringify(this.loginForm)
                    });
                    this.setSession(res.data);
                    this.loginForm.password = '';
                    this.notify(`أهلاً ${this.currentUser.full_name}`);
                    const role = this.currentUser.role;
                    this.switchPortal(role === 'System_Admin' ? 'admin' : (role === 'Investor' ? 'investor' : (role === 'Station_Operator' ? 'operator' : 'customer')));
                },
                async logout() {
                    try { await this.api('/auth/logout', { method: 'POST' }); } catch (e) { /* token may already be expired */ }
                    this.token = '';
                    this.currentUser = null;
                    localStorage.removeItem('ss_token');
                    localStorage.removeItem('ss_user');
                    this.switchPortal('customer');
                },
                // Returns true when a user is logged in. In demo mode it logs in the demo account automatically;
                // otherwise it asks the user to log in.
                async ensureLogin(email, targetPortal) {
                    if (this.demoMode) {
                        await this.quickLogin(email, targetPortal);
                        return true;
                    }
                    this.notify('من فضلك سجّل الدخول أولاً', 'error');
                    return false;
                },
                async switchPortal(target) {
                    this.portal = target;
                    if (target === 'admin') {
                        await this.loadAdminData();
                    } else if (target === 'investor') {
                        await this.loadInvestorData();
                    } else if (target === 'operator') {
                        await this.loadOperatorData();
                    } else {
                        this.$nextTick(() => this.renderMap(this.customerPage === 'home' ? 'homeMap' : 'fullMap'));
                    }
                },
                goCustomerPage(page) {
                    this.customerPage = page;
                    if (page === 'home') this.$nextTick(() => this.renderMap('homeMap'));
                    if (page === 'map' || page === 'stations') this.$nextTick(() => this.renderMap('fullMap'));
                },
                async loadStations() {
                    const params = new URLSearchParams({
                        lat: this.userLat,
                        lng: this.userLng,
                        radius: this.filters.radius
                    });
                    if (this.filters.type) params.append('type', this.filters.type);
                    if (this.filters.search) params.append('search', this.filters.search);

                    const res = await this.api(`/stations?${params.toString()}`);
                    this.stations = res.data;
                    if (this.customerPage === 'home') this.$nextTick(() => this.renderMap('homeMap'));
                    if (this.customerPage === 'map' || this.customerPage === 'stations') this.$nextTick(() => this.renderMap('fullMap'));
                },
                renderMap(containerId) {
                    const el = document.getElementById(containerId);
                    if (!el) return;
                    if (this.maps[containerId]) {
                        this.maps[containerId].remove();
                    }
                    const map = L.map(containerId).setView([this.userLat, this.userLng], 13);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);

                    L.marker([this.userLat, this.userLng]).addTo(map).bindPopup('📍 موقعك الحالي (الزقازيق)');

                    this.stations.forEach(st => {
                        if (st.latitude && st.longitude) {
                            const color = st.station_type === 'EV' ? '#2563EB' : (st.station_type === 'Hybrid' ? '#D97706' : '#0E663A');
                            L.circleMarker([st.latitude, st.longitude], {
                                radius: 10,
                                fillColor: color,
                                color: '#fff',
                                weight: 2,
                                fillOpacity: 0.95
                            }).addTo(map).bindPopup(`<b>${st.name}</b><br>${this.formatType(st.station_type)} • انتظار: ${st.latest_queue_status?.estimated_wait_mins ?? 0} دقائق`);
                        }
                    });

                    map.on('click', (e) => {
                        this.userLat = Number(e.latlng.lat.toFixed(5));
                        this.userLng = Number(e.latlng.lng.toFixed(5));
                        this.loadStations();
                    });

                    this.maps[containerId] = map;
                },
                async openStationDetails(stationId) {
                    const res = await this.api(`/stations/${stationId}`);
                    this.selectedStation = res.data;
                    this.customerPage = 'details';
                },
                openReservation(st) {
                    this.bookingStation = st || this.stations[0];
                    this.bookingForm.station_id = this.bookingStation?.station_id || '';
                    this.confirmedBooking = null;
                    this.customerPage = 'reservation';
                },
                async submitBooking() {
                    if (!this.token) {
                        if (!await this.ensureLogin('driver@smartstation.eg', 'customer')) return;
                        this.customerPage = 'reservation';
                    }
                    const res = await this.api('/bookings', {
                        method: 'POST',
                        body: JSON.stringify({
                            station_id: this.bookingForm.station_id,
                            booking_mode: this.bookingForm.booking_mode
                        })
                    });
                    this.confirmedBooking = res.data;
                    this.notify('تم إصدار تذكرة الحجز وحفظها في الداتابيز!');
                },
                async submitFeedback(category) {
                    if (!this.token) {
                        if (!await this.ensureLogin('driver@smartstation.eg', 'customer')) return;
                        this.customerPage = 'feedback';
                    }
                    const comment = category === 'Rating' ?
                        this.feedbackForm.rating_comment || 'تجربة ممتازة وخدمة سريعة' :
                        `[${this.feedbackForm.issue_type}] ${this.feedbackForm.report_comment}`;

                    await this.api('/feedbacks', {
                        method: 'POST',
                        body: JSON.stringify({
                            station_id: this.feedbackForm.station_id,
                            category,
                            rating: category === 'Rating' ? this.feedbackForm.rating : null,
                            comment_text: comment
                        })
                    });
                    this.notify(category === 'Rating' ? 'تم إرسال تقييمك بنجاح!' : 'تم تسجيل البلاغ وإرساله للإدارة!');
                },
                askAi(question) {
                    if (!question.trim()) return;
                    this.aiMessages.push({
                        from: 'user',
                        text: question
                    });
                    this.aiInput = '';

                    let filtered = [...this.stations];
                    if (question.includes('غاز')) filtered = filtered.filter(s => s.station_type !== 'EV');
                    if (question.includes('كهرب')) filtered = filtered.filter(s => s.station_type !== 'CNG');

                    filtered.sort((a, b) => (a.latest_queue_status?.estimated_wait_mins ?? 0) - (b.latest_queue_status?.estimated_wait_mins ?? 0));
                    const best = filtered[0] || this.stations[0];

                    if (best) {
                        this.aiMessages.push({
                            from: 'ai',
                            text: `لقيت لك أنسب محطة: "${best.name}" على بُعد ${best.distance_km ?? '0.5'} كم، ووقت الانتظار المتوقع فيها ${best.latest_queue_status?.estimated_wait_mins ?? 0} دقائق فقط.`,
                            station: best
                        });
                    }
                },
                async loadAdminData() {
                    if (!this.token || this.currentUser?.role !== 'System_Admin') {
                        await this.ensureLogin('admin@smartstation.eg', 'admin');
                        return;
                    }
                    const [an, st, us, fb, bk] = await Promise.all([
                        this.api('/analytics/summary'),
                        this.api('/admin/stations'),
                        this.api('/admin/users'),
                        this.api('/operator/feedbacks'),
                        this.api('/admin/bookings')
                    ]);
                    this.analytics = an.data;
                    this.adminStations = st.data;
                    this.adminUsers = us.data;
                    this.adminFeedbacks = fb.data;
                    this.adminBookings = bk.data;
                },
                async verifyStationAdmin(stationId, status) {
                    await this.api(`/admin/stations/${stationId}/verify`, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            verification_status: status
                        })
                    });
                    this.notify('تم تحديث حالة المحطة بنجاح');
                    this.loadAdminData();
                    this.loadStations();
                },
                async toggleUserStatus(user) {
                    const next = user.account_status === 'Active' ? 'Suspended' : 'Active';
                    await this.api(`/admin/users/${user.user_id}/status`, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            account_status: next
                        })
                    });
                    this.notify('تم تحديث حالة المستخدم');
                    this.loadAdminData();
                },
                async resolveFeedback(feedbackId) {
                    await this.api(`/feedbacks/${feedbackId}/respond`, {
                        method: 'POST',
                        body: JSON.stringify({
                            response_text: 'تمت مراجعة البلاغ وحل المشكلة من قبل الإدارة.',
                            ticket_status: 'Resolved'
                        })
                    });
                    this.notify('تم الرد على البلاغ وإغلاقه');
                    this.loadAdminData();
                },
                async updateBookingAdmin(bookingId, status) {
                    await this.api(`/bookings/${bookingId}/status`, {
                        method: 'PATCH',
                        body: JSON.stringify({
                            status
                        })
                    });
                    this.notify('تم تسجيل دخول السيارة (Check-In)');
                    this.loadAdminData();
                },
                async loadInvestorData() {
                    if (!this.token || !['Investor', 'System_Admin'].includes(this.currentUser?.role)) {
                        await this.ensureLogin('investor@smartstation.eg', 'investor');
                        return;
                    }
                    if (!this.stations || this.stations.length === 0) {
                        await this.loadStations();
                    }
                    try {
                        const [an, res] = await Promise.all([
                            this.api('/analytics/summary').catch(() => ({
                                data: null
                            })),
                            fetch('/api/v1/investor/candidate-sites')
                        ]);
                        if (an?.data) this.analytics = an.data;
                        const geoRes = await res.json();
                        this.gisSites = (geoRes.features || []).map(f => ({
                            ...f.properties,
                            latitude: f.geometry.coordinates[1],
                            longitude: f.geometry.coordinates[0],
                            solar_irradiance: f.properties.solar_score,
                            study_area: 'Zagazig, Sharqia, Egypt'
                        }));
                        this.$nextTick(() => this.renderInvestorMap());
                    } catch (err) {
                        this.notify('تعذر تحميل مواقع GIS المرشحة', 'error');
                    }
                },
                setInvestorPage(page) {
                    this.investorPage = page;
                    if (page === 'dashboard' || page === 'opportunities') {
                        this.$nextTick(() => this.renderInvestorMap());
                    }
                },
                renderInvestorMap() {
                    const el = document.getElementById('investorMap');
                    if (!el) return;
                    if (this.maps['investorMap']) {
                        this.maps['investorMap'].remove();
                    }

                    const map = L.map('investorMap').setView([30.5833, 31.5020], 12);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);

                    // 1. المحطات الشغالة حالياً (أخضر)
                    (this.stations || []).forEach(st => {
                        if (st.latitude && st.longitude) {
                            L.circleMarker([st.latitude, st.longitude], {
                                radius: 8,
                                fillColor: '#059669',
                                color: '#fff',
                                weight: 2,
                                fillOpacity: 0.9
                            }).addTo(map).bindPopup(`<b>🟢 محطة شغالة: ${st.name}</b><br>النوع: ${this.formatType(st.station_type)}`);
                        }
                    });

                    // 2. المواقع المرشحة من GIS (بنفسجي)
                    const list = this.investorFilterType === 'ALL' ?
                        this.gisSites :
                        this.gisSites.filter(s => s.station_type === this.investorFilterType);

                    list.forEach(site => {
                        const isSelected = this.selectedCandidate?.site_id === site.site_id;
                        const marker = L.circleMarker([site.latitude, site.longitude], {
                            radius: isSelected ? 13 : 10,
                            fillColor: isSelected ? '#E11D48' : '#7C3AED',
                            color: '#fff',
                            weight: 2.5,
                            fillOpacity: 0.95
                        }).addTo(map);

                        marker.bindPopup(`
                            <div style="direction:rtl;text-align:right;font-family:sans-serif">
                                <b>🟣 موقع مرشح (#${site.coverage_gap_rank}): ${site.site_name}</b><br>
                                النوع المقترح: <b>${site.station_type}</b> | AHP: <b>${site.ahp_suitability_score}</b><br>
                                أقرب محطة شغالة: <b>${site.nearest_station_name}</b>
                                ${site.nearest_station_distance_km !== null ? `(${site.nearest_station_distance_km} كم)` : ''}
                            </div>
                        `);

                        marker.on('click', () => {
                            this.selectedCandidate = site;
                            this.renderInvestorMap();
                        });

                        if (isSelected) {
                            marker.openPopup();
                            if (site.nearest_station_coords) {
                                const lineCoords = [
                                    [site.latitude, site.longitude],
                                    [site.nearest_station_coords[1], site.nearest_station_coords[0]]
                                ];
                                L.polyline(lineCoords, {
                                    color: '#E11D48',
                                    weight: 3,
                                    dashArray: '6, 6'
                                }).addTo(map);
                                map.fitBounds(lineCoords, {
                                    padding: [55, 55],
                                    maxZoom: 14
                                });
                            } else {
                                map.setView([site.latitude, site.longitude], 14);
                            }
                        }
                    });

                    setTimeout(() => map.invalidateSize(), 150);
                    this.maps['investorMap'] = map;
                },
                focusCandidateOnMap(site) {
                    this.selectedCandidate = site;
                    this.investorPage = 'opportunities';
                    this.$nextTick(() => this.renderInvestorMap());
                },
                toggleSaveInvestment(siteId) {
                    const idx = this.savedInvestments.indexOf(siteId);
                    if (idx >= 0) this.savedInvestments.splice(idx, 1);
                    else this.savedInvestments.push(siteId);
                    localStorage.setItem('ss_investor_saved', JSON.stringify(this.savedInvestments));
                },
                isInvestmentSaved(siteId) {
                    return this.savedInvestments.includes(siteId);
                },
                                async loadOperatorData() {
                    if (!this.token || !['Station_Operator', 'System_Admin'].includes(this.currentUser?.role)) {
                        await this.ensureLogin('operator@smartstation.eg', 'operator');
                        return;
                    }
                    const [stRes, fbRes] = await Promise.all([
                        this.api('/operator/stations'),
                        this.api('/operator/feedbacks')
                    ]);
                    this.operatorStations = stRes.data || [];
                    this.operatorFeedbacks = fbRes.data || [];
                    if (!this.selectedOperatorStationId && this.operatorStations.length) {
                        this.selectedOperatorStationId = this.operatorStations[0].station_id;
                    }
                    await this.loadOperatorStationBookings();
                },
                async loadOperatorStationBookings() {
                    if (!this.selectedOperatorStationId) return;
                    const res = await this.api(`/operator/stations/${this.selectedOperatorStationId}/bookings`);
                    this.operatorBookings = Array.isArray(res.data) ? res.data : (res.data?.data || []);
                },
                async createOperatorStation() {
                    await this.api('/stations', { method: 'POST', body: JSON.stringify(this.newStationForm) });
                    this.notify('تم تسجيل المحطة وإرسالها لاعتماد الإدارة!');
                    this.newStationForm.name = '';
                    this.newStationForm.address = '';
                    await this.loadOperatorData();
                },
                async submitQueueStatus() {
                    if (!this.selectedOperatorStationId) return;
                    await this.api(`/stations/${this.selectedOperatorStationId}/queue-status`, {
                        method: 'POST',
                        body: JSON.stringify(this.queueUpdateForm)
                    });
                    this.notify('تم تحديث حالة الطابور بنجاح');
                    await this.loadOperatorData();
                },
                async addOperatorUnit() {
                    if (!this.selectedOperatorStationId) return;
                    await this.api(`/stations/${this.selectedOperatorStationId}/units`, {
                        method: 'POST',
                        body: JSON.stringify(this.newUnitForm)
                    });
                    this.notify('تمت إضافة الوحدة بنجاح');
                    await this.loadOperatorData();
                },
                async toggleUnitStatus(unitId, status) {
                    await this.api(`/units/${unitId}/status`, {
                        method: 'PATCH',
                        body: JSON.stringify({ availability_status: status })
                    });
                    this.notify('تم تحديث حالة الوحدة');
                    await this.loadOperatorData();
                },
                async addOperatorService() {
                    if (!this.selectedOperatorStationId || !this.newServiceForm.service_type) return;
                    await this.api(`/stations/${this.selectedOperatorStationId}/services`, {
                        method: 'POST',
                        body: JSON.stringify(this.newServiceForm)
                    });
                    this.notify('تمت إضافة الخدمة للمحطة');
                    this.newServiceForm.details = '';
                    await this.loadOperatorData();
                },
                async toggleServiceAvailability(srv) {
                    await this.api(`/services/${srv.service_id}`, {
                        method: 'PATCH',
                        body: JSON.stringify({ is_available: !srv.is_available })
                    });
                    this.notify('تم تحديث حالة الخدمة');
                    await this.loadOperatorData();
                },
                async updateOperatorBooking(bookingId, status) {
                    await this.api(`/bookings/${bookingId}/status`, {
                        method: 'PATCH',
                        body: JSON.stringify({ status })
                    });
                    this.notify(`تم تحديث حالة الحجز إلى ${status}`);
                    await this.loadOperatorStationBookings();
                },
                async respondOperatorFeedback(feedbackId) {
                    const text = this.operatorReplyText[feedbackId];
                    if (!text) return;
                    await this.api(`/feedbacks/${feedbackId}/respond`, {
                        method: 'POST',
                        body: JSON.stringify({ response_text: text, ticket_status: 'Resolved' })
                    });
                    this.operatorReplyText[feedbackId] = '';
                    this.notify('تم إرسال الرد وإغلاق الشكوى');
                    await this.loadOperatorData();
                },
                exportInvestorCsv() {
                    const headers = ['Rank', 'Site Name', 'Type', 'Corridor', 'AHP Score', 'Solar Score', 'Land Score', 'Nearest Operating Station', 'Distance (km)'];
                    const rows = this.gisSites.map(s => [
                        s.coverage_gap_rank,
                        `"${s.site_name}"`,
                        s.station_type,
                        `"${s.corridor || ''}"`,
                        s.ahp_suitability_score,
                        s.solar_score,
                        s.land_score ?? '',
                        `"${s.nearest_station_name || ''}"`,
                        s.nearest_station_distance_km ?? ''
                    ].join(','));
                    const blob = new Blob(['\uFEFF' + [headers.join(','), ...rows].join('\n')], {
                        type: 'text/csv;charset=utf-8;'
                    });
                    const link = document.createElement('a');
                    link.href = URL.createObjectURL(blob);
                    link.download = 'Zagazig_GIS_Investor_Report.csv';
                    link.click();
                },
                formatType(t) {
                    return t === 'EV' ? 'شحن كهربائي' : (t === 'CNG' ? 'غاز طبيعي' : 'محطة هجينة');
                },
                crowdBadge(cat) {
                    if (cat === 'Crowded') return {
                        label: 'ازدحام مرتفع',
                        cls: 'bg-rose-100 text-rose-700'
                    };
                    if (cat === 'Medium') return {
                        label: 'ازدحام متوسط',
                        cls: 'bg-amber-100 text-amber-700'
                    };
                    return {
                        label: 'ازدحام منخفض',
                        cls: 'bg-emerald-100 text-emerald-700'
                    };
                }
            }
        }).mount('#app');
    </script>
</body>

</html>