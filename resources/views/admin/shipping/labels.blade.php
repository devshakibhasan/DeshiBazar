<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Shipping Labels &amp; Invoices — {{ $storeSettings['store_name'] ?? 'DeshiBazar' }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; margin: 0; padding: 16px; background: #f8fafc; color: #0f172a; }
        .toolbar { max-width: 1000px; margin: 0 auto 16px; display: flex; justify-content: space-between; align-items: center; }
        .btn { background: #065f46; color: #fff; border: 0; padding: 10px 16px; border-radius: 8px; font-weight: bold; cursor: pointer; font-size: 13px; text-decoration: none; }
        .grid { max-width: 1000px; margin: 0 auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(430px, 1fr)); gap: 16px; }
        .label-card { background: #fff; border: 2px solid #0f172a; border-radius: 10px; padding: 14px; page-break-inside: avoid; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px dashed #cbd5e1; padding-bottom: 8px; margin-bottom: 8px; }
        .courier-badge { background: #0f172a; color: #fff; padding: 4px 10px; border-radius: 6px; font-weight: bold; font-size: 12px; }
        .cod-box { background: #fef3c7; border: 1.5px solid #d97706; padding: 8px; border-radius: 6px; font-weight: bold; font-size: 14px; display: flex; justify-content: space-between; margin: 8px 0; }
        table { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 6px; }
        th, td { border-bottom: 1px solid #e2e8f0; padding: 4px 2px; text-align: left; }
        .right { text-align: right; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .grid { grid-template-columns: 1fr 1fr; gap: 10px; max-width: 100%; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <strong>Bulk Shipping Labels &amp; Mini Invoices ({{ $orders->count() }} Order(s))</strong>
        <button type="button" class="btn" onclick="window.print()">🖨️ Print All Labels</button>
    </div>

    <div class="grid">
        @foreach($orders as $order)
            <div class="label-card">
                <div class="header">
                    <div>
                        <strong style="font-size: 15px;">{{ $storeSettings['store_name'] ?? 'DeshiBazar' }}</strong><br>
                        <span style="font-size: 11px; color: #475569;">{{ $storeSettings['support_phone'] ?? '' }} &bull; {{ $storeSettings['store_address'] ?? '' }}</span>
                    </div>
                    <div style="text-align: right;">
                        <span class="courier-badge">{{ $order->courier_name ?? 'Direct Dispatch' }}</span><br>
                        <code style="font-size: 11px;">{{ $order->tracking_code ?? $order->order_number }}</code>
                    </div>
                </div>

                <div style="font-size: 12px; line-height: 1.45;">
                    <div><strong>Deliver To:</strong> {{ $order->customer_name }} &bull; <strong>{{ $order->customer_phone }}</strong></div>
                    <div><strong>Area:</strong> {{ $order->area }}, {{ $order->district }}, {{ $order->division }}</div>
                    <div><strong>Address:</strong> {{ $order->shipping_address }}</div>
                </div>

                <div class="cod-box">
                    <span>{{ $order->due_amount > 0 ? 'COLLECT CASH (COD DUE)' : 'PRE-PAID PARCEL' }}</span>
                    <span>{{ \App\Support\BangladeshData::formatBdt($order->due_amount) }}</span>
                </div>

                <table>
                    <thead>
                        <tr><th>Item</th><th class="right">Qty</th><th class="right">Amount</th></tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                            <tr>
                                <td>{{ $item->product_name }} @if($item->variant) ({{ $item->variant }}) @endif</td>
                                <td class="right">{{ $item->quantity }}</td>
                                <td class="right">{{ \App\Support\BangladeshData::formatBdt($item->line_total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div style="margin-top: 8px; display: flex; justify-content: space-between; font-size: 11px; color: #475569;">
                    <span>Order: <strong>{{ $order->order_number }}</strong></span>
                    <span>Paid: {{ \App\Support\BangladeshData::formatBdt($order->paid_amount) }} &bull; Total: {{ \App\Support\BangladeshData::formatBdt($order->total) }}</span>
                </div>
            </div>
        @endforeach
    </div>
</body>
</html>
