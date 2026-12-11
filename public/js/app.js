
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

// Recherche avec délai : le formulaire est envoyé 400 ms après la dernière frappe.
document.querySelectorAll('input[data-search]').forEach(function (input) {
  let timer;
  input.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      input.form.requestSubmit();
    }, 400);
  });

  // Après le rechargement, on remet le curseur à la fin du texte pour continuer à taper.
  if (input.value !== '') {
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
  }
});

// Filtres : la liste se met à jour dès qu'on change la valeur.
document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
  select.addEventListener('change', function () {
    select.form.requestSubmit();
  });
});