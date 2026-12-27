# BahagiBil

[![Tests](https://github.com/mustarishafiq/bahagibil/actions/workflows/tests.yml/badge.svg)](https://github.com/mustarishafiq/bahagibil/actions/workflows/tests.yml)

**Split a restaurant bill from one photo.** Take a photo of the receipt, send one link, and friends tap what they had. Everyone sees their share, with service charge and SST included. In English and Malay.

![Two friends pick their food at the same time, and their shares change](docs/images/demo.gif)

Nobody needs an app or an account. *The restaurant, names and account number in these pictures are invented.*

<p>
  <a href="https://ko-fi.com/mustarishafiq"><img src="docs/images/ko-fi.png" alt="Support on Ko-fi" width="160"></a>
</p>

## How it works

1. **Snap.** The app reads the items, quantities, service charge, tax and rounding by itself. AI is only the backup.
2. **Check.** The page compares the lines with the printed total and shows any difference before you send it.
3. **Send.** Share the link on WhatsApp, or let friends at the table scan it.
4. **Tap.** Each person gets a highlighter colour. An item with two colours is shared by two people.
5. **Pay.** Friends see your DuitNow QR or account number, pay in their own bank app, and mark it as paid.

BahagiBil never moves money, and "paid" is what a person says, not what a bank confirms.

| Check | Tap | Pay |
|---|---|---|
| ![Checking the receipt on a phone](docs/images/check.png) | ![Picking items on a phone](docs/images/pick.png) | ![Breakdown and QR on a phone](docs/images/pay.png) |

## Run it

With Docker:

```sh
git clone https://github.com/mustarishafiq/bahagibil && cd bahagibil
cp .env.example .env     # OPENROUTER_API_KEY is optional
docker compose up -d --build
```

Open <http://localhost:8080>. It works without any key. See [when AI is used](#when-ai-is-used).

For friends to open the link, put the app on a server behind HTTPS, for example with Caddy, Nginx or a Cloudflare Tunnel. Then set `TRUSTED_PROXIES`, or everyone shares one rate limit.

| Setting | Default | |
|---|---|---|
| `OPENROUTER_API_KEY` | | Optional. AI reads the photos that the free reading cannot prove |
| `OPENROUTER_MODEL` | `google/gemini-4-hydrogen` | Any OpenRouter model that reads images and returns structured output |
| `READS_PER_DAY` | `200` | The most photos read by AI in a day, so a public site has a cost limit |
| `KEEP_DAYS` | `30` | Bills and pictures are deleted after this |
| `TRUSTED_PROXIES` | | Your proxy's address, or `*` if only the proxy can reach the app |

## When AI is used

[Tesseract](https://github.com/tesseract-ocr/tesseract) reads every photo first, inside the container and for free. A receipt can check itself: its lines must add up to its printed total. The app accepts the free reading only if they do and every name is clear. Otherwise it asks AI. Without a key, or if AI fails, you get the free reading as a draft, with a warning and the difference in the total.

I tried the rules on real Malaysian receipts from the public [SROIE set](https://github.com/zzzDavid/ICDAR-2019-SROIE). These are scans, many of them faded.

| Receipts | Accepted without AI | Accepted with a wrong total |
|---|---|---|
| 311 used while writing the rules, 211 of them from places that sell food | 64 | 0 |
| 100 others, first read after the rules were finished | 18 | 0 |

One total differs from the set's own answer, but matches the total printed on the receipt.

So AI still reads most receipts like these. What the free reading accepts can be trusted, though a quantity or a letter in a name can still be wrong, because the total cannot prove those.

## How a bill is divided

- **Shared item:** divided equally between everyone who tapped it.
- **Several of one item:** four teh ais can be 1 for Mei and 2 for Ravi, and the last one stays "not picked yet".
- **Service charge, tax, rounding and discounts:** in proportion to what each person had.
- **Odd sen:** RM10.00 between three people is 3.34, 3.33 and 3.33. Who pays the extra sen changes from line to line.

All amounts are whole sen, never decimals. Each line is divided so that its parts add up to that line, so all shares plus what nobody picked always equal the bill. [A test](tests/Unit/SplitterTest.php) checks this on 3,000 random bills.

## Privacy

- **The link is the key.** Anyone who has it can see the bill, the receipt photo and how to pay the host. Only the host can edit it, and friends can only change their own picks.
- **No cookies or tracking.** Your browser keeps the key to your own bills. If you clear its data, you can no longer edit them.
- **Photos are drawn again** when they arrive, which removes the place and phone model stored inside.
- **Photos are read on your own server first.** Only a photo that cannot be proven goes to OpenRouter, limited to providers that do not keep or train on it. Without a key, no photo leaves your server.

## Known limits

- AI reading was tried on nine pictures, five drawn by a script and four real scans. All matched their printed totals. Phone photos of crumpled receipts are untested, which is why the check step exists.
- If a share changes after someone paid, the page shows both amounts. It does not work out the refund.
- Pages ask for changes every two seconds, so a tap can take a moment to reach the others.
- It runs as one container with SQLite, which suits friends or an office, not a large public service.

## Develop

PHP 8.3 or newer, Node.js 22, Laravel 13, React 19, SQLite, and Tesseract with its Malay data (`tesseract-ocr` and `tesseract-ocr-msa` on Ubuntu).

```sh
composer install && npm install && cp .env.example .env
php artisan migrate
npm run build && PHP_CLI_SERVER_WORKERS=4 php artisan serve --no-reload
php artisan test
```

| Path | |
|---|---|
| `app/Splitter.php` | Who owes what |
| `app/Reading/` | From photo to lines |
| `resources/js/Split.jsx` | The receipt people tap on |
| `resources/js/words.js` | Every sentence, English and Malay side by side |

## Support BahagiBil

BahagiBil is free and has no ads. If it settled a dinner for you, a coffee helps keep it going.

<p>
  <a href="https://ko-fi.com/mustarishafiq"><img src="docs/images/ko-fi.png" alt="Support on Ko-fi" width="160"></a>
</p>

## License

[MIT](LICENSE)
