<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Member;
use App\Models\Product;
use App\Models\DetailOrder;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $limit = $request->get('limit', 10);
        $search = $request->get('search');

        $transaction = Transaction::with('user', 'member', 'details.product')
            ->orderBy('created_at', 'desc')
            ->when($search, function ($query, $search) {
                $query->where('invoice_number', 'like', "%$search%")
                    ->orWhereHas('member', function ($q) use ($search) {
                        $q->where('name', 'like', "%$search%");
                    });
            })
            ->paginate($limit);

        return view('pembelian.index', compact('transaction'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // OTOMATIS: Setiap kali masuk ke halaman tambah pembelian, 
        // bersihkan sisa-sisa cart yang tidak jadi dibayar sebelumnya.
        Cart::truncate();

        $products = Product::all();
        return view('pembelian.tambah', compact('products'));
    }

    public function cart(Request $request) 
    {
        $request->validate([
            'cart_data' => 'required|json'
        ]);

        $cartItem = json_decode($request->cart_data, true);

        // OTOMATIS: Pastikan cart kosong sebelum diisi data baru dari request
        Cart::truncate();

        foreach ($cartItem as $productId => $qty) {
            Cart::create([
                'product_id' => $productId,
                'qty' => $qty,
            ]);
        }

        $cartItems = Cart::all();
        $totalPrice = 0;

        foreach ($cartItems as $item) {
            $product = Product::find($item->product_id);
            if ($product) {
                $totalPrice += $product->price * $item->qty;
            }
        }

        return view('pembelian.member', compact('cartItems', 'totalPrice'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'member' => 'required|in:non-member,member',
            'total_bayar' => 'required|numeric',
        ]);

        $user = Auth::user();
        $carts = Cart::with('product')->get();

        // Validasi jika cart kosong (mencegah double submit atau akses ilegal)
        if ($carts->isEmpty()) {
            return redirect()->route('pembelian.create')->with('error', 'Keranjang kosong, silakan pilih produk kembali.');
        }

        $totalPrice = 0;
        foreach ($carts as $cart) {
            $totalPrice += $cart->product->price * $cart->qty;
        }

        $kembalian = $request->total_bayar - $totalPrice;
        $today = now()->format('Y-m-d');
        $transactionCountToday = Transaction::whereDate('created_at', $today)->count() + 1;
        $invoiceNumber = 'INV-' . now()->format('dmy') . '-' . str_pad($transactionCountToday, 4, '0', STR_PAD_LEFT);

        if ($request->member == 'member') {
            $request->validate([
                'phoneNumber' => 'required|numeric',
            ]);

            $phonenumber = $request->phoneNumber;
            $member = Member::where('phone_number', $phonenumber)->first();

            if (!$member) {
                $poinBaru = $totalPrice * 1 / 100;
                $member = Member::create([
                    'phone_number' => $phonenumber,
                    'poin_member' => $poinBaru,
                ]);
            }

            $sellingData = [];
            foreach ($carts as $cart) {
                $sellingData[] = [
                    'product_name' => $cart->product->name,
                    'price' => $cart->product->price,
                    'qty' => $cart->qty,
                    'subtotal' => $cart->product->price * $cart->qty,
                ];
            }

            $checkpoin = Transaction::where('member_id', $member->id)->count();

            return view('pembelian.checkMember', [
                'dataTransaction' => $sellingData,
                'member' => $member,
                'totalBayar' => $request->total_bayar,
                'subtotal' => $totalPrice,
                'poinmember' => $member->poin_member,
                'checkPoint' => $checkpoin,
                'invoiceNumber' => $invoiceNumber
            ]);
        }

        // Transaksi Non-Member
        $transaction = Transaction::create([
            'invoice_number' => $invoiceNumber,
            'member_id' => null,
            'user_id' => $user->id,
            'poin' => 0,
            'total_poin' => 0,
            'total_pay' => $request->total_bayar,
            'total_return' => $kembalian,
            'total_price' => $totalPrice,
        ]);

        $sellingData = [];
        foreach ($carts as $cart) {
            DetailOrder::create([
                'transaction_id' => $transaction->id,
                'product_id' => $cart->product->id,
                'qty' => $cart->qty,
                'sub_total' => $cart->product->price * $cart->qty,
            ]);

            $product = Product::find($cart->product->id);
            $product->stock -= $cart->qty;
            $product->save();

            $sellingData[] = [
                'product_name' => $cart->product->name,
                'price' => $cart->product->price,
                'qty' => $cart->qty,
                'sub_total' => $cart->product->price * $cart->qty,
            ];
        }

        Cart::truncate();

        return view('pembelian.result', [
            'sellingData' => $sellingData,
            'totalPrice' => $totalPrice,
            'userName' => $user->name,
            'kembalian' => $kembalian,
            'invoiceNumber' => $invoiceNumber,
            'poinUsed' => 0,
            'transaction' => $transaction,
        ]);
    }

    public function checkMember(Request $request)
    {
        $member = Member::where('phone_number', $request->phone_number)->first();
        if ($member && $request->name) {
            $member->name = $request->name;
            $member->save();
        }

        $user = Auth::user();
        $carts = Cart::with('product')->get();

        if ($carts->isEmpty()) {
            return redirect()->route('pembelian.create')->with('error', 'Sesi berakhir, silakan ulang pembelian.');
        }

        $totalOriginalPrice = 0;
        foreach ($carts as $cart) {
            $totalOriginalPrice += $cart->product->price * $cart->qty;
        }

        $poinYangDidapat = $totalOriginalPrice * 1 / 100;
        $totalFinalPrice = $totalOriginalPrice;
        $poinUsed = 0;

        if ($request->checkPoin) {
            $poinUsed = $member->poin_member;
            $totalFinalPrice -= $poinUsed;
            if ($totalFinalPrice < 0) $totalFinalPrice = 0;
            $member->poin_member = 0;
        }

        $member->poin_member += $poinYangDidapat;
        $member->save();

        $totalFinalPrice = (int) $totalFinalPrice;
        $kembalian = $request->total_bayar - $totalFinalPrice;

        $today = now()->format('Y-m-d');
        $transactionCountToday = Transaction::whereDate('created_at', $today)->count() + 1;
        $invoiceNumber = 'INV-' . now()->format('dmy') . '-' . str_pad($transactionCountToday, 4, '0', STR_PAD_LEFT);

        $transaction = Transaction::create([
            'invoice_number' => $invoiceNumber,
            'member_id' => $member->id,
            'user_id' => $user->id,
            'poin' => $poinUsed,
            'total_poin' => $member->poin_member,
            'total_pay' => $request->total_bayar,
            'total_return' => $kembalian,
            'total_price' => $totalFinalPrice,
        ]);

        $sellingData = [];
        foreach ($carts as $cart) {
            DetailOrder::create([
                'transaction_id' => $transaction->id,
                'product_id' => $cart->product->id,
                'qty' => $cart->qty,
                'sub_total' => $cart->product->price * $cart->qty,
            ]);

            $product = Product::find($cart->product->id);
            $product->stock -= $cart->qty;
            $product->save();

            $sellingData[] = [
                'product_name' => $cart->product->name,
                'price' => $cart->product->price,
                'qty' => $cart->qty,
                'sub_total' => $cart->product->price * $cart->qty,
            ];
        }

        Cart::truncate();

        return view('pembelian.result', [
            'sellingData' => $sellingData,
            'totalPrice' => $totalFinalPrice,
            'userName' => $user->name,
            'kembalian' => $kembalian,
            'poinUsed' => $poinUsed,
            'invoiceNumber' => $invoiceNumber,
            'transaction' => $transaction, 
        ]);
    }

    public function CetakPdf(Request $request, $id)
    {
        $transaction = Transaction::where('id', $id)->with('user', 'member', 'details.product')->first();
        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan.');
        }

        $data = [
            'invoiceNumber' => $transaction->invoice_number,
            'transaction' => $transaction,
            'member' => $transaction->member,
            'details' => $transaction->details,
        ];

        $pdf = Pdf::loadView('pembelian.invoice', $data);
        return $pdf->stream('bukti-pembelian.pdf');
    }
}