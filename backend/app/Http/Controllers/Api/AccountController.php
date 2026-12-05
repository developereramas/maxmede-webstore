<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $orders = $request->user()->orders();

        return response()->json(['data' => [
            'total_orders' => (clone $orders)->count(),
            'pending_orders' => (clone $orders)->whereIn('status', ['pending', 'processing', 'shipped'])->count(),
            'total_spent' => (float) (clone $orders)->where('payment_status', 'paid')->sum('total'),
        ]]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $user->update($data);

        return response()->json(['message' => 'Profil disimpan.', 'user' => AuthController::userData($user)]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $request->password]);

        return response()->json(['message' => 'Password berhasil diganti.']);
    }

    // ---------- Alamat ----------

    public function addresses(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->addresses()->orderByDesc('is_default')->latest()->get()]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $this->validateAddress($request);

        $address = DB::transaction(function () use ($user, $data) {
            $isFirst = ! $user->addresses()->exists();
            if (! empty($data['is_default']) || $isFirst) {
                $user->addresses()->update(['is_default' => false]);
                $data['is_default'] = true;
            }

            return $user->addresses()->create($data);
        });

        return response()->json(['message' => 'Alamat ditambahkan.', 'data' => $address], 201);
    }

    public function updateAddress(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $data = $this->validateAddress($request);

        DB::transaction(function () use ($request, $address, $data) {
            if (! empty($data['is_default'])) {
                $request->user()->addresses()->update(['is_default' => false]);
            }
            $address->update($data);
        });

        return response()->json(['message' => 'Alamat diperbarui.', 'data' => $address->fresh()]);
    }

    public function destroyAddress(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 404);
        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $request->user()->addresses()->latest()->first()?->update(['is_default' => true]);
        }

        return response()->json(['message' => 'Alamat dihapus.']);
    }

    private function validateAddress(Request $request): array
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'destination_id' => ['nullable', 'integer', 'min:1'],
            'destination_label' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ]);
        $data['is_default'] = $request->boolean('is_default');

        return $data;
    }
}
