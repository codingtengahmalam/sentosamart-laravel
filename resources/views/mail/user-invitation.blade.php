<x-mail::message badge="Akun baru" tone="brand">
# Atur kata sandi akun kamu

Halo {{ $user->name }}, Admin sudah membuatkan akun Sentosa Mart untukmu. Atur kata sandimu sendiri lewat tombol di bawah.

<x-mail::rows :rows="['Email' => $user->email, 'Peran' => $roleLabel, 'Cakupan' => $assignment]" />

<x-mail::button :url="$setPasswordUrl" align="left">
Atur kata sandi
</x-mail::button>

<x-mail::footnote>
Tautan ini berlaku {{ $validForDays }} hari. Jika sudah kedaluwarsa, pakai "Lupa kata sandi" di halaman masuk atau minta Admin membantu.
</x-mail::footnote>
</x-mail::message>
