# ALTCHA 3.5.0

Self-hosted upstream distribution, licensed under MIT (see `LICENSE.txt`).

Source: https://registry.npmjs.org/altcha/-/altcha-3.5.0.tgz

- `altcha.min.js`: `package/dist/main/altcha.umd.min.cjs` (widget, styles and workers)
- `de.js`: `package/dist/i18n/de.umd.cjs` (German translation)

Archive SHA-512 (base64):
`wBXNK1bBeWs/XTOZiyE3JQvRNECgFKYEJqcPxFW7tFd7ErG62yQmMlRasygZrza3zyNTTuon3BfMF/PcBcepcw==`

When upgrading, update the versions in `newsletter-altcha.php` and check compatibility
with the Composer `altcha-org/altcha` server library. The bundled widget needs HTTPS
(or localhost) and CSP permissions for its inline styles and `blob:` workers.
