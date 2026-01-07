<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Razorpay\Api\Api;
use App\Models\Payment;
use Razorpay\Api\Errors\SignatureVerificationError;
use Storage;

class RazorpayController extends Controller
{
    private Api $api;

    public function __construct()
    {
        $this->api = new Api(
            config('razorpay.key'),
            config('razorpay.secret')
        );
    }

    /**
     * Show payment page
     */
    public function index()
    {
        // $order = $this->api->order->create([
        //     'amount'   => 9900, // paise
        //     'currency' => 'INR',
        //     'receipt'  => uniqid('receipt_'),
        // ]);

        // Payment::create([
        //     'order_id' => $order->id,
        //     'amount'   => $order->amount,
        //     'currency' => $order->currency,
        //     'status'   => 'created',
        // ]);

        // return view('razorpay.checkout', [
        //     'order' => $order,
        //     'key'   => config('razorpay.key'),
        // ]);
        return view('razorpay.checkout');
    }

    public function createOrderAjax()
    {
        $order = $this->api->order->create([
            'amount'   => 9900, // paise
            'currency' => 'INR',
            'receipt'  => uniqid('receipt_'),
        ]);

        Payment::create([
            'order_id' => $order->id,
            'amount'   => $order->amount,
            'currency' => $order->currency,
            'status'   => 'created',
        ]);

        return response()->json([
            'order_id' => $order->id,
            'amount'   => $order->amount,
            'currency' => $order->currency,
            'key'      => config('razorpay.key'),
        ]);
    }

    /**
     * Verify payment
     */
    public function verify(Request $request)
    {
        $request->validate([
            'razorpay_order_id'   => 'required',
            'razorpay_payment_id' => 'required',
            'razorpay_signature'  => 'required',
        ]);

        $payment = Payment::where('order_id', $request->razorpay_order_id)->firstOrFail();

        try {
            $this->api->utility->verifyPaymentSignature([
                'razorpay_order_id'   => $request->razorpay_order_id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_signature'  => $request->razorpay_signature,
            ]);

            $razorpayPayment = $this->api->payment->fetch($request->razorpay_payment_id);
            if ($razorpayPayment && $razorpayPayment->status === 'captured')
            {
                $payment->update([
                    'payment_id' => $request->razorpay_payment_id,
                    'signature'  => $request->razorpay_signature,
                    'status'     => $razorpayPayment->status,
                    'payload'    => $razorpayPayment,
                ]);
    
                return view('razorpay.success', [
                    'amount' => $razorpayPayment->amount / 100,
                ]);
            } else {
                $payment->update([
                    'status' => 'failed',
                ]);
    
                return view('razorpay.failed', [
                    'error' => $e->getMessage(),
                ]);
            }

        } catch (SignatureVerificationError $e) {

            $payment->update([
                'status' => 'failed',
            ]);

            return view('razorpay.failed', [
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function checkAllPaymentStatus(Request $request)
    {

        $allpendingPayments = Payment::where('status', 'created')->get();

        foreach($allpendingPayments as $payment)
        {
            $payments = $this->api->order->fetch($payment->order_id)->payments();

            if (empty($payments['items'])) {
                $payment->update(['status' => 'failed']);
                return response()->json(['status' => 'failed']);
            }

            $razorpayPayment = $payments['items'][0];

            $payment->update([
                'payment_id' => $razorpayPayment['id'],
                'status'     => $razorpayPayment['status'],
                'payload'    => $razorpayPayment,
            ]);
        }


    }
}
