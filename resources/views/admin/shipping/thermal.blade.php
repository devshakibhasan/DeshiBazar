<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>80mm Thermal Receipt — {{ $order->order_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 2mm; }
        body { font-family: 'Courier New', Courier, monospace; width: 76mm; margin: 0 auto; padding: 8px; font-size: 12px; color: #000; background: #fff; }
        .center { text-align: center; }
        .hr { border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        td { padding: 2px 0; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .bold { font-weight: bold; }
        .print-btn { display: block; width: 100%; margin-bottom: 10px; padding: 8px; background: #065f46; color: #fff; border: 0; border-radius: 6px; font-weight: bold; cursor: pointer; }
        @media print { .print-btn { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
    <button type="button" class="print-btn" onclick="window.print()">🧾 Print 80mm Thermal Receipt</button>

    <div class="center">
        <div class="bold" style="font-size: 15px;">{{ $storeSettings['store_name'] ?? 'DeshiBazar' }}</div>
        <div style="font-size: 11px;">{{ $storeSettings['store_address'] ?? 'Dhaka, Bangladesh' }}</div>
        <div style="font-size: 11px;">Tel: {{ $storeSettings['support_phone'] ?? '' }}</div>
        @if(!empty($storeSettings['vat_bin']))
            <div style="font-size: 10px;">BIN: {{ $storeSettings['vat_bin'] }}</div>
        @endif
    </div>

    <div class="hr"></div>
    <div><span class="bold">Order:</span> {{ $order->order_number }}</div>
    <div><span class="bold">Date:</span> {{ $order->created_at->format('d/m/Y h:i A') }}</div>
    <div><span class="bold">Customer:</span> {{ $order->customer_name }}</div>
    <div><span class="bold">Phone:</span> {{ $order->customer_phone }}</div>
    <div><span class="bold">Area:</span> {{ $order->area }}, {{ $order->district }}</div>
    @if($order->courier_name)
        <div><span class="bold">Courier:</span> {{ $order->courier_name }} {{ $order->tracking_code ? '('.$order->tracking_code.')' : '' }}</div>
    @endif

    <div class="hr"></div>
    <table>
        @foreach($order->items as $item)
            <tr>
                <td>
                    {{ $item->product_name }} x{{ $item->quantity }}
                    @if($item->variant) <br><small>[{{ $item->variant }}]</small> @endif
                </td>
                <td class="r">{{ number_format((float) $item->line_total, 0) }}</td>
            </tr>
        @endforeach
    </table>

    <div class="hr"></div>
    <table>
        <tr><td>Subtotal</td><td class="r">{{ number_format((float) $order->subtotal, 0) }}</td></tr>
        @if($order->discount_amount > 0)
            <tr><td>Discount</td><td class="r">-{{ number_format((float) $order->discount_amount, 0) }}</td></tr>
        @endif
        @if(($order->vat_amount ?? 0) > 0)
            <tr><td>VAT ({{ rtrim(rtrim(number_format((float) ($order->vat_rate ?? 0), 2), '0'), '.') }}%)</td><td class="r">{{ number_format((float) $order->vat_amount, 0) }}</td></tr>
        @endif
        <tr><td>Shipping</td><td class="r">{{ number_format((float) $order->shipping_cost, 0) }}</td></tr>
        <tr class="bold" style="font-size: 14px;"><td>TOTAL</td><td class="r">{{ \App\Support\BangladeshData::formatBdt($order->total) }}</td></tr>
        <tr><td>Paid Advance</td><td class="r">{{ \App\Support\BangladeshData::formatBdt($order->paid_amount) }}</td></tr>
        <tr class="bold"><td>DUE ON DELIVERY</td><td class="r">{{ \App\Support\BangladeshData::formatBdt($order->due_amount) }}</td></tr>
    </table>

    <div class="hr"></div>
    <div class="center" style="font-size: 10px;">
        Payment: {{ strtoupper($order->payment_method) }} ({{ strtoupper($order->payment_status) }})<br>
        {{ $storeSettings['invoice_footer_terms'] ?? 'Thank you for shopping with DeshiBazar!' }}
    </div>
</body>
</html>
