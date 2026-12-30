<?php

namespace Database\Seeders;

use App\Models\AppNotification;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\CashierShift;
use App\Models\CashMovement;
use App\Models\CashRegister;
use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\DeliveryOrder;
use App\Models\DeliveryZone;
use App\Models\DiningArea;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\GoodsReceivedNote;
use App\Models\GoodsReceivedNoteItem;
use App\Models\Ingredient;
use App\Models\IngredientCategory;
use App\Models\InventoryBatch;
use App\Models\InventoryMovement;
use App\Models\InventoryStock;
use App\Models\Invoice;
use App\Models\KitchenTicket;
use App\Models\KitchenTicketItem;
use App\Models\LoyaltyTransaction;
use App\Models\MeasurementUnit;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\MenuModifier;
use App\Models\MenuVariation;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\RestaurantTable;
use App\Models\Role;
use App\Models\StaffShift;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\UnitConversion;
use App\Models\User;
use App\Services\SettingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RbacSeeder::class);

        $roles = Role::pluck('id', 'slug');

        // 1. Branches (2)
        $colombo = Branch::updateOrCreate(['code' => 'CMB-01'], [
            'name' => 'Colombo Flagship',
            'address' => '42 Galle Road, Colombo 03',
            'city' => 'Colombo',
            'phone' => '+94 11 234 5678',
            'email' => 'colombo@restaurant365.lk',
            'tax_number' => 'VAT-LK-10482910',
            'opening_time' => '08:00:00',
            'closing_time' => '23:00:00',
            'is_active' => true,
            'is_default' => true,
        ]);

        $kandy = Branch::updateOrCreate(['code' => 'KDY-01'], [
            'name' => 'Kandy Lakeview',
            'address' => '18 Sangaraja Mawatha, Kandy',
            'city' => 'Kandy',
            'phone' => '+94 81 223 4455',
            'email' => 'kandy@restaurant365.lk',
            'tax_number' => 'VAT-LK-10482911',
            'opening_time' => '09:00:00',
            'closing_time' => '22:30:00',
            'is_active' => true,
            'is_default' => false,
        ]);

        // 2. Default Settings
        $settings = [
            ['restaurant_name', 'Restaurant365', 'general', 'string'],
            ['tagline', 'Fine Casual Dining & Sri Lankan Fusion', 'general', 'string'],
            ['address', '42 Galle Road, Colombo 03, Sri Lanka', 'general', 'string'],
            ['phone', '+94 11 234 5678', 'general', 'string'],
            ['email', 'hello@restaurant365.lk', 'general', 'string'],
            ['currency', 'LKR', 'general', 'string'],
            ['timezone', 'Asia/Colombo', 'general', 'string'],
            ['tax_rate', '8', 'billing', 'number'],
            ['service_charge_rate', '10', 'billing', 'number'],
            ['invoice_prefix', 'INV', 'billing', 'string'],
            ['loyalty_points_per_100', '1', 'billing', 'number'],
            ['receipt_header', 'Thank you for dining with us!', 'receipt', 'string'],
            ['receipt_footer', 'Powered by Restaurant365 • VAT Reg: VAT-LK-10482910', 'receipt', 'string'],
            ['receipt_paper_width', '80mm', 'receipt', 'string'],
            ['printer_driver', 'browser', 'printer', 'string'],
            ['printer_network_ip', '192.168.1.200', 'printer', 'string'],
            ['printer_network_port', '9100', 'printer', 'number'],
            ['stock_consumption_stage', 'sent_to_kitchen', 'inventory', 'string'],
            ['kds_delayed_minutes', '15', 'kds', 'number'],
            ['enable_online_ordering', '1', 'online', 'boolean'],
            ['enable_qr_ordering', '1', 'online', 'boolean'],
            ['theme_accent', '#f97316', 'appearance', 'string'],
            ['enabled_payment_methods', json_encode(['cash', 'card', 'bank_transfer', 'qr']), 'billing', 'json'],
        ];
        foreach ($settings as [$key, $val, $group, $type]) {
            SettingService::set($key, $val, $group, $type);
        }

        // 3. Users (All 9 roles + Kandy Manager)
        $devPassword = Hash::make('Password@123');
        $userData = [
            ['admin@restaurant365.lk', 'Nimal Perera', 'super_admin', $colombo->id, '+94 77 100 0001', [$colombo->id, $kandy->id], '1111'],
            ['owner@restaurant365.lk', 'Roshan Jayawardena', 'owner', $colombo->id, '+94 77 100 0002', [$colombo->id, $kandy->id], '1234'],
            ['manager@restaurant365.lk', 'Chamari Fernando', 'branch_manager', $colombo->id, '+94 77 100 0003', [$colombo->id], '2222'],
            ['kandymanager@restaurant365.lk', 'Suresh Bandara', 'branch_manager', $kandy->id, '+94 77 100 0004', [$kandy->id], '2233'],
            ['cashier@restaurant365.lk', 'Kasun Silva', 'cashier', $colombo->id, '+94 77 100 0005', [$colombo->id], '3333'],
            ['waiter@restaurant365.lk', 'Dinesh Kumara', 'waiter', $colombo->id, '+94 77 100 0006', [$colombo->id], '4444'],
            ['chef@restaurant365.lk', 'Anura Rajapaksha', 'chef', $colombo->id, '+94 77 100 0007', [$colombo->id], '5555'],
            ['inventory@restaurant365.lk', 'Dilani Wickramasinghe', 'inventory_manager', $colombo->id, '+94 77 100 0008', [$colombo->id, $kandy->id], '6666'],
            ['accountant@restaurant365.lk', 'Pradeep Gunasekara', 'accountant', $colombo->id, '+94 77 100 0009', [$colombo->id, $kandy->id], '7777'],
            ['customer@restaurant365.lk', 'Tharushi De Silva', 'customer', $colombo->id, '+94 77 100 0010', [$colombo->id], null],
        ];

        $users = [];
        foreach ($userData as [$email, $name, $roleSlug, $branchId, $phone, $branchIds, $pin]) {
            $u = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'role_id' => $roles[$roleSlug],
                'default_branch_id' => $branchId,
                'phone' => $phone,
                'password' => $devPassword,
                'pin_code' => $pin,
                'is_active' => true,
                'email_verified_at' => now(),
            ]);
            $sync = [];
            foreach ($branchIds as $bid) {
                $sync[$bid] = ['is_primary' => $bid === $branchId];
            }
            $u->branches()->sync($sync);
            $users[$roleSlug . ($email === 'kandymanager@restaurant365.lk' ? '_kandy' : '')] = $u;
        }

        // 4. Dining Areas & 20 Tables
        $mainHall = DiningArea::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Main Hall'], ['floor_level' => 'Ground Floor', 'sort_order' => 1]);
        $terrace = DiningArea::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Garden Terrace'], ['floor_level' => 'Ground Floor', 'sort_order' => 2]);
        $rooftop = DiningArea::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Rooftop Lounge'], ['floor_level' => 'Level 3', 'sort_order' => 3]);
        $lakeDeck = DiningArea::firstOrCreate(['branch_id' => $kandy->id, 'name' => 'Lakeview Deck'], ['floor_level' => 'First Floor', 'sort_order' => 1]);

        $tables = [];
        $tableSpecs = [
            [$colombo->id, $mainHall->id, 'T01', 'Window Booth 1', 4, 'rectangle'],
            [$colombo->id, $mainHall->id, 'T02', 'Window Booth 2', 4, 'rectangle'],
            [$colombo->id, $mainHall->id, 'T03', 'Center Table 3', 2, 'round'],
            [$colombo->id, $mainHall->id, 'T04', 'Center Table 4', 4, 'square'],
            [$colombo->id, $mainHall->id, 'T05', 'Family Table 5', 6, 'rectangle'],
            [$colombo->id, $mainHall->id, 'T06', 'Family Table 6', 8, 'rectangle'],
            [$colombo->id, $terrace->id, 'G01', 'Garden Duo 1', 2, 'round'],
            [$colombo->id, $terrace->id, 'G02', 'Garden Quad 2', 4, 'square'],
            [$colombo->id, $terrace->id, 'G03', 'Garden Quad 3', 4, 'square'],
            [$colombo->id, $terrace->id, 'G04', 'Garden Pavilion', 6, 'rectangle'],
            [$colombo->id, $rooftop->id, 'R01', 'Sky Lounge 1', 4, 'round'],
            [$colombo->id, $rooftop->id, 'R02', 'Sky Lounge 2', 4, 'round'],
            [$colombo->id, $rooftop->id, 'R03', 'Sky VIP 3', 6, 'rectangle'],
            [$colombo->id, $rooftop->id, 'R04', 'Sky Corner 4', 2, 'square'],
            [$kandy->id, $lakeDeck->id, 'K01', 'Lake Table 1', 2, 'round'],
            [$kandy->id, $lakeDeck->id, 'K02', 'Lake Table 2', 4, 'square'],
            [$kandy->id, $lakeDeck->id, 'K03', 'Lake Table 3', 4, 'square'],
            [$kandy->id, $lakeDeck->id, 'K04', 'Lake Table 4', 6, 'rectangle'],
            [$kandy->id, $lakeDeck->id, 'K05', 'Lake VIP 5', 8, 'rectangle'],
            [$kandy->id, $lakeDeck->id, 'K06', 'Lake Terrace 6', 4, 'round'],
        ];
        foreach ($tableSpecs as $idx => [$bid, $aid, $num, $name, $cap, $shape]) {
            $tables[$num] = RestaurantTable::updateOrCreate(
                ['branch_id' => $bid, 'table_number' => $num],
                [
                    'dining_area_id' => $aid,
                    'name' => $name,
                    'capacity' => $cap,
                    'status' => 'available',
                    'shape' => $shape,
                    'position_x' => ($idx % 4) * 140,
                    'position_y' => intdiv($idx, 4) * 120,
                    'qr_token' => RestaurantTable::where('branch_id', $bid)->where('table_number', $num)->value('qr_token') ?? Str::random(32),
                    'is_active' => true,
                ]
            );
        }

        // 5. Delivery Zones
        DeliveryZone::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Colombo 01 - 04'], ['charge' => 300, 'min_order_amount' => 1500, 'estimated_minutes' => 30]);
        DeliveryZone::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Colombo 05 - 08'], ['charge' => 450, 'min_order_amount' => 2000, 'estimated_minutes' => 45]);
        DeliveryZone::firstOrCreate(['branch_id' => $colombo->id, 'name' => 'Dehiwala / Mount Lavinia'], ['charge' => 600, 'min_order_amount' => 2500, 'estimated_minutes' => 55]);
        DeliveryZone::firstOrCreate(['branch_id' => $kandy->id, 'name' => 'Kandy City Center'], ['charge' => 250, 'min_order_amount' => 1200, 'estimated_minutes' => 30]);
        DeliveryZone::firstOrCreate(['branch_id' => $kandy->id, 'name' => 'Peradeniya / Katugastota'], ['charge' => 450, 'min_order_amount' => 2000, 'estimated_minutes' => 45]);

        // 6. Cash Registers
        $regCmb = CashRegister::firstOrCreate(['code' => 'REG-CMB-1'], ['branch_id' => $colombo->id, 'name' => 'Main Counter POS 1']);
        $regKdy = CashRegister::firstOrCreate(['code' => 'REG-KDY-1'], ['branch_id' => $kandy->id, 'name' => 'Kandy Counter POS 1']);

        // 7. Menu Categories (10)
        $catSpecs = [
            ['Rice', 'rice', 'Main Kitchen', 'orange'],
            ['Fried Rice', 'fried-rice', 'Wok Station', 'amber'],
            ['Kottu', 'kottu', 'Kottu Grill', 'red'],
            ['Burgers', 'burgers', 'Grill Station', 'orange'],
            ['Pizza', 'pizza', 'Pizza Oven', 'rose'],
            ['Seafood', 'seafood', 'Main Kitchen', 'sky'],
            ['Chicken', 'chicken', 'Grill Station', 'amber'],
            ['Vegetarian', 'vegetarian', 'Main Kitchen', 'emerald'],
            ['Beverages', 'beverages', 'Bar Station', 'indigo'],
            ['Desserts', 'desserts', 'Dessert Bar', 'pink'],
        ];
        $categories = [];
        foreach ($catSpecs as $i => [$name, $slug, $station, $color]) {
            $categories[$slug] = MenuCategory::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'description' => "Freshly prepared {$name} dishes.",
                'image' => "/images/menu/{$slug}.svg",
                'color' => $color,
                'kitchen_station' => $station,
                'sort_order' => $i + 1,
                'is_active' => true,
            ]);
        }

        // 8. Modifiers
        $modifiers = [];
        foreach ([
            ['Extra Cheese', 'Add-ons', 250],
            ['Bullseye Egg', 'Add-ons', 180],
            ['Extra Spicy Sambol', 'Spice Level', 0],
            ['Mild Spice', 'Spice Level', 0],
            ['Garlic Mayo Dip', 'Sauces', 150],
            ['Chili Paste', 'Sauces', 120],
            ['Extra Chicken', 'Proteins', 450],
            ['Extra Prawns', 'Proteins', 650],
        ] as [$mName, $group, $price]) {
            $modifiers[] = MenuModifier::firstOrCreate(['name' => $mName], ['group_name' => $group, 'price' => $price, 'is_active' => true]);
        }

        // 9. Menu Items (60 items across 10 categories)
        $menuCatalog = [
            'rice' => [
                ['Sri Lankan Rice & Curry (Chicken)', 950, 420, false, true, 12],
                ['Sri Lankan Rice & Curry (Fish)', 980, 430, false, true, 12],
                ['Yellow Rice with Cashew Curry', 1150, 480, true, false, 15],
                ['Chicken Biryani', 1650, 680, false, true, 20],
                ['Mutton Biryani', 2350, 1050, false, true, 25],
                ['Prawn Nasi Goreng', 1950, 820, false, true, 18],
            ],
            'fried-rice' => [
                ['Chicken Fried Rice', 1350, 520, false, false, 15],
                ['Egg Fried Rice', 980, 360, true, false, 12],
                ['Seafood Fried Rice', 1750, 740, false, false, 16],
                ['Mixed Fried Rice', 1850, 790, false, true, 16],
                ['Beef Fried Rice', 1680, 720, false, true, 16],
                ['Vegetable Fried Rice', 920, 340, true, false, 12],
            ],
            'kottu' => [
                ['Chicken Kottu', 1250, 490, false, true, 15],
                ['Cheese Chicken Kottu', 1650, 650, false, true, 18],
                ['Dolphin Kottu', 1550, 620, false, true, 18],
                ['Beef Kottu', 1580, 640, false, true, 16],
                ['Seafood Kottu', 1850, 780, false, true, 18],
                ['Vegetable Kottu', 950, 350, true, true, 14],
            ],
            'burgers' => [
                ['Classic Chicken Burger', 1250, 520, false, false, 14],
                ['Crispy Zinger Burger', 1480, 610, false, true, 15],
                ['Double Smash Beef Burger', 1950, 860, false, false, 16],
                ['Grilled Halloumi Burger', 1550, 670, true, false, 14],
                ['BBQ Chicken Melt Burger', 1620, 690, false, false, 15],
                ['Fiery Lava Chicken Burger', 1590, 640, false, true, 15],
            ],
            'pizza' => [
                ['Margherita Pizza', 1850, 680, true, false, 18],
                ['Tandoori Chicken Pizza', 2450, 960, false, true, 20],
                ['Devilled Chicken Pizza', 2550, 990, false, true, 20],
                ['Seafood Supreme Pizza', 2950, 1250, false, false, 22],
                ['Four Cheese Pizza', 2350, 910, true, false, 18],
                ['Pepperoni Feast Pizza', 2750, 1120, false, false, 20],
            ],
            'seafood' => [
                ['Hot Butter Cuttlefish', 2150, 920, false, true, 18],
                ['Garlic Butter Prawns', 2450, 1080, false, false, 18],
                ['Grilled Seer Fish Steak', 2650, 1150, false, false, 20],
                ['Devilled Prawns', 2350, 1020, false, true, 16],
                ['Negombo Crab Curry', 3450, 1550, false, true, 25],
                ['Crispy Calamari Rings', 1650, 680, false, false, 14],
            ],
            'chicken' => [
                ['Devilled Chicken', 1650, 670, false, true, 16],
                ['BBQ Grilled Half Chicken', 2150, 890, false, false, 22],
                ['Crispy Chicken Wings (8 pcs)', 1450, 580, false, true, 15],
                ['Honey Garlic Chicken', 1750, 710, false, false, 16],
                ['Black Pepper Chicken', 1680, 690, false, true, 16],
                ['Chicken Cordon Bleu', 2250, 940, false, false, 20],
            ],
            'vegetarian' => [
                ['Paneer Butter Masala', 1550, 610, true, false, 16],
                ['Devilled Mushroom', 1280, 480, true, true, 14],
                ['Crispy Cauliflower Bites', 1120, 410, true, true, 14],
                ['Dhal Tadka & Naan', 980, 340, true, false, 12],
                ['Mediterranean Quinoa Bowl', 1480, 590, true, false, 12],
                ['Stir-Fried Garlic Broccoli', 1050, 390, true, false, 10],
            ],
            'beverages' => [
                ['Fresh King Coconut', 350, 140, true, false, 3],
                ['Iced Milo Dinosaur', 680, 240, true, false, 5],
                ['Passion Fruit Mojito', 750, 260, true, false, 5],
                ['Mango Lassi', 690, 250, true, false, 5],
                ['Ceylon Iced Tea', 480, 130, true, false, 4],
                ['Cappuccino', 650, 220, true, false, 5],
            ],
            'desserts' => [
                ['Classic Watalappan', 680, 240, true, false, 5],
                ['Chocolate Lava Cake', 1150, 420, true, false, 12],
                ['Curd & Kithul Treacle', 580, 210, true, false, 4],
                ['Caramel Biscuit Pudding', 720, 270, true, false, 5],
                ['Mango Sorbet Trio', 690, 250, true, false, 4],
                ['New York Cheesecake', 1250, 480, true, false, 5],
            ],
        ];

        $menuItems = [];
        $skuCounter = 1;
        foreach ($menuCatalog as $catSlug => $rows) {
            $cat = $categories[$catSlug];
            foreach ($rows as $idx => [$name, $price, $cost, $veg, $spicy, $prep]) {
                $slug = Str::slug($name);
                $item = MenuItem::updateOrCreate(['slug' => $slug], [
                    'category_id' => $cat->id,
                    'sku' => sprintf('MNU-%03d', $skuCounter++),
                    'name' => $name,
                    'description' => "Signature {$name} prepared fresh to order using premium local ingredients.",
                    'image' => "/images/menu/{$catSlug}.svg",
                    'base_price' => $price,
                    'cost_price' => $cost,
                    'tax_rate' => 8,
                    'kitchen_station' => $cat->kitchen_station,
                    'prep_time_minutes' => $prep,
                    'is_veg' => $veg,
                    'is_spicy' => $spicy,
                    'is_featured' => $idx === 0,
                    'is_available' => true,
                    'is_online_visible' => true,
                    'offer_price' => ($skuCounter === 8) ? 1190 : null,
                    'offer_starts_at' => ($skuCounter === 8) ? now()->subDay() : null,
                    'offer_ends_at' => ($skuCounter === 8) ? now()->addDays(14) : null,
                    'sort_order' => $idx + 1,
                    'is_active' => true,
                ]);

                if (in_array($catSlug, ['rice', 'fried-rice', 'kottu', 'pizza'], true)) {
                    MenuVariation::updateOrCreate(['menu_item_id' => $item->id, 'name' => 'Regular'], ['price_adjustment' => 0, 'selling_price' => $price, 'is_default' => true]);
                    MenuVariation::updateOrCreate(['menu_item_id' => $item->id, 'name' => 'Large'], ['price_adjustment' => 350, 'selling_price' => $price + 350, 'is_default' => false]);
                    if (in_array($catSlug, ['fried-rice', 'kottu'], true)) {
                        MenuVariation::updateOrCreate(['menu_item_id' => $item->id, 'name' => 'Family Pack'], ['price_adjustment' => 1100, 'selling_price' => $price + 1100, 'is_default' => false]);
                    }
                }

                $attachMods = array_slice($modifiers, 0, in_array($catSlug, ['beverages', 'desserts'], true) ? 0 : 4);
                if (!empty($attachMods)) {
                    $item->modifiers()->syncWithoutDetaching(collect($attachMods)->pluck('id')->all());
                }

                // Slight branch-specific price example for Kandy
                BranchMenuItem::updateOrCreate(
                    ['branch_id' => $kandy->id, 'menu_item_id' => $item->id],
                    ['custom_price' => $idx === 0 ? $price + 50 : null, 'is_available' => true]
                );

                $menuItems[$name] = $item;
            }
        }

        // 10. Measurement Units & Conversions
        $units = [];
        foreach ([
            ['Kilogram', 'kg', 'weight', false],
            ['Gram', 'g', 'weight', true],
            ['Litre', 'L', 'volume', false],
            ['Millilitre', 'ml', 'volume', true],
            ['Piece', 'pcs', 'count', true],
            ['Box (24 pcs)', 'box', 'package', false],
            ['Dozen', 'doz', 'package', false],
            ['Tablespoon', 'tbsp', 'volume', false],
        ] as [$uName, $sym, $type, $isBase]) {
            $units[$sym] = MeasurementUnit::firstOrCreate(['symbol' => $sym], ['name' => $uName, 'unit_type' => $type, 'is_base' => $isBase]);
        }

        foreach ([
            ['kg', 'g', 1000],
            ['L', 'ml', 1000],
            ['box', 'pcs', 24],
            ['doz', 'pcs', 12],
            ['tbsp', 'ml', 15],
        ] as [$from, $to, $factor]) {
            UnitConversion::updateOrCreate(
                ['from_unit_id' => $units[$from]->id, 'to_unit_id' => $units[$to]->id],
                ['factor' => $factor]
            );
        }

        // 11. Ingredient Categories & 40 Ingredients
        $ingCats = [];
        foreach (['Grains & Flour', 'Meat & Poultry', 'Seafood', 'Dairy & Eggs', 'Vegetables', 'Oils & Sauces', 'Spices', 'Beverages & Baking'] as $cn) {
            $ingCats[$cn] = IngredientCategory::firstOrCreate(['name' => $cn]);
        }

        $ingSpecs = [
            ['Basmati Rice', 'Grains & Flour', 'g', 0.55, 5000, 25000, 18000],
            ['Keeri Samba Rice', 'Grains & Flour', 'g', 0.34, 5000, 20000, 14000],
            ['All-Purpose Flour', 'Grains & Flour', 'g', 0.28, 3000, 15000, 12000],
            ['Godhamba Roti Sheets', 'Grains & Flour', 'pcs', 45.0, 40, 150, 28], // Low stock!
            ['Burger Buns', 'Grains & Flour', 'pcs', 65.0, 30, 100, 64],
            ['Pizza Dough Balls', 'Grains & Flour', 'pcs', 110.0, 25, 80, 45],
            ['Chicken Breast', 'Meat & Poultry', 'g', 1.65, 4000, 15000, 3200], // Low stock!
            ['Whole Chicken', 'Meat & Poultry', 'g', 1.25, 5000, 18000, 9500],
            ['Beef Sirloin', 'Meat & Poultry', 'g', 2.95, 3000, 10000, 5400],
            ['Mutton Boneless', 'Meat & Poultry', 'g', 4.10, 2000, 6000, 3500],
            ['Chicken Sausages', 'Meat & Poultry', 'g', 1.40, 2000, 8000, 4200],
            ['Pepperoni Slices', 'Meat & Poultry', 'g', 3.50, 1000, 4000, 1800],
            ['Jumbo Prawns', 'Seafood', 'g', 3.80, 2500, 8000, 1900], // Low stock!
            ['Cuttlefish', 'Seafood', 'g', 2.90, 2000, 8000, 4100],
            ['Seer Fish Fillet', 'Seafood', 'g', 3.40, 2000, 6000, 3800],
            ['Lagoon Crab', 'Seafood', 'g', 3.90, 2000, 6000, 3200],
            ['Fresh Eggs', 'Dairy & Eggs', 'pcs', 48.0, 60, 240, 180],
            ['Mozzarella Cheese', 'Dairy & Eggs', 'g', 3.20, 2500, 8000, 1800], // Low stock!
            ['Cheddar Slices', 'Dairy & Eggs', 'pcs', 75.0, 40, 150, 90],
            ['Fresh Milk', 'Dairy & Eggs', 'ml', 0.45, 5000, 20000, 11000],
            ['Cooking Cream', 'Dairy & Eggs', 'ml', 1.40, 1500, 5000, 2600],
            ['Butter Unsalted', 'Dairy & Eggs', 'g', 2.80, 1500, 5000, 2900],
            ['Paneer Cubes', 'Dairy & Eggs', 'g', 2.40, 1500, 5000, 2100],
            ['Mixed Vegetables', 'Vegetables', 'g', 0.65, 3000, 12000, 6800],
            ['Onions Red', 'Vegetables', 'g', 0.48, 3000, 15000, 9400],
            ['Tomatoes', 'Vegetables', 'g', 0.52, 2500, 10000, 6200],
            ['Leeks & Carrots', 'Vegetables', 'g', 0.58, 2000, 10000, 5400],
            ['Capsicum', 'Vegetables', 'g', 0.85, 1500, 6000, 3100],
            ['Button Mushrooms', 'Vegetables', 'g', 1.90, 1000, 4000, 2400],
            ['Broccoli', 'Vegetables', 'g', 1.60, 1000, 4000, 1800],
            ['Cooking Oil', 'Oils & Sauces', 'ml', 0.95, 5000, 25000, 14500],
            ['Soy Sauce', 'Oils & Sauces', 'ml', 1.10, 1500, 5000, 3400],
            ['Tomato Pizza Sauce', 'Oils & Sauces', 'ml', 1.35, 2000, 8000, 4800],
            ['Chili Paste', 'Oils & Sauces', 'g', 2.20, 1000, 4000, 2100],
            ['Sri Lankan Curry Powder', 'Spices', 'g', 2.40, 1000, 3000, 2200],
            ['Black Pepper Ground', 'Spices', 'g', 3.10, 500, 2000, 1200],
            ['King Coconuts', 'Beverages & Baking', 'pcs', 140.0, 20, 80, 45],
            ['Milo Powder', 'Beverages & Baking', 'g', 3.10, 1000, 4000, 2400],
            ['Kithul Treacle', 'Beverages & Baking', 'ml', 3.80, 1000, 3000, 1800],
            ['Dark Chocolate Chips', 'Beverages & Baking', 'g', 3.60, 1000, 4000, 2200],
        ];

        $ingredients = [];
        foreach ($ingSpecs as $i => [$name, $catName, $unitSym, $cost, $min, $reorder, $stockCmb]) {
            $ing = Ingredient::updateOrCreate(['sku' => sprintf('ING-%03d', $i + 1)], [
                'category_id' => $ingCats[$catName]->id,
                'base_unit_id' => $units[$unitSym]->id,
                'name' => $name,
                'unit_cost' => $cost,
                'minimum_stock' => $min,
                'reorder_quantity' => $reorder,
                'track_expiry' => in_array($catName, ['Meat & Poultry', 'Seafood', 'Dairy & Eggs', 'Vegetables'], true),
                'is_active' => true,
            ]);
            $ingredients[$name] = $ing;

            foreach ([$colombo->id => $stockCmb, $kandy->id => round($stockCmb * 0.65, 2)] as $bid => $qty) {
                InventoryStock::updateOrCreate(
                    ['branch_id' => $bid, 'ingredient_id' => $ing->id],
                    ['quantity' => $qty, 'average_cost' => $cost]
                );

                if (InventoryMovement::where('branch_id', $bid)->where('ingredient_id', $ing->id)->where('type', 'opening')->doesntExist()) {
                    $batch = null;
                    if ($ing->track_expiry) {
                        $batch = InventoryBatch::create([
                            'branch_id' => $bid,
                            'ingredient_id' => $ing->id,
                            'batch_number' => 'OPN-' . ($bid === $colombo->id ? 'CMB' : 'KDY') . '-' . sprintf('%03d', $i + 1),
                            'quantity_received' => $qty,
                            'quantity_remaining' => $qty,
                            'unit_cost' => $cost,
                            'received_date' => today()->subDays(5),
                            'expiry_date' => $i === 6 ? today()->addDays(3) : today()->addDays(25),
                            'status' => 'active',
                        ]);
                    }
                    InventoryMovement::create([
                        'branch_id' => $bid,
                        'ingredient_id' => $ing->id,
                        'batch_id' => $batch?->id,
                        'type' => 'opening',
                        'quantity' => $qty,
                        'unit_cost' => $cost,
                        'balance_after' => $qty,
                        'notes' => 'Initial opening stock balance',
                        'created_by' => $users['super_admin']->id,
                        'created_at' => now()->subDays(14),
                    ]);
                }
            }
        }

        // 12. Sample Recipes (including exact Chicken Fried Rice example!)
        $recipeDefs = [
            'Chicken Fried Rice' => [
                ['Basmati Rice', 'g', 250],
                ['Chicken Breast', 'g', 100],
                ['Fresh Eggs', 'pcs', 1],
                ['Mixed Vegetables', 'g', 50],
                ['Cooking Oil', 'ml', 20],
                ['Soy Sauce', 'ml', 15],
            ],
            'Chicken Kottu' => [
                ['Godhamba Roti Sheets', 'pcs', 2],
                ['Chicken Breast', 'g', 110],
                ['Fresh Eggs', 'pcs', 1],
                ['Leeks & Carrots', 'g', 80],
                ['Cooking Oil', 'ml', 25],
                ['Sri Lankan Curry Powder', 'g', 8],
            ],
            'Cheese Chicken Kottu' => [
                ['Godhamba Roti Sheets', 'pcs', 2],
                ['Chicken Breast', 'g', 110],
                ['Mozzarella Cheese', 'g', 70],
                ['Fresh Eggs', 'pcs', 1],
                ['Cooking Oil', 'ml', 25],
            ],
            'Classic Chicken Burger' => [
                ['Burger Buns', 'pcs', 1],
                ['Chicken Breast', 'g', 120],
                ['Cheddar Slices', 'pcs', 1],
                ['Tomatoes', 'g', 30],
                ['Cooking Oil', 'ml', 15],
            ],
            'Margherita Pizza' => [
                ['Pizza Dough Balls', 'pcs', 1],
                ['Tomato Pizza Sauce', 'ml', 80],
                ['Mozzarella Cheese', 'g', 140],
            ],
            'Hot Butter Cuttlefish' => [
                ['Cuttlefish', 'g', 220],
                ['All-Purpose Flour', 'g', 50],
                ['Butter Unsalted', 'g', 30],
                ['Capsicum', 'g', 40],
                ['Cooking Oil', 'ml', 40],
            ],
            'Seafood Fried Rice' => [
                ['Basmati Rice', 'g', 250],
                ['Jumbo Prawns', 'g', 70],
                ['Cuttlefish', 'g', 60],
                ['Fresh Eggs', 'pcs', 1],
                ['Cooking Oil', 'ml', 20],
            ],
        ];
        foreach ($recipeDefs as $itemName => $rows) {
            if (!isset($menuItems[$itemName])) {
                continue;
            }
            $mi = $menuItems[$itemName];
            $recipe = Recipe::updateOrCreate(['menu_item_id' => $mi->id, 'menu_variation_id' => null], [
                'name' => $itemName . ' Standard Recipe',
                'yield_quantity' => 1,
                'instructions' => "Prepare fresh {$itemName} according to Restaurant365 SOP.",
                'is_active' => true,
            ]);
            $recipe->ingredients()->delete();
            $totalCost = 0;
            foreach ($rows as [$ingName, $unitSym, $qty]) {
                $ing = $ingredients[$ingName];
                $cost = round($qty * (float) $ing->unit_cost, 4);
                RecipeIngredient::create([
                    'recipe_id' => $recipe->id,
                    'ingredient_id' => $ing->id,
                    'unit_id' => $units[$unitSym]->id,
                    'quantity' => $qty,
                    'wastage_percent' => 0,
                    'computed_cost' => $cost,
                ]);
                $totalCost += $cost;
            }
            $recipe->update(['total_cost' => round($totalCost, 4)]);
            $mi->update(['cost_price' => round($totalCost, 2)]);
        }

        // 13. Suppliers (10)
        $suppliers = [];
        foreach ([
            ['Lanka Fresh Foods', 'Rohan Wijesekera', '+94 11 450 1100', 'orders@lankafresh.lk', 'Pettah, Colombo 11', 'Net 15', 45000],
            ['Ceylon Poultry Farms', 'Samantha Peris', '+94 31 224 8800', 'sales@ceylonpoultry.lk', 'Negombo Road, Ja-Ela', 'Net 30', 62500],
            ['Negombo Catch Seafoods', 'Antony Fernando', '+94 31 222 3399', 'info@negombocatch.lk', 'Lagoon Road, Negombo', 'Net 7', 84000],
            ['Highland Dairy Distributors', 'Priyanka Senanayake', '+94 11 269 4400', 'supply@highlanddist.lk', 'Narahenpita, Colombo 05', 'Net 30', 28000],
            ['Orient Grain Mills', 'Mahesh Ratnayake', '+94 37 222 7788', 'orders@orientgrains.lk', 'Kurunegala', 'Net 30', 0],
            ['Upcountry Veggie Co.', 'Kamal Ekanayake', '+94 52 222 5566', 'fresh@upcountryveg.lk', 'Nuwara Eliya', 'COD', 15000],
            ['Colombo Spice Merchants', 'Farhan Mohamed', '+94 11 232 9900', 'spice@colombospices.lk', 'Sea Street, Colombo 11', 'Net 15', 0],
            ['Bakers Choice Lanka', 'Nadeesha Silva', '+94 11 285 6600', 'hello@bakerschoice.lk', 'Maharagama', 'Net 15', 19500],
            ['Metro Beverages Ltd', 'Arjuna Mendis', '+94 11 291 3344', 'sales@metrobev.lk', 'Kelaniya', 'Net 30', 0],
            ['Serendib Packaging', 'Lakmal Jayasuriya', '+94 11 273 8811', 'orders@serendibpack.lk', 'Ratmalana', 'Net 30', 12000],
        ] as [$sName, $person, $phone, $email, $addr, $terms, $bal]) {
            $suppliers[] = Supplier::firstOrCreate(['name' => $sName], [
                'contact_person' => $person, 'phone' => $phone, 'email' => $email,
                'address' => $addr, 'payment_terms' => $terms, 'outstanding_balance' => $bal,
                'is_active' => true,
            ]);
        }

        // Sample PO & GRN
        if (PurchaseOrder::count() === 0) {
            $po = PurchaseOrder::create([
                'po_number' => 'PO-' . now()->format('ymd') . '-00001',
                'branch_id' => $colombo->id,
                'supplier_id' => $suppliers[1]->id,
                'order_date' => today()->subDays(3),
                'expected_date' => today()->subDay(),
                'status' => 'received',
                'subtotal' => 41250,
                'tax_amount' => 0,
                'discount_amount' => 0,
                'total_amount' => 41250,
                'paid_amount' => 20000,
                'payment_status' => 'partial',
                'created_by' => $users['inventory_manager']->id,
                'approved_by' => $users['branch_manager']->id,
                'approved_at' => now()->subDays(2),
            ]);
            $poItem = PurchaseOrderItem::create([
                'purchase_order_id' => $po->id,
                'ingredient_id' => $ingredients['Chicken Breast']->id,
                'unit_id' => $units['kg']->id,
                'quantity_ordered' => 25,
                'quantity_received' => 25,
                'unit_cost' => 1650,
                'total_cost' => 41250,
            ]);
            $grn = GoodsReceivedNote::create([
                'grn_number' => 'GRN-' . now()->format('ymd') . '-00001',
                'purchase_order_id' => $po->id,
                'branch_id' => $colombo->id,
                'supplier_id' => $suppliers[1]->id,
                'supplier_invoice_number' => 'CPF-8821',
                'received_date' => today()->subDay(),
                'total_amount' => 41250,
                'received_by' => $users['inventory_manager']->id,
            ]);
            GoodsReceivedNoteItem::create([
                'goods_received_note_id' => $grn->id,
                'purchase_order_item_id' => $poItem->id,
                'ingredient_id' => $ingredients['Chicken Breast']->id,
                'unit_id' => $units['kg']->id,
                'quantity_received' => 25,
                'unit_cost' => 1650,
                'batch_number' => 'CPF-B104',
                'expiry_date' => today()->addDays(7),
                'total_cost' => 41250,
            ]);
            SupplierPayment::create([
                'payment_number' => 'SPAY-' . now()->format('ymd') . '-00001',
                'supplier_id' => $suppliers[1]->id,
                'purchase_order_id' => $po->id,
                'branch_id' => $colombo->id,
                'amount' => 20000,
                'method' => 'bank_transfer',
                'reference_number' => 'BOC-TRF-99210',
                'paid_at' => today(),
                'paid_by' => $users['accountant']->id,
            ]);
        }

        // 14. Customers (20)
        $customers = [];
        $custNames = [
            'Tharushi De Silva', 'Kavindu Perera', 'Amaya Fernando', 'Shehan Jayawardena',
            'Oshadi Samarasinghe', 'Ravindu Bandara', 'Nipuni Rajapaksha', 'Isuru Wickramasinghe',
            'Dinithi Gunasekara', 'Lahiru Kumara', 'Sithumi Abeysekera', 'Harsha Senanayake',
            'Piumi Karunaratne', 'Gihan Madushanka', 'Nethmi Herath', 'Chathura Dissanayake',
            'Hansini Wijesinghe', 'Thilina Ranasinghe', 'Sanduni Liyanage', 'Malith Gamage',
        ];
        foreach ($custNames as $idx => $cName) {
            $pts = [2400, 620, 180, 5200, 890][$idx % 5];
            $lvl = $pts >= 5000 ? 'platinum' : ($pts >= 2000 ? 'gold' : ($pts >= 500 ? 'silver' : 'bronze'));
            $customers[] = Customer::firstOrCreate(
                ['phone' => sprintf('+94 77 500 %04d', $idx + 1)],
                [
                    'user_id' => $idx === 0 ? $users['customer']->id : null,
                    'name' => $cName,
                    'email' => Str::slug($cName, '.') . '@example.lk',
                    'address' => ($idx + 10) . ' Park Street, Colombo 0' . (($idx % 7) + 1),
                    'city' => $idx < 15 ? 'Colombo' : 'Kandy',
                    'membership_level' => $lvl,
                    'loyalty_points' => $pts,
                    'discount_percent' => $lvl === 'platinum' ? 10 : ($lvl === 'gold' ? 5 : 0),
                    'is_active' => true,
                ]
            );
        }

        // 15. Employees (10), Shifts & Attendance
        $empSpecs = [
            ['Nimal Perera', $users['super_admin']->id, $colombo->id, 'System Administrator', 'Management', 250000],
            ['Chamari Fernando', $users['branch_manager']->id, $colombo->id, 'Branch Manager', 'Management', 145000],
            ['Suresh Bandara', $users['branch_manager_kandy']->id, $kandy->id, 'Branch Manager', 'Management', 135000],
            ['Kasun Silva', $users['cashier']->id, $colombo->id, 'Senior Cashier', 'Front of House', 75000],
            ['Dinesh Kumara', $users['waiter']->id, $colombo->id, 'Lead Waiter', 'Service', 65000],
            ['Anura Rajapaksha', $users['chef']->id, $colombo->id, 'Head Chef', 'Kitchen', 160000],
            ['Dilani Wickramasinghe', $users['inventory_manager']->id, $colombo->id, 'Inventory Manager', 'Supply Chain', 110000],
            ['Pradeep Gunasekara', $users['accountant']->id, $colombo->id, 'Accountant', 'Finance', 130000],
            ['Nuwan Pradeep', null, $colombo->id, 'Delivery Rider', 'Delivery', 60000],
            ['Malsha Dewmini', null, $kandy->id, 'Waitress', 'Service', 62000],
        ];
        foreach ($empSpecs as $i => [$eName, $uid, $bid, $pos, $dept, $sal]) {
            $emp = Employee::updateOrCreate(['employee_code' => sprintf('EMP-%03d', $i + 1)], [
                'user_id' => $uid,
                'branch_id' => $bid,
                'full_name' => $eName,
                'email' => Str::slug($eName, '.') . '@restaurant365.lk',
                'phone' => sprintf('+94 71 200 %04d', $i + 1),
                'position' => $pos,
                'department' => $dept,
                'hire_date' => today()->subMonths(6 + $i),
                'salary' => $sal,
                'shift_type' => $i % 2 === 0 ? 'Morning' : 'Evening',
                'is_active' => true,
            ]);
            StaffShift::firstOrCreate(
                ['employee_id' => $emp->id, 'shift_date' => today()],
                ['branch_id' => $bid, 'start_time' => $i % 2 === 0 ? '08:00:00' : '14:00:00', 'end_time' => $i % 2 === 0 ? '16:00:00' : '22:00:00', 'status' => 'scheduled']
            );
            Attendance::firstOrCreate(
                ['employee_id' => $emp->id, 'attendance_date' => today()],
                ['branch_id' => $bid, 'clock_in' => now()->setTime(8, 5), 'status' => 'present', 'worked_minutes' => 240]
            );
        }

        // 16. Expense Categories & Sample Expenses
        $expCats = [];
        foreach ([
            ['Utilities', 'UTL'], ['Rent', 'RNT'], ['Transport & Fuel', 'TRN'],
            ['Staff Welfare', 'STF'], ['Maintenance', 'MNT'], ['Marketing', 'MKT'],
            ['Daily Petty Cash', 'PTY'],
        ] as [$ecName, $code]) {
            $expCats[$code] = ExpenseCategory::firstOrCreate(['code' => $code], ['name' => $ecName]);
        }
        if (Expense::count() === 0) {
            foreach ([
                [$colombo->id, 'UTL', 'CEB Electricity Bill', 48500, today()->subDays(2), 'bank_transfer', 'CEB', 'approved'],
                [$colombo->id, 'RNT', 'Monthly Premises Rent', 320000, today()->subDays(10), 'bank_transfer', 'Galle Road Holdings', 'approved'],
                [$colombo->id, 'TRN', 'Rider Fuel Allowance', 8500, today(), 'cash', 'Ceypetco', 'approved'],
                [$colombo->id, 'STF', 'Staff Uniform Cleaning', 4200, today()->subDay(), 'cash', 'Sparkle Laundry', 'pending'],
                [$kandy->id, 'UTL', 'Kandy Water Board Bill', 14200, today()->subDays(4), 'bank_transfer', 'NWSDB', 'approved'],
                [$kandy->id, 'MNT', 'Kitchen Exhaust Service', 18000, today()->subDays(1), 'card', 'CoolAir Tech', 'approved'],
            ] as $idx => [$bid, $catCode, $title, $amt, $dt, $pm, $vendor, $status]) {
                Expense::create([
                    'expense_number' => 'EXP-' . now()->format('ymd') . '-' . sprintf('%05d', $idx + 1),
                    'branch_id' => $bid,
                    'category_id' => $expCats[$catCode]->id,
                    'title' => $title,
                    'amount' => $amt,
                    'expense_date' => $dt,
                    'payment_method' => $pm,
                    'vendor_name' => $vendor,
                    'status' => $status,
                    'created_by' => $users['branch_manager']->id,
                    'approved_by' => $status === 'approved' ? $users['accountant']->id : null,
                    'approved_at' => $status === 'approved' ? now() : null,
                ]);
            }
        }

        // 17. Cashier Shift
        $openShift = CashierShift::firstOrCreate(
            ['branch_id' => $colombo->id, 'user_id' => $users['cashier']->id, 'status' => 'open'],
            [
                'cash_register_id' => $regCmb->id,
                'opened_at' => now()->setTime(8, 0),
                'opening_balance' => 15000,
                'expected_cash' => 15000,
            ]
        );

        // 18. Sample Historical Completed Orders + Active Kitchen Orders + Delivery Order
        if (Order::count() === 0) {
            $itemList = array_values($menuItems);
            $methods = ['cash', 'card', 'bank_transfer', 'qr'];
            $types = ['dine_in', 'takeaway', 'delivery', 'online'];
            $seq = 1;

            // 24 completed orders across the past 10 days (both branches)
            for ($d = 9; $d >= 0; $d--) {
                $ordersForDay = $d === 0 ? 5 : 2;
                for ($k = 0; $k < $ordersForDay; $k++) {
                    $branch = ($k % 3 === 2) ? $kandy : $colombo;
                    $type = $types[($seq + $d) % 4];
                    $method = $methods[($seq + $k) % 4];
                    $cust = $customers[$seq % count($customers)];
                    $createdAt = now()->subDays($d)->setTime(11 + (($k * 2) % 9), ($seq * 13) % 60);

                    $order = Order::create([
                        'branch_id' => $branch->id,
                        'order_number' => 'ORD-' . $createdAt->format('ymd') . '-' . sprintf('%05d', $seq),
                        'order_type' => $type,
                        'order_source' => $type === 'online' ? 'online' : 'pos',
                        'status' => 'completed',
                        'table_id' => $type === 'dine_in' ? ($branch->id === $colombo->id ? $tables['T01']->id : $tables['K01']->id) : null,
                        'customer_id' => $cust->id,
                        'waiter_id' => $users['waiter']->id,
                        'cashier_id' => $users['cashier']->id,
                        'guest_count' => $type === 'dine_in' ? 3 : 1,
                        'tax_rate' => 8,
                        'service_charge_rate' => $type === 'dine_in' ? 10 : 0,
                        'delivery_charge' => $type === 'delivery' ? 300 : 0,
                        'payment_status' => 'paid',
                        'sent_to_kitchen_at' => $createdAt,
                        'accepted_at' => $createdAt->copy()->addMinutes(2),
                        'preparing_at' => $createdAt->copy()->addMinutes(5),
                        'ready_at' => $createdAt->copy()->addMinutes(16),
                        'served_at' => $createdAt->copy()->addMinutes(19),
                        'completed_at' => $createdAt->copy()->addMinutes(40),
                        'stock_deducted_at' => $createdAt,
                        'created_at' => $createdAt,
                        'updated_at' => $createdAt,
                    ]);

                    $subtotal = 0;
                    for ($li = 0; $li < 2; $li++) {
                        $mi = $itemList[($seq * 3 + $li * 7) % count($itemList)];
                        $qty = ($li === 0) ? 2 : 1;
                        $lt = (float) $mi->base_price * $qty;
                        OrderItem::create([
                            'order_id' => $order->id,
                            'menu_item_id' => $mi->id,
                            'item_name' => $mi->name,
                            'kitchen_station' => $mi->kitchen_station,
                            'quantity' => $qty,
                            'unit_price' => $mi->base_price,
                            'line_total' => $lt,
                            'status' => 'served',
                            'sent_to_kitchen' => true,
                            'created_at' => $createdAt,
                            'updated_at' => $createdAt,
                        ]);
                        $subtotal += $lt;
                    }

                    $sc = round($subtotal * ((float) $order->service_charge_rate / 100), 2);
                    $tax = round($subtotal * 0.08, 2);
                    $grand = round($subtotal + $sc + $tax + (float) $order->delivery_charge, 2);

                    $order->update([
                        'subtotal' => $subtotal,
                        'service_charge_amount' => $sc,
                        'tax_amount' => $tax,
                        'grand_total' => $grand,
                        'paid_amount' => $grand,
                        'balance_due' => 0,
                    ]);

                    $inv = Invoice::create([
                        'order_id' => $order->id,
                        'branch_id' => $branch->id,
                        'invoice_number' => 'INV-' . $createdAt->format('ymd') . '-' . sprintf('%05d', $seq),
                        'customer_id' => $cust->id,
                        'invoice_date' => $createdAt->toDateString(),
                        'subtotal' => $subtotal,
                        'tax_amount' => $tax,
                        'service_charge_amount' => $sc,
                        'delivery_charge' => $order->delivery_charge,
                        'grand_total' => $grand,
                        'paid_amount' => $grand,
                        'balance_due' => 0,
                        'status' => 'paid',
                        'created_by' => $users['cashier']->id,
                    ]);

                    Payment::create([
                        'order_id' => $order->id,
                        'invoice_id' => $inv->id,
                        'branch_id' => $branch->id,
                        'cashier_shift_id' => $d === 0 && $branch->id === $colombo->id ? $openShift->id : null,
                        'payment_number' => 'PAY-' . $createdAt->format('ymd') . '-' . sprintf('%05d', $seq),
                        'method' => $method,
                        'amount' => $grand,
                        'tendered_amount' => $grand,
                        'change_amount' => 0,
                        'status' => 'completed',
                        'paid_at' => $createdAt->copy()->addMinutes(38),
                        'received_by' => $users['cashier']->id,
                    ]);

                    if ($d === 0 && $branch->id === $colombo->id) {
                        $col = match ($method) {
                            'cash' => 'total_cash_sales', 'card' => 'total_card_sales',
                            'bank_transfer' => 'total_bank_sales', 'qr' => 'total_qr_sales',
                        };
                        $openShift->increment($col, $grand);
                        if ($method === 'cash') {
                            $openShift->increment('expected_cash', $grand);
                        }
                    }

                    if ($type === 'delivery') {
                        DeliveryOrder::create([
                            'order_id' => $order->id,
                            'branch_id' => $branch->id,
                            'customer_name' => $cust->name,
                            'customer_phone' => $cust->phone,
                            'delivery_address' => $cust->address,
                            'delivery_charge' => 300,
                            'cod_amount' => 0,
                            'cod_collected' => true,
                            'status' => 'delivered',
                            'dispatched_at' => $createdAt->copy()->addMinutes(20),
                            'delivered_at' => $createdAt->copy()->addMinutes(45),
                        ]);
                    }

                    if ($seq === 1) {
                        LoyaltyTransaction::create([
                            'customer_id' => $cust->id, 'order_id' => $order->id,
                            'type' => 'earn', 'points' => (int) floor($grand / 100),
                            'balance_after' => $cust->loyalty_points,
                            'description' => "Earned from {$order->order_number}",
                        ]);
                        CustomerFeedback::create([
                            'branch_id' => $branch->id, 'order_id' => $order->id, 'customer_id' => $cust->id,
                            'customer_name' => $cust->name, 'rating' => 5, 'food_rating' => 5, 'service_rating' => 5,
                            'comment' => 'Fantastic Chicken Kottu and super quick service!',
                        ]);
                    }

                    $seq++;
                }
            }

            // 3 LIVE Active Orders for KDS, Floor & Waiter screens!
            $liveSpecs = [
                ['T02', 'dine_in', 'preparing', 'Chicken Fried Rice', 'Cheese Chicken Kottu', false, 18],
                ['T04', 'dine_in', 'pending', 'Hot Butter Cuttlefish', 'Margherita Pizza', true, 4],
                ['G02', 'dine_in', 'ready', 'Classic Chicken Burger', 'Passion Fruit Mojito', false, 11],
            ];
            foreach ($liveSpecs as $li => [$tblCode, $type, $status, $itemA, $itemB, $prio, $minsAgo]) {
                $tObj = $tables[$tblCode];
                $tObj->update(['status' => 'occupied']);
                $created = now()->subMinutes($minsAgo);
                $ord = Order::create([
                    'branch_id' => $colombo->id,
                    'order_number' => 'ORD-' . now()->format('ymd') . '-' . sprintf('%05d', $seq + $li),
                    'order_type' => $type,
                    'order_source' => 'waiter',
                    'status' => $status,
                    'table_id' => $tObj->id,
                    'waiter_id' => $users['waiter']->id,
                    'cashier_id' => $users['cashier']->id,
                    'guest_count' => 3,
                    'tax_rate' => 8,
                    'service_charge_rate' => 10,
                    'is_priority' => $prio,
                    'kitchen_notes' => $prio ? 'VIP table — rush please!' : null,
                    'sent_to_kitchen_at' => $created,
                    'accepted_at' => $status !== 'pending' ? $created->copy()->addMinute() : null,
                    'preparing_at' => in_array($status, ['preparing', 'ready']) ? $created->copy()->addMinutes(2) : null,
                    'ready_at' => $status === 'ready' ? now()->subMinute() : null,
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
                $sub = 0;
                $ticket = KitchenTicket::create([
                    'order_id' => $ord->id,
                    'branch_id' => $colombo->id,
                    'ticket_number' => 'KOT-' . now()->format('ymd') . '-' . sprintf('%05d', $li + 1),
                    'kitchen_station' => 'Main Kitchen',
                    'table_label' => 'Table ' . $tblCode,
                    'order_type' => $type,
                    'status' => $status,
                    'is_priority' => $prio,
                    'notes' => $ord->kitchen_notes,
                    'created_at' => $created,
                    'updated_at' => $created,
                ]);
                foreach ([$itemA, $itemB] as $mName) {
                    $mi = $menuItems[$mName];
                    $oi = OrderItem::create([
                        'order_id' => $ord->id,
                        'menu_item_id' => $mi->id,
                        'item_name' => $mi->name,
                        'kitchen_station' => $mi->kitchen_station,
                        'quantity' => 1,
                        'unit_price' => $mi->base_price,
                        'line_total' => $mi->base_price,
                        'status' => $status,
                        'sent_to_kitchen' => true,
                    ]);
                    KitchenTicketItem::create([
                        'kitchen_ticket_id' => $ticket->id,
                        'order_item_id' => $oi->id,
                        'item_name' => $mi->name,
                        'quantity' => 1,
                        'status' => $status,
                    ]);
                    $sub += (float) $mi->base_price;
                }
                $sc = round($sub * 0.10, 2);
                $tax = round($sub * 0.08, 2);
                $grand = round($sub + $sc + $tax, 2);
                $ord->update(['subtotal' => $sub, 'service_charge_amount' => $sc, 'tax_amount' => $tax, 'grand_total' => $grand, 'balance_due' => $grand]);
            }
        }

        // 19. Reservations
        if (Reservation::count() === 0) {
            Reservation::create([
                'branch_id' => $colombo->id, 'customer_id' => $customers[0]->id, 'restaurant_table_id' => $tables['T05']->id,
                'reservation_code' => 'RES-' . now()->format('ymd') . '-00001',
                'customer_name' => $customers[0]->name, 'customer_phone' => $customers[0]->phone,
                'guest_count' => 6, 'reservation_date' => today(), 'start_time' => '19:30:00', 'end_time' => '21:30:00',
                'deposit_amount' => 2000, 'deposit_paid' => true, 'status' => 'confirmed', 'notes' => 'Birthday celebration table',
                'created_by' => $users['branch_manager']->id,
            ]);
            Reservation::create([
                'branch_id' => $colombo->id, 'customer_id' => $customers[3]->id, 'restaurant_table_id' => $tables['R03']->id,
                'reservation_code' => 'RES-' . now()->format('ymd') . '-00002',
                'customer_name' => $customers[3]->name, 'customer_phone' => $customers[3]->phone,
                'guest_count' => 5, 'reservation_date' => today()->addDay(), 'start_time' => '20:00:00', 'end_time' => '22:00:00',
                'deposit_amount' => 0, 'deposit_paid' => false, 'status' => 'confirmed',
                'created_by' => $users['branch_manager']->id,
            ]);
            $tables['T05']->update(['status' => 'reserved']);
        }

        // 20. Notifications & Initial Audit Log
        if (AppNotification::count() === 0) {
            AppNotification::create(['branch_id' => $colombo->id, 'type' => 'low_stock', 'title' => 'Low Stock Alert: Chicken Breast', 'message' => 'Chicken Breast is down to 3,200 g (min: 4,000 g).', 'link' => '/inventory?filter=low_stock', 'severity' => 'warning']);
            AppNotification::create(['branch_id' => $colombo->id, 'type' => 'low_stock', 'title' => 'Low Stock Alert: Jumbo Prawns', 'message' => 'Jumbo Prawns is down to 1,900 g (min: 2,500 g).', 'link' => '/inventory?filter=low_stock', 'severity' => 'warning']);
            AppNotification::create(['branch_id' => $colombo->id, 'type' => 'expiry', 'title' => 'Expiry Alert: Chicken Breast Batch', 'message' => 'Batch OPN-CMB-007 expires in 3 days.', 'link' => '/inventory', 'severity' => 'danger']);
            AppNotification::create(['branch_id' => $colombo->id, 'type' => 'reservation', 'title' => 'Upcoming Reservation Today', 'message' => 'Tharushi De Silva (6 guests) at 19:30 — Table T05.', 'link' => '/reservations', 'severity' => 'info']);
        }

        AuditLog::firstOrCreate(
            ['action' => 'system_seeded', 'module' => 'system'],
            ['user_id' => $users['super_admin']->id, 'branch_id' => $colombo->id, 'description' => 'Initial Restaurant365 demo data seeded.', 'created_at' => now()]
        );
    }
}
