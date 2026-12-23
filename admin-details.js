/* "Product details" section of the admin Add and Edit product forms.
   Everything is saved in the products.details column (see supabase-product-details.sql). */
window.DaiDetails = (function () {
  var L = 'block text-xs font-semibold text-secondary mb-1';
  var I = 'w-full px-3 py-2 rounded-lg border border-surface-border text-sm';
  var TEMPLATE = ['## Display', 'Screen size: ', 'Screen type: ', 'Resolution: ', 'Refresh rate: ', '',
    '## Performance', 'Processor: ', 'RAM: ', 'Storage: ', 'Operating system: ', '',
    '## Camera', 'Rear camera: ', 'Front camera: ', 'Video: ', '',
    '## Battery', 'Capacity: ', 'Charging: ', '',
    '## Connectivity', 'SIM: ', 'Network: ', 'Wi-Fi and Bluetooth: ', 'NFC: ', '',
    '## Design', 'Dimensions: ', 'Weight: ', 'Water resistance: '].join('\n');
  var ICONS = {display: 'screenshot', performance: 'memory', camera: 'photo_camera', battery: 'battery_charging_90', connectivity: 'devices', design: 'design_services'};

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
  function lines(t) { return t.split('\n').map(function (x) { return x.trim(); }).filter(Boolean); }

  function specsToText(specs) {
    return (specs || []).map(function (g) { return '## ' + g.title + '\n' + g.items.map(function (i) { return i[0] + ': ' + i[1]; }).join('\n'); }).join('\n\n');
  }
  /* "## Group" starts a group, "Name: value" adds a row. Rows left blank are skipped. */
  function textToSpecs(t) {
    var out = [], g = null;
    lines(t).forEach(function (l) {
      if (l.indexOf('##') === 0) { var title = l.replace(/^#+\s*/, ''); g = {title: title, icon: ICONS[title.toLowerCase()] || 'info', items: []}; out.push(g); return; }
      var k = l.indexOf(':'); if (k < 1) return;
      var value = l.slice(k + 1).trim(); if (!value) return;
      if (!g) { g = {title: 'Specifications', icon: 'info', items: []}; out.push(g); }
      g.items.push([l.slice(0, k).trim(), value]);
    });
    return out.filter(function (x) { return x.items.length; });
  }

  function field(label, key, value, rows, hint, type) {
    return '<div><label class="' + L + '">' + label + '</label>' + (rows
      ? '<textarea data-d="' + key + '" rows="' + rows + '" class="' + I + '" placeholder="' + esc(hint) + '">' + esc(value) + '</textarea>'
      : '<input data-d="' + key + '" type="' + (type || 'text') + '" class="' + I + '" placeholder="' + esc(hint) + '" value="' + esc(value) + '"/>') + '</div>';
  }

  /* Builds the section inside `root`. Returns {collect, reset}. */
  function mount(root, initial) {
    var d, images, files;

    function draw(open) {
      var colors = (d.colors || []).map(function (c) { return c.name + (c.hex ? ' ' + c.hex : ''); }).join('\n');
      var faqs = (d.faqsExtra || []).map(function (f) { return f[0] + ' | ' + f[1]; }).join('\n');
      var long = d.longDesc != null ? d.longDesc : (d.description || []).join('\n\n');
      root.innerHTML = '<details class="rounded-lg border border-surface-border bg-white"' + (open ? ' open' : '') + '>' +
        '<summary class="cursor-pointer select-none px-3 py-2.5 text-sm font-semibold text-price-primary">Product details (descriptions, photos, specs and more)</summary>' +
        '<div class="p-3 border-t border-surface-border space-y-3 text-left">' +
        '<p class="text-xs text-secondary">All optional. Empty fields are not shown on the product page.</p>' +
        field('Overview headline', 'tagline', d.tagline, 0, 'One line shown under Product Overview') +
        field('Short description', 'shortDesc', d.shortDesc, 2, 'One or two sentences shown under the product name') +
        field('Long description', 'longDesc', long, 6, 'Full description. Leave a blank line between paragraphs.') +
        field('Key features (one per line)', 'features', (d.features || []).join('\n'), 4, '120Hz AMOLED display') +
        field('Tags (separated by commas)', 'tags', (d.tags || []).join(', '), 0, 'gaming, camera phone, 5G') +
        '<div><label class="' + L + '">More photos (the main image is set separately)</label><div data-thumbs class="flex flex-wrap gap-2 mb-2"></div>' +
        '<input data-files type="file" accept="image/*" multiple class="' + I + '"/>' +
        '<textarea data-urls rows="2" class="' + I + ' mt-2" placeholder="Or paste image links starting with https://, one per line"></textarea></div>' +
        field('Photo captions (one per line, same order as the extra photos)', 'captions', (d.captions || []).join('\n'), 2, 'Front and back view') +
        field('Highlight cards (one per line: Title | Text | Footer line)', 'highlights', (d.highlights || []).map(function (h) { return [h.title, h.text, h.footer].join(' | '); }).join('\n'), 3, 'Pro camera | Sharp photos day and night | 48MP main camera') +
        field("What's in the box (one per line, optional note after |)", 'box', (d.box || []).join('\n'), 4, 'Phone\nUSB-C cable\nSIM ejector pin') +
        '<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">' +
        field('Release date', 'released', d.released, 0, '', 'date') +
        field('Model number', 'model', d.model, 0, 'e.g. SM-A556E') +
        field('Warranty', 'warranty', d.warranty, 0, 'e.g. 2 years manufacturer warranty') +
        field('Condition', 'condition', d.condition, 0, 'e.g. Brand new, factory sealed') + '</div>' +
        field('Colours (one per line, colour code optional)', 'colors', colors, 3, 'Titanium Gray #94a3b8') +
        '<div>' + field('Specifications', 'specs', specsToText(d.specs), 10, '## Display\nScreen size: 6.7 inches') +
        '<button type="button" data-template class="mt-1 text-xs font-bold text-primary hover:underline">Insert spec template</button></div>' +
        field('Questions and answers (one per line: Question | Answer)', 'faqs', faqs, 3, 'Does it support eSIM? | Yes, one eSIM and one nano SIM.') +
        '</div></details>';
      thumbs();
      root.querySelector('[data-files]').addEventListener('change', function () { files = [].slice.call(this.files); });
      root.querySelector('[data-template]').addEventListener('click', function () {
        var t = root.querySelector('[data-d="specs"]');
        t.value = t.value.trim() ? t.value.trim() + '\n\n' + TEMPLATE : TEMPLATE;
      });
    }

    function thumbs() {
      var box = root.querySelector('[data-thumbs]');
      box.innerHTML = images.map(function (u, i) {
        return '<div class="relative w-16 h-16 rounded border border-surface-border bg-white"><img src="' + esc(u) + '" alt="" class="w-full h-full object-contain"/>' +
          '<button type="button" data-rm="' + i + '" aria-label="Remove photo" class="absolute -top-2 -right-2 w-5 h-5 rounded-full bg-danger text-white text-xs leading-none">×</button></div>';
      }).join('');
      [].forEach.call(box.querySelectorAll('[data-rm]'), function (b) {
        b.addEventListener('click', function () { images.splice(+b.getAttribute('data-rm'), 1); thumbs(); });
      });
    }

    function reset(value) {
      d = JSON.parse(JSON.stringify(value || {})); images = (d.images || []).slice(); files = [];
      draw(false);
    }

    /* Uploads any new photos and returns the object to save (null when everything is empty).
       Fields this form does not edit are kept. */
    async function collect(upload) {
      var v = function (k) { return root.querySelector('[data-d="' + k + '"]').value.trim(); };
      var urls = lines(root.querySelector('[data-urls]').value);
      if (urls.some(function (u) { return !/^https:\/\//i.test(u); })) throw new Error('Photo links must start with https://');
      var uploaded = [];
      for (var i = 0; i < files.length; i++) uploaded.push(await upload(files[i], i));
      var out = JSON.parse(JSON.stringify(d));
      delete out.description;
      var set = function (k, val) { if (Array.isArray(val) ? val.length : val) out[k] = val; else delete out[k]; };
      ['tagline', 'shortDesc', 'longDesc', 'released', 'model', 'warranty', 'condition'].forEach(function (k) { set(k, v(k)); });
      set('features', lines(v('features')));
      set('box', lines(v('box')));
      set('captions', v('captions') ? v('captions').split('\n').map(function (x) { return x.trim(); }) : []);
      set('highlights', lines(v('highlights')).map(function (l, i) {
        var x = l.split('|').map(function (y) { return y.trim(); }), old = (d.highlights || [])[i];
        return {icon: old && old.icon || ['star', 'photo_camera', 'memory'][i % 3], title: x[0], text: x[1] || '', footer: x[2] || ''};
      }));
      set('tags', v('tags').split(',').map(function (x) { return x.trim(); }).filter(Boolean));
      set('images', images.concat(urls, uploaded));
      set('colors', lines(v('colors')).map(function (l) {
        var m = l.match(/#[0-9a-f]{6}\b|#[0-9a-f]{3}\b/i);
        return {name: l.replace(m ? m[0] : '', '').trim() || l, hex: m ? m[0] : '#cbd5e1'};
      }));
      set('specs', textToSpecs(v('specs')));
      set('faqsExtra', lines(v('faqs')).map(function (l) { var k = l.indexOf('|'); return k < 0 ? null : [l.slice(0, k).trim(), l.slice(k + 1).trim()]; })
        .filter(function (f) { return f && f[0] && f[1]; }));
      return Object.keys(out).length ? out : null;
    }

    reset(initial);
    return {collect: collect, reset: reset};
  }

  return {mount: mount, textToSpecs: textToSpecs};
})();
