<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /** Ulasan dari customer masuk dengan status belum disetujui (dimoderasi admin). */
    public function store(Request $request, string $slug): JsonResponse
    {
        $product = Product::published()->where('slug', $slug)->firstOrFail();
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['required', 'string', 'max:1000'],
        ]);

        $review = $product->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $data + ['is_approved' => false],
        );

        return response()->json([
            'message' => 'Terima kasih! Ulasan Anda akan tampil setelah disetujui admin.',
            'data' => ['id' => $review->id],
        ], 201);
    }
}
