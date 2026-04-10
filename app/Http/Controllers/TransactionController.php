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
        $limit = $request->get('limit', 10); // Default 10 entri per halaman
        $search = $request->get('search'); // Kata kunci pencarian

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
        $products = Product::all();
        return view('pembelian.tambah', compact('products'));
    }

    public function cart(Request $request) {
        $request->validate([
            'cart_data' => 'required|json'
        ]);

        $cartItem = json_decode($request->cart_data, true);

        foreach ($cartItem as $productList => $qty) {
            Cart::create([
                'product_id' => $productList,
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
        // Validasi input untuk memastikan 'member' dan 'total_bayar' diisi dengan benar
        $request->validate([
            'member' => 'required|in:non-member,member', // Harus 'non-member' atau 'member'
            'total_bayar' => 'required|numeric', // Harus berupa angka
        ]);

        // Ambil data user yang sedang login
        $user = Auth::user();

        // Ambil semua item di keranjang belanja beserta produk terkait
        $carts = Cart::with('product')->get();

        // Hitung total harga dari semua item di keranjang
        $totalPrice = 0;
        foreach ($carts as $cart) {
            $totalPrice += $cart->product->price * $cart->qty;
        }

        // Hitung kembalian (total bayar - total harga)
        $kembalian = $request->total_bayar - $totalPrice;

        // Format nomor invoice berdasarkan tanggal hari ini dan jumlah transaksi hari ini
        $today = now()->format('Y-m-d');
        $transactionCountToday = Transaction::whereDate('created_at', $today)->count() + 1;
        $invoiceNumber = 'INV-' . now()->format('dmy') . '-' . str_pad($transactionCountToday, 4, '0', STR_PAD_LEFT);

        // Jika transaksi dilakukan oleh member
        if ($request->member == 'member') {
            // Validasi input nomor telepon untuk member
            $request->validate([
                'phoneNumber' => 'required|numeric', // Nomor telepon harus berupa angka
            ]);

            // Cari member berdasarkan nomor telepon
            $phonenumber = $request->phoneNumber;
            $member = Member::where('phone_number', $phonenumber)->first();

            // Jika member tidak ditemukan, buat member baru dan tambahkan poin dari transaksi
            if (!$member) {
                $poinmember = $totalPrice * 1 / 100; // Hitung poin (1% dari total harga)
                $member = Member::create([
                    'phone_number' => $phonenumber,
                    'poin_member' => $poinmember, // Simpan poin awal
                ]);
            }

            // Siapkan data transaksi untuk ditampilkan di view
            $sellingData = [];
            foreach ($carts as $cart) {
                $sellingData[] = [
                    'product_name' => $cart->product->name,
                    'price' => $cart->product->price,
                    'qty' => $cart->qty,
                    'subtotal' => $cart->product->price * $cart->qty,
                ];
            }

            // Hitung jumlah transaksi sebelumnya untuk member ini
            $checkpoin = Transaction::where('member_id', $member->id)->count();

            // Tampilkan halaman konfirmasi untuk member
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

        // Jika transaksi dilakukan oleh non-member
        $transaction = Transaction::create([
            'invoice_number' => $invoiceNumber, // Nomor invoice
            'member_id' => null, // Tidak ada member
            'user_id' => $user->id, // ID user yang melakukan transaksi
            'poin' => 0, // Tidak ada poin
            'total_poin' => 0, // Tidak ada total poin
            'total_pay' => $request->total_bayar, // Total yang dibayar
            'total_return' => $kembalian, // Kembalian
            'total_price' => $totalPrice, // Total harga
        ]);

        // Simpan detail transaksi dan kurangi stok produk
        $sellingData = [];
        foreach ($carts as $cart) {
            DetailOrder::create([
                'transaction_id' => $transaction->id, // ID transaksi
                'product_id' => $cart->product->id, // ID produk
                'qty' => $cart->qty, // Jumlah produk
                'sub_total' => $cart->product->price * $cart->qty, // Subtotal
            ]);

            // Kurangi stok produk
            $product = Product::find($cart->product->id);
            $product->stock -= $cart->qty;
            $product->save();

            // Tambahkan data ke array untuk ditampilkan di view
            $sellingData[] = [
                'product_name' => $cart->product->name,
                'price' => $cart->product->price,
                'qty' => $cart->qty,
                'sub_total' => $cart->product->price * $cart->qty,
            ];
        }

        // Kosongkan keranjang setelah transaksi selesai
        Cart::truncate();

        // Tampilkan halaman hasil transaksi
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

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        //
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

        $totalPrice = 0;
        foreach ($carts as $cart) {
            $totalPrice += $cart->product->price * $cart->qty;
        }

        $poinUsed = $member->poin_member;
        $poinmember = $totalPrice * 1 / 100;

        if ($request->checkPoin) {
            $totalPrice -= $member->poin_member;
            if ($totalPrice < 0) $totalPrice = 0;
            $member->poin_member = 0;
        }

        $totalPrice = (int) $totalPrice;
        $kembalian = $request->total_bayar - $totalPrice;

        // Format invoice number
        $today = now()->format('Y-m-d');
        $transactionCountToday = Transaction::whereDate('created_at', $today)->count() + 1;
        $invoiceNumber = 'INV-' . now()->format('dmy') . '-' . str_pad($transactionCountToday, 4, '0', STR_PAD_LEFT);

        $transaction = Transaction::create([
            'invoice_number' => $invoiceNumber,
            'member_id' => $member->id,
            'user_id' => $user->id,
            'poin' => $poinUsed,
            'total_poin' => $member->poin_member += $poinmember,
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

        $member->save();
        Cart::truncate();

        return view('pembelian.result', [
            'sellingData' => $sellingData,
            'totalPrice' => $totalPrice,
            'userName' => $user->name,
            'kembalian' => $kembalian,
            'poinUsed' => $poinUsed,
            'invoiceNumber' => $invoiceNumber,
            'point' => 0,
            'transaction' => $transaction, 
        ]);
    }

    public function CetakPdf(Request $request, $id)
    {

        $transaction = Transaction::where('id', $id)->with('user', 'member', 'details.product')->first();
        $detail_orders = DetailOrder::where('transaction_id', $transaction->id)->get();

        $data = [
            'invoiceNumber' => $transaction->invoice_number,
            'transaction' => $transaction,
            'member' => $transaction->member,
            'details' => $transaction->details,
            'detail_orders' => $detail_orders,
        ];

        if (!$transaction) {
            return redirect()->back()->with('error', 'Transaksi tidak ditemukan.');
        }

        $pdf = Pdf::loadView('pembelian.invoice', $data);
        return $pdf->stream('bukti-pembelian.pdf');
    }





    

    // public function unduh($id)
    // {
    //     $transaction = Transaction::where('id', $id)->firstOrFail();
    //     $detail_orders = DetailOrder::where('transaction_id', $transaction->id)->get();

    //     $data = [
    //         'invoiceNumber' => $transaction->invoice_number,
    //         'transaction' => $transaction,
    //         'member' => $transaction->member,
    //         'details' => $transaction->details,
    //     ];
        
    //     $pdf = Pdf::loadView('pembelian.result', $data);

    //     return $pdf->download('receipt.pdf');
    // }

    public function exportExcel()
    {
        return Excel::download(new TransactionsExport, 'transaksi.xlsx');
    }

}