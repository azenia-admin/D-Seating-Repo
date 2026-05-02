@verbatim
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Hello {{attendee_first_name}},
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Your ticket for <strong>{{event_name}}</strong> is ready. Order <strong>{{order_number}}</strong>.
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Ticket: <strong>{{ticket_type_name}}</strong>
</p>
<p style="margin:0 0 14px;font-size:15px;line-height:1.55;color:#111827;">
    Your order QR for check-in is attached to the buyer confirmation; you can also view details here:
    <a href="{{confirmation_url}}" style="color:#0d9488;font-weight:600;">{{confirmation_url}}</a>
</p>
{{attendee_virtual_link_html}}
@endverbatim
