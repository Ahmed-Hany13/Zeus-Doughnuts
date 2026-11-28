<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Order #{{ $order->order_number }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f6f8fb; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f6f8fb; padding: 24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 620px; background-color: #ffffff; border-radius: 14px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color: #be123c; padding: 24px 28px; color: #ffffff;">
                            <p style="margin: 0 0 4px; font-size: 12px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; opacity: 0.9;">
                                Zeus Donuts Admin
                            </p>
                            <h1 style="margin: 0; font-size: 22px; font-weight: 700; line-height: 1.3;">
                                New Order #{{ $order->order_number }}
                            </h1>
                            <p style="margin: 6px 0 0; font-size: 13px; opacity: 0.92;">
                                Placed on {{ $order->created_at?->format('M d, Y \a\t h:i A') }}
                            </p>
                        </td>
                    </tr>

                    <!-- Order Status & Payment Summary -->
                    <tr>
                        <td style="padding: 24px 28px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;">
                                <tr>
                                    <td style="padding: 14px 16px; width: 33.33%; vertical-align: top;">
                                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Status</div>
                                        <div style="margin-top: 4px; font-size: 14px; font-weight: 700; color: #0f172a; text-transform: capitalize;">
                                            {{ $order->status }}
                                        </div>
                                    </td>
                                    <td style="padding: 14px 16px; width: 33.33%; vertical-align: top;">
                                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Payment</div>
                                        <div style="margin-top: 4px; font-size: 14px; font-weight: 700; color: #0f172a; text-transform: capitalize;">
                                            {{ $order->payment_method }} ({{ $order->payment_status }})
                                        </div>
                                    </td>
                                    <td style="padding: 14px 16px; width: 33.33%; vertical-align: top;">
                                        <div style="font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 600;">Fulfillment</div>
                                        <div style="margin-top: 4px; font-size: 14px; font-weight: 700; color: #0f172a; text-transform: capitalize;">
                                            {{ $order->fulfillment_type }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Customer & Fulfillment Details -->
                    <tr>
                        <td style="padding: 20px 28px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width: 50%; vertical-align: top; padding-right: 10px;">
                                        <h2 style="margin: 0 0 8px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Customer</h2>
                                        <p style="margin: 0 0 4px; font-size: 14px; font-weight: 600; color: #0f172a;">{{ $order->customer_name }}</p>
                                        <p style="margin: 0 0 4px; font-size: 13px; color: #475569;">{{ $order->customer_phone }}</p>
                                        @if ($order->customer_email)
                                            <p style="margin: 0; font-size: 13px; color: #475569;">{{ $order->customer_email }}</p>
                                        @endif
                                    </td>
                                    <td style="width: 50%; vertical-align: top; padding-left: 10px;">
                                        <h2 style="margin: 0 0 8px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">
                                            {{ $order->fulfillment_type === 'delivery' ? 'Delivery Details' : 'Pickup Details' }}
                                        </h2>
                                        @if ($order->fulfillment_type === 'delivery')
                                            @if ($order->delivery_city || $order->delivery_address)
                                                <p style="margin: 0 0 4px; font-size: 13px; color: #0f172a;">
                                                    {{ collect([$order->delivery_address, $order->delivery_city])->filter()->implode(', ') }}
                                                </p>
                                            @endif
                                            @if ($order->delivery_notes)
                                                <p style="margin: 0; font-size: 12px; color: #64748b;">
                                                    <strong>Delivery notes:</strong> {{ $order->delivery_notes }}
                                                </p>
                                            @endif
                                        @else
                                            <p style="margin: 0; font-size: 13px; color: #475569;">Customer will pick up at the store.</p>
                                        @endif

                                        @if ($order->notes)
                                            <p style="margin: 6px 0 0; font-size: 12px; color: #64748b;">
                                                <strong>Order notes:</strong> {{ $order->notes }}
                                            </p>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Order Items -->
                    <tr>
                        <td style="padding: 24px 28px 0;">
                            <h2 style="margin: 0 0 10px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b;">Order Items</h2>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
                                <thead>
                                    <tr style="border-bottom: 2px solid #e2e8f0;">
                                        <th align="left" style="padding: 8px 0; font-size: 12px; font-weight: 600; color: #64748b;">Item</th>
                                        <th align="center" style="padding: 8px 8px; font-size: 12px; font-weight: 600; color: #64748b;">Qty</th>
                                        <th align="right" style="padding: 8px 8px; font-size: 12px; font-weight: 600; color: #64748b;">Unit</th>
                                        <th align="right" style="padding: 8px 0; font-size: 12px; font-weight: 600; color: #64748b;">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order->details as $detail)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 10px 0; font-size: 14px; color: #0f172a; vertical-align: top;">
                                                <div style="font-weight: 600;">{{ $detail->product_name }}</div>
                                                @if ($detail->selections->isNotEmpty())
                                                    <ul style="margin: 4px 0 0; padding-left: 16px; font-size: 12px; color: #475569;">
                                                        @foreach ($detail->selections as $selection)
                                                            <li>{{ $selection->quantity }}x {{ $selection->product_name }}</li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </td>
                                            <td align="center" style="padding: 10px 8px; font-size: 14px; color: #334155; vertical-align: top;">
                                                {{ $detail->quantity }}
                                            </td>
                                            <td align="right" style="padding: 10px 8px; font-size: 13px; color: #475569; vertical-align: top; white-space: nowrap;">
                                                {{ format_currency($detail->unit_price) }}
                                            </td>
                                            <td align="right" style="padding: 10px 0; font-size: 14px; font-weight: 600; color: #0f172a; vertical-align: top; white-space: nowrap;">
                                                {{ format_currency($detail->line_total) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </td>
                    </tr>

                    <!-- Totals -->
                    <tr>
                        <td style="padding: 16px 28px 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #f8fafc; border-radius: 10px; padding: 14px 16px;">
                                <tr>
                                    <td style="padding: 4px 0; font-size: 13px; color: #475569;">Subtotal</td>
                                    <td align="right" style="padding: 4px 0; font-size: 13px; color: #0f172a; font-weight: 600;">
                                        {{ format_currency($order->subtotal) }}
                                    </td>
                                </tr>
                                @if ((float) $order->discount_amount > 0)
                                    <tr>
                                        <td style="padding: 4px 0; font-size: 13px; color: #059669;">
                                            Discount @if ($order->coupon) ({{ $order->coupon->code }}) @endif
                                        </td>
                                        <td align="right" style="padding: 4px 0; font-size: 13px; color: #059669; font-weight: 600;">
                                            -{{ format_currency($order->discount_amount) }}
                                        </td>
                                    </tr>
                                @endif
                                <tr>
                                    <td style="padding: 8px 0 2px; font-size: 16px; font-weight: 700; color: #0f172a; border-top: 1px solid #e2e8f0;">
                                        Total
                                    </td>
                                    <td align="right" style="padding: 8px 0 2px; font-size: 16px; font-weight: 700; color: #be123c; border-top: 1px solid #e2e8f0;">
                                        {{ format_currency($order->total) }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- CTA Button -->
                    <tr>
                        <td align="center" style="padding: 26px 28px 28px;">
                            <a href="{{ $adminOrderUrl }}"
                               style="display: inline-block; background-color: #be123c; color: #ffffff; text-decoration: none; font-size: 14px; font-weight: 600; padding: 12px 24px; border-radius: 8px;">
                                View Order in Admin
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
