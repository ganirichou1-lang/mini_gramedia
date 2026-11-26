<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\SubscriptionPackageUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user_id = Auth::id();
        // dd(Cart::all());
        $carts = Cart::with(['book', 'subscriptionPackage'])
            ->where('user_id', Auth::id())
            ->get();

        // paket langganan aktif milik pengguna
        $activePackageIds = SubscriptionPackageUser::where('user_id', $user_id)
            ->whereDate('expired_date', '>', today())
            ->pluck('subscription_package_id');

        // paket di keranjang yang belum dibeli pengguna
        $packageUserNotBought = $carts
            ->whereNotNull('subscription_package_id')
            ->pluck('subscription_package_id')
            ->unique()
            ->diff($activePackageIds);

        // menambahkan attribute baru ke data $cart
        $carts->each(function ($cart) use ($packageUserNotBought) {
            $cart->display_price = $cart->subscriptionPackage ? $cart->subscriptionPackage->prices : $cart->book->price;

            $cart->needs_package = $packageUserNotBought->contains($cart->subscription_package_id);
        });

        $totalPrice = $carts->sum('display_price');
        return view('user.carts.index', compact('carts', 'totalPrice'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // debugging: lihat data sebelum diproses, sama kaya console.log
        // dd($request->all());

        $request->validate([
            // memastikan pilihan harga udah di klik atau pilih dulu
            'purchase_option' => 'required',
        ]);

        if ($request->action == 'add_to_cart') {
            // menentukan isi field subscription_package_id
            // purchase_option berisi 'none' (satuan) atau id paket langganan
            $packageId = $request->purchase_option === 'none' ? null : (int) $request->purchase_option;

            // updateOrCreate: jika user ini sudah pernah memasukkan buku ini (user_id dan book_id sebagai acuan), maka update pilihan pembayarannya (subscription_package_id); jika belum ada, buat data baru
            Cart::updateOrCreate([
                'user_id' => Auth::user()->id,
                'book_id' => $request->book_id,
            ], [
                'subscription_package_id' => $packageId,
            ]);

            return redirect()->route('carts')->with('success', 'Buku berhasil ditambahkan ke keranjang.');
        } elseif ($request->action == 'buy_now') {
            // untuk sementara arahkan ke keranjang juga
            return redirect()->route('carts')->with('success', 'Buku berhasil ditambahkan ke keranjang.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Cart $cart)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Cart $cart)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Cart $cart)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id)
    {
        Cart::where('id', $id)->where('user_id', Auth::id())->delete();

        return redirect()->route('carts')->with('success', 'Buku berhasil dihapus dari keranjang!');
    }
}