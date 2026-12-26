// Draws sample/receipt.jpg. The restaurant, address and numbers are invented.
// Usage: node sample/make.cjs   Needs Playwright.
const { chromium } = require('playwright')

const row = (a, b, c = '') => `<div><span>${c}</span><span>${a}</span><span>${b}</span></div>`
const page = `<!doctype html><meta charset="utf-8"><style>
* { margin: 0; box-sizing: border-box }
body { width: 800px; padding: 60px 0; display: grid; place-items: center; background: repeating-linear-gradient(91deg, #0000 0 38px, #0001 38px 41px, #fff1 41px 77px), #9a6a45 }
main { width: 560px; padding: 44px 36px; rotate: -1.4deg; background: linear-gradient(100deg, #f3f1ec, #fdfcfa 45%, #e9e6df); font: 22px/1.55 'Liberation Mono', monospace; color: #29262a; box-shadow: 0 3px 6px #0005, 0 24px 46px #0006; text-align: center }
h1 { font-size: 32px } hr { border: 0; border-top: 2px dashed #777; margin: 16px 0 }
div { display: grid; grid-template-columns: 40px 1fr auto; text-align: left } b div { font-size: 28px }
</style><main><h1>RESTORAN SELERA BAYU</h1>12 Jalan Rekaan 5, Shah Alam<br>Tel 03-0000 0000<hr>
<div><span>Meja</span><span>&nbsp; 7</span><span>26/12/2026 13:20</span></div><hr>
${[['1', 'Nasi Goreng Kampung', '12.90'], ['1', 'Mee Goreng Mamak', '10.50'], ['1', 'Ikan Bakar Pedas', '38.00'], ['4', 'Teh Ais', '14.00'], ['2', 'Satay Ayam 10 cucuk', '24.00'], ['1', 'Sirap Bandung', '4.50'], ['1', 'Cendol', '8.50']].map(([q, n, a]) => row(n, a, q)).join('')}<hr>
${row('Subtotal', '112.40')}${row('Service Charge 10%', '11.24')}${row('SST 6%', '6.74')}${row('Rounding', '0.02')}<hr><b>${row('TOTAL RM', '130.40')}</b><hr>
${row('Tunai', '150.00')}${row('Baki', '19.60')}<br>Terima kasih, datang lagi</main>`

;(async () => {
    const browser = await chromium.launch()
    const tab = await browser.newPage({ viewport: { width: 800, height: 600 } })
    await tab.setContent(page)
    await tab.screenshot({ path: `${__dirname}/receipt.jpg`, type: 'jpeg', quality: 82, fullPage: true })
    await browser.close()
})()
