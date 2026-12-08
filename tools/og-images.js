// Builds the 1200x630 link-preview images (Open Graph / WhatsApp / X) in assets/img/og/.
//
//   node tools/og-images.js
//
// Uses the property name, tagline, colours, location, star rating and room prices from the local
// database (through PHP), and renders each card in headless Chrome so it uses the site's fonts.
// Re-run after changing branding or room prices, then deploy assets/img/og/.
// Needs puppeteer-core; set PUPPETEER_CORE to its folder if it is not installed next to this project.
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');

const ROOT = path.resolve(__dirname, '..');
// node tools/og-images.js [hotel-slug]  (cards for the hotel whose database is the local default; demo by default)
const OUT = path.join(ROOT, 'assets', 'img', 'og', process.argv[2] || 'demo');
const PHP = process.env.PHP || 'C:/xampp/php/php.exe';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const puppeteer = require(process.env.PUPPETEER_CORE || 'C:/Users/HomePC/projects/tw-build/node_modules/puppeteer-core');

const data = JSON.parse(execFileSync(PHP, ['-r', `
    require 'includes/config.php';
    $p = brand_palette();
    $min = (float) $pdo->query("SELECT MIN(price) FROM rooms WHERE display_on_website = 1")->fetchColumn();
    echo json_encode([
        'name' => brand('hotel_name'),
        'word1' => brand('brand_word_1'), 'word2' => brand('brand_word_2'),
        'tagline' => brand('hotel_tagline'),
        'city' => get_setting($pdo, 'contact_city', ''), 'country' => get_setting($pdo, 'contact_country', ''),
        'stars' => (int) get_setting($pdo, 'hotel_star_rating', '0'),
        'symbol' => get_setting($pdo, 'currency_symbol', 'KSh'),
        'from' => $min,
        'primary' => $p['primary'], 'secondary' => $p['secondary'],
    ]);
`], { cwd: ROOT, encoding: 'utf8' }));

const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const place = [data.city, data.country].filter(Boolean).join(', ');
const fromPrice = data.from > 0 ? `${data.symbol} ${Math.round(data.from).toLocaleString('en-US')}` : '';
const IMG = id => `https://images.unsplash.com/${id}?q=80&w=1400&auto=format&fit=crop`;

const cards = {
    home: {
        photo: IMG('photo-1566073771259-6a8506099945'),
        eyebrow: 'Time to unwind',
        title: data.name,
        sub: data.tagline,
        chips: [place, fromPrice && `Suites from ${fromPrice}`].filter(Boolean),
    },
    about: {
        photo: IMG('photo-1566073771259-6a8506099945'),
        eyebrow: 'Our story',
        cta: 'Discover more',
        title: `About ${data.word1}${data.word2}`,
        sub: 'Luxury suites, fine dining, events and leisure, run with care by our team.',
        chips: [place, 'Best direct rate'].filter(Boolean),
    },
    careers: {
        photo: IMG('photo-1600880292203-757bb62b4baf'),
        eyebrow: 'Join the team',
        cta: 'Apply online',
        title: `Careers at ${data.word1}${data.word2}`,
        sub: 'Build your career in hospitality with training, growth and a team that cares.',
        chips: [place, 'Open applications'].filter(Boolean),
    },
    'my-booking': {
        photo: IMG('photo-1582719478250-c89cae4dc85b'),
        eyebrow: 'Your stay, sorted',
        cta: 'Open my booking',
        title: 'My booking',
        sub: 'View your booking ticket with its QR code, or cancel online in a few taps.',
        chips: ['Show the QR at reception', 'Book direct online'],
    },
};

const html = c => `<!doctype html><html><head><meta charset="utf-8">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Kaushan+Script&display=swap" rel="stylesheet">
<style>
  *{margin:0;box-sizing:border-box}
  body{width:1200px;height:630px;overflow:hidden;font-family:'Plus Jakarta Sans',sans-serif;background:${data.primary};color:#fff;position:relative}
  .photo{position:absolute;inset:0;background:url('${c.photo}') center/cover}
  .shade{position:absolute;inset:0;background:linear-gradient(90deg,${data.primary} 0%,${data.primary}f0 40%,${data.primary}8c 66%,${data.primary}22 100%),linear-gradient(0deg,${data.primary}b3 0%,transparent 45%)}
  .bar{position:absolute;left:0;right:0;bottom:0;height:12px;background:${data.secondary}}
  .wrap{position:absolute;left:72px;top:60px;bottom:70px;width:720px;display:flex;flex-direction:column}
  .mark{font-weight:800;font-size:34px;letter-spacing:-.02em}
  .mark b{color:${data.secondary};font-weight:800}
  .eyebrow{margin-top:auto;color:${data.secondary};font:400 40px 'Kaushan Script',cursive}
  h1{font-weight:800;font-size:66px;line-height:1.04;letter-spacing:-.03em;margin:8px 0 18px;max-width:700px}
  p{font-weight:600;font-size:25px;line-height:1.45;color:rgba(255,255,255,.85);max-width:640px}
  .facts{display:flex;gap:30px;margin-top:30px;flex-wrap:wrap}
  .facts span{font-weight:700;font-size:21px;display:flex;align-items:center;gap:10px}
  .facts span::before{content:'';width:12px;height:12px;border-radius:50%;background:${data.secondary}}
  .cta{position:absolute;right:64px;bottom:62px;background:${data.secondary};color:#0B132B;font-weight:800;font-size:24px;padding:18px 30px;border-radius:16px;box-shadow:0 16px 30px -12px rgba(0,0,0,.45)}
</style></head><body>
<div class="photo"></div><div class="shade"></div><div class="bar"></div>
<div class="wrap">
  <div class="mark">${esc(data.word1)}<b>${esc(data.word2)}</b></div>
  <div class="eyebrow">${esc(c.eyebrow)}</div>
  <h1>${esc(c.title)}</h1>
  <p>${esc(c.sub)}</p>
  <div class="facts">${c.chips.map(t => `<span>${esc(t)}</span>`).join('')}</div>
</div>
<div class="cta">${esc(c.cta || 'Book direct')}</div>
</body></html>`;

(async () => {
    fs.mkdirSync(OUT, { recursive: true });
    const browser = await puppeteer.launch({ executablePath: CHROME, headless: 'new' });
    const page = await browser.newPage();
    await page.setViewport({ width: 1200, height: 630, deviceScaleFactor: 1 });
    for (const [name, card] of Object.entries(cards)) {
        await page.setContent(html(card), { waitUntil: 'load', timeout: 90000 });
        // wait for the photo and the web fonts before taking the picture
        await page.evaluate(async () => {
            const url = getComputedStyle(document.querySelector('.photo')).backgroundImage.slice(5, -2);
            await new Promise(res => { const i = new Image(); i.onload = i.onerror = res; i.src = url; });
            await document.fonts.ready;
        });
        await page.screenshot({ path: path.join(OUT, name + '.jpg'), type: 'jpeg', quality: 85 });
        console.log('wrote', name + '.jpg');
    }
    await browser.close();
})().catch(e => { console.error(e.message); process.exit(1); });
