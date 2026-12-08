
document.addEventListener('submit', function (event) {
  if (event.defaultPrevented) return;

  const button = event.target.querySelector('button[type="submit"]');
  if (!button) return;

  button.dataset.label = button.innerHTML;   
  button.disabled = true;
  button.innerHTML =
    '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Envoi en cours…';
});

window.addEventListener('pageshow', function () {
  document.querySelectorAll('button[data-label]').forEach(function (button) {
    button.disabled = false;
    button.innerHTML = button.dataset.label;
    delete button.dataset.label;
  });
});