// Username check and delete confirm
'use strict';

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

/* DELETE CONFIRM */
// Ask before deleting a game
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', e => {
    if (!confirm(form.dataset.confirm)) e.preventDefault();
  });
});
