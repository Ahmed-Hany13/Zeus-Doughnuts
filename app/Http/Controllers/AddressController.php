<?php

namespace App\Http\Controllers;

use App\Models\Address;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    /**
     * Store new customer address.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = Auth::user();
        $isFirst = $user->addresses()->count() === 0;
        $makeDefault = $isFirst || ! empty($validated['is_default']);

        if ($makeDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $user->addresses()->create([
            'label' => $validated['label'] ?: 'Home',
            'recipient_name' => $validated['recipient_name'],
            'phone' => $validated['phone'],
            'city' => $validated['city'],
            'address_line' => $validated['address_line'],
            'notes' => $validated['notes'] ?? null,
            'is_default' => $makeDefault,
        ]);

        return back()->with('success', 'Address added successfully!');
    }

    /**
     * Set address as default.
     */
    public function setDefault(Address $address)
    {
        Gate::authorize('update', $address);

        Auth::user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Default address updated.');
    }

    /**
     * Delete an address.
     */
    public function destroy(Address $address)
    {
        Gate::authorize('delete', $address);

        $address->delete();

        return back()->with('success', 'Address deleted.');
    }
}
