<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerFeedback;
use App\Models\LoyaltyTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($s) => $s->where('name', 'like', "%{$request->search}%")->orWhere('phone', 'like', "%{$request->search}%")->orWhere('email', 'like', "%{$request->search}%")))
            ->when($request->filled('level'), fn ($q) => $q->where('membership_level', $request->level))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $feedbacks = CustomerFeedback::with('branch')->latest()->limit(10)->get();

        return view('customers.index', compact('customers', 'feedbacks'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:80'],
            'membership_level' => ['nullable', 'in:bronze,silver,gold,platinum'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'preferences' => ['nullable', 'string'],
        ]);
        Customer::create([...$data, 'is_active' => true]);
        return back()->with('success', 'Customer registered.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['orders' => fn ($q) => $q->with('branch')->latest()->limit(20), 'loyaltyTransactions' => fn ($q) => $q->latest()->limit(20), 'reservations']);
        return view('customers.show', compact('customer'));
    }

    public function adjustLoyalty(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'points' => ['required', 'integer'],
            'description' => ['required', 'string', 'max:255'],
        ]);
        $newBalance = max(0, (int) $customer->loyalty_points + (int) $data['points']);
        $customer->update(['loyalty_points' => $newBalance]);
        LoyaltyTransaction::create([
            'customer_id' => $customer->id,
            'type' => 'adjust',
            'points' => (int) $data['points'],
            'balance_after' => $newBalance,
            'description' => $data['description'],
            'created_by' => Auth::id(),
        ]);
        return back()->with('success', 'Loyalty points adjusted.');
    }
}
