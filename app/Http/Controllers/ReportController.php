<?php

namespace App\Http\Controllers;

use App\Models\{CustomOrder, OrderPayment, Purchase, Sale, SaleItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $r)
    {
        $from = ($r->date('from') ?? now()->startOfMonth())->startOfDay();
        $to = ($r->date('to') ?? now())->endOfDay();

        $items = fn () => SaleItem::join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'paid')
            ->whereBetween('sales.created_at', [$from, $to]);

        $revenue = Sale::where('status', 'paid')->whereBetween('created_at', [$from, $to])->sum('total');
        $cogs = $items()->sum(DB::raw('sale_items.qty * sale_items.buy_price'));
        $range = [$from->toDateString(), $to->toDateString()];
        // hanya belanja yang sudah divalidasi (sudah masuk stok), memakai jumlah diterima
        $bought = fn () => DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('variants', 'variants.id', '=', 'purchase_items.variant_id')
            ->join('products', 'products.id', '=', 'variants.product_id')
            ->where('purchases.status', 'validated')
            ->whereBetween('purchases.date', $range);
        $cost = 'COALESCE(purchase_items.qty_received, purchase_items.qty) * purchase_items.buy_price';
        $spentDisplay = $bought()->where('products.kind', '!=', 'polos')->sum(DB::raw($cost));
        $spentBlank = $bought()->where('products.kind', 'polos')->sum(DB::raw($cost));
        $spent = $spentDisplay + $spentBlank;
        $blankUsed = CustomOrder::whereBetween('created_at', [$from, $to])->sum('material_cost');
        $customIncome = OrderPayment::whereBetween('created_at', [$from, $to])->sum('amount');
        $customOutstanding = CustomOrder::with('payments')->get()->sum->remaining;

        $byCategory = $items()
            ->join('variants', 'variants.id', '=', 'sale_items.variant_id')
            ->join('products', 'products.id', '=', 'variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->groupBy('categories.name')
            ->selectRaw('categories.name, SUM(sale_items.qty) qty, SUM(sale_items.qty*sale_items.sell_price) revenue, SUM(sale_items.qty*sale_items.buy_price) cogs')
            ->get();

        $byVariant = $items()
            ->join('variants', 'variants.id', '=', 'sale_items.variant_id')
            ->join('products', 'products.id', '=', 'variants.product_id')
            ->groupBy('products.name', 'variants.size')
            ->selectRaw('products.name, variants.size, SUM(sale_items.qty) qty, AVG(sale_items.sell_price) avg_sell, AVG(sale_items.buy_price) avg_buy, SUM(sale_items.qty*(sale_items.sell_price-sale_items.buy_price)) profit')
            ->orderByDesc('profit')->get();

        $daily = Sale::where('status', 'paid')->whereBetween('created_at', [$from, $to])
            ->selectRaw('DATE(created_at) d, SUM(total) revenue, COUNT(*) trx')
            ->groupBy('d')->orderBy('d')->get();

        return view('reports.index', compact('from', 'to', 'revenue', 'cogs', 'spent', 'spentDisplay', 'spentBlank', 'blankUsed', 'customIncome', 'customOutstanding', 'byCategory', 'byVariant', 'daily') + ['gross' => $revenue - $cogs]);
    }
}
