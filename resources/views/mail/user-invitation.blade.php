<x-mail::message>
# Atur kata sandi akun kamu

Halo {{ $user->name }}, Admin sudah membuatkan akun Sentosa Mart untukmu. Atur kata sandimu sendiri lewat tombol di bawah.

<x-mail::table>
| | |
|:--|:--|
| Email | {{ $user->email }} |
| Peran | {{ $roleLabel }} |
| Cakupan | {{ $assignment }} |
</x-mail::table>

<x-mail::button :url="$setPasswordUrl">
Atur kata sandi
</x-mail::button>

Tautan ini berlaku {{ $validForDays }} hari. Jika sudah kedaluwarsa, pakai "Lupa kata sandi" di halaman masuk atau minta Admin membantu.

Salam,<br>
{{ config('app.name') }}
</x-mail::message>
