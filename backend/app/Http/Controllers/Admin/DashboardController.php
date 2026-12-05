<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'revenue' => Order::where('payment_status', 'paid')->sum('total'),
            'orders' => Order::count(),
            'products' => Product::count(),
            'customers' => User::where('role', 'customer')->count(),
            'pending' => Order::where('status', 'pending')->count(),
            'low_stock' => Product::where('stock', '<=', 5)->count(),
        ];

        // Omset 12 bulan terakhir (pesanan lunas)
        $start = now()->startOfMonth()->subMonths(11);
        $monthly = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $start)
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as ym, SUM(total) as total")
            ->groupBy('ym')
            ->pluck('total', 'ym');

        $chart = ['labels' => [], 'data' => []];
        for ($i = 0; $i < 12; $i++) {
            $m = $start->copy()->addMonths($i);
            $chart['labels'][] = $m->translatedFormat('M Y');
            $chart['data'][] = (float) ($monthly[$m->format('Y-m')] ?? 0);
        }

        $recentOrders = Order::latest()->limit(8)->get();

        $topProducts = OrderItem::query()
            ->select('product_id', 'product_name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(subtotal) as amount'))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        $categories = Category::whereNull('parent_id')->withCount('products')->orderBy('sort_order')->limit(10)->get();

        return view('admin.dashboard', compact('stats', 'chart', 'recentOrders', 'topProducts', 'categories'));
    }
}
