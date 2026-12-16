<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $payment->receiptNumber() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        h1 { font-size: 20px; margin: 0 0 2px 0; color: #1f3a5f; }
        .muted { color: #666; }
        .head { border-bottom: 2px solid #1f3a5f; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { padding: 6px 4px; border-bottom: 1px solid #ddd; }
        td.r { text-align: right; }
        tr.total td { font-weight: bold; border-top: 2px solid #222; }
        .status { display: inline-block; padding: 2px 8px; border: 1px solid #444; font-size: 11px; }
        .foot { margin-top: 24px; font-size: 10px; color: #666; }
    </style>
</head>
<body>
    <div class="head">
        <h1>PasheAchi</h1>
        <div class="muted">Your hands back home. Payment receipt</div>
    </div>

    <table>
        <tr>
            <td>Receipt no.</td>
            <td class="r">{{ $payment->receiptNumber() }}</td>
        </tr>
        <tr>
            <td>Date</td>
            <td class="r">{{ $payment->paid_at->format('d M Y, h:i A') }}</td>
        </tr>
        <tr>
            <td>Paid by</td>
            <td class="r">{{ $errand->client?->name }}</td>
        </tr>
        <tr>
            <td>Errand</td>
            <td class="r">#{{ $errand->id }} - {{ $errand->category->name }}</td>
        </tr>
        <tr>
            <td>For</td>
            <td class="r">{{ $errand->familyMember?->name }} ({{ $errand->familyMember?->district }})</td>
        </tr>
        <tr>
            <td>Payment status</td>
            <td class="r"><span class="status">{{ strtoupper($payment->status->label()) }}</span></td>
        </tr>
    </table>

    <table>
        <tr>
            <td>Service fee</td>
            <td class="r">BDT {{ number_format((float) $errand->service_fee, 2) }}</td>
        </tr>
        <tr>
            <td>Cost of items</td>
            <td class="r">BDT {{ number_format((float) $errand->item_cost, 2) }}</td>
        </tr>
        <tr>
            <td>Priority fee</td>
            <td class="r">BDT {{ number_format((float) $errand->priority_fee, 2) }}</td>
        </tr>
        <tr class="total">
            <td>Total paid</td>
            <td class="r">BDT {{ number_format((float) $payment->amount_bdt, 2) }}</td>
        </tr>
        @if ($payment->currency !== 'BDT')
            <tr>
                <td>Paid in {{ $payment->currency }} (1 {{ $payment->currency }} = BDT {{ number_format((float) $payment->exchange_rate, 4) }})</td>
                <td class="r">{{ $payment->currency }} {{ number_format((float) $payment->amount_foreign, 2) }}</td>
            </tr>
        @endif
    </table>

    <div class="foot">
        This is a simulated payment for a university project. No real money was moved.
        The amount is held in escrow until the family member confirms the handover with the one-time code.
    </div>
</body>
</html>
