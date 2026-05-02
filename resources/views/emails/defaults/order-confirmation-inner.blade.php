@verbatim
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Hello {{buyer_first_name}},
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Thank you for your booking for <strong>{{event_name}}</strong>.
    Your order number is <strong>{{order_number}}</strong>.
    Status: <strong>{{order_status_label}}</strong>.
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Balance due: <strong>{{balance_due}}</strong> (total {{order_total}}).
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    View your order and check-in details:
    <a href="{{confirmation_url}}" style="color:#0d9488;font-weight:600;">{{confirmation_url}}</a>
</p>
{{order_virtual_join_links_html}}
@endverbatim
