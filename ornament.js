/* Christmas ornament pinned to the navigation bar, swaying like a bell.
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
  img.src = '/xmas-ornament.png'; img.alt = ''; img.className = 'dai-orn';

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
})();
