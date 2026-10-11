<?php

namespace App\Http\Controllers\Site;

use App\Actions\NotifyCompanyOfSubmission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Site\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\NewSubmissionReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function create(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load('category');

        return view('site.order', ['product' => $product]);
    }

    public function store(StoreOrderRequest $request, Product $product, NotifyCompanyOfSubmission $notify): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $order = new Order([
            ...$request->fields(),
            'product_name' => $product->name,
            'unit_price' => $product->price,
        ]);
        $order->product()->associate($product);
        $order->user()->associate($request->user());
        $order->save();

        $notify->handle($order, new NewSubmissionReceived(
            title: __('New product order'),
            reference: $order->reference(),
            fields: [
                __('Product') => $order->product_name,
                __('Unit price') => $product->formattedPrice(),
                __('Quantity') => $order->quantity,
                __('Name') => $order->name,
                __('Company') => $order->company,
                __('Email') => $order->email,
                __('Phone') => $order->phone,
                __('Address') => $order->address,
                __('Notes') => $order->notes,
            ],
            replyToEmail: $order->email,
            replyToName: $order->name,
        ));

        return redirect()->route('thank-you')->with('submission', [
            'type' => 'order',
            'reference' => $order->reference(),
            'email' => $order->email,
        ]);
    }
}
