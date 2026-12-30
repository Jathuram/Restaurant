<!DOCTYPE html>
<html lang="en" class="h-full bg-[#eef1fa]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Bill &amp; KOT Designer — {{ setting('restaurant_name', 'Restaurant365') }}</title>
    <link rel="icon" type="image/png" href="/images/restaurant365-favicon.png?v=3">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Cinzel:wght@600;700&family=Cormorant+Garamond:wght@500;700&family=Dancing+Script:wght@600;700&family=DM+Sans:wght@400;500;700&family=Fira+Code:wght@400;600&family=IBM+Plex+Mono:wght@400;600&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@400;600;700&family=Lato:wght@400;700&family=Lobster&family=Lora:wght@400;600;700&family=Merriweather:wght@400;700&family=Montserrat:wght@400;600;700&family=Nunito:wght@400;600;700&family=Open+Sans:wght@400;600;700&family=Oswald:wght@500;700&family=Pacifico&family=Playfair+Display:wght@500;700&family=Poppins:wght@400;600;700&family=Roboto:wght@400;500;700&family=Roboto+Mono:wght@400;600&family=Source+Code+Pro:wght@400;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        .canva-artboard {
            background-color: #e9edf8;
            background-image: radial-gradient(rgba(79, 70, 229, 0.14) 1px, transparent 1px);
            background-size: 18px 18px;
        }
        .block-hover:hover {
            outline: 1.5px dashed #6366f1;
            outline-offset: 2px;
            border-radius: 3px;
            cursor: pointer;
        }
        .block-selected {
            outline: 2px solid #4f46e5;
            outline-offset: 2px;
            border-radius: 3px;
            background-color: rgba(99, 102, 241, 0.05);
        }
    </style>
</head>
@php
    $samplePayload = $sampleOrder ? [
        'order_number' => $sampleOrder->order_number,
        'invoice_number' => $sampleOrder->invoice?->invoice_number ?? 'INV-DEMO-0001',
        'order_type' => strtoupper(str_replace('_', ' ', $sampleOrder->order_type)),
        'date' => $sampleOrder->created_at?->format('Y-m-d H:i') ?? now()->format('Y-m-d H:i'),
        'branch_name' => $sampleOrder->branch?->name ?? 'Colombo Flagship',
        'address' => $sampleOrder->branch?->address ?: setting('address', '42 Galle Road, Colombo 03'),
        'phone' => $sampleOrder->branch?->phone ?: setting('phone', '+94 11 234 5678'),
        'vat' => $sampleOrder->branch?->tax_number ?: 'VAT-LK-10482910',
        'cashier' => $sampleOrder->cashier?->name ?? 'Nimal Perera',
        'waiter' => $sampleOrder->waiter?->name ?? 'Kasun Silva',
        'table' => $sampleOrder->table?->table_number ?? 'T04',
        'customer' => $sampleOrder->customer?->name ?? 'Ayesha Perera',
        'station' => $sampleOrder->kitchenTickets?->first()?->kitchen_station ?? 'Main Kitchen',
        'is_priority' => true,
        'kitchen_notes' => $sampleOrder->kitchen_notes ?: 'VIP table — serve hot together',
        'items' => $sampleOrder->items->take(4)->map(fn ($i) => [
            'name' => $i->item_name,
            'variation' => $i->variation_name,
            'qty' => (float) $i->quantity,
            'line_total' => (float) $i->line_total,
            'modifiers' => $i->modifiers->pluck('modifier_name')->implode(', '),
            'note' => $i->special_instructions,
        ])->values()->all(),
        'subtotal' => (float) $sampleOrder->subtotal,
        'discounts' => (float) ($sampleOrder->item_discount_total + $sampleOrder->order_discount_amount),
        'sc_rate' => (float) $sampleOrder->service_charge_rate,
        'sc_amount' => (float) $sampleOrder->service_charge_amount,
        'tax_rate' => (float) $sampleOrder->tax_rate,
        'tax_amount' => (float) $sampleOrder->tax_amount,
        'delivery_charge' => (float) $sampleOrder->delivery_charge,
        'grand_total' => (float) $sampleOrder->grand_total,
        'currency' => setting('currency', 'LKR'),
        'paid' => (float) $sampleOrder->paid_amount,
        'balance_due' => (float) $sampleOrder->balance_due,
        'bill_preview_url' => route('print.receipt', ['order' => $sampleOrder->id]),
        'kot_preview_url' => route('print.kot', ['order' => $sampleOrder->id]),
    ] : [
        'order_number' => 'ORD-261228-00099',
        'invoice_number' => 'INV-261228-00042',
        'order_type' => 'DINE IN',
        'date' => now()->format('Y-m-d H:i'),
        'branch_name' => 'Colombo Flagship',
        'address' => '42 Galle Road, Colombo 03',
        'phone' => '+94 11 234 5678',
        'vat' => 'VAT-LK-10482910',
        'cashier' => 'Nimal Perera',
        'waiter' => 'Kasun Silva',
        'table' => 'T04',
        'customer' => 'Ayesha Perera',
        'station' => 'Wok Station',
        'is_priority' => true,
        'kitchen_notes' => 'Less spicy please',
        'items' => [
            ['name' => 'Chicken Fried Rice', 'variation' => 'Regular', 'qty' => 1, 'line_total' => 1780, 'modifiers' => 'Extra Cheese, Bullseye Egg', 'note' => 'Less oil'],
            ['name' => 'Fresh King Coconut', 'variation' => '', 'qty' => 2, 'line_total' => 700, 'modifiers' => '', 'note' => 'Chilled'],
        ],
        'subtotal' => 2480,
        'discounts' => 0,
        'sc_rate' => 10,
        'sc_amount' => 248,
        'tax_rate' => 8,
        'tax_amount' => 198.4,
        'delivery_charge' => 0,
        'grand_total' => 2926.4,
        'currency' => 'LKR',
        'paid' => 3000,
        'balance_due' => 0,
        'bill_preview_url' => null,
        'kot_preview_url' => null,
    ];
    $initialTab = request()->query('tab') === 'kot' ? 'kot' : 'bill';
@endphp
<body class="flex h-full min-h-screen flex-col overflow-x-clip bg-[#eef1fa] text-slate-900"
      x-data="printDesigner()"
      x-init="init()">

    {{-- Top Canva-style Studio Toolbar --}}
    <header class="sticky top-0 z-30 flex h-16 shrink-0 flex-wrap items-center justify-between gap-2 border-b-[3px] border-rose-500 bg-gradient-to-r from-[#14143a] via-[#1e215e] to-[#2e1f63] px-3 text-white shadow-md sm:px-5">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('dashboard') }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/10 text-white ring-1 ring-white/20 transition hover:bg-white/20" title="Back to Dashboard">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
            </a>
            <x-brand-logo :dark="true" :compact="true" class="hidden sm:flex" />
            <div class="flex rounded-xl bg-white/10 p-1 ring-1 ring-white/15">
                <button type="button" @click="mode = 'bill'; selectedBlock = null"
                        :class="mode === 'bill' ? 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-xs' : 'text-indigo-100 hover:text-white'"
                        class="rounded-lg px-3 py-1 text-xs font-bold transition">Bill / Receipt</button>
                <button type="button" @click="mode = 'kot'; selectedBlock = null"
                        :class="mode === 'kot' ? 'bg-gradient-to-r from-indigo-500 to-violet-500 text-white shadow-xs' : 'text-indigo-100 hover:text-white'"
                        class="rounded-lg px-3 py-1 text-xs font-bold transition">KOT Ticket</button>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            {{-- Paper width switcher --}}
            <div class="hidden rounded-lg bg-white/10 p-0.5 ring-1 ring-white/15 md:flex">
                <button type="button" @click="active.paper_width = '80'"
                        :class="active.paper_width === '80' ? 'bg-white text-[#1c1d52]' : 'text-indigo-100'"
                        class="rounded-md px-2.5 py-1 text-[11px] font-bold transition">80mm</button>
                <button type="button" @click="active.paper_width = '58'"
                        :class="active.paper_width === '58' ? 'bg-white text-[#1c1d52]' : 'text-indigo-100'"
                        class="rounded-md px-2.5 py-1 text-[11px] font-bold transition">58mm</button>
            </div>

            {{-- Zoom control --}}
            <div class="hidden items-center gap-1 rounded-lg bg-white/10 px-2 py-1 ring-1 ring-white/15 lg:flex">
                <button type="button" @click="zoom = Math.max(70, zoom - 10)" class="px-1 text-xs font-bold hover:text-cyan-300">−</button>
                <span class="w-10 text-center text-[11px] font-bold tabular-nums" x-text="zoom + '%'"></span>
                <button type="button" @click="zoom = Math.min(150, zoom + 10)" class="px-1 text-xs font-bold hover:text-cyan-300">+</button>
            </div>

            <button type="button" @click="resetTemplate()"
                    class="hidden rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20 sm:inline-flex">
                Reset
            </button>

            <a x-show="previewUrl" :href="previewUrl" target="_blank"
               class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/20">
                <i data-lucide="printer" class="h-3.5 w-3.5 text-cyan-300"></i>
                <span class="hidden sm:inline">Test Print</span>
            </a>

            <button type="button" @click="saveTemplate()" :disabled="saving"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-1.5 text-xs font-bold text-white shadow-md ring-1 ring-white/20 transition hover:from-indigo-400 hover:to-violet-400 disabled:opacity-60">
                <i data-lucide="save" class="h-3.5 w-3.5"></i>
                <span x-text="saving ? 'Saving...' : 'Save Design'"></span>
            </button>
        </div>
    </header>

    {{-- Studio Workspace: LEFT TOOLS PANEL | CENTER LIVE ARTBOARD --}}
    <div class="grid flex-1 lg:grid-cols-[360px_minmax(0,1fr)] lg:overflow-hidden">
        {{-- Left Inspector / Design Tools --}}
        <aside class="flex min-w-0 flex-col border-r border-indigo-100 bg-white lg:h-[calc(100vh-4rem)]">
            {{-- Tool Tabs --}}
            <div class="grid shrink-0 grid-cols-3 border-b border-indigo-50 bg-[#f8f9fe] p-1.5">
                <button type="button" @click="toolTab = 'brand'"
                        :class="toolTab === 'brand' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:text-indigo-900'"
                        class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-bold transition">
                    <i data-lucide="image" class="h-3.5 w-3.5"></i> Brand
                </button>
                <button type="button" @click="toolTab = 'style'"
                        :class="toolTab === 'style' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:text-indigo-900'"
                        class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-bold transition">
                    <i data-lucide="palette" class="h-3.5 w-3.5"></i> Style
                </button>
                <button type="button" @click="toolTab = 'blocks'"
                        :class="toolTab === 'blocks' ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-xs' : 'text-slate-600 hover:text-indigo-900'"
                        class="flex items-center justify-center gap-1.5 rounded-lg py-2 text-xs font-bold transition">
                    <i data-lucide="layers" class="h-3.5 w-3.5"></i> Blocks
                </button>
            </div>

            {{-- Tab Body --}}
            <div class="slim-scroll flex-1 space-y-5 overflow-y-auto p-4">
                {{-- BRAND & LOGO TAB --}}
                <div x-show="toolTab === 'brand'" class="space-y-4">
                    <div class="rounded-xl border border-indigo-100 bg-indigo-50/30 p-3.5">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-bold text-[#1a1c42]">Logo Image</span>
                            <label class="flex items-center gap-1.5 text-[11px] font-semibold text-indigo-700">
                                <input type="checkbox" x-model="active.show_logo" @change="syncBlockToggle('logo', active.show_logo)" class="rounded border-slate-300 text-indigo-600">
                                Show on print
                            </label>
                        </div>

                        <div class="flex items-center gap-3">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-indigo-200 bg-white">
                                <template x-if="active.logo_url">
                                    <img :src="active.logo_url" alt="Print logo" class="h-full w-full object-contain p-1"
                                         :style="active.logo_grayscale ? 'filter:grayscale(100%) contrast(1.2)' : ''">
                                </template>
                                <template x-if="!active.logo_url">
                                    <span class="text-[10px] font-bold text-slate-400">No logo</span>
                                </template>
                            </div>
                            <div class="flex flex-1 flex-col gap-1.5">
                                <label class="r365-btn-primary cursor-pointer !py-1.5 !text-xs">
                                    <i data-lucide="upload" class="h-3.5 w-3.5"></i>
                                    <span x-text="uploading ? 'Uploading...' : 'Upload Logo'"></span>
                                    <input type="file" accept="image/*" class="hidden" @change="uploadLogo($event)">
                                </label>
                                <button type="button" x-show="active.logo_url" @click="removeLogo()"
                                        class="text-left text-[11px] font-semibold text-rose-600 hover:underline">Remove logo</button>
                            </div>
                        </div>

                        <div class="mt-3 space-y-2.5">
                            <div>
                                <div class="flex justify-between text-[11px] font-semibold text-slate-600">
                                    <span>Logo Size</span><span class="tabular-nums" x-text="active.logo_width + 'px'"></span>
                                </div>
                                <input type="range" min="32" max="180" x-model.number="active.logo_width" class="w-full accent-indigo-600">
                            </div>
                            <div>
                                <div class="flex justify-between text-[11px] font-semibold text-slate-600">
                                    <span>Corner Radius (Circle at 50%)</span><span class="tabular-nums" x-text="active.logo_radius + '%'"></span>
                                </div>
                                <input type="range" min="0" max="50" x-model.number="active.logo_radius" class="w-full accent-indigo-600">
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <div class="grid flex-1 grid-cols-3 gap-1 rounded-lg bg-white p-0.5 ring-1 ring-indigo-100 text-[10px] font-bold">
                                    <button type="button" @click="active.logo_align = 'left'" :class="active.logo_align === 'left' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded py-1">Left</button>
                                    <button type="button" @click="active.logo_align = 'center'" :class="active.logo_align === 'center' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded py-1">Center</button>
                                    <button type="button" @click="active.logo_align = 'right'" :class="active.logo_align === 'right' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded py-1">Right</button>
                                </div>
                                <label class="flex shrink-0 items-center gap-1.5 text-[11px] font-semibold text-slate-700">
                                    <input type="checkbox" x-model="active.logo_grayscale" class="rounded border-slate-300 text-indigo-600"> B&amp;W
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <label class="r365-label">Header Title</label>
                            <input type="text" x-model="active.custom_title" class="r365-input !text-xs" placeholder="Restaurant365">
                        </div>
                        <div>
                            <label class="r365-label">Subtitle / Tagline</label>
                            <input type="text" x-model="active.custom_subtitle" class="r365-input !text-xs" placeholder="All F&B Solutions">
                        </div>
                        <div>
                            <label class="r365-label">Header Note (optional)</label>
                            <input type="text" x-model="active.header_note" class="r365-input !text-xs" placeholder="e.g., Freshly cooked to order">
                        </div>
                        <div x-show="mode === 'bill'">
                            <label class="r365-label">Promo / Highlight Box (enables box on bill)</label>
                            <input type="text" x-model="active.promo_badge" @input="if(active.promo_badge.trim()) syncBlockToggle('promo', true)" class="r365-input !text-xs" placeholder="e.g., 10% OFF next visit with this bill!">
                        </div>
                        <div x-show="mode === 'bill'" class="rounded-xl border border-indigo-100 bg-slate-50/70 p-3 space-y-2">
                            <label class="flex items-center justify-between text-xs font-bold text-slate-800">
                                <span>Show QR Code</span>
                                <input type="checkbox" x-model="active.show_qr" @change="syncBlockToggle('qr', active.show_qr); active.fields.show_qr = active.show_qr" class="rounded border-slate-300 text-indigo-600">
                            </label>
                            <input x-show="active.show_qr" type="text" x-model="active.qr_label" class="r365-input !text-xs" placeholder="Scan for Digital Menu">
                            <input x-show="active.show_qr" type="text" x-model="active.qr_text" class="r365-input !text-xs" placeholder="https://...">
                        </div>
                        <div>
                            <label class="r365-label">Footer Message</label>
                            <input type="text" x-model="active.footer_text" class="r365-input !text-xs" placeholder="Thank you for dining with us!">
                        </div>
                        <div>
                            <label class="r365-label">Footer Subtext</label>
                            <input type="text" x-model="active.footer_subtext" class="r365-input !text-xs" placeholder="Powered by Restaurant365">
                        </div>
                    </div>
                </div>

                {{-- STYLE & PRESETS TAB --}}
                <div x-show="toolTab === 'style'" class="space-y-4">
                    <div>
                        <div class="r365-label mb-2">1-Click Style Presets</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" @click="applyPreset('classic')" class="rounded-xl border border-slate-200 bg-white p-2.5 text-left text-xs font-bold hover:border-indigo-500 hover:bg-indigo-50/40">
                                <div>Classic Thermal</div><div class="text-[10px] font-normal text-slate-400">Mono • Dashed</div>
                            </button>
                            <button type="button" @click="applyPreset('indigo')" class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-2.5 text-left text-xs font-bold text-indigo-900 hover:border-indigo-500">
                                <div>Indigo Branded</div><div class="text-[10px] font-normal text-indigo-500">Navy • Crisp Sans</div>
                            </button>
                            <button type="button" @click="applyPreset('minimal')" class="rounded-xl border border-slate-200 bg-white p-2.5 text-left text-xs font-bold hover:border-indigo-500 hover:bg-indigo-50/40">
                                <div>Modern Minimal</div><div class="text-[10px] font-normal text-slate-400">Clean • Dotted</div>
                            </button>
                            <button type="button" @click="applyPreset('boxed')" class="rounded-xl border border-slate-200 bg-white p-2.5 text-left text-xs font-bold hover:border-indigo-500 hover:bg-indigo-50/40">
                                <div>Framed Card</div><div class="text-[10px] font-normal text-slate-400">Solid Border</div>
                            </button>
                            <button type="button" @click="applyPreset('serif')" class="rounded-xl border border-slate-200 bg-white p-2.5 text-left text-xs font-bold hover:border-indigo-500 hover:bg-indigo-50/40">
                                <div>Luxury Serif</div><div class="text-[10px] font-normal text-slate-400">Double Line</div>
                            </button>
                            <button type="button" @click="applyPreset('compact')" class="rounded-xl border border-slate-200 bg-white p-2.5 text-left text-xs font-bold hover:border-indigo-500 hover:bg-indigo-50/40">
                                <div>Compact 58mm</div><div class="text-[10px] font-normal text-slate-400">Small Paper</div>
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div>
                            <label class="r365-label">Body Font Family (27 Fonts)</label>
                            <select x-model="active.font_family" class="r365-input !text-xs">
                                <optgroup label="Thermal / Monospace (Sharp Receipts)">
                                    <option value="'Courier New', monospace">Courier New (Thermal Classic)</option>
                                    <option value="'JetBrains Mono', monospace">JetBrains Mono</option>
                                    <option value="'Roboto Mono', monospace">Roboto Mono</option>
                                    <option value="'IBM Plex Mono', monospace">IBM Plex Mono</option>
                                    <option value="'Source Code Pro', monospace">Source Code Pro</option>
                                    <option value="'Fira Code', monospace">Fira Code</option>
                                    <option value="'Space Mono', monospace">Space Mono</option>
                                    <option value="'Lucida Console', monospace">Lucida Console</option>
                                </optgroup>
                                <optgroup label="Modern Sans-Serif (Clean &amp; Crisp)">
                                    <option value="'Inter', system-ui, sans-serif">Inter</option>
                                    <option value="'Poppins', sans-serif">Poppins</option>
                                    <option value="'Montserrat', sans-serif">Montserrat</option>
                                    <option value="'Roboto', sans-serif">Roboto</option>
                                    <option value="'Open Sans', sans-serif">Open Sans</option>
                                    <option value="'Lato', sans-serif">Lato</option>
                                    <option value="'DM Sans', sans-serif">DM Sans</option>
                                    <option value="'Nunito', sans-serif">Nunito (Rounded)</option>
                                </optgroup>
                                <optgroup label="Elegant Serif (Fine Dining)">
                                    <option value="'Playfair Display', serif">Playfair Display</option>
                                    <option value="'Lora', serif">Lora</option>
                                    <option value="'Merriweather', serif">Merriweather</option>
                                    <option value="'Cormorant Garamond', serif">Cormorant Garamond</option>
                                    <option value="'Cinzel', serif">Cinzel (Classic Luxury)</option>
                                    <option value="'Georgia', serif">Georgia</option>
                                </optgroup>
                                <optgroup label="Display &amp; Script (Cafe / Bakery)">
                                    <option value="'Oswald', sans-serif">Oswald</option>
                                    <option value="'Bebas Neue', sans-serif">Bebas Neue</option>
                                    <option value="'Lobster', cursive">Lobster</option>
                                    <option value="'Pacifico', cursive">Pacifico</option>
                                    <option value="'Dancing Script', cursive">Dancing Script</option>
                                </optgroup>
                            </select>
                        </div>
                        <div>
                            <label class="r365-label">Title / Logo Text Font (optional)</label>
                            <select x-model="active.header_font_family" class="r365-input !text-xs">
                                <option value="">Same as Body Font</option>
                                <optgroup label="Display &amp; Script">
                                    <option value="'Playfair Display', serif">Playfair Display</option>
                                    <option value="'Cinzel', serif">Cinzel</option>
                                    <option value="'Cormorant Garamond', serif">Cormorant Garamond</option>
                                    <option value="'Lobster', cursive">Lobster</option>
                                    <option value="'Pacifico', cursive">Pacifico</option>
                                    <option value="'Dancing Script', cursive">Dancing Script</option>
                                    <option value="'Bebas Neue', sans-serif">Bebas Neue</option>
                                    <option value="'Oswald', sans-serif">Oswald</option>
                                </optgroup>
                                <optgroup label="Modern Sans-Serif">
                                    <option value="'Poppins', sans-serif">Poppins</option>
                                    <option value="'Montserrat', sans-serif">Montserrat</option>
                                    <option value="'Inter', system-ui, sans-serif">Inter</option>
                                    <option value="'Nunito', sans-serif">Nunito</option>
                                </optgroup>
                                <optgroup label="Thermal / Mono">
                                    <option value="'JetBrains Mono', monospace">JetBrains Mono</option>
                                    <option value="'Space Mono', monospace">Space Mono</option>
                                    <option value="'Courier New', monospace">Courier New</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 rounded-xl border border-indigo-100 bg-slate-50/60 p-3">
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600"><span>Font Size</span><span class="tabular-nums" x-text="active.font_size + 'px'"></span></div>
                            <input type="range" min="9" max="16" step="0.5" x-model.number="active.font_size" class="w-full accent-indigo-600">
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600"><span>Line Spacing</span><span class="tabular-nums" x-text="active.line_height"></span></div>
                            <input type="range" min="1.15" max="2.0" step="0.05" x-model.number="active.line_height" class="w-full accent-indigo-600">
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-600"><span>Paper Padding</span><span class="tabular-nums" x-text="active.padding + 'px'"></span></div>
                            <input type="range" min="6" max="28" step="1" x-model.number="active.padding" class="w-full accent-indigo-600">
                        </div>
                    </div>

                    <div>
                        <label class="r365-label">Header Alignment</label>
                        <div class="grid grid-cols-3 gap-1 rounded-lg bg-indigo-50 p-1 text-xs font-bold">
                            <button type="button" @click="active.header_align = 'left'" :class="active.header_align === 'left' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded-md py-1.5">Left</button>
                            <button type="button" @click="active.header_align = 'center'" :class="active.header_align === 'center' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded-md py-1.5">Center</button>
                            <button type="button" @click="active.header_align = 'right'" :class="active.header_align === 'right' ? 'bg-indigo-600 text-white' : 'text-slate-600'" class="rounded-md py-1.5">Right</button>
                        </div>
                    </div>

                    <div>
                        <label class="r365-label">Accent Color</label>
                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="col in ['#000000','#1c1d52','#4f46e5','#dc2626','#047857','#b45309','#334155']" :key="col">
                                <button type="button" @click="active.accent_color = col"
                                        :style="'background:' + col"
                                        :class="active.accent_color === col ? 'ring-2 ring-offset-2 ring-indigo-500' : ''"
                                        class="h-7 w-7 rounded-full shadow-xs"></button>
                            </template>
                            <input type="color" x-model="active.accent_color" class="h-7 w-9 cursor-pointer rounded border border-slate-200">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="r365-label">Divider Style</label>
                            <select x-model="active.divider_style" class="r365-input !text-xs">
                                <option value="dashed">Dashed (- - -)</option>
                                <option value="solid">Solid (———)</option>
                                <option value="dotted">Dotted (• • •)</option>
                                <option value="double">Double (═══)</option>
                            </select>
                        </div>
                        <div>
                            <label class="r365-label">Outer Border</label>
                            <select x-model="active.border_style" class="r365-input !text-xs">
                                <option value="none">None</option>
                                <option value="solid">Solid Frame</option>
                                <option value="dashed">Dashed Frame</option>
                                <option value="double">Double Frame</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- BLOCKS & FIELDS TAB (DRAG & DROP REORDER!) --}}
                <div x-show="toolTab === 'blocks'" class="space-y-4">
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-xs font-bold text-[#1a1c42]">Drag to Reorder Sections</span>
                            <span class="text-[10px] text-slate-400">or use ↑ / ↓</span>
                        </div>
                        <div class="space-y-1.5">
                            <template x-for="(blk, idx) in active.blocks" :key="blk.id">
                                <div draggable="true"
                                     @dragstart="dragIdx = idx"
                                     @dragover.prevent
                                     @drop="dropBlock(idx)"
                                     @click="selectedBlock = blk.id"
                                     :class="selectedBlock === blk.id ? 'border-indigo-500 bg-indigo-50/70' : 'border-slate-200 bg-white'"
                                     class="flex cursor-grab items-center justify-between gap-2 rounded-xl border px-2.5 py-2 text-xs transition active:cursor-grabbing">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="text-slate-400">⋮⋮</span>
                                        <span class="truncate font-semibold" :class="blk.enabled ? 'text-slate-900' : 'text-slate-400 line-through'" x-text="blk.label"></span>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <button type="button" @click.stop="moveBlock(idx, -1)" :disabled="idx === 0" class="rounded px-1 py-0.5 text-[10px] font-bold text-slate-500 hover:bg-indigo-100 disabled:opacity-30">↑</button>
                                        <button type="button" @click.stop="moveBlock(idx, 1)" :disabled="idx === active.blocks.length - 1" class="rounded px-1 py-0.5 text-[10px] font-bold text-slate-500 hover:bg-indigo-100 disabled:opacity-30">↓</button>
                                        <button type="button" @click.stop="blk.enabled = !blk.enabled"
                                                :class="blk.enabled ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-400'"
                                                class="rounded-md px-1.5 py-0.5 text-[10px] font-bold"
                                                x-text="blk.enabled ? 'ON' : 'OFF'"></button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="border-t border-indigo-50 pt-3">
                        <div class="r365-label mb-2">Show / Hide Details</div>
                        <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                            <template x-for="field in fieldLabels" :key="field.key">
                                <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-100 bg-slate-50/70 px-2 py-1.5 font-medium text-slate-700 hover:bg-indigo-50/50">
                                    <input type="checkbox" x-model="active.fields[field.key]" class="rounded border-slate-300 text-indigo-600">
                                    <span class="truncate" x-text="field.label"></span>
                                </label>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Center Canva-style Live Artboard --}}
        <main class="canva-artboard slim-scroll flex min-w-0 flex-col items-center overflow-auto p-6 sm:p-10 lg:h-[calc(100vh-4rem)]">
            <div class="mb-4 flex items-center gap-2 rounded-full bg-white/90 px-4 py-1.5 text-[11px] font-bold text-indigo-900 shadow-xs ring-1 ring-indigo-100">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                <span>Live Preview •</span>
                <span x-text="mode === 'bill' ? 'Customer Receipt' : 'Kitchen Order Ticket (KOT)'"></span>
                <span>•</span>
                <span x-text="active.paper_width + 'mm Thermal'"></span>
            </div>

            {{-- Live Scalable Paper Canvas --}}
            <div class="origin-top transition-transform duration-150" :style="`transform: scale(${zoom / 100})`">
                <div class="mx-auto bg-white shadow-2xl"
                     :style="{
                         width: active.paper_width === '58' ? '220px' : '305px',
                         padding: active.padding + 'px',
                         fontFamily: active.font_family,
                         fontSize: (active.paper_width === '58' ? Math.max(8.5, active.font_size - 1.5) : active.font_size) + 'px',
                         lineHeight: active.line_height,
                         color: active.text_color,
                         border: active.border_style !== 'none' ? (active.border_style === 'double' ? `3px double ${active.accent_color}` : `1.5px ${active.border_style} ${active.accent_color}`) : 'none'
                     }">

                    <template x-for="(blk, bIdx) in active.blocks" :key="blk.id">
                        <div x-show="blk.enabled"
                             draggable="true"
                             @dragstart="dragIdx = bIdx"
                             @dragover.prevent
                             @drop="dropBlock(bIdx)"
                             @click="selectedBlock = blk.id; toolTab = (blk.id === 'logo' || blk.id === 'header' || blk.id === 'footer' || blk.id === 'promo' || blk.id === 'qr') ? 'brand' : 'blocks'"
                             :class="selectedBlock === blk.id ? 'block-selected' : 'block-hover'"
                             class="relative transition">

                            {{-- LOGO --}}
                            <template x-if="blk.id === 'logo' && active.show_logo">
                                <div :style="`text-align: ${active.logo_align}; margin-bottom: 6px;`">
                                    <template x-if="active.logo_url">
                                        <img :src="active.logo_url" alt="Logo"
                                             :style="`display:inline-block; width:${active.logo_width}px; max-width:100%; height:auto; border-radius:${active.logo_radius}%; ${active.logo_grayscale ? 'filter:grayscale(100%) contrast(1.2);' : ''}`">
                                    </template>
                                    <template x-if="!active.logo_url">
                                        <div :style="`display:inline-flex; align-items:center; justify-content:center; width:${Math.min(64, active.logo_width)}px; height:${Math.min(64, active.logo_width)}px; border-radius:${active.logo_radius}%; border:2px solid ${active.accent_color}; color:${active.accent_color}; font-weight:900; font-size:16px;`">R3</div>
                                    </template>
                                </div>
                            </template>

                            {{-- HEADER --}}
                            <template x-if="blk.id === 'header'">
                                <div :style="`text-align: ${active.header_align};`">
                                    <div style="font-weight:bold; font-size:1.35em;" :style="`color:${active.accent_color}; font-family:${active.header_font_family || active.font_family}`" x-text="active.custom_title || (mode === 'kot' ? 'KITCHEN ORDER TICKET' : 'Restaurant365')"></div>
                                    <div x-show="active.custom_subtitle" style="font-size:0.88em; opacity:0.8;" x-text="active.custom_subtitle"></div>
                                    <div x-show="active.fields.show_branch" x-text="sample.branch_name"></div>
                                    <div x-show="mode === 'bill' && active.fields.show_address" x-text="sample.address"></div>
                                    <div x-show="mode === 'bill' && active.fields.show_phone" x-text="'Tel: ' + sample.phone"></div>
                                    <div x-show="mode === 'bill' && active.fields.show_vat" x-text="'VAT: ' + sample.vat"></div>
                                    <div x-show="active.header_note" style="font-size:0.9em; font-style:italic; margin-top:3px;" x-text="active.header_note"></div>
                                </div>
                            </template>

                            {{-- DIVIDERS --}}
                            <template x-if="blk.id.startsWith('divider_')">
                                <div :style="`border-top: ${active.divider_style === 'double' ? '3px double' : '1.5px ' + active.divider_style} ${active.accent_color}; margin: 8px 0; opacity: 0.7;`"></div>
                            </template>

                            {{-- KOT PRIORITY --}}
                            <template x-if="mode === 'kot' && blk.id === 'priority' && active.fields.show_priority">
                                <div :style="`background:${active.accent_color}; color:#fff; text-align:center; padding:4px 6px; font-weight:bold; margin:4px 0; letter-spacing:0.8px;`">
                                    *** PRIORITY / RUSH ORDER ***
                                </div>
                            </template>

                            {{-- KOT TABLE BANNER --}}
                            <template x-if="mode === 'kot' && blk.id === 'table_banner' && active.fields.show_table_banner">
                                <div style="font-weight:bold; font-size:1.3em;" :style="`color:${active.accent_color}`" x-text="'TABLE: ' + sample.table"></div>
                            </template>

                            {{-- META --}}
                            <template x-if="blk.id === 'meta'">
                                <div>
                                    <div x-show="mode === 'bill' && active.fields.show_invoice_no">Inv #: <strong x-text="sample.invoice_number"></strong></div>
                                    <div x-show="active.fields.show_order_no" x-text="(mode === 'kot' ? 'Order #: ' : 'Order: ') + sample.order_number + (mode === 'bill' ? ' (' + sample.order_type + ')' : '')"></div>
                                    <div x-show="active.fields.show_date" x-text="(mode === 'kot' ? 'Time: ' : 'Date: ') + sample.date"></div>
                                    <div x-show="mode === 'bill' && active.fields.show_cashier" x-text="'Cashier: ' + sample.cashier"></div>
                                    <div x-show="active.fields.show_waiter" x-text="'Waiter: ' + sample.waiter"></div>
                                    <div x-show="mode === 'kot' && active.fields.show_station" x-text="'Station: ' + sample.station"></div>
                                    <div x-show="mode === 'bill' && active.fields.show_table">Table: <strong x-text="sample.table"></strong></div>
                                    <div x-show="active.fields.show_customer" x-text="'Customer: ' + sample.customer"></div>
                                </div>
                            </template>

                            {{-- BILL ITEMS --}}
                            <template x-if="mode === 'bill' && blk.id === 'items'">
                                <table style="width:100%; border-collapse:collapse;">
                                    <tr style="font-weight:bold;" :style="`color:${active.accent_color}`">
                                        <td style="padding:2px 0;">Item</td>
                                        <td style="text-align:right; padding:2px 6px;">Qty</td>
                                        <td style="text-align:right; padding:2px 0;">Amount</td>
                                    </tr>
                                    <template x-for="it in sample.items" :key="it.name">
                                        <tr>
                                            <td style="vertical-align:top; padding:2px 4px 2px 0;">
                                                <span x-text="it.name + (it.variation ? ' (' + it.variation + ')' : '')"></span>
                                                <div x-show="active.fields.show_modifiers && it.modifiers" style="font-size:0.86em; opacity:0.8;" x-text="'+ ' + it.modifiers"></div>
                                                <div x-show="active.fields.show_notes && it.note" style="font-size:0.86em; font-style:italic;" x-text="'Note: ' + it.note"></div>
                                            </td>
                                            <td style="text-align:right; vertical-align:top; padding:2px 6px; white-space:nowrap;" x-text="it.qty"></td>
                                            <td style="text-align:right; vertical-align:top; padding:2px 0; white-space:nowrap;" x-text="fmt(it.line_total)"></td>
                                        </tr>
                                    </template>
                                </table>
                            </template>

                            {{-- KOT ITEMS --}}
                            <template x-if="mode === 'kot' && blk.id === 'items'">
                                <div>
                                    <template x-for="it in sample.items" :key="it.name">
                                        <div style="margin-bottom:8px;">
                                            <div style="font-weight:bold; font-size:1.12em;" x-text="it.qty + '× ' + it.name + (it.variation ? ' (' + it.variation + ')' : '')"></div>
                                            <div x-show="active.fields.show_modifiers && it.modifiers" style="font-size:0.92em; padding-left:10px;" x-text="'+ ' + it.modifiers"></div>
                                            <div x-show="active.fields.show_notes && it.note" style="font-size:0.92em; font-weight:bold; padding-left:10px;" x-text="'NOTE: ' + it.note"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            {{-- KOT KITCHEN NOTE --}}
                            <template x-if="mode === 'kot' && blk.id === 'kitchen_note' && active.fields.show_kitchen_note">
                                <div style="margin-top:4px; font-weight:bold;">
                                    <div :style="`border-top: 1.5px ${active.divider_style} ${active.accent_color}; margin: 6px 0;`"></div>
                                    <div x-text="'KITCHEN NOTE: ' + sample.kitchen_notes"></div>
                                </div>
                            </template>

                            {{-- KOT ITEM SUMMARY --}}
                            <template x-if="mode === 'kot' && blk.id === 'item_summary' && active.fields.show_item_count">
                                <div>
                                    <div :style="`border-top: 1.5px ${active.divider_style} ${active.accent_color}; margin: 6px 0;`"></div>
                                    <div style="display:flex; justify-content:space-between; font-weight:bold;">
                                        <span>Total Items</span>
                                        <span x-text="sample.items.length + ' lines / ' + sample.items.reduce((s,i)=>s+i.qty,0) + ' qty'"></span>
                                    </div>
                                </div>
                            </template>

                            {{-- BILL TOTALS --}}
                            <template x-if="mode === 'bill' && blk.id === 'totals'">
                                <table style="width:100%; border-collapse:collapse;">
                                    <tr x-show="active.fields.show_subtotal"><td>Subtotal</td><td style="text-align:right;" x-text="fmt(sample.subtotal)"></td></tr>
                                    <tr x-show="active.fields.show_discounts && sample.discounts > 0"><td>Discounts</td><td style="text-align:right;" x-text="'-' + fmt(sample.discounts)"></td></tr>
                                    <tr x-show="active.fields.show_service_charge && sample.sc_amount > 0"><td x-text="'Service Charge (' + sample.sc_rate + '%)'"></td><td style="text-align:right;" x-text="fmt(sample.sc_amount)"></td></tr>
                                    <tr x-show="active.fields.show_tax"><td x-text="'Tax (' + sample.tax_rate + '%)'"></td><td style="text-align:right;" x-text="fmt(sample.tax_amount)"></td></tr>
                                    <tr style="font-weight:bold; font-size:1.15em;" :style="`color:${active.accent_color}`">
                                        <td style="padding-top:4px;" x-text="'GRAND TOTAL (' + sample.currency + ')'"></td>
                                        <td style="text-align:right; padding-top:4px; white-space:nowrap;" x-text="fmt(sample.grand_total)"></td>
                                    </tr>
                                </table>
                            </template>

                            {{-- BILL PAYMENTS --}}
                            <template x-if="mode === 'bill' && blk.id === 'payments'">
                                <table style="width:100%; border-collapse:collapse;">
                                    <tr x-show="active.fields.show_payments"><td>Paid (CASH)</td><td style="text-align:right;" x-text="fmt(sample.paid)"></td></tr>
                                    <tr x-show="active.fields.show_balance" style="font-weight:bold;"><td>Balance Due</td><td style="text-align:right;" x-text="fmt(sample.balance_due)"></td></tr>
                                </table>
                            </template>

                            {{-- PROMO BOX --}}
                            <template x-if="mode === 'bill' && blk.id === 'promo' && active.promo_badge">
                                <div :style="`border:1px dashed ${active.accent_color}; color:${active.accent_color}; padding:6px 8px; margin:6px 0; text-align:center; font-weight:bold; font-size:0.92em;`" x-text="active.promo_badge"></div>
                            </template>

                            {{-- QR CODE --}}
                            <template x-if="mode === 'bill' && blk.id === 'qr' && active.show_qr">
                                <div style="text-align:center; margin:8px 0;">
                                    <div :style="`display:inline-block; padding:6px; border:1px solid ${active.accent_color}; background:#fff;`">
                                        <svg width="70" height="70" viewBox="0 0 21 21" shape-rendering="crispEdges">
                                            <rect width="21" height="21" fill="#fff"/>
                                            <path d="M1 1h7v7H1zM2 2v5h5V2zM3 3h3v3H3zM13 1h7v7h-7zM14 2v5h5V2zM15 3h3v3h-3zM1 13h7v7H1zM2 14v5h5v-5zM3 15h3v3H3zM10 2h1v3h-1zM10 7h2v2h-2zM1 10h4v1H1zM7 10h2v2H7zM11 11h2v2h-2zM14 10h3v1h-3zM18 11h2v3h-2zM10 15h2v2h-2zM13 14h2v3h-2zM16 15h4v2h-4zM10 19h3v1h-3zM15 18h2v2h-2zM19 18h1v2h-1z" :fill="active.accent_color"/>
                                        </svg>
                                    </div>
                                    <div style="font-size:0.82em; font-weight:bold; margin-top:2px;" x-text="active.qr_label || 'Scan for Digital Menu'"></div>
                                </div>
                            </template>

                            {{-- FOOTER --}}
                            <template x-if="blk.id === 'footer' && active.fields.show_footer">
                                <div style="text-align:center; margin-top:8px;">
                                    <div x-show="active.footer_text" style="font-weight:bold;" x-text="active.footer_text"></div>
                                    <div x-show="active.footer_subtext" style="font-size:0.85em; opacity:0.75; margin-top:2px;" x-text="active.footer_subtext"></div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </div>

            <p class="mt-5 text-[11px] font-medium text-indigo-900/60">
                Tip: Click any section on the bill to edit it, or drag &amp; drop sections directly to reorder them.
            </p>
        </main>
    </div>

    {{-- Toast Container --}}
    <div class="fixed bottom-4 right-4 z-[60] flex flex-col gap-2">
        <template x-for="t in toasts" :key="t.id">
            <div x-transition :class="t.type === 'error' ? 'bg-rose-600' : 'bg-[#1c1d52]'"
                 class="rounded-xl px-4 py-2.5 text-sm font-medium text-white shadow-lg" x-text="t.msg"></div>
        </template>
    </div>

    <script>
    function printDesigner() {
        return {
            mode: @json($initialTab),
            toolTab: 'brand',
            zoom: 110,
            saving: false,
            uploading: false,
            selectedBlock: null,
            dragIdx: null,
            toasts: [],
            bill: @json($billTemplate),
            kot: @json($kotTemplate),
            sample: @json($samplePayload),
            get active() { return this.mode === 'kot' ? this.kot : this.bill; },
            get previewUrl() { return this.mode === 'kot' ? this.sample.kot_preview_url : this.sample.bill_preview_url; },
            get fieldLabels() {
                if (this.mode === 'kot') {
                    return [
                        { key: 'show_branch', label: 'Branch Name' },
                        { key: 'show_priority', label: 'Rush Banner' },
                        { key: 'show_table_banner', label: 'Table Banner' },
                        { key: 'show_order_no', label: 'Order #' },
                        { key: 'show_date', label: 'Time / Date' },
                        { key: 'show_waiter', label: 'Waiter' },
                        { key: 'show_station', label: 'Station' },
                        { key: 'show_customer', label: 'Customer' },
                        { key: 'show_modifiers', label: 'Add-ons' },
                        { key: 'show_notes', label: 'Item Notes' },
                        { key: 'show_kitchen_note', label: 'Kitchen Note' },
                        { key: 'show_item_count', label: 'Item Count' },
                        { key: 'show_footer', label: 'Footer' },
                    ];
                }
                return [
                    { key: 'show_branch', label: 'Branch' },
                    { key: 'show_address', label: 'Address' },
                    { key: 'show_phone', label: 'Phone' },
                    { key: 'show_vat', label: 'VAT #' },
                    { key: 'show_invoice_no', label: 'Invoice #' },
                    { key: 'show_order_no', label: 'Order #' },
                    { key: 'show_date', label: 'Date/Time' },
                    { key: 'show_cashier', label: 'Cashier' },
                    { key: 'show_waiter', label: 'Waiter' },
                    { key: 'show_table', label: 'Table' },
                    { key: 'show_customer', label: 'Customer' },
                    { key: 'show_modifiers', label: 'Add-ons' },
                    { key: 'show_notes', label: 'Item Notes' },
                    { key: 'show_subtotal', label: 'Subtotal' },
                    { key: 'show_discounts', label: 'Discounts' },
                    { key: 'show_service_charge', label: 'Service Chg' },
                    { key: 'show_tax', label: 'Tax' },
                    { key: 'show_payments', label: 'Payments' },
                    { key: 'show_balance', label: 'Balance Due' },
                    { key: 'show_footer', label: 'Footer' },
                ];
            },
            init() { setTimeout(() => window.refreshIcons(), 100); },
            fmt(v) { return Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
            toast(msg, type = 'success') {
                const id = Date.now() + Math.random();
                this.toasts.push({ id, msg, type });
                setTimeout(() => this.toasts = this.toasts.filter(t => t.id !== id), 3500);
            },
            syncBlockToggle(id, enabled) {
                const blk = this.active.blocks.find(b => b.id === id);
                if (blk) blk.enabled = !!enabled;
            },
            moveBlock(idx, delta) {
                const to = idx + delta;
                if (to < 0 || to >= this.active.blocks.length) return;
                const item = this.active.blocks.splice(idx, 1)[0];
                this.active.blocks.splice(to, 0, item);
            },
            dropBlock(toIdx) {
                if (this.dragIdx === null || this.dragIdx === toIdx) return;
                const item = this.active.blocks.splice(this.dragIdx, 1)[0];
                this.active.blocks.splice(toIdx, 0, item);
                this.dragIdx = null;
            },
            applyPreset(name) {
                const t = this.active;
                if (name === 'classic') {
                    Object.assign(t, { font_family: "'Courier New', monospace", accent_color: '#000000', divider_style: 'dashed', border_style: 'none', font_size: 11.5, paper_width: '80' });
                } else if (name === 'indigo') {
                    Object.assign(t, { font_family: "'Inter', system-ui, sans-serif", accent_color: '#1c1d52', divider_style: 'solid', border_style: 'none', font_size: 11, paper_width: '80' });
                } else if (name === 'minimal') {
                    Object.assign(t, { font_family: "'Inter', system-ui, sans-serif", accent_color: '#334155', divider_style: 'dotted', border_style: 'none', font_size: 11, padding: 18 });
                } else if (name === 'boxed') {
                    Object.assign(t, { font_family: "'Inter', system-ui, sans-serif", accent_color: '#1c1d52', divider_style: 'solid', border_style: 'solid', font_size: 11, padding: 16 });
                } else if (name === 'serif') {
                    Object.assign(t, { font_family: "'Georgia', serif", accent_color: '#1c1d52', divider_style: 'double', border_style: 'double', font_size: 11.5, padding: 18 });
                } else if (name === 'compact') {
                    Object.assign(t, { font_family: "'Courier New', monospace", accent_color: '#000000', divider_style: 'dashed', border_style: 'none', font_size: 10, padding: 8, paper_width: '58' });
                }
                this.toast('Applied "' + name + '" preset!');
            },
            async uploadLogo(ev) {
                const file = ev.target.files?.[0];
                if (!file) return;
                this.uploading = true;
                try {
                    const fd = new FormData();
                    fd.append('logo', file);
                    const res = await fetch('{{ route("print-designer.logo") }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                        body: fd
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Upload failed');
                    this.bill.logo_url = data.url;
                    this.kot.logo_url = data.url;
                    this.active.show_logo = true;
                    this.syncBlockToggle('logo', true);
                    this.toast('Logo uploaded!');
                } catch (e) {
                    this.toast(e.message, 'error');
                } finally {
                    this.uploading = false;
                    ev.target.value = '';
                }
            },
            async removeLogo() {
                const res = await fetch('{{ route("print-designer.logo.delete") }}', {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
                });
                if (res.ok) {
                    this.bill.logo_url = null;
                    this.kot.logo_url = null;
                    this.toast('Logo removed.');
                }
            },
            async saveTemplate() {
                this.saving = true;
                try {
                    const res = await fetch('{{ route("print-designer.save") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ type: this.mode, template: this.active })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Failed to save design');
                    if (this.mode === 'kot') this.kot = data.template;
                    else this.bill = data.template;
                    this.toast(data.message);
                } catch (e) {
                    this.toast(e.message, 'error');
                } finally {
                    this.saving = false;
                }
            },
            async resetTemplate() {
                const res = await fetch('{{ route("print-designer.reset") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ type: this.mode })
                });
                const data = await res.json();
                if (res.ok) {
                    if (this.mode === 'kot') this.kot = data.template;
                    else this.bill = data.template;
                    this.toast(data.message);
                }
            }
        };
    }
    </script>
</body>
</html>
