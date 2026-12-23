# Stage 6.3 — Inventaris advisori, 23 Desember 2026

Versi awal berasal dari lockfile sebelum pembaruan. Versi akhir adalah versi yang diuji dan lolos audit pada tanggal di atas. Jalur dimulai dari dependensi langsung dan menampilkan satu jalur terpendek untuk tiap paket. Peringkat mengikuti registry. Kecocokan versi tidak membuktikan eksploitasi di aplikasi.

## npm

Lima paket terdampak dari sepuluh advisori sumber. npm memberi peringkat kritis pada concurrently melalui shell-quote. Dua paket transitif opsional masih muncul dengan `--omit=dev` melalui alat CLI Multiplex.

| Paket | Lingkup | Jalur | Awal → akhir | Peringkat paket |
|---|---|---|---|---|
| vite | dev, langsung | vite | 8.3.1 → 8.3.7 | critical |
| concurrently | dev, langsung | concurrently | 10.0.5 → 10.0.6 | critical |
| shell-quote | dev, transitif | concurrently → shell-quote | 1.9.0 → 1.12.0 | critical |
| ws | produksi opsional, transitif | @laravel/multiplex → ink → ws | 8.22.0 → 8.23.4 | high |
| es-toolkit | produksi opsional, transitif | @laravel/multiplex → ink → es-toolkit | 1.52.0 → 1.54.0 | high |

| Sumber | ID advisori | Peringkat |
|---|---|---|
| vite | [GHSA-698v-4r3x-3vcv](https://github.com/advisories/GHSA-698v-4r3x-3vcv) | moderate |
| vite | [GHSA-r825-w8mm-5pxw](https://github.com/advisories/GHSA-r825-w8mm-5pxw) | moderate |
| vite | [GHSA-587h-7wmj-h5pm](https://github.com/advisories/GHSA-587h-7wmj-h5pm) | high |
| vite | [GHSA-9jrq-w75r-8gcw](https://github.com/advisories/GHSA-9jrq-w75r-8gcw) | low |
| vite | [GHSA-rq7h-c2jc-7f22](https://github.com/advisories/GHSA-rq7h-c2jc-7f22) | moderate |
| vite | [GHSA-vfpm-58rq-9qcg](https://github.com/advisories/GHSA-vfpm-58rq-9qcg) | moderate |
| vite | [GHSA-p4f5-76q4-ffq7](https://github.com/advisories/GHSA-p4f5-76q4-ffq7) | critical |
| shell-quote | [GHSA-pqg4-j6r4-53mv](https://github.com/advisories/GHSA-pqg4-j6r4-53mv) | critical |
| ws | [GHSA-37g9-w4hg-h9qr](https://github.com/advisories/GHSA-37g9-w4hg-h9qr) | high |
| es-toolkit | [GHSA-mc5p-3gj7-h877](https://github.com/advisories/GHSA-mc5p-3gj7-h877) | high |


## Composer

83 entri pada 12 paket. 82 entri produksi dan satu entri dev. CVE-2026-149630 tercatat untuk dua komponen Symfony. Semua paket produksi transitif di tabel ini tercantum dalam require Laravel Framework.

| Paket | Lingkup | Jalur | Awal → akhir | Tinggi / sedang / rendah |
|---|---|---|---|---|
| guzzlehttp/guzzle | produksi, transitif | laravel/framework → guzzlehttp/guzzle | 8.2.0 → 8.8.1 | 1 / 2 / 3 |
| laravel/framework | produksi, langsung | laravel/framework | v13.34.0 → v13.46.0 | 2 / 24 / 3 |
| laravel/pint | dev, langsung | laravel/pint | v1.32.1 → v1.32.2 | 0 / 1 / 0 |
| league/commonmark | produksi, transitif | laravel/framework → league/commonmark | 2.10.3 → 2.11.1 | 0 / 3 / 1 |
| nesbot/carbon | produksi, transitif | laravel/framework → nesbot/carbon | 3.14.1 → 3.15.2 | 0 / 2 / 0 |
| symfony/error-handler | produksi, transitif | laravel/framework → symfony/error-handler | v8.1.8 → v8.1.15 | 0 / 1 / 0 |
| symfony/http-foundation | produksi, transitif | laravel/framework → symfony/http-foundation | v8.1.8 → v8.1.15 | 3 / 8 / 2 |
| symfony/http-kernel | produksi, transitif | laravel/framework → symfony/http-kernel | v8.1.8 → v8.1.15 | 2 / 6 / 1 |
| symfony/mailer | produksi, transitif | laravel/framework → symfony/mailer | v8.1.7 → v8.1.15 | 0 / 3 / 1 |
| symfony/mime | produksi, transitif | laravel/framework → symfony/mime | v8.1.7 → v8.1.15 | 3 / 2 / 1 |
| symfony/routing | produksi, transitif | laravel/framework → symfony/routing | v8.1.8 → v8.1.15 | 0 / 5 / 1 |
| vlucas/phpdotenv | produksi, transitif | laravel/framework → vlucas/phpdotenv | v5.7.0 → v5.8.1 | 0 / 0 / 2 |

| Paket | Peringkat | ID Composer | Rujukan |
|---|---|---|---|
| guzzlehttp/guzzle | high | PKSA-m2sm-vwsc-j9wy | [GHSA-jxpx-53gf-mvvw](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw) |
| laravel/framework | high | PKSA-7567-ypy7-f3yn | [CVE-2026-142610](https://github.com/laravel/framework/security/advisories/GHSA-c25c-x5r7-2v5m) |
| laravel/framework | high | PKSA-273f-gxck-7gpy | [CVE-2026-142612](https://github.com/laravel/framework/security/advisories/GHSA-8h64-cpq2-9h2g) |
| symfony/http-foundation | high | PKSA-8c2p-bf47-97n3 | [CVE-2026-149628](https://symfony.com/cve-2026-149628) |
| symfony/http-foundation | high | PKSA-zpmq-mjc2-6kzv | [CVE-2026-151726](https://symfony.com/cve-2026-151726) |
| symfony/http-foundation | high | PKSA-pvfq-js7f-y1vd | [CVE-2026-149603](https://symfony.com/cve-2026-149603) |
| symfony/http-kernel | high | PKSA-496j-r5k5-v5rj | [CVE-2026-149617](https://symfony.com/cve-2026-149617) |
| symfony/http-kernel | high | PKSA-k1tg-4k6j-w4xf | [CVE-2026-133743](https://symfony.com/cve-2026-133743) |
| symfony/mime | high | PKSA-1ppf-wnsj-s4hr | [CVE-2026-149606](https://symfony.com/cve-2026-149606) |
| symfony/mime | high | PKSA-97vq-1md9-z7p4 | [CVE-2026-149604](https://symfony.com/cve-2026-149604) |
| symfony/mime | high | PKSA-yccg-mxty-vx8r | [CVE-2026-149605](https://symfony.com/cve-2026-149605) |
| guzzlehttp/guzzle | medium | PKSA-kv5x-nfzp-zykx | [CVE-2026-147643](https://github.com/guzzle/guzzle/security/advisories/GHSA-2g6w-c7gx-fxj8) |
| guzzlehttp/guzzle | medium | PKSA-3rbx-zm6m-g9fw | [GHSA-q8h8-pjjq-cq2h](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8h8-pjjq-cq2h) |
| laravel/framework | medium | PKSA-t3j2-z489-s8s7 | [GHSA-4829-mfp9-g3rr](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) |
| laravel/framework | medium | PKSA-3hwq-8887-7jyg | [GHSA-mgcq-m6gm-6rf9](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) |
| laravel/framework | medium | PKSA-5dj2-fd25-jhbd | [GHSA-95r9-r7qm-3h5q](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) |
| laravel/framework | medium | PKSA-wc5q-4dzj-9kcd | [GHSA-584h-q53v-xhgf](https://github.com/laravel/framework/security/advisories/GHSA-584h-q53v-xhgf) |
| laravel/framework | medium | PKSA-xdzw-wz88-g4fr | [GHSA-ghf7-h74p-xxrm](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) |
| laravel/framework | medium | PKSA-h3t8-9js4-fnmt | [GHSA-fm9p-5jp3-v552](https://github.com/laravel/framework/security/advisories/GHSA-fm9p-5jp3-v552) |
| laravel/framework | medium | PKSA-d6ry-5qks-bts3 | [GHSA-hr84-34m6-4g4j](https://github.com/laravel/framework/security/advisories/GHSA-hr84-34m6-4g4j) |
| laravel/framework | medium | PKSA-8xww-thk8-8pd2 | [GHSA-c7rh-m4h3-jw44](https://github.com/laravel/framework/security/advisories/GHSA-c7rh-m4h3-jw44) |
| laravel/framework | medium | PKSA-72qz-99bg-gc1h | [GHSA-jrc9-gpx2-4p3r](https://github.com/laravel/framework/security/advisories/GHSA-jrc9-gpx2-4p3r) |
| laravel/framework | medium | PKSA-9k58-88tz-n56v | [GHSA-w89r-9vfr-qfrm](https://github.com/laravel/framework/security/advisories/GHSA-w89r-9vfr-qfrm) |
| laravel/framework | medium | PKSA-sr9t-nhyt-2gqs | [CVE-2026-142637](https://github.com/laravel/framework/security/advisories/GHSA-ch34-gjmh-c4hp) |
| laravel/framework | medium | PKSA-16fm-tg19-kz9f | [CVE-2026-142644](https://github.com/laravel/framework/security/advisories/GHSA-h84h-g58v-xg2h) |
| laravel/framework | medium | PKSA-4zx3-v5y3-4kd2 | [CVE-2026-142641](https://github.com/laravel/framework/security/advisories/GHSA-hxc4-wvjf-r59p) |
| laravel/framework | medium | PKSA-c3qv-pyjx-rn63 | [CVE-2026-142642](https://github.com/laravel/framework/security/advisories/GHSA-hv67-wfqj-w9xv) |
| laravel/framework | medium | PKSA-zqv1-wb2k-m778 | [CVE-2026-142623](https://github.com/laravel/framework/security/advisories/GHSA-cgwv-q695-mj8g) |
| laravel/framework | medium | PKSA-nrwf-drgv-dtyn | [CVE-2026-142643](https://github.com/laravel/framework/security/advisories/GHSA-wwq3-m3j5-wv66) |
| laravel/framework | medium | PKSA-3x2y-3rbt-8qtd | [CVE-2026-142638](https://github.com/laravel/framework/security/advisories/GHSA-9966-43cq-4mpr) |
| laravel/framework | medium | PKSA-2jm5-zg8t-gmsk | [CVE-2026-142635](https://github.com/laravel/framework/security/advisories/GHSA-559m-v249-7qw2) |
| laravel/framework | medium | PKSA-qvhs-ry2j-51w5 | [CVE-2026-142634](https://github.com/laravel/framework/security/advisories/GHSA-6pxv-c29g-cc5h) |
| laravel/framework | medium | PKSA-nbbk-znnv-3y2b | [CVE-2026-142611](https://github.com/laravel/framework/security/advisories/GHSA-cq3g-fj94-c8p3) |
| laravel/framework | medium | PKSA-ttj4-387d-f4dg | [CVE-2026-142645](https://github.com/laravel/framework/security/advisories/GHSA-v5ch-g375-82r6) |
| laravel/framework | medium | PKSA-z7tc-rpn4-1cc2 | [CVE-2026-142647](https://github.com/laravel/framework/security/advisories/GHSA-6rv8-qj5v-p8ch) |
| laravel/framework | medium | PKSA-6gnv-zb3x-x4nv | [CVE-2026-142624](https://github.com/laravel/framework/security/advisories/GHSA-f3ph-5p6j-34xr) |
| laravel/framework | medium | PKSA-xggw-63vc-6cjz | [CVE-2026-142625](https://github.com/laravel/framework/security/advisories/GHSA-cvfq-f547-rv2g) |
| laravel/pint | medium | PKSA-dsy9-9bhh-pkx6 | [GHSA-x3fj-vxgr-g763](https://github.com/laravel/pint/security/advisories/GHSA-x3fj-vxgr-g763) |
| league/commonmark | medium | PKSA-pfdn-kcbw-n4m7 | [GHSA-3jp3-hwvj-8g9p](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p) |
| league/commonmark | medium | PKSA-2bmm-q557-5vc9 | [GHSA-jj45-w5cj-2hc8](https://github.com/thephpleague/commonmark/security/advisories/GHSA-jj45-w5cj-2hc8) |
| league/commonmark | medium | PKSA-r8hh-2rbv-9n38 | [GHSA-8q9g-2c37-97xp](https://github.com/thephpleague/commonmark/security/advisories/GHSA-8q9g-2c37-97xp) |
| nesbot/carbon | medium | PKSA-f7y1-63y2-26n7 | [CVE-2026-141398](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-2v85-79j8-g549) |
| nesbot/carbon | medium | PKSA-4m8w-st5d-6d84 | [CVE-2026-140253](https://github.com/CarbonPHP/carbon/security/advisories/GHSA-5m4p-gmwq-gpww) |
| symfony/error-handler | medium | PKSA-821p-g4wv-7qvd | [CVE-2026-149630](https://symfony.com/cve-2026-149630) |
| symfony/http-foundation | medium | PKSA-8swz-ssf5-k5gj | [CVE-2026-151222](https://symfony.com/cve-2026-151222) |
| symfony/http-foundation | medium | PKSA-9324-b785-svmw | [CVE-2026-149601](https://symfony.com/cve-2026-149601) |
| symfony/http-foundation | medium | PKSA-n8ny-bp75-h811 | [CVE-2026-149622](https://symfony.com/cve-2026-149622) |
| symfony/http-foundation | medium | PKSA-mz8x-xq3c-5zzg | [CVE-2026-149602](https://symfony.com/cve-2026-149602) |
| symfony/http-foundation | medium | PKSA-nxjs-s6hn-vb6m | [CVE-2026-121619](https://github.com/symfony/symfony/security/advisories/GHSA-xg2q-4rrq-657q) |
| symfony/http-foundation | medium | PKSA-7b9s-mkdg-qfhs | [CVE-2026-133748](https://symfony.com/cve-2026-133748) |
| symfony/http-foundation | medium | PKSA-qgp8-6q73-5w6n | [CVE-2026-135802](https://symfony.com/cve-2026-135802) |
| symfony/http-foundation | medium | PKSA-24ph-xkrh-y79j | [CVE-2026-118514](https://symfony.com/cve-2026-118514) |
| symfony/http-kernel | medium | PKSA-g7d4-491d-kc6j | [CVE-2026-150097](https://symfony.com/cve-2026-150097) |
| symfony/http-kernel | medium | PKSA-thh1-j7h2-5qrt | [CVE-2026-149636](https://symfony.com/cve-2026-149636) |
| symfony/http-kernel | medium | PKSA-26wt-g5xn-x985 | [CVE-2026-149646](https://symfony.com/cve-2026-149646) |
| symfony/http-kernel | medium | PKSA-jdkn-5s14-sggj | [CVE-2026-149623](https://symfony.com/cve-2026-149623) |
| symfony/http-kernel | medium | PKSA-82fk-r9k2-m2dx | [CVE-2026-149618](https://symfony.com/cve-2026-149618) |
| symfony/http-kernel | medium | PKSA-1mg7-jt5s-rp42 | [CVE-2026-149630](https://symfony.com/cve-2026-149630) |
| symfony/mailer | medium | PKSA-79z7-fk71-yjw2 | [CVE-2026-149610](https://symfony.com/cve-2026-149610) |
| symfony/mailer | medium | PKSA-vqxj-j8fm-1q3k | [CVE-2026-133751](https://symfony.com/cve-2026-133751) |
| symfony/mailer | medium | PKSA-9r8k-3vgs-8f3v | [CVE-2026-133755](https://symfony.com/cve-2026-133755) |
| symfony/mime | medium | PKSA-jdbf-c13g-8q6r | [CVE-2026-149607](https://symfony.com/cve-2026-149607) |
| symfony/mime | medium | PKSA-wtxr-p26d-nn42 | [CVE-2026-45070](https://symfony.com/cve-2026-45070) |
| symfony/routing | medium | PKSA-t5qc-gtvd-vkhd | [CVE-2026-149620](https://symfony.com/cve-2026-149620) |
| symfony/routing | medium | PKSA-8qgr-1ghh-b84r | [CVE-2026-149619](https://symfony.com/cve-2026-149619) |
| symfony/routing | medium | PKSA-pbtx-4qgh-mmkh | [CVE-2026-133746](https://symfony.com/cve-2026-133746) |
| symfony/routing | medium | PKSA-2vy6-qchn-f13r | [CVE-2026-133754](https://symfony.com/cve-2026-133754) |
| symfony/routing | medium | PKSA-y8c5-1b7f-r1gj | [CVE-2026-118516](https://symfony.com/cve-2026-118516) |
| guzzlehttp/guzzle | low | PKSA-3vmw-783p-b41f | [GHSA-q8xj-qg45-4pvq](https://github.com/guzzle/guzzle/security/advisories/GHSA-q8xj-qg45-4pvq) |
| guzzlehttp/guzzle | low | PKSA-qbjw-g7cw-56zd | [GHSA-fhrc-5gm6-wm85](https://github.com/guzzle/guzzle/security/advisories/GHSA-fhrc-5gm6-wm85) |
| guzzlehttp/guzzle | low | PKSA-w3q2-571g-f8mk | [GHSA-gqx6-m769-3x35](https://github.com/guzzle/guzzle/security/advisories/GHSA-gqx6-m769-3x35) |
| laravel/framework | low | PKSA-831d-m9yh-dqkh | [GHSA-58jq-583v-r2jw](https://github.com/laravel/framework/security/advisories/GHSA-58jq-583v-r2jw) |
| laravel/framework | low | PKSA-zz6c-99qn-3hnd | [CVE-2026-142626](https://github.com/laravel/framework/security/advisories/GHSA-5xc4-gpwg-p8wq) |
| laravel/framework | low | PKSA-yxbx-3c9s-cjt9 | [CVE-2026-128083](https://github.com/laravel/framework/security/advisories/GHSA-63hm-g96r-2m2q) |
| league/commonmark | low | PKSA-m1cp-gj4q-vmzp | [GHSA-h4px-59g8-q37c](https://github.com/thephpleague/commonmark/security/advisories/GHSA-h4px-59g8-q37c) |
| symfony/http-foundation | low | PKSA-1yx7-9v6p-cqt6 | [CVE-2026-150267](https://symfony.com/cve-2026-150267) |
| symfony/http-foundation | low | PKSA-mfk7-7n9q-vfyt | [CVE-2026-135801](https://symfony.com/cve-2026-135801) |
| symfony/http-kernel | low | PKSA-3gxv-7xhq-mgmz | [CVE-2026-123339](https://github.com/symfony/symfony/security/advisories/GHSA-wg5q-m2ww-f3c9) |
| symfony/mailer | low | PKSA-mzwg-8xqj-5r9c | [CVE-2026-151733](https://symfony.com/cve-2026-151733) |
| symfony/mime | low | PKSA-1kc1-w81y-wqbk | [CVE-2026-149608](https://symfony.com/cve-2026-149608) |
| symfony/routing | low | PKSA-4zzt-jcfh-tjrm | [CVE-2026-149621](https://symfony.com/cve-2026-149621) |
| vlucas/phpdotenv | low | PKSA-z26z-pvg7-6wn1 | [GHSA-v37r-475v-c294](https://github.com/phpdotenv/phpdotenv/security/advisories/GHSA-v37r-475v-c294) |
| vlucas/phpdotenv | low | PKSA-w814-cy5q-nwjc | [GHSA-3jfq-76j9-qmgg](https://github.com/phpdotenv/phpdotenv/security/advisories/GHSA-3jfq-76j9-qmgg) |

## Perubahan pendukung di lockfile

Tanda + menunjukkan paket transitif baru. Binding platform Rolldown termasuk dependensi opsional untuk target selain mesin pengujian.

| Ekosistem | Paket | Awal → akhir |
|---|---|---|
| Composer | guzzlehttp/promises | 3.0.2 → 3.2.0 |
| Composer | guzzlehttp/psr7 | 3.1.0 → 3.6.2 |
| Composer | laravel/prompts | v0.3.24 → v0.3.25 |
| Composer | symfony/polyfill-time | + v1.42.0 |
| npm | @emnapi/core | + 2.0.0-beta.2 |
| npm | @emnapi/runtime | + 2.0.0-beta.2 |
| npm | @emnapi/wasi-threads | + 2.2.0 |
| npm | @napi-rs/wasm-runtime | + 1.2.6 |
| npm | @oxc-project/types | 0.152.0 → 0.156.0 |
| npm | @rolldown/binding-android-arm-eabi | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-android-arm64 | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-darwin-arm64 | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-darwin-x64 | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-freebsd-x64 | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-arm-gnueabihf | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-arm64-gnu | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-arm64-musl | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-ppc64-gnu | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-s390x-gnu | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-x64-gnu | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-linux-x64-musl | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-openharmony-arm64 | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-wasm32-wasi | + 1.2.19 |
| npm | @rolldown/binding-win32-arm64-msvc | 1.2.12 → 1.2.19 |
| npm | @rolldown/binding-win32-x64-msvc | 1.2.12 → 1.2.19 |
| npm | @rolldown/pluginutils | 1.0.1 → 1.1.2 |
| npm | @tybys/wasm-util | + 0.10.5 |
| npm | nanoid | 3.3.19 → 3.3.20 |
| npm | postcss | 8.5.28 → 8.5.35 |
| npm | rolldown | 1.2.12 → 1.2.19 |
| npm | source-map-js | 1.2.2 → 1.3.0 |
