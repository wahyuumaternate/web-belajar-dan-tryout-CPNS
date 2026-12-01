<x-mail::message>
# Kode Verifikasi Login

Gunakan kode berikut untuk menyelesaikan proses login Anda di {{ config('app.name') }}:

<x-mail::panel>
<div style="font-size: 28px; font-weight: 700; letter-spacing: 4px; text-align: center;">{{ $code }}</div>
</x-mail::panel>

Kode ini berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun, termasuk pihak yang mengaku dari {{ config('app.name') }}.

Jika Anda tidak merasa melakukan percobaan login, abaikan email ini.

Terima kasih,<br>
{{ config('app.name') }}
</x-mail::message>
