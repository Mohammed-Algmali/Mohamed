
@extends('layouts.workspace')

@section('workspace-content')

@php
    $approvedProfile = $approvedProfile ?? [];

    $getSection = function (string $key) use ($approvedProfile): array {
        $section = data_get($approvedProfile, $key, []);

        return is_array($section) && isset($section['data']) && is_array($section['data'])
            ? $section['data']
            : [];
    };

    $formatValue = function ($value): string {
        if (is_array($value)) {
            return implode('، ', array_filter(array_map(
                fn ($item) => is_scalar($item) ? trim((string) $item) : '',
                $value
            )));
        }

        return is_scalar($value) ? trim((string) $value) : '';
    };

    $sections = [
        'basic_info' => $getSection('basic_info'),
        'vision_mission_values' => $getSection('vision_mission_values'),
        'visual_identity' => $getSection('visual_identity'),
        'personality' => $getSection('personality'),
        'communication' => $getSection('communication'),
        'positioning' => $getSection('positioning'),
        'goals' => $getSection('goals'),
    ];

    $hasApprovedData = collect($sections)
        ->contains(fn ($section) => !empty($section));

    $brandCreativeIdentity = [
        'name' => $sections['basic_info']['name'] ?? '',
        'primaryColor' => $sections['visual_identity']['primary_color'] ?? '',
        'secondaryColor' => $sections['visual_identity']['secondary_color'] ?? '',
        'accentColor' => $sections['visual_identity']['accent_color'] ?? '',
        'fontFamily' => $sections['visual_identity']['fonts'] ?? 'Tajawal',
    ];

    $summaryGroups = [
        [
            'title' => 'التعريف بالعلامة',
            'icon' => 'fa-id-card',
            'section' => 'basic_info',
            'fields' => [
                'name' => 'اسم العلامة',
                'international_name' => 'الاسم الدولي',
                'industry' => 'مجال النشاط',
                'geo_scope' => 'النطاق الجغرافي',
                'business_description' => 'وصف النشاط',
                'additional_information' => 'معلومات إضافية',
            ],
        ],
        [
            'title' => 'المنتجات والخدمات',
            'icon' => 'fa-box-open',
            'section' => 'basic_info',
            'fields' => [
                'products' => 'المنتجات',
                'services' => 'الخدمات',
            ],
        ],
    ];

    $brandGroups = [
        [
            'title' => 'الرؤية والرسالة والقيم',
            'icon' => 'fa-heart',
            'section' => 'vision_mission_values',
            'fields' => [
                'vision' => 'الرؤية',
                'mission' => 'الرسالة',
                'values' => 'القيم',
            ],
        ],
        [
            'title' => 'الهوية البصرية',
            'icon' => 'fa-palette',
            'section' => 'visual_identity',
            'fields' => [
                'tagline' => 'الشعار اللفظي',
                'fonts' => 'الخطوط',
                'primary_color' => 'اللون الأساسي',
                'secondary_color' => 'اللون الثانوي',
                'accent_color' => 'اللون المساعد',
                'visual_description' => 'وصف الهوية البصرية',
            ],
        ],
        [
            'title' => 'شخصية العلامة',
            'icon' => 'fa-fingerprint',
            'section' => 'personality',
            'fields' => [
                'personality_description' => 'وصف الشخصية',
                'personality_traits' => 'سمات الشخصية',
                'desired_perception' => 'الانطباع المرغوب',
            ],
        ],
        [
            'title' => 'نبرة التواصل',
            'icon' => 'fa-comments',
            'section' => 'communication',
            'fields' => [
                'tone_description' => 'وصف النبرة',
                'language' => 'اللغة',
                'dialect' => 'اللهجة',
                'writing_style' => 'أسلوب الكتابة',
                'preferred_expressions' => 'التعبيرات المفضلة',
                'avoided_expressions' => 'التعبيرات التي ينبغي تجنبها',
            ],
        ],
        [
            'title' => 'التموضع والميزة التنافسية',
            'icon' => 'fa-bullseye',
            'section' => 'positioning',
            'fields' => [
                'competitive_advantage' => 'الميزة التنافسية',
                'value_proposition' => 'القيمة المقدمة',
                'reasons_to_choose' => 'أسباب اختيار العلامة',
                'competitor_context' => 'السياق التنافسي',
            ],
        ],
    ];

    $goalGroups = [
        [
            'title' => 'الأهداف والأولويات',
            'icon' => 'fa-flag-checkered',
            'section' => 'goals',
            'fields' => [
                'business_goals' => 'الأهداف التجارية',
                'marketing_goals' => 'الأهداف التسويقية',
                'current_priorities' => 'الأولويات الحالية',
                'goals_timeframe' => 'الإطار الزمني',
            ],
        ],
    ];

    $tabs = [
        ['id' => 'summary', 'icon' => 'fa-building', 'label' => 'ملخص العلامة'],
        ['id' => 'brand-analysis', 'icon' => 'fa-fingerprint', 'label' => 'تحليل العلامة'],
        ['id' => 'audience', 'icon' => 'fa-users', 'label' => 'الجمهور والعملاء'],
        ['id' => 'marketing-analysis', 'icon' => 'fa-chart-pie', 'label' => 'التحليل التسويقي'],
        ['id' => 'direction', 'icon' => 'fa-compass', 'label' => 'التوجه التسويقي'],
        ['id' => 'creative', 'icon' => 'fa-wand-magic-sparkles', 'label' => 'نماذج إبداعية'],
    ];
@endphp

<div dir="rtl" class="space-y-6 pb-12">

    {{-- Page Header --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-xs font-medium text-slate-400 mb-2">
                <i class="fas fa-layer-group" aria-hidden="true"></i>
                <span>مساحة العمل</span>
                <i class="fas fa-chevron-left text-[10px]" aria-hidden="true"></i>
                <span class="text-blue-600 font-semibold">تقرير العلامة التجارية</span>
            </div>

            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                تقرير العلامة التجارية
            </h1>

            <p class="text-sm text-slate-500 mt-1">
                قراءة تحليلية متكاملة للعلامة التجارية، مبنية على معلوماتها المعتمدة بدقة واحترافية.
            </p>
        </div>

        <div>
            @if($hasApprovedData)
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-100">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                    توجد معلومات معتمدة
                </span>
            @else
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-50 text-amber-700 text-xs font-bold border border-amber-100">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                    <i class="fas fa-clock" aria-hidden="true"></i>
                    بانتظار اعتماد معلومات العلامة
                </span>
            @endif
        </div>
    </div>

    {{-- Hero Banner --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#0A1E46] via-[#112d62] to-[#1a448c] p-7 md:p-10 text-white shadow-xl">
        <div class="absolute -left-12 -bottom-16 w-72 h-72 rounded-full bg-white/5 blur-2xl pointer-events-none"></div>
        <div class="absolute right-10 -top-10 w-48 h-48 rounded-full bg-blue-400/10 blur-xl pointer-events-none"></div>

        <div class="relative max-w-3xl">
            <span class="inline-block px-3 py-1 rounded-lg bg-blue-500/20 border border-blue-400/30 text-blue-200 text-[11px] font-bold tracking-wider uppercase mb-3">
                MISBAR · BRAND INTELLIGENCE
            </span>

            <h2 class="text-2xl md:text-3xl font-black tracking-tight leading-tight">
                صورة أوضح لعلامتك التجارية، وقرارات تسويقية أكثر اتساقًا.
            </h2>

            <p class="text-sm md:text-base text-blue-100/90 leading-relaxed mt-3">
                يجمع هذا التقرير معلومات العلامة التجارية المعتمدة، ويحولها إلى قراءة تحليلية وتوجهات تسويقية وتوصيات إبداعية تساعد على فهم العمق الاستراتيجي للعلامة وتطوير حضورها في السوق.
            </p>

            <div class="flex flex-wrap gap-2.5 mt-6 text-xs font-medium">
                <span class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                    <i class="fas fa-check-circle text-blue-300" aria-hidden="true"></i>
                    معلومات معتمدة
                </span>
                <span class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                    <i class="fas fa-chart-line text-blue-300" aria-hidden="true"></i>
                    تحليل استشاري
                </span>
                <span class="bg-white/10 border border-white/15 rounded-xl px-3.5 py-2 flex items-center gap-1.5">
                    <i class="fas fa-lightbulb text-blue-300" aria-hidden="true"></i>
                    توصيات مقترحة
                </span>
            </div>
        </div>
    </section>

    {{-- Automatic Analysis Status --}}
    <section
        id="brandReportStatus"
        class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm"
        aria-live="polite"
        data-has-approved-data="{{ $hasApprovedData ? '1' : '0' }}"
    >
        <div id="brandReportLoading" class="flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                <i class="fas fa-spinner fa-spin text-xl" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="font-bold text-slate-800 text-sm">جارٍ إعداد تقرير العلامة التجارية</h3>
                <p class="text-xs text-slate-500 mt-1">
                    يجري تحليل المعلومات المعتمدة وإعداد الأقسام الستة. قد تستغرق العملية بعض الوقت.
                </p>
            </div>
        </div>

        <div id="brandReportSuccess" class="hidden flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                <i class="fas fa-check-circle text-xl" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="font-bold text-emerald-700 text-sm">اكتمل تحليل التقرير</h3>
                <p class="text-xs text-slate-500 mt-1">
                    أصبحت نتائج الأقسام الستة متاحة داخل التبويبات.
                </p>
            </div>
        </div>

        <div id="brandReportError" class="hidden">
            <div class="flex items-start gap-4">
                <div class="w-11 h-11 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <i class="fas fa-exclamation-triangle text-xl" aria-hidden="true"></i>
                </div>
                <div class="flex-1">
                    <h3 class="font-bold text-red-700 text-sm">تعذر إعداد التقرير</h3>
                    <p id="brandReportErrorMessage" class="text-xs text-slate-600 mt-1">
                        حدث خطأ أثناء التحليل.
                    </p>
                    <button
                        type="button"
                        id="brandReportRetry"
                        class="mt-3 px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition"
                    >
                        <i class="fas fa-redo ml-1" aria-hidden="true"></i>
                        إعادة المحاولة
                    </button>
                </div>
            </div>
        </div>

        <div id="brandReportNoData" class="hidden flex items-center gap-4">
            <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fas fa-info-circle text-xl" aria-hidden="true"></i>
            </div>
            <div>
                <h3 class="font-bold text-amber-700 text-sm">لا توجد بيانات معتمدة كافية</h3>
                <p class="text-xs text-slate-500 mt-1">
                    اعتمد بيانات العلامة التجارية أولًا حتى يمكن إعداد التقرير.
                </p>
            </div>
        </div>
    </section>

    {{-- Main Report --}}
    <section class="bg-white border border-slate-200/80 rounded-3xl shadow-sm overflow-hidden">

        {{-- Tabs Navigation --}}
        <div class="border-b border-slate-100 px-4 md:px-8 pt-4 bg-slate-50/50">
            <div
                class="flex gap-2.5 overflow-x-auto pb-3 report-tabs-scroll no-scrollbar"
                id="brandReportTabs"
                role="tablist"
                aria-label="أقسام تقرير العلامة التجارية"
                aria-orientation="horizontal"
            >
                @foreach($tabs as $index => $tab)
                    <button
                        type="button"
                        id="tab-{{ $tab['id'] }}"
                        class="report-tab {{ $index === 0 ? 'active' : '' }}"
                        role="tab"
                        data-tab="{{ $tab['id'] }}"
                        aria-selected="{{ $index === 0 ? 'true' : 'false' }}"
                        aria-controls="panel-{{ $tab['id'] }}"
                        tabindex="{{ $index === 0 ? '0' : '-1' }}"
                    >
                        <i class="fas {{ $tab['icon'] }} ml-2 text-sm" aria-hidden="true"></i>
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="p-6 md:p-8">

            {{-- 1. Summary --}}
            <div
                class="report-panel space-y-6"
                id="panel-summary"
                data-panel="summary"
                role="tabpanel"
                aria-labelledby="tab-summary"
                tabindex="0"
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">01 / BRAND OVERVIEW</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">ملخص العلامة التجارية</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        معلومات العلامة ونشاطها الأساسي ومنتجاتها وخدماتها، كما وردت في ملفها المعتمد.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($summaryGroups as $group)
                        @php
                            $groupData = $sections[$group['section']];
                            $hasGroupData = collect($group['fields'])->keys()
                                ->contains(fn ($key) => filled($formatValue($groupData[$key] ?? null)));
                        @endphp

                        <div class="report-data-card group">
                            <div class="flex items-center gap-3.5 mb-5 pb-3 border-b border-slate-100">
                                <div class="report-placeholder-icon">
                                    <i class="fas {{ $group['icon'] }}" aria-hidden="true"></i>
                                </div>
                                <h4 class="font-bold text-slate-800 text-base">{{ $group['title'] }}</h4>
                            </div>

                            @if($hasGroupData)
                                <div class="space-y-4">
                                    @foreach($group['fields'] as $key => $label)
                                        @php $value = $formatValue($groupData[$key] ?? null); @endphp
                                        @if($value !== '')
                                            <div class="bg-slate-50/60 p-3.5 rounded-xl border border-slate-100">
                                                <div class="text-xs font-bold text-slate-400 mb-1">{{ $label }}</div>
                                                <p class="text-sm text-slate-800 leading-relaxed font-medium whitespace-pre-line">{{ $value }}</p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="py-8 text-center text-slate-400">
                                    <i class="fas fa-folder-open text-3xl mb-2 opacity-40"></i>
                                    <p class="text-sm">لا توجد معلومات معتمدة لهذا الجزء حتى الآن.</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div data-report-result="summary" class="report-ai-result"></div>
            </div>

            {{-- 2. Brand Analysis --}}
            <div
                class="report-panel hidden space-y-6"
                id="panel-brand-analysis"
                data-panel="brand-analysis"
                role="tabpanel"
                aria-labelledby="tab-brand-analysis"
                tabindex="0"
                hidden
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">02 / BRAND ANALYSIS</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">تحليل العلامة التجارية</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        تحليل الهوية والرؤية والشخصية والتواصل والتموضع.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach($brandGroups as $group)
                        @php
                            $groupData = $sections[$group['section']];
                            $hasGroupData = collect($group['fields'])->keys()
                                ->contains(fn ($key) => filled($formatValue($groupData[$key] ?? null)));
                        @endphp

                        <div class="report-data-card group">
                            <div class="flex items-center gap-3.5 mb-5 pb-3 border-b border-slate-100">
                                <div class="report-placeholder-icon">
                                    <i class="fas {{ $group['icon'] }}" aria-hidden="true"></i>
                                </div>
                                <h4 class="font-bold text-slate-800 text-base">{{ $group['title'] }}</h4>
                            </div>

                            @if($hasGroupData)
                                <div class="space-y-4">
                                    @foreach($group['fields'] as $key => $label)
                                        @php $value = $formatValue($groupData[$key] ?? null); @endphp
                                        @if($value !== '')
                                            <div class="bg-slate-50/60 p-3.5 rounded-xl border border-slate-100">
                                                <div class="text-xs font-bold text-slate-400 mb-1">{{ $label }}</div>
                                                <p class="text-sm text-slate-800 leading-relaxed font-medium whitespace-pre-line">{{ $value }}</p>
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            @else
                                <div class="py-8 text-center text-slate-400">
                                    <i class="fas fa-folder-open text-3xl mb-2 opacity-40"></i>
                                    <p class="text-sm">لا توجد معلومات معتمدة لهذا الجزء حتى الآن.</p>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div data-report-result="brand_analysis" class="report-ai-result"></div>
            </div>

            {{-- 3. Audience --}}
            <div
                class="report-panel hidden space-y-6"
                id="panel-audience"
                data-panel="audience"
                role="tabpanel"
                aria-labelledby="tab-audience"
                tabindex="0"
                hidden
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">03 / AUDIENCE INSIGHTS</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">تحليل الجمهور والعملاء</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        قراءة الشرائح المستهدفة واحتياجاتهم ودوافعهم، مع توضيح حدود المعلومات المتاحة.
                    </p>
                </div>

                <div data-report-result="audience" class="report-ai-result"></div>
            </div>

            {{-- 4. Marketing Analysis --}}
            <div
                class="report-panel hidden space-y-6"
                id="panel-marketing-analysis"
                data-panel="marketing-analysis"
                role="tabpanel"
                aria-labelledby="tab-marketing-analysis"
                tabindex="0"
                hidden
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">04 / MARKETING ANALYSIS</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">التحليل التسويقي</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        تحليل الوضع التسويقي والفرص والمخاطر ونقاط القوة والضعف.
                    </p>
                </div>

                <div data-report-result="marketing_analysis" class="report-ai-result"></div>
            </div>

            {{-- 5. Marketing Direction --}}
            <div
                class="report-panel hidden space-y-6"
                id="panel-direction"
                data-panel="direction"
                role="tabpanel"
                aria-labelledby="tab-direction"
                tabindex="0"
                hidden
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">05 / MARKETING DIRECTION</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">التوجه التسويقي</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        الأهداف المعتمدة والتوجهات الاستراتيجية والتوصيات ومؤشرات الأداء المقترحة.
                    </p>
                </div>

                @foreach($goalGroups as $group)
                    @php
                        $groupData = $sections[$group['section']];
                        $hasGroupData = collect($group['fields'])->keys()
                            ->contains(fn ($key) => filled($formatValue($groupData[$key] ?? null)));
                    @endphp

                    <div class="report-data-card">
                        <div class="flex items-center gap-3.5 mb-5 pb-3 border-b border-slate-100">
                            <div class="report-placeholder-icon">
                                <i class="fas {{ $group['icon'] }}" aria-hidden="true"></i>
                            </div>
                            <h4 class="font-bold text-slate-800 text-base">{{ $group['title'] }}</h4>
                        </div>

                        @if($hasGroupData)
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($group['fields'] as $key => $label)
                                    @php $value = $formatValue($groupData[$key] ?? null); @endphp
                                    @if($value !== '')
                                        <div class="bg-slate-50/60 p-4 rounded-xl border border-slate-100">
                                            <div class="text-xs font-bold text-slate-400 mb-1">{{ $label }}</div>
                                            <p class="text-sm text-slate-800 leading-relaxed font-medium whitespace-pre-line">{{ $value }}</p>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-slate-400 text-center py-5">
                                لا توجد أهداف معتمدة لهذا الجزء حتى الآن.
                            </p>
                        @endif
                    </div>
                @endforeach

                <div data-report-result="direction" class="report-ai-result"></div>
            </div>

            {{-- 6. Creative --}}
            <div
                class="report-panel hidden space-y-6"
                id="panel-creative"
                data-panel="creative"
                role="tabpanel"
                aria-labelledby="tab-creative"
                tabindex="0"
                hidden
            >
                <div class="border-b border-slate-100 pb-4">
                    <span class="text-[11px] font-black tracking-wider text-blue-600 uppercase">06 / CREATIVE PREVIEW</span>
                    <h3 class="text-xl font-extrabold text-slate-900 mt-1">نماذج إبداعية مقترحة</h3>
                    <p class="text-sm text-slate-500 mt-1">
                        تحويل هوية العلامة ونبرتها وتوجهها إلى أفكار ورسائل ونماذج محتوى.
                    </p>
                </div>

                <div data-report-result="creative" class="report-ai-result"></div>

                <section id="brandReportImageBriefsSection" class="space-y-4 hidden">
                    <div class="border-b border-slate-100 pb-3">
                        <h4 class="text-lg font-extrabold text-slate-900">التصورات والتوجيهات البصرية</h4>
                        <p class="text-sm text-slate-500 mt-1">أفكار بصرية مستندة إلى المعلومات المعتمدة للعلامة، ويمكن توليد صورة لكل فكرة عند الحاجة.</p>
                    </div>
                    <div id="brandReportImageBriefs" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
                </section>

                <section id="brandReportSocialPostsSection" class="space-y-4 hidden">
                    <div class="border-b border-slate-100 pb-3">
                        <h4 class="text-lg font-extrabold text-slate-900">منشورات مخصصة لمنصات التواصل</h4>
                        <p class="text-sm text-slate-500 mt-1">نماذج مقترحة تراعي طبيعة كل منصة، ويمكن توليد تصميم بصري مستقل لكل منشور.</p>
                    </div>
                    <div id="brandReportSocialPosts" class="grid grid-cols-1 xl:grid-cols-2 gap-4"></div>
                </section>
            </div>

        </div>
    </section>

    {{-- Generated Image Preview --}}
    <div id="brandReportImageModal" class="report-image-modal hidden" aria-hidden="true">
        <div class="report-image-modal-backdrop" data-close-image-modal></div>
        <div class="report-image-modal-content" role="dialog" aria-modal="true" aria-label="معاينة الصورة المولدة">
            <button type="button" id="brandReportImageModalClose" class="report-image-modal-close" aria-label="إغلاق المعاينة">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
            <img id="brandReportImageModalImage" src="" alt="معاينة التصميم المولد">
        </div>
    </div>

    {{-- Reliability Note --}}
    <section class="bg-gradient-to-r from-blue-50/80 to-indigo-50/50 border border-blue-100/80 rounded-2xl p-5 shadow-sm">
        <div class="flex items-start gap-4">
            <div class="w-10 h-10 rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 shadow-md">
                <i class="fas fa-circle-info text-sm" aria-hidden="true"></i>
            </div>

            <div>
                <h4 class="font-bold text-slate-900 text-sm">منهجية قراءة التقرير والاعتمادية</h4>
                <p class="text-xs text-slate-600 leading-relaxed mt-1">
                    المعلومات المعروضة في أقسام ملف العلامة مأخوذة مباشرة من البيانات المعتمدة.
                    أما نتائج التحليل والاستنتاجات والفرضيات والتوصيات فهي مخرجات استشارية منفصلة،
                    ولا تمثل حقائق مؤكدة عن السوق أو العملاء ما لم تدعمها مصادر معتمدة.
                </p>
            </div>
        </div>
    </section>

</div>

<style>
    .report-tab {
        white-space: nowrap;
        flex-shrink: 0;
        padding: 10px 18px;
        border-radius: 12px;
        font-size: 13px;
        font-weight: 700;
        color: #64748b;
        background: transparent;
        transition: all 0.25s ease;
        outline: none;
        border: 1px solid transparent;
    }

    .report-tab:hover {
        background: #ffffff;
        color: #0A1E46;
        border-color: #e2e8f0;
    }

    .report-tab:focus-visible {
        outline: 2px solid #0088FF;
        outline-offset: 2px;
    }

    .report-tab.active {
        background: #ffffff;
        color: #0077e6;
        border-color: #cbd5e1;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    }

    .report-tabs-scroll {
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }

    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .report-data-card {
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 22px;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }

    .report-placeholder-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        background: #eff6ff;
        color: #0088FF;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .report-panel:focus {
        outline: none;
    }

    .report-panel[hidden] {
        display: none !important;
    }

    .report-ai-result {
        display: grid;
        gap: 16px;
    }

    .report-ai-result:empty {
        display: none;
    }

    .report-ai-card {
        border: 1px solid #dbeafe;
        border-radius: 18px;
        padding: 20px;
        background: #f8fbff;
    }

    .report-ai-card h4 {
        font-size: 15px;
        font-weight: 800;
        color: #0f2854;
        margin-bottom: 12px;
    }

    .report-ai-field {
        padding: 13px 15px;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background: white;
        margin-top: 10px;
    }

    .report-ai-field-title {
        color: #64748b;
        font-size: 12px;
        font-weight: 800;
        margin-bottom: 6px;
    }

    .report-ai-field-value {
        color: #334155;
        font-size: 13px;
        line-height: 1.9;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .report-ai-list {
        list-style: disc;
        padding-right: 22px;
        color: #334155;
        font-size: 13px;
        line-height: 2;
    }

    .report-ai-empty {
        padding: 25px;
        border: 1px dashed #cbd5e1;
        border-radius: 16px;
        text-align: center;
        color: #64748b;
        font-size: 13px;
        background: #f8fafc;
    }

    .report-ai-subsection {
        margin-top: 15px;
    }

    .report-ai-subsection-title {
        font-size: 13px;
        font-weight: 800;
        color: #1e40af;
        margin-bottom: 8px;
    }


    .report-creative-card {
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        padding: 18px;
        background: #ffffff;
        box-shadow: 0 2px 8px rgba(15, 40, 84, 0.04);
        min-width: 0;
    }

    .report-platform-icon {
        width: 42px;
        height: 42px;
        border-radius: 13px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #0A1E46;
        font-size: 20px;
        flex-shrink: 0;
    }

    .report-generate-image {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 10px 15px;
        border-radius: 11px;
        background: #0A1E46;
        color: #fff;
        font-size: 12px;
        font-weight: 800;
        transition: background .2s ease, opacity .2s ease;
    }

    .report-generate-image:hover { background: #123675; }
    .report-generate-image:disabled { opacity: .6; cursor: wait; }

    .report-ad-preview {
        position: relative;
        width: 100%;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        background: #0f172a;
        isolation: isolate;
    }

    .report-generated-preview {
        display: block;
        width: 100%;
        height: auto;
        object-fit: cover;
        cursor: zoom-in;
    }

    .report-ad-overlay {
        position: absolute;
        inset: auto 0 0;
        padding: 24% 7% 7%;
        color: #fff;
        text-align: right;
        direction: rtl;
        background: linear-gradient(180deg, transparent 0%, rgba(4, 12, 29, .30) 28%, rgba(4, 12, 29, .88) 100%);
        pointer-events: none;
        font-family: 'Tajawal', sans-serif;
    }

    .report-ad-logo {
        display: block;
        width: auto;
        max-width: 22%;
        max-height: 54px;
        object-fit: contain;
        object-position: right center;
        margin-bottom: 8px;
        filter: drop-shadow(0 2px 7px rgba(0,0,0,.35));
    }

    .report-ad-brand {
        display: block;
        margin-bottom: 8px;
        font-size: clamp(11px, 2vw, 17px);
        font-weight: 800;
        letter-spacing: .02em;
        text-shadow: 0 2px 8px rgba(0,0,0,.3);
    }

    .report-ad-title {
        margin: 0;
        max-width: 95%;
        font-size: clamp(20px, 4.8vw, 42px);
        line-height: 1.25;
        font-weight: 900;
        text-shadow: 0 2px 12px rgba(0,0,0,.45);
        overflow-wrap: anywhere;
    }

    .report-ad-caption {
        margin-top: 8px;
        max-width: 92%;
        font-size: clamp(11px, 2.2vw, 18px);
        line-height: 1.55;
        font-weight: 600;
        text-shadow: 0 2px 8px rgba(0,0,0,.4);
    }

    .report-ad-cta {
        display: inline-flex;
        margin-top: 14px;
        padding: 8px 17px;
        border-radius: 999px;
        color: #fff;
        font-size: clamp(11px, 2vw, 16px);
        font-weight: 900;
        background: var(--report-ad-accent, #0088FF);
        box-shadow: 0 4px 16px rgba(0,0,0,.22);
    }

    .report-download-ad {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        margin-top: 12px;
        padding: 9px 14px;
        border-radius: 10px;
        color: #fff;
        background: #0A1E46;
        font-size: 12px;
        font-weight: 800;
    }

    .report-download-ad:hover { background: #123675; }

    .report-image-error {
        color: #b91c1c;
        background: #fef2f2;
        border: 1px solid #fecaca;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: 12px;
        line-height: 1.7;
        margin-top: 10px;
    }

    .report-image-modal {
        position: fixed;
        inset: 0;
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
    }

    .report-image-modal.hidden { display: none !important; }

    .report-image-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(2, 6, 23, .82);
        backdrop-filter: blur(4px);
    }

    .report-image-modal-content {
        position: relative;
        z-index: 1;
        max-width: min(1100px, 96vw);
        max-height: 92vh;
        padding: 12px;
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 25px 70px rgba(0,0,0,.35);
    }

    .report-image-modal-content img {
        display: block;
        max-width: 100%;
        max-height: calc(92vh - 24px);
        object-fit: contain;
        border-radius: 10px;
    }

    .report-image-modal-close {
        position: absolute;
        top: 18px;
        left: 18px;
        z-index: 2;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        color: #0f172a;
        background: rgba(255,255,255,.95);
        box-shadow: 0 2px 8px rgba(0,0,0,.2);
    }

</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabsContainer = document.getElementById('brandReportTabs');

    if (!tabsContainer) {
        return;
    }

    /*
     * تبويبات التقرير.
     */
    const tabs = Array.from(
        tabsContainer.querySelectorAll('[role="tab"]')
    );

    const panels = Array.from(
        document.querySelectorAll('[role="tabpanel"][data-panel]')
    );

    function activateTab(selectedTab, moveFocus = false) {
        const target = selectedTab.dataset.tab;

        tabs.forEach(function (tab) {
            const isActive = tab === selectedTab;

            tab.classList.toggle('active', isActive);
            tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
            tab.setAttribute('tabindex', isActive ? '0' : '-1');
        });

        panels.forEach(function (panel) {
            const isActive = panel.dataset.panel === target;

            panel.hidden = !isActive;
            panel.classList.toggle('hidden', !isActive);
        });

        if (moveFocus) {
            selectedTab.focus();
        }
    }

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            activateTab(tab);
        });

        tab.addEventListener('keydown', function (event) {
            const currentIndex = tabs.indexOf(tab);
            let nextIndex = null;

            if (event.key === 'ArrowLeft') {
                nextIndex = (currentIndex + 1) % tabs.length;
            } else if (event.key === 'ArrowRight') {
                nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = tabs.length - 1;
            }

            if (nextIndex !== null) {
                event.preventDefault();
                activateTab(tabs[nextIndex], true);
            }
        });
    });

    const initialTab = tabs.find(function (tab) {
        return tab.getAttribute('aria-selected') === 'true';
    }) || tabs[0];

    if (initialTab) {
        activateTab(initialTab);
    }

    /*
     * عناصر حالة التحليل.
     */
    const statusContainer = document.getElementById('brandReportStatus');
    const loadingElement = document.getElementById('brandReportLoading');
    const successElement = document.getElementById('brandReportSuccess');
    const errorElement = document.getElementById('brandReportError');
    const errorMessageElement = document.getElementById('brandReportErrorMessage');
    const noDataElement = document.getElementById('brandReportNoData');
    const retryButton = document.getElementById('brandReportRetry');

    const hasApprovedData =
        statusContainer?.dataset.hasApprovedData === '1';

    const endpoint = @json(route('brand-report.analyze'));
    const imageEndpoint = @json(route('brand-report.generate-image'));
    const csrfToken = @json(csrf_token());
    const brandCreativeIdentity = @json($brandCreativeIdentity);

    function safeBrandColor(value, fallback) {
        const color = String(value || '').trim();
        return /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(color) ? color : fallback;
    }

    function brandFontFamily() {
        const candidate = String(brandCreativeIdentity.fontFamily || 'Tajawal').trim();
        return /^[a-zA-Z0-9 ,_-]{1,80}$/.test(candidate) ? candidate : 'Tajawal';
    }

    let analysisStarted = false;

    function showStatus(state) {
        loadingElement.classList.toggle('hidden', state !== 'loading');
        successElement.classList.toggle('hidden', state !== 'success');
        errorElement.classList.toggle('hidden', state !== 'error');
        noDataElement.classList.toggle('hidden', state !== 'no-data');
    }

    /*
     * تحويل مفاتيح JSON إلى عناوين عربية مقروءة.
     */
    const labels = {
        overview: 'نظرة عامة',
        brand_snapshot: 'ملخص العلامة',
        verified_facts: 'الحقائق المستندة إلى البيانات',
        gaps: 'الفجوات المعلوماتية',
        vision_mission_values: 'الرؤية والرسالة والقيم',
        visual_identity: 'الهوية البصرية',
        personality: 'شخصية العلامة',
        communication: 'التواصل ونبرة العلامة',
        positioning: 'التموضع',
        strengths: 'نقاط القوة',
        audience: 'الجمهور',
        available_evidence: 'الأدلة المتاحة',
        audience_segments: 'شرائح الجمهور',
        audience_needs: 'احتياجات الجمهور',
        unknowns: 'معلومات غير متوفرة',
        market_context: 'السياق التسويقي',
        swot: 'تحليل SWOT',
        weaknesses: 'نقاط الضعف',
        opportunities: 'الفرص',
        threats: 'التهديدات',
        risks: 'المخاطر',
        strategic_direction: 'التوجه الاستراتيجي',
        priorities: 'الأولويات',
        recommendations: 'التوصيات',
        suggested_kpis: 'مؤشرات الأداء المقترحة',
        assumptions: 'الافتراضات',
        content_pillars: 'محاور المحتوى',
        campaign_ideas: 'أفكار الحملات',
        sample_messages: 'نماذج الرسائل',
        visual_directions: 'التوجهات البصرية',
        limitations: 'حدود التحليل',
        evidence: 'الأدلة',
        rationale: 'المبررات',
        description: 'الوصف',
        name: 'الاسم',
        segment: 'الشريحة',
        needs: 'الاحتياجات',
        motivation: 'الدوافع',
        title: 'العنوان',
        idea: 'الفكرة',
        objective: 'الهدف',
        channel: 'القناة',
        message: 'الرسالة',
        metric: 'المؤشر',
        reason: 'السبب',
        priority: 'الأولوية',
        impact: 'الأثر',
        risk: 'المخاطر',
        recommendation: 'التوصية',
        social_posts: 'منشورات التواصل الاجتماعي',
        image_briefs: 'التصورات البصرية',
        platform: 'المنصة',
        post_type: 'نوع المنشور',
        visual_concept: 'الفكرة البصرية',
        image_prompt: 'وصف توليد الصورة',
        call_to_action: 'الدعوة إلى الإجراء',
        hashtags: 'الوسوم',
        design_notes: 'ملاحظات التصميم',
        aspect_ratio: 'نسبة أبعاد الصورة',
        evidence_basis: 'أساس الاقتراح',
        caption: 'نص المنشور',
        content: 'المحتوى',
        prompt: 'وصف الصورة'
    };

    function humanizeKey(key) {
        if (labels[key]) {
            return labels[key];
        }

        return String(key)
            .replace(/_/g, ' ')
            .replace(/\b\w/g, function (character) {
                return character.toUpperCase();
            });
    }

    /*
     * إنشاء عناصر HTML باستخدام textContent
     * لمنع تفسير مخرجات الذكاء الاصطناعي كـ HTML.
     */
    function createElement(tag, className, text) {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined && text !== null) {
            element.textContent = String(text);
        }

        return element;
    }

    function isScalar(value) {
        return (
            typeof value === 'string' ||
            typeof value === 'number' ||
            typeof value === 'boolean'
        );
    }

    function renderScalar(value) {
        return createElement(
            'p',
            'report-ai-field-value',
            value
        );
    }

    function renderValue(parent, key, value, depth = 0) {
        if (value === null || value === undefined || value === '') {
            return;
        }

        if (isScalar(value)) {
            const field = createElement('div', 'report-ai-field');

            field.appendChild(
                createElement(
                    'div',
                    'report-ai-field-title',
                    humanizeKey(key)
                )
            );

            field.appendChild(renderScalar(value));
            parent.appendChild(field);
            return;
        }

        if (Array.isArray(value)) {
            if (value.length === 0) {
                return;
            }

            const wrapper = createElement(
                'div',
                depth === 0 ? 'report-ai-subsection' : 'mt-3'
            );

            if (depth > 0) {
                wrapper.appendChild(
                    createElement(
                        'div',
                        'report-ai-subsection-title',
                        humanizeKey(key)
                    )
                );
            }

            const scalarItems = value.filter(isScalar);
            const objectItems = value.filter(function (item) {
                return item && typeof item === 'object';
            });

            if (scalarItems.length) {
                const list = createElement('ul', 'report-ai-list');

                scalarItems.forEach(function (item) {
                    list.appendChild(
                        createElement('li', '', item)
                    );
                });

                wrapper.appendChild(list);
            }

            objectItems.forEach(function (item, index) {
                const itemCard = createElement(
                    'div',
                    'report-ai-field'
                );

                itemCard.appendChild(
                    createElement(
                        'div',
                        'report-ai-field-title',
                        humanizeKey(key) + ' ' + (index + 1)
                    )
                );

                renderObject(itemCard, item, depth + 1);
                wrapper.appendChild(itemCard);
            });

            parent.appendChild(wrapper);
            return;
        }

        if (typeof value === 'object') {
            const wrapper = createElement(
                'div',
                depth === 0 ? 'report-ai-subsection' : 'mt-3'
            );

            if (depth > 0) {
                wrapper.appendChild(
                    createElement(
                        'div',
                        'report-ai-subsection-title',
                        humanizeKey(key)
                    )
                );
            }

            renderObject(wrapper, value, depth + 1);
            parent.appendChild(wrapper);
        }
    }

    function renderObject(parent, object, depth = 0) {
        Object.entries(object).forEach(function ([key, value]) {
            renderValue(parent, key, value, depth);
        });
    }

    /*
     * عرض نتائج كل تبويب.
     */
    const reportTargets = {
        summary: 'summary',
        brand_analysis: 'brand_analysis',
        audience: 'audience',
        marketing_analysis: 'marketing_analysis',
        direction: 'direction',
        creative: 'creative'
    };

    function renderReport(report) {
        Object.entries(reportTargets).forEach(function ([key, target]) {
            const container = document.querySelector(
                '[data-report-result="' + target + '"]'
            );

            if (!container) {
                return;
            }

            container.replaceChildren();

            let sectionData = report[key];

            if (key === 'creative' && sectionData && typeof sectionData === 'object') {
                sectionData = Object.fromEntries(
                    Object.entries(sectionData).filter(function ([itemKey]) {
                        return itemKey !== 'social_posts' && itemKey !== 'image_briefs';
                    })
                );
            }

            if (
                !sectionData ||
                typeof sectionData !== 'object' ||
                Object.keys(sectionData).length === 0
            ) {
                if (key !== 'creative') {
                    container.appendChild(
                        createElement(
                            'div',
                            'report-ai-empty',
                            'لا تتوفر نتائج كافية لهذا القسم.'
                        )
                    );
                }
                return;
            }

            const card = createElement('div', 'report-ai-card');

            card.appendChild(
                createElement(
                    'h4',
                    '',
                    'نتائج التحليل الاستشاري'
                )
            );

            renderObject(card, sectionData);

            if (!card.querySelector('.report-ai-field, .report-ai-list')) {
                card.appendChild(
                    createElement(
                        'div',
                        'report-ai-empty',
                        'لم يتم العثور على نتائج قابلة للعرض.'
                    )
                );
            }

            container.appendChild(card);
        });

        renderCreativeAssets(report.creative || {});
    }

    const platformDetails = {
        instagram: {label: 'Instagram', icon: 'fab fa-instagram'},
        facebook: {label: 'Facebook', icon: 'fab fa-facebook-f'},
        tiktok: {label: 'TikTok', icon: 'fab fa-tiktok'},
        x: {label: 'X', icon: 'fab fa-x-twitter'},
        linkedin: {label: 'LinkedIn', icon: 'fab fa-linkedin-in'}
    };

    function displayText(value) {
        if (Array.isArray(value)) {
            return value.filter(isScalar).map(String).join('، ');
        }
        return isScalar(value) ? String(value) : '';
    }

    function addCreativeField(parent, label, value) {
        const text = displayText(value);
        if (!text) return;

        const field = createElement('div', 'report-ai-field');
        field.appendChild(createElement('div', 'report-ai-field-title', label));
        field.appendChild(createElement('p', 'report-ai-field-value', text));
        parent.appendChild(field);
    }

    function normalizeAspectRatio(value) {
        const allowed = ['1:1', '3:2', '2:3', '4:3', '3:4', '4:5', '5:4', '9:16', '16:9', '21:9'];
        return allowed.includes(value) ? value : '1:1';
    }

    function makeImageAction(prompt, aspectRatio, overlayData) {
        const button = createElement('button', 'report-generate-image');
        button.type = 'button';
        button.dataset.generateImage = '1';
        button.dataset.prompt = String(prompt).slice(0, 6000);
        button.dataset.aspectRatio = normalizeAspectRatio(aspectRatio);
        button.dataset.overlay = JSON.stringify(overlayData || {});
        button.innerHTML = '<i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i><span>إنشاء تصميم إعلاني</span>';
        return button;
    }

    function addImagePreview(card, imageUrl, altText, overlayData, aspectRatio) {
        let previewArea = card.querySelector('[data-generated-preview-area]');
        if (!previewArea) {
            previewArea = createElement('div', 'mt-4');
            previewArea.dataset.generatedPreviewArea = '1';
            card.appendChild(previewArea);
        }

        previewArea.replaceChildren();
        const composition = createElement('div', 'report-ad-preview');
        composition.style.setProperty('--report-ad-accent', safeBrandColor(brandCreativeIdentity.accentColor, safeBrandColor(brandCreativeIdentity.primaryColor, '#0088FF')));
        composition.style.aspectRatio = normalizeAspectRatio(aspectRatio).replace(':', ' / ');

        const image = createElement('img', 'report-generated-preview');
        image.src = imageUrl;
        image.alt = altText || 'الخلفية البصرية للتصميم الإعلاني';
        image.dataset.openImageModal = '1';
        composition.appendChild(image);

        const overlay = overlayData || {};
        const overlayElement = createElement('div', 'report-ad-overlay');
        overlayElement.style.fontFamily = brandFontFamily() + ', Tajawal, sans-serif';
        if (displayText(overlay.logoUrl)) {
            const logo = createElement('img', 'report-ad-logo');
            logo.src = displayText(overlay.logoUrl);
            logo.alt = 'شعار العلامة التجارية المعتمد';
            overlayElement.appendChild(logo);
        }
        if (displayText(overlay.brandName || brandCreativeIdentity.name)) {
            overlayElement.appendChild(createElement('span', 'report-ad-brand', displayText(overlay.brandName || brandCreativeIdentity.name)));
        }
        if (displayText(overlay.title)) {
            overlayElement.appendChild(createElement('h3', 'report-ad-title', displayText(overlay.title)));
        }
        if (displayText(overlay.caption)) {
            overlayElement.appendChild(createElement('p', 'report-ad-caption', displayText(overlay.caption).slice(0, 150)));
        }
        if (displayText(overlay.cta)) {
            overlayElement.appendChild(createElement('span', 'report-ad-cta', displayText(overlay.cta)));
        }
        composition.appendChild(overlayElement);
        previewArea.appendChild(composition);

        const downloadButton = createElement('button', 'report-download-ad');
        downloadButton.type = 'button';
        downloadButton.dataset.downloadAd = '1';
        downloadButton.innerHTML = '<i class="fas fa-download" aria-hidden="true"></i><span>تنزيل المنشور بالصورة والنص العربي</span>';
        previewArea.appendChild(downloadButton);
    }

    function wrapCanvasText(context, text, maxWidth) {
        const words = String(text || '').split(/\s+/).filter(Boolean);
        const lines = [];
        let line = '';

        words.forEach(function (word) {
            const candidate = line ? line + ' ' + word : word;
            if (line && context.measureText(candidate).width > maxWidth) {
                lines.push(line);
                line = word;
            } else {
                line = candidate;
            }
        });
        if (line) lines.push(line);
        return lines;
    }

    async function downloadComposedAd(button) {
        const previewArea = button.closest('[data-generated-preview-area]');
        const image = previewArea?.querySelector('.report-generated-preview');
        const overlay = previewArea?.querySelector('.report-ad-overlay');
        if (!image || !overlay || !image.complete || !image.naturalWidth) return;

        button.disabled = true;
        const original = button.innerHTML;
        button.textContent = 'جارٍ تجهيز ملف المنشور...';

        try {
            if (document.fonts?.ready) await document.fonts.ready;

            const canvas = document.createElement('canvas');
            canvas.width = image.naturalWidth;
            canvas.height = image.naturalHeight;
            const context = canvas.getContext('2d');
            context.drawImage(image, 0, 0, canvas.width, canvas.height);

            const width = canvas.width;
            const height = canvas.height;
            const gradient = context.createLinearGradient(0, height * 0.48, 0, height);
            gradient.addColorStop(0, 'rgba(4,12,29,0)');
            gradient.addColorStop(0.32, 'rgba(4,12,29,0.58)');
            gradient.addColorStop(1, 'rgba(4,12,29,0.94)');
            context.fillStyle = gradient;
            context.fillRect(0, height * 0.43, width, height * 0.57);

            const brand = displayText(overlay.querySelector('.report-ad-brand')?.textContent);
            const logoElement = overlay.querySelector('.report-ad-logo');
            const title = displayText(overlay.querySelector('.report-ad-title')?.textContent);
            const caption = displayText(overlay.querySelector('.report-ad-caption')?.textContent);
            const cta = displayText(overlay.querySelector('.report-ad-cta')?.textContent);
            const padding = width * 0.075;
            const right = width - padding;
            let y = height * 0.70;

            if (logoElement?.src) {
                try {
                    const logoImage = new Image();
                    logoImage.crossOrigin = 'anonymous';
                    logoImage.src = logoElement.src;
                    await logoImage.decode();
                    const maxLogoWidth = width * 0.22;
                    const maxLogoHeight = height * 0.075;
                    const logoScale = Math.min(maxLogoWidth / logoImage.naturalWidth, maxLogoHeight / logoImage.naturalHeight);
                    const logoWidth = logoImage.naturalWidth * logoScale;
                    const logoHeight = logoImage.naturalHeight * logoScale;
                    context.drawImage(logoImage, right - logoWidth, height * 0.60, logoWidth, logoHeight);
                } catch (logoError) {
                    console.warn('Approved brand logo could not be included in the exported image.', logoError);
                }
            }

            context.direction = 'rtl';
            context.textAlign = 'right';
            context.textBaseline = 'top';
            context.fillStyle = '#ffffff';
            context.shadowColor = 'rgba(0,0,0,.35)';
            context.shadowBlur = width * 0.012;

            if (brand) {
                context.font = '800 ' + Math.max(18, width * 0.027) + 'px ' + brandFontFamily() + ', Tajawal, sans-serif';
                context.fillText(brand, right, y);
                y += height * 0.055;
            }

            if (title) {
                const titleSize = Math.max(28, width * 0.058);
                context.font = '900 ' + titleSize + 'px ' + brandFontFamily() + ', Tajawal, sans-serif';
                const titleLines = wrapCanvasText(context, title, width * 0.84).slice(0, 3);
                titleLines.forEach(function (line) {
                    context.fillText(line, right, y);
                    y += titleSize * 1.22;
                });
                y += height * 0.012;
            }

            if (caption) {
                const captionSize = Math.max(17, width * 0.027);
                context.font = '600 ' + captionSize + 'px ' + brandFontFamily() + ', Tajawal, sans-serif';
                wrapCanvasText(context, caption, width * 0.82).slice(0, 2).forEach(function (line) {
                    context.fillText(line, right, y);
                    y += captionSize * 1.55;
                });
            }

            context.shadowBlur = 0;
            if (cta) {
                const ctaSize = Math.max(17, width * 0.026);
                context.font = '900 ' + ctaSize + 'px ' + brandFontFamily() + ', Tajawal, sans-serif';
                const ctaWidth = Math.min(width * 0.72, context.measureText(cta).width + width * 0.09);
                const ctaHeight = ctaSize * 2.05;
                const x = right - ctaWidth;
                const ctaY = Math.min(height - ctaHeight - padding * 0.35, y + height * 0.018);
                const radius = ctaHeight / 2;
                const accent = safeBrandColor(brandCreativeIdentity.accentColor, safeBrandColor(brandCreativeIdentity.primaryColor, '#0088FF'));
                context.fillStyle = accent;
                context.beginPath();
                context.roundRect(x, ctaY, ctaWidth, ctaHeight, radius);
                context.fill();
                context.fillStyle = '#ffffff';
                context.textAlign = 'center';
                context.textBaseline = 'middle';
                context.fillText(cta, x + ctaWidth / 2, ctaY + ctaHeight / 2, ctaWidth - 20);
            }

            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
            if (!blob) throw new Error('تعذر تجهيز ملف الصورة النهائي.');
            const objectUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = objectUrl;
            link.download = 'misbar-ad-' + Date.now() + '.png';
            document.body.appendChild(link);
            link.click();
            link.remove();
            URL.revokeObjectURL(objectUrl);
        } catch (error) {
            console.error('Ad composition download error:', error);
            const card = button.closest('.report-creative-card');
            card?.appendChild(createElement('p', 'report-image-error', error.message || 'تعذر تنزيل المنشور.'));
        } finally {
            button.disabled = false;
            button.innerHTML = original;
        }
    }

    function renderCreativeAssets(creative) {
        const briefsSection = document.getElementById('brandReportImageBriefsSection');
        const briefsContainer = document.getElementById('brandReportImageBriefs');
        const postsSection = document.getElementById('brandReportSocialPostsSection');
        const postsContainer = document.getElementById('brandReportSocialPosts');

        if (!briefsContainer || !postsContainer) return;

        briefsContainer.replaceChildren();
        postsContainer.replaceChildren();

        const briefs = Array.isArray(creative.image_briefs) ? creative.image_briefs : [];
        const posts = Array.isArray(creative.social_posts) ? creative.social_posts : [];
        const briefsById = new Map();

        briefs.forEach(function (brief, index) {
            if (!brief || typeof brief !== 'object') return;
            if (brief.id !== undefined && brief.id !== null) briefsById.set(String(brief.id), brief);

            const card = createElement('article', 'report-creative-card');
            card.appendChild(createElement('h5', 'font-extrabold text-slate-900 text-sm mb-3', displayText(brief.title) || ('تصور بصري ' + (index + 1))));
            addCreativeField(card, 'الفكرة', brief.concept || brief.description || brief.visual_concept);
            addCreativeField(card, 'التوجيه البصري', brief.visual_direction || brief.design_notes);
            addCreativeField(card, 'الاستخدام المقترح', brief.usage || brief.objective || brief.platform);

            const prompt = displayText(brief.image_prompt || brief.prompt || brief.generation_prompt || brief.description || brief.concept);
            if (prompt) {
                card.appendChild(makeImageAction(prompt, brief.aspect_ratio, {brandName: brandCreativeIdentity.name, title: displayText(brief.title)}));
            } else {
                card.appendChild(createElement('p', 'text-xs text-amber-700 mt-3', 'لا يتوفر وصف كافٍ لتوليد صورة لهذه الفكرة.'));
            }
            briefsContainer.appendChild(card);
        });

        posts.forEach(function (post, index) {
            if (!post || typeof post !== 'object') return;

            const platformKey = String(post.platform || '').toLowerCase();
            const platform = platformDetails[platformKey] || {label: displayText(post.platform) || 'منصة التواصل', icon: 'fas fa-share-nodes'};
            const card = createElement('article', 'report-creative-card');
            const header = createElement('div', 'flex items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100');
            const platformGroup = createElement('div', 'flex items-center gap-3 min-w-0');
            const iconBox = createElement('span', 'report-platform-icon');
            const icon = createElement('i', platform.icon);
            icon.setAttribute('aria-hidden', 'true');
            iconBox.appendChild(icon);
            platformGroup.appendChild(iconBox);
            const platformText = createElement('div', 'min-w-0');
            platformText.appendChild(createElement('div', 'font-extrabold text-slate-900 text-sm', platform.label));
            platformText.appendChild(createElement('div', 'text-xs text-slate-400 mt-1', displayText(post.post_type) || 'منشور مقترح'));
            platformGroup.appendChild(platformText);
            header.appendChild(platformGroup);
            header.appendChild(createElement('span', 'text-[11px] font-bold text-blue-700 bg-blue-50 rounded-lg px-2.5 py-1', 'مقترح'));
            card.appendChild(header);

            card.appendChild(createElement('h5', 'font-extrabold text-slate-900 text-base mb-2', displayText(post.title) || ('منشور ' + (index + 1))));
            addCreativeField(card, 'الهدف', post.objective);
            addCreativeField(card, 'نص المنشور', post.caption || post.message || post.content);
            addCreativeField(card, 'الفكرة البصرية', post.visual_concept);
            addCreativeField(card, 'الدعوة إلى الإجراء', post.call_to_action);
            addCreativeField(card, 'الوسوم', post.hashtags);
            addCreativeField(card, 'ملاحظات التصميم', post.design_notes);
            addCreativeField(card, 'أساس الاقتراح', post.evidence_basis);

            const linkedBrief = post.image_brief_id !== undefined && post.image_brief_id !== null
                ? briefsById.get(String(post.image_brief_id))
                : null;
            const prompt = displayText(post.image_prompt)
                || (linkedBrief ? displayText(linkedBrief.image_prompt || linkedBrief.prompt || linkedBrief.generation_prompt) : '')
                || [post.visual_concept, post.caption, post.design_notes].map(displayText).filter(Boolean).join('\n\n');

            if (prompt) {
                card.appendChild(makeImageAction(prompt, post.aspect_ratio || (linkedBrief && linkedBrief.aspect_ratio), {brandName: brandCreativeIdentity.name, title: displayText(post.title), caption: displayText(post.caption || post.message || post.content).slice(0, 150), cta: displayText(post.call_to_action)}));
            } else {
                card.appendChild(createElement('p', 'text-xs text-amber-700 mt-3', 'لا يتوفر وصف بصري كافٍ لتوليد صورة لهذا المنشور.'));
            }

            postsContainer.appendChild(card);
        });

        briefsSection.classList.toggle('hidden', briefsContainer.children.length === 0);
        postsSection.classList.toggle('hidden', postsContainer.children.length === 0);

        if (briefsContainer.children.length === 0 && postsContainer.children.length === 0) {
            const empty = createElement('div', 'report-ai-empty', 'لم ينتج التحليل تصورات بصرية أو منشورات مخصصة في هذه المرة.');
            postsSection.classList.remove('hidden');
            postsContainer.appendChild(empty);
        }
    }

    async function generateCreativeImage(button) {
        const card = button.closest('.report-creative-card');
        const prompt = button.dataset.prompt || '';
        const aspectRatio = normalizeAspectRatio(button.dataset.aspectRatio);
        if (!card || prompt.trim().length < 10) {
            const message = createElement('p', 'report-image-error', 'وصف الصورة غير كافٍ للتوليد.');
            card?.appendChild(message);
            return;
        }

        const originalContent = button.innerHTML;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span>جارٍ توليد الصورة...</span>';
        const previousError = card.querySelector('.report-image-error');
        if (previousError) previousError.remove();

        try {
            const response = await fetch(imageEndpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({prompt: prompt, aspect_ratio: aspectRatio})
            });

            const result = await response.json();
            if (!response.ok || !result.success || !result.image_url) {
                throw new Error(result.message || 'تعذر توليد الصورة.');
            }

            let overlayData = {};
            try { overlayData = JSON.parse(button.dataset.overlay || '{}'); } catch (_) {}
            if (result.brand_logo_url) overlayData.logoUrl = result.brand_logo_url;
            addImagePreview(card, result.image_url, 'الخلفية البصرية للتصميم الإعلاني', overlayData, aspectRatio);
        } catch (error) {
            console.error('Brand report image generation error:', error);
            card.appendChild(createElement('p', 'report-image-error', error.message || 'حدث خطأ أثناء توليد الصورة.'));
        } finally {
            button.disabled = false;
            button.innerHTML = originalContent;
        }
    }

    const imageModal = document.getElementById('brandReportImageModal');
    const imageModalImage = document.getElementById('brandReportImageModalImage');

    function closeImageModal() {
        if (!imageModal || !imageModalImage) return;
        imageModal.classList.add('hidden');
        imageModal.setAttribute('aria-hidden', 'true');
        imageModalImage.src = '';
        document.body.classList.remove('overflow-hidden');
    }

    function openImageModal(imageUrl, altText) {
        if (!imageModal || !imageModalImage) return;
        imageModalImage.src = imageUrl;
        imageModalImage.alt = altText || 'معاينة التصميم المولد';
        imageModal.classList.remove('hidden');
        imageModal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    }

    const creativePanel = document.getElementById('panel-creative');
    creativePanel?.addEventListener('click', function (event) {
        const generateButton = event.target.closest('[data-generate-image]');
        if (generateButton) {
            generateCreativeImage(generateButton);
            return;
        }

        const downloadButton = event.target.closest('[data-download-ad]');
        if (downloadButton) {
            downloadComposedAd(downloadButton);
            return;
        }

        const preview = event.target.closest('[data-open-image-modal]');
        if (preview) openImageModal(preview.src, preview.alt);
    });

    document.getElementById('brandReportImageModalClose')?.addEventListener('click', closeImageModal);
    imageModal?.querySelector('[data-close-image-modal]')?.addEventListener('click', closeImageModal);
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && imageModal && !imageModal.classList.contains('hidden')) {
            closeImageModal();
        }
    });

    /*
     * تنفيذ طلب التحليل.
     */
    async function analyzeReport() {
        if (analysisStarted || !hasApprovedData) {
            return;
        }

        analysisStarted = true;
        showStatus('loading');

        if (retryButton) {
            retryButton.disabled = true;
        }

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({})
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(
                    result.message || 'تعذر إكمال تحليل التقرير.'
                );
            }

            if (!result.report || typeof result.report !== 'object') {
                throw new Error('استجابة التقرير غير مكتملة.');
            }

            renderReport(result.report);
            showStatus('success');

        } catch (error) {
            console.error('Brand report analysis error:', error);

            errorMessageElement.textContent =
                error.message || 'حدث خطأ أثناء الاتصال بخدمة التحليل.';

            showStatus('error');

            analysisStarted = false;

        } finally {
            if (retryButton) {
                retryButton.disabled = false;
            }
        }
    }

    if (!hasApprovedData) {
        showStatus('no-data');
    } else {
        analyzeReport();
    }

    retryButton?.addEventListener('click', function () {
        analyzeReport();
    });
});
</script>

@endsection
