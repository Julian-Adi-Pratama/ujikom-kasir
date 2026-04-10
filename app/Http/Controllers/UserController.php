<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Carbon\Carbon;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::all();

        return view('User.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('User.tambah');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'role' => 'required|in:admin,kasir',
            'password' => 'required|confirmed'
        ]);

        $validatedData['password'] = Hash::make($validatedData['password']);

        User::create($validatedData);
        return redirect()->route('users.index')->with('success', 'Berhasil Menambahkan User');
    }


    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::find($id);
        return view('User.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */

    public function update(Request $request, User $user)
    {
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'email',
                Rule::unique('users', 'email')->ignore($user->id)
            ],
            'role' => 'required|in:admin,kasir',
            'password' => 'nullable|min:6'
        ]);

        if ($request->filled('password')) {
            $validatedData['password'] = Hash::make($validatedData['password']);
        } else {
            unset($validatedData['password']);
        }

        $user->update($validatedData);

        return redirect()->route('users.index')->with('success', 'Berhasil memperbarui user');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        User::where('id', $id)->delete();

        return redirect()->back()->with('success', 'Data berhasil dihapus');
    }

    public function authLogin(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($request->only('email', 'password'))) {
            return redirect()->intended('/dashboard');
        }

        return back()->withErrors(['email' => 'email atau password salah']);
    }

    public function logout(Request $request)
    {

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Berhasil logout');
    }

    public function dashboard(Request $request)
{
    $today = Carbon::today();
    $tomorrow = Carbon::tomorrow();

    // Transaksi hari ini
    $transaction = Transaction::whereBetween('created_at', [$today, $tomorrow])->get();
    $count = $transaction->count();

    // Data untuk Bar Chart (Jumlah transaksi per hari dalam 30 hari terakhir)
    $last30Days = Transaction::selectRaw('DATE(created_at) as date, COUNT(*) as total')
        ->where('created_at', '>=', Carbon::now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date', 'asc')
        ->get();

    $barChartLabels = $last30Days->pluck('date')->map(function ($date) {
        return Carbon::parse($date)->format('d M Y');
    });
    $barChartData = $last30Days->pluck('total');

    // Data untuk Pie Chart (Persentase penjualan produk)
    $productSales = \DB::table('detail_orders')
        ->join('products', 'detail_orders.product_id', '=', 'products.id')
        ->selectRaw('products.name as product, SUM(detail_orders.qty) as total')
        ->groupBy('products.name')
        ->orderBy('total', 'desc')
        ->get();

    $pieChartLabels = $productSales->pluck('product');
    $pieChartData = $productSales->pluck('total');

    // Data tambahan
    $updated = Transaction::orderBy('created_at', 'asc')->first();
    $member = Transaction::whereNotNull('member_id')->count();
    $nonMember = Transaction::where('member_id', null)->count();

    return view('dashboard', compact(
        'count',
        'updated',
        'transaction',
        'member',
        'nonMember',
        'barChartLabels',
        'barChartData',
        'pieChartLabels',
        'pieChartData'
    ));
}
}