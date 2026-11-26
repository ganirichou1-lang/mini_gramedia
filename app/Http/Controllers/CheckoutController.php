<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Checkout;
use App\Models\CheckoutBook;
use App\Services\Midtrans\CreateSnapTokenService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\Midtrans\CallbackService;

class CheckoutController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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
        // dd($request->all());
        $request->validate([
            'selected_carts' => ['required', 'array', 'min:1'],
            'selected_carts.*' => ['required', 'exists:carts,id']
        ]);

        // whereIn : mencari data bertipe data array. mencari data id yang isinya sesuai sama selected_carts
        $cartItems = Cart::whereIn('id', $request->selected_carts)
        ->with('book')
        ->where('user_id', Auth::id())
        ->get();
        // dd($cartItems);
        if (empty($cartItems)) {
            return redirect()->back()->with('error', 'Data Keranjang Kosong');
        }

        // buat price yang akan disimpan ke checkoutBooks : satuan/paket langganan
        // harapan data =>  ['id' => 'price'] buat cari price itu punya item sama
        $prices = $cartItems->mapWithKeys(fn ($row) => [
            $row->id => $row->subscription_package_id == null ? $row->book->price : $row->subscriptionPackage->prices
        ]);

        // jumlah total harga buku
        $totalPrice = $prices->sum();

        //mulai proses transaksi database
        DB::beginTransaction();
        try {
            $checkout = Checkout::create([
                'user_id' => Auth::id(),
                'total_price' => $totalPrice,
                'status' => 'pending',
                'order_code' => 'ORD-' . now()->format('Ymd') . '-' . Str::upper(Str::random(4)),
                'total_book_price' => $totalPrice,
                'total_book' => $cartItems->count(),
            ]);
         

            //2 bikin data checkoutBooks sesuai dengan jumlah buku yang dipilih di keranjang
            foreach ($cartItems as $cart) {
                CheckoutBook::create([
                    'checkout_id' => $checkout->id,
                    'book_id' => $cart->book_id,
                    'subscription_package_id' => $cart->subscription_package_id,
                    'price' => $prices[$cart->id],
                ]);
            }

            //3 hapus item yang sudah di checkout dari keranjangnya
            $cartIds = $cartItems->pluck('id');
            Cart::whereIn('id', $cartIds)->delete();

            //simpan/sahkan semua perubahan jika tidak ada error
            DB::commit();
        } catch (\Throwable $th) {

            //tarik semua perubahan jika tidak ada error
                DB::rollBack();
                dd($th);
                return redirect()->back()->with('error', 'Terjadi kesalahan saat proses checkout. Silakan coba lagi.');
        }

            //jika proses transaksi db sudah selesai. arahkan ke halaman checkout show untuk proses snap token
            return redirect()->route('checkouts.show', $checkout->id);
           
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
         $checkout = Checkout::findOrFail($id);
        $snapToken = $checkout->snap_token;
        if (is_null($snapToken)) {
             // If snap token is still NULL, generate snap token and save it to database

             $midtrans = new CreateSnapTokenService($checkout);
             $snapToken = $midtrans->getSnapToken();

             $checkout->snap_token = $snapToken;
             $checkout->save();
        }

        return view('user.checkout.show', compact('checkout', 'snapToken'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function receive()
    {
        $callback = new CallbackService;

        if ($callback->isSignatureKeyVerified()) {
            $notification = $callback->getNotification();
            $order = $callback->getCheckout();

            if ($callback->isSuccess()) {
                $order->update([
                    'status' => 'paid',
                    'paid_date' => now(),
                    'payment_method' => $notification->payment_type,
                ]);
            }

            if ($callback->isExpire()) {
                $order->update([
                    'status' => 'expired',
                ]);
            }

            if ($callback->isCancelled()) {
                $order->update([
                    'status' => 'cancelled',
                ]);
            }

            return response()
                ->json([
                    'success' => true,
                    'message' => 'Notification successfully processed',
                ]);
        } else {
            return response()
                ->json([
                    'error' => true,
                    'message' => 'Signature key not verified',
                ], 403);
        }
    }
}

public function struk($id) {

        $checkout = Checkout::where('id', $id)->with(['checkoutBooks', 'checkoutBooks.book'])->first();
        $pdf = Pdf::loadView('user.checkouts.struk', compact('checkout'));

        return $pdf->download($checkout['order_code'] . '.pdf');
    }