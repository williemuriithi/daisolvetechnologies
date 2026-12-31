/* Festive season: home page pop-up, plus a Christmas ornament pinned to the navigation bar, swaying like a bell.
   Shows from 1 December to 7 January, then comes down by itself (add ?ornament=1 to the address to preview). */
(function () {
  var now = new Date(), m = now.getMonth();
  if (!/[?&]ornament=1/.test(location.search) && !(m === 11 || (m === 0 && now.getDate() <= 7))) return;

  var css = document.createElement('style');
  css.textContent =
    '.dai-orn{position:absolute;top:100%;right:10px;margin-top:-6px;height:70px;z-index:45;pointer-events:none;' +
    'transform-origin:50% 0;animation:daiSway 2.8s ease-in-out infinite alternate}' +
    '@media (min-width:768px){.dai-orn{height:90px;right:24px}}' +
    '.dai-orn.on-bar{top:0;margin-top:0;right:auto}' +
    '@keyframes daiSway{from{transform:rotate(8deg)}to{transform:rotate(-8deg)}}' +
    '@media (prefers-reduced-motion:reduce){.dai-orn{animation:none}}';
  document.head.appendChild(css);

  var img = document.createElement('img');
  img.src = '/xmas-ornament.webp'; img.alt = ''; img.className = 'dai-orn';

  /* the Home / Shop All Phones bar where the page has one, otherwise the header */
  function hang() {
    var header = document.querySelector('header');
    var bar = header && header.parentNode.querySelector('header ~ nav');
    var host = bar && bar.offsetHeight ? bar : header;
    if (!host) return;
    if (host !== header) { host.style.position = 'relative'; host.style.zIndex = '30'; }
    if (img.parentNode !== host) host.appendChild(img);

    /* on the bar, hang it in the empty space just after the last link ("Contact") */
    var onBar = host !== header, links = host.querySelectorAll('a[href]'), x = 0;
    if (onBar) Array.prototype.forEach.call(links, function (a) {
      if (/contact/i.test(a.textContent)) x = a.getBoundingClientRect().right - host.getBoundingClientRect().left + 40;
    });
    img.classList.toggle('on-bar', !!x);
    img.style.left = x ? x + 'px' : '';
  }
  hang();
  window.addEventListener('resize', hang);

  /* homepage pop-up: shows on every load of the home page, closes with X or after 10 seconds */
  if (document.body.getAttribute('data-page') === 'home') {
    var style = document.createElement('style');
    style.textContent =
      '#daiPop{position:fixed;inset:0;z-index:200;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(8,15,30,.72);font-family:Inter,system-ui,sans-serif;animation:daiFade .3s ease}' +
      '#daiPop .box{position:relative;display:flex;flex-direction:row;align-items:stretch;width:100%;max-width:440px;max-height:calc(100vh - 32px);overflow:auto;border-radius:20px;color:#fff;text-align:left;' +
      'background:radial-gradient(circle at 20% 10%,#c21b33,#8f1022 45%,#4d0712);box-shadow:0 24px 70px rgba(0,0,0,.5);animation:daiIn .4s cubic-bezier(.2,1.3,.4,1)}' +
      '#daiPop .santa{display:block;width:40%;height:auto;margin:0;align-self:flex-end;flex:0 0 auto}' +
      '#daiPop .copy{flex:1;min-width:0;padding:54px 14px 18px 8px}' +
      '#daiPop .tag{display:inline-block;background:#ffd86b;color:#5a0a15;border-radius:99px;padding:4px 12px;font-size:11px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}' +
      '#daiPop h2{margin:10px 0 8px;font-size:18px;line-height:1.25;font-weight:800;color:#fff}' +
      '#daiPop h2 em{font-style:normal;color:#ffd86b}' +
      '#daiPop p{margin:0;font-size:13px;line-height:1.5;color:#ffe9ec}' +
      '#daiPop ul{display:flex;flex-wrap:wrap;justify-content:flex-start;gap:4px 12px;margin:12px 0 0;padding:0;list-style:none;font-size:12px;font-weight:600}' +
      '#daiPop .btns{display:flex;flex-direction:column;gap:8px;margin-top:16px}' +
      '#daiPop .btns a{display:block;border-radius:12px;padding:11px 8px;font-size:13px;font-weight:800;text-decoration:none;text-align:center}' +
      '#daiPop .shop{background:#ffd86b;color:#3d0610}#daiPop .wa{background:#1faa59;color:#fff}' +
      '#daiPop .x{position:absolute;top:10px;right:10px;z-index:1;width:36px;height:36px;border:0;border-radius:50%;background:#fff;color:#8f1022;font-size:24px;line-height:1;cursor:pointer}' +
      '#daiPop .time{position:absolute;left:0;top:0;height:4px;width:100%;background:#ffd86b;transform-origin:0 50%;animation:daiTime 10s linear forwards}' +
      '@media (min-width:640px){#daiPop .box{max-width:700px}#daiPop p{font-size:14px}#daiPop .btns a{font-size:14px;padding:12px}' +
      '#daiPop .santa{width:auto;height:420px}#daiPop .copy{padding:54px 30px 30px 20px;align-self:center}' +
      '#daiPop h2{font-size:27px}}' +
      '@keyframes daiFade{from{opacity:0}}@keyframes daiIn{from{transform:scale(.85);opacity:0}}@keyframes daiTime{to{transform:scaleX(0)}}' +
      '@media (prefers-reduced-motion:reduce){#daiPop,#daiPop .box{animation:none}}';
    document.head.appendChild(style);

    var wa = 'https://wa.me/254790835039?text=' + encodeURIComponent('Hello Daisolve, I would like to know about your festive season deals.');
    var pop = document.createElement('div');
    pop.id = 'daiPop';
    pop.setAttribute('role', 'dialog');
    pop.setAttribute('aria-modal', 'true');
    pop.setAttribute('aria-label', 'Festive season deals from Daisolve Technologies');
    pop.innerHTML =
      '<div class="box"><span class="time"></span><button type="button" class="x" aria-label="Close">&times;</button>' +
      '<img class="santa" src="/santa.webp" alt="Santa Claus pointing to our festive deals"/>' +
      '<div class="copy"><span class="tag">\uD83C\uDF81 Festive deals</span>' +
      '<h2 lang="sw">Sherehekea hii Krisi na Mwaka Mpya na <em>deals kibao</em> from Daisolve Technologies!</h2>' +
      '<p>This Christmas, get good deals from Daisolve Technologies and enjoy with your loved ones.</p>' +
      '<ul><li>\u2713 Genuine phones</li><li>\u2713 Same-day Nairobi delivery</li><li>\u2713 M-PESA or cash</li></ul>' +
      '<div class="btns"><a class="shop" href="/shop">Shop the deals \u2192</a>' +
      '<a class="wa" target="_blank" rel="noopener" href="' + wa + '">Order on WhatsApp</a></div></div></div>';

    var timer = 0;
    var close = function () {
      clearTimeout(timer);
      pop.remove();
      document.removeEventListener('keydown', onKey);
    };
    var onKey = function (e) { if (e.key === 'Escape') close(); };
    pop.addEventListener('click', function (e) { if (e.target === pop || e.target.closest('.x')) close(); });

    /* wait for the picture, so the 10 seconds start when the visitor can see it */
    var shown = false;
    var show = function () {
      if (shown) return;
      shown = true;
      document.body.appendChild(pop);
      document.addEventListener('keydown', onKey);
      pop.querySelector('.x').focus();
      timer = setTimeout(close, 10000);
    };
    var pic = new Image();
    pic.onload = pic.onerror = show;
    pic.src = '/santa.webp';
    setTimeout(show, 2500);
  }
})();
