// Live search, username check, trailers, Steam panel and delete confirm
// The slideshow part is reused from my Bean Boutique school project
'use strict';

/* LIVE SEARCH */
// Live search suggestions on the home page
const searchBox = document.getElementById('q');
if (searchBox) {
  const list = document.getElementById('suggestions');
  const status = document.getElementById('suggestStatus');
  let timer = null;
  let lastRequest = 0;

  // Wait until the user stops typing
  searchBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(suggest, 250);
  });
  // Esc closes the list, arrow down moves into it
  searchBox.addEventListener('keydown', e => {
    if (e.key === 'Escape') list.hidden = true;
    if (e.key === 'ArrowDown' && !list.hidden) list.querySelector('a')?.focus();
  });
  // Clicking outside closes the list
  document.addEventListener('click', e => {
    if (!list.contains(e.target) && e.target !== searchBox) list.hidden = true;
  });

  // Ask the server for matching games and show them
  async function suggest() {
    const keywords = searchBox.value.trim();
    if (keywords.length < 2) {
      list.hidden = true;
      return;
    }
    const requestNo = ++lastRequest;
    list.replaceChildren(item('Searching...', null));
    list.hidden = false;
    try {
      const response = await fetch('ajax/search.php?q=' + encodeURIComponent(keywords));
      const games = await response.json();
      // Ignore old answers that come back late
      if (requestNo !== lastRequest) return;
      list.replaceChildren(...(games.length
        ? games.map(g => item(g.game_name + ' (' + g.platform + ', ' + g.year + ')', 'game.php?id=' + g.game_id))
        : [item('No games found', null)]));
      status.textContent = games.length + ' suggestion(s)';
    } catch (err) {
      list.replaceChildren(item('Suggestions are not available', null));
    }
  }
  // Makes one row of the list
  function item(text, href) {
    const el = document.createElement(href ? 'a' : 'div');
    el.className = 'list-group-item' + (href ? ' list-group-item-action' : ' text-muted');
    el.textContent = text;
    if (href) el.href = href;
    return el;
  }
}

/* USERNAME CHECK */
// Username check on the register page
const usernameBox = document.querySelector('form #username[aria-describedby="usernameHelp"]');
if (usernameBox) {
  const help = document.getElementById('usernameHelp');
  let timer = null;
  usernameBox.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(async () => {
      const name = usernameBox.value.trim();
      if (name === '') return;
      try {
        const response = await fetch('ajax/username.php?username=' + encodeURIComponent(name));
        const result = await response.json();
        help.textContent = !result.valid ? 'Use 3 to 30 letters, numbers or _.'
          : result.available ? 'Good, "' + name + '" is free.' : 'Sorry, "' + name + '" is taken.';
        help.className = 'form-text ' + (result.valid && result.available ? 'text-success' : 'text-danger');
      } catch (err) {
        help.textContent = '3 to 30 letters, numbers or _.';
      }
    }, 300);
  });
}

/* TRAILER BANNER SLIDESHOW */
// Reused from my Bean Boutique school project
const slides = document.querySelectorAll('.banner-slide');
let bannerTimer = null;
if (slides.length > 0) {
  let current = 0;
  slides[0].classList.add('active');
  if (slides.length > 1) {
    bannerTimer = setInterval(() => {
      slides[current].classList.remove('active');
      current = (current + 1) % slides.length;
      slides[current].classList.add('active');
    }, 5000);
  }
}

/* TRAILERS */
// Click a trailer to play it on the page
document.querySelectorAll('.trailer-play').forEach(button => {
  button.addEventListener('click', () => {
    const id = button.dataset.trailer;
    if (!/^[A-Za-z0-9_-]{11}$/.test(id)) return;
    const player = document.createElement('iframe');
    player.src = 'https://www.youtube-nocookie.com/embed/' + id + '?autoplay=1&rel=0';
    player.title = button.getAttribute('aria-label');
    player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    player.allowFullscreen = true;
    // YouTube needs to know which site the player is on, so send the site address only
    player.referrerPolicy = 'strict-origin-when-cross-origin';
    player.className = 'trailer-frame';
    button.replaceWith(player);
    clearInterval(bannerTimer);
  });
});

/* STEAM PANEL */
// Live Steam price and Metascore on the game page
const steamPanel = document.getElementById('steamPanel');
if (steamPanel) {
  fetch('ajax/steam.php?id=' + encodeURIComponent(steamPanel.dataset.game))
    .then(response => response.json())
    .then(info => {
      if (!info || !String(info.url).startsWith('https://store.steampowered.com/app/')) return;
      const label = document.createElement('strong');
      label.textContent = 'On Steam: ';
      const price = document.createElement('span');
      price.className = 'steam-price';
      price.textContent = info.price;
      steamPanel.append(label, price);
      if (info.discount > 0) {
        const sale = document.createElement('span');
        sale.className = 'steam-sale';
        sale.textContent = '-' + info.discount + '%';
        steamPanel.append(' ', sale);
      }
      if (info.score) steamPanel.append(' · Metascore ' + info.score);
      const link = document.createElement('a');
      link.href = info.url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = 'View on Steam';
      steamPanel.append(' · ', link);
      steamPanel.hidden = false;
    })
    .catch(() => {});
}

/* DELETE CONFIRM */
// Ask before deleting a game
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', e => {
    if (!confirm(form.dataset.confirm)) e.preventDefault();
  });
});
