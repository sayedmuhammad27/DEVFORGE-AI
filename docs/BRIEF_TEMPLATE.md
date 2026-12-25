# Template Brief Lengkap DEVFORGE AI (12 Agent)

Salin template di bawah ini, isi bagian di dalam `[...]`, lalu kirim langsung ke bot Telegram DEVFORGE AI (pakai `/proyek Nama | ...` atau kirim langsung sebagai pesan biasa) atau lewat halaman `/projects` di web.

```text
/proyek [Nama Proyek] |
[TUJUAN BISNIS - @ceo]
Masalah yang diselesaikan, target hasil, dan ukuran sukses (KPI).

[PRIORITAS & TARGET WAKTU - @pm]
Prioritas: [low/normal/high/critical]
Target rilis atau milestone penting: [contoh: MVP dalam 2 minggu]

[PENGGUNA & FITUR UTAMA - @ba]
Siapa penggunanya dan peran (role) apa saja: [Admin, Kasir, Pelanggan, dll.]
Daftar fitur inti:
1. ...
2. ...
3. ...

[ARSITEKTUR & INTEGRASI - @architect]
Stack: [laravel-livewire-tailwind / lainnya]
Integrasi luar (payment gateway, email, WhatsApp, API): [...]
Kebutuhan performa / beban pengguna: [...]

[DESAIN UI/UX & REFERENSI - @uiux]
Gaya visual & tema: [Dark Obsidian / Minimal Light / dll.]
Warna utama & aksen (jika ada): [...]
Halaman wajib: [Login, Dashboard, Transaksi, Laporan, Pengaturan]
Referensi tampilan atau catatan khusus: [...]

[STRUKTUR DATA - @db]
Entitas utama & relasi: [contoh: User, Product, Order, OrderItem, Payment]
Aturan data penting (soft delete, audit trail, unik): [...]

[LOGIKA BACKEND & API - @backend]
Aturan bisnis khusus (diskon, pajak, status order, notifikasi): [...]
Endpoint API yang diperlukan (jika ada): [...]

[PENGALAMAN FRONTEND - @frontend]
Perangkat utama: [Mobile-first / Desktop / Keduanya]
Interaksi kunci (filter cepat, modal, real-time update, export): [...]

[SKENARIO UJI KRITIS - @qa]
Alur wajib lulus tes & edge case berbahaya: [...]

[KEAMANAN & HAK AKSES - @security]
Data sensitif yang harus dilindungi: [...]
Siapa boleh melakukan aksi apa (RBAC): [...]

[STANDAR REVIEW - @reviewer]
Wajib patuh skill Ponytail: ringkas, minim duplikasi, tanpa over-engineering, kritik jujur jika ada cacat.

[TARGET DEPLOY - @devops]
Target lingkungan: [Vercel + Supabase / Docker VPS / Lokal dulu]
Batasan atau kebutuhan backup: [...]

[DI LUAR CAKUPAN (NON-GOALS)]
Hal yang TIDAK perlu dibuat pada tahap ini: [...]
```

## English Version

```text
/project [Project Name] |
[BUSINESS GOAL - @ceo]
Problem solved, expected outcome, and success metrics.

[PRIORITY & MILESTONES - @pm]
Priority: [low/normal/high/critical]
Target milestone / deadline: [...]

[USERS & CORE FEATURES - @ba]
User roles: [...]
Core features:
1. ...
2. ...
3. ...

[ARCHITECTURE & INTEGRATIONS - @architect]
Stack: [laravel-livewire-tailwind / other]
External integrations: [...]
Expected scale / constraints: [...]

[UI/UX DIRECTION & PAGES - @uiux]
Visual theme: [Dark / Light / Brand style]
Palette preference: [...]
Required screens: [...]
Reference notes: [...]

[DATA MODEL - @db]
Core entities & relationships: [...]
Data rules (soft delete, uniqueness, audit): [...]

[BACKEND LOGIC & API - @backend]
Key business rules: [...]
Required API endpoints: [...]

[FRONTEND EXPERIENCE - @frontend]
Primary device: [Mobile / Desktop / Both]
Key interactions & accessibility needs: [...]

[CRITICAL TEST CASES - @qa]
Must-pass flows & edge cases: [...]

[SECURITY & PERMISSIONS - @security]
Sensitive data & RBAC boundaries: [...]

[REVIEW STANDARD - @reviewer]
Apply Ponytail skill: minimal code, low bloat, honest defects first.

[DEPLOY TARGET - @devops]
Target environment & backup notes: [...]

[NON-GOALS]
What must NOT be built in this phase: [...]
```
