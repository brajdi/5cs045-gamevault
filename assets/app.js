// Live search, username check, trailers, Steam panel, cart and delete confirm
// The slideshow and cart parts are reused from my Bean Boutique school project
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

/* SHOPPING CART */
// Reused from my Bean Boutique school project, kept in localStorage
const Cart = {
  getItems() {
    try {
      const items = JSON.parse(localStorage.getItem('gvCart')) || [];
      // Only keep items that look right, in case the saved cart was changed by hand
      return items.filter(i => Number.isInteger(i.id) && typeof i.name === 'string'
        && Number.isFinite(i.price) && i.price >= 0 && Number.isInteger(i.qty) && i.qty > 0);
    } catch (err) {
      return [];
    }
  },
  save(items) {
    localStorage.setItem('gvCart', JSON.stringify(items));
    this.updateCount();
  },
  addItem(id, name, price) {
    const items = this.getItems();
    const found = items.find(i => i.id === id);
    if (found) {
      found.qty += 1;
    } else {
      items.push({ id, name, price, qty: 1 });
    }
    this.save(items);
    this.notifyAdded(name);
  },
  removeItem(id) {
    this.save(this.getItems().filter(i => i.id !== id));
    this.renderCart();
  },
  updateCount() {
    const count = document.getElementById('cartCount');
    if (count) count.textContent = this.getItems().reduce((sum, i) => sum + i.qty, 0);
  },
  // Builds the cart table with textContent, so game names can't run as code
  renderCart() {
    const body = document.getElementById('cartItems');
    const totalEl = document.getElementById('cartTotal');
    if (!body) return;
    const items = this.getItems();
    let total = 0;
    body.replaceChildren();
    if (items.length === 0) {
      const row = body.insertRow();
      const cell = row.insertCell();
      cell.colSpan = 4;
      cell.className = 'text-muted';
      cell.textContent = 'Your cart is empty.';
    }
    items.forEach(item => {
      const subtotal = item.price * item.qty;
      total += subtotal;
      const row = body.insertRow();
      row.insertCell().textContent = item.name;
      row.insertCell().textContent = item.qty;
      row.insertCell().textContent = '\u20ac' + subtotal.toFixed(2);
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'btn btn-outline-secondary btn-sm';
      remove.textContent = 'Remove';
      remove.addEventListener('click', () => this.removeItem(item.id));
      row.insertCell().append(remove);
    });
    if (totalEl) totalEl.textContent = '\u20ac' + total.toFixed(2);
    const checkoutLink = document.getElementById('checkoutLink');
    if (checkoutLink) checkoutLink.hidden = items.length === 0;
  },
  // Shows the Added to cart popup for a couple of seconds
  notifyAdded(name) {
    const popup = document.getElementById('cartPopup');
    if (!popup) return;
    document.getElementById('cartPopupMessage').textContent = name + ' was added to your cart.';
    popup.hidden = false;
    clearTimeout(this.popupTimer);
    this.popupTimer = setTimeout(() => this.hidePopup(), 2200);
  },
  hidePopup() {
    const popup = document.getElementById('cartPopup');
    if (popup) popup.hidden = true;
  },
};

Cart.updateCount();
Cart.renderCart();

// Add to cart buttons, reused from my Bean Boutique school project
document.querySelectorAll('.btn-add-cart').forEach(button => {
  button.addEventListener('click', () => {
    const price = parseFloat(button.dataset.price);
    Cart.addItem(parseInt(button.dataset.id, 10), button.dataset.name, Number.isFinite(price) ? price : 0);
  });
});

// Close the popup with its buttons, by clicking outside it or with Esc, reused from my Bean Boutique school project
const cartPopup = document.getElementById('cartPopup');
if (cartPopup) {
  cartPopup.querySelectorAll('[data-cart-close]').forEach(b => b.addEventListener('click', () => Cart.hidePopup()));
  cartPopup.addEventListener('click', e => { if (e.target === cartPopup) Cart.hidePopup(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') Cart.hidePopup(); });
}

/* CHECKOUT */
// Show the cart and send only game ids and quantities
const checkoutSummary = document.getElementById('checkoutSummary');
if (checkoutSummary) {
  const items = Cart.getItems();
  document.getElementById('checkoutItems').value = JSON.stringify(items.map(i => ({ id: i.id, qty: i.qty })));
  document.getElementById('checkoutCount').textContent = items.reduce((sum, i) => sum + i.qty, 0);
  document.getElementById('placeOrder').disabled = items.length === 0;
  if (items.length > 0) {
    let total = 0;
    checkoutSummary.replaceChildren(...items.map(item => {
      total += item.price * item.qty;
      const li = document.createElement('li');
      li.className = 'list-group-item d-flex justify-content-between';
      const name = document.createElement('span');
      name.textContent = item.name + ' \u00d7 ' + item.qty;
      const price = document.createElement('span');
      price.textContent = '\u20ac' + (item.price * item.qty).toFixed(2);
      li.append(name, price);
      return li;
    }));
    const totalRow = document.createElement('li');
    totalRow.className = 'list-group-item d-flex justify-content-between fw-bold';
    const label = document.createElement('span');
    label.textContent = 'Total';
    const amount = document.createElement('span');
    amount.textContent = '\u20ac' + total.toFixed(2);
    totalRow.append(label, amount);
    checkoutSummary.append(totalRow);
  }
}

// Order placed: empty the cart
if (document.getElementById('orderPlaced')) {
  localStorage.removeItem('gvCart');
  Cart.updateCount();
}

/* DELETE CONFIRM */
// Ask before deleting a game
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', e => {
    if (!confirm(form.dataset.confirm)) e.preventDefault();
  });
});
