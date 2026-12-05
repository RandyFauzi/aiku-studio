# ChatGPT Pro dan MCP AIKU Studio

AIKU memakai Laravel Passport untuk Authorization Code + PKCE S256. Endpoint Streamable HTTP tetap melayani token manual AIKU untuk Antigravity. OAuth menggunakan satu klien rahasia yang didaftarkan oleh operator. Otorisasi mengikuti akun AIKU yang login, termasuk pembatasan peran dan data kontributor. Tool menerbitkan penanda hanya-baca dan aktivitas masuk ke audit MCP.

## Konfigurasi hosting setelah deploy disetujui

1. Pasang dependensi dari lockfile dengan `composer install --no-dev --optimize-autoloader`. Jalankan `php artisan migrate --force` untuk menambah tabel Passport `oauth_clients`, `oauth_auth_codes`, `oauth_access_tokens`, dan `oauth_refresh_tokens`.
2. Pastikan `APP_URL=https://aiku.appku.site` dan `APP_DEBUG=false`. Buat kunci tanda tangan dengan `php artisan passport:keys` di penyimpanan privat yang persisten di luar document root, atau pasang pasangan PEM melalui `PASSPORT_PRIVATE_KEY` / `PASSPORT_PUBLIC_KEY` di secret manager. Semua instance harus memakai pasangan yang sama. Jangan gunakan opsi `--force` pada redeploy rutin.
3. Di halaman pengelolaan server MCP ChatGPT, salin **Redirect URI** persis seperti ditampilkan. Mode metadata AIKU saat ini tidak mengiklankan issuer di respons otorisasi, sehingga koneksi baru dapat memakai callback ID spesifik. Gunakan URI yang ditampilkan, tanpa wildcard, tanpa menebak ID, dan tanpa menambah garis miring.
4. Jalankan `php artisan passport:client --name='ChatGPT AIKU Studio'` di terminal privat. Masukkan hanya URI tersebut saat diminta dan buat klien **confidential**. Simpan client secret secara privat dan masukkan ID klien ke `AIKU_MCP_OAUTH_CLIENT_ID` pada konfigurasi server AIKU. Secret klien diisikan ke ChatGPT. Pastikan klien ini khusus endpoint AIKU MCP.
5. Jalankan `php artisan optimize:clear`, lalu buat ulang config/route cache sesuai prosedur hosting. Pastikan reverse proxy menangani HTTPS, meneruskan header Authorization, dan meneruskan path `/.well-known/` ke Laravel. Redaksi query OAuth, Authorization, dan body endpoint token pada pencatatan reverse proxy/APM.

## Isian ChatGPT

| Isian | Nilai |
|---|---|
| Nama | AIKU Studio |
| URL server MCP | `https://aiku.appku.site/mcp/aiku` |
| Autentikasi | OAuth |
| Client ID / Client secret | Nilai hasil registrasi manual Passport |
| Scope jika diminta | `mcp:read` |
| Authorization URL jika diminta | `https://aiku.appku.site/oauth/authorize` |
| Token URL jika diminta | `https://aiku.appku.site/oauth/token` |

Discovery URL dan dukungan PKCE diharapkan terdeteksi otomatis setelah hosting aktif. Registrasi klien tetap manual. Jika discovery gagal, periksa URL publik `/.well-known/oauth-protected-resource/mcp/aiku` dan `/.well-known/oauth-authorization-server`. Keduanya harus merespons JSON `200` tanpa login. GET dan POST MCP tanpa token harus memberi `401` dengan `WWW-Authenticate` yang menunjuk ke metadata resource. `invalid_target` menunjukkan nilai resource berbeda dari URL MCP kanonis. Cocokkan callback yang terdaftar jika otorisasi ditolak.

Access token berlaku satu jam dan refresh token tujuh hari. Untuk menonaktifkan OAuth, kosongkan ID klien dan bangun ulang config cache. Untuk mengganti secret, buat klien baru dengan callback yang sama, perbarui ID di AIKU dan ID/secret di ChatGPT, lalu cabut klien lama. Pengguna perlu login ulang setelah rotasi.

Rujukan [Autentikasi plugin OpenAI](https://developers.openai.com/plugins/build/auth) dan [Laravel Passport](https://laravel.com/docs/13.x/passport).
