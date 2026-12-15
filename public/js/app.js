const body = document.body;
const msg = {
  offline: body.dataset.msgOffline || 'Vous êtes hors ligne : les envois sont suspendus jusqu\'au retour de la connexion.',
  failed: body.dataset.msgFailed || 'Envoi impossible : la connexion au serveur a échoué. Votre saisie est conservée.',
  retry: body.dataset.msgRetry || 'Réessayer',
  sending: body.dataset.msgSending || 'Envoi en cours…'
};

function setLoading(button) {
  if (!button || button.dataset.label) return;
  button.dataset.label = button.innerHTML;
  button.disabled = true;
  button.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>' + msg.sending;
}

function resetButton(button) {
  if (!button || !button.dataset.label) return;
  button.disabled = false;
  button.innerHTML = button.dataset.label;
  delete button.dataset.label;
}

function checkServer() {
  return fetch('/ping', { cache: 'no-store' })
    .then(function (response) { return response.ok; })
    .catch(function () { return false; });
}

function showFailure(form, submitter) {
  let box = form.querySelector('.network-error');
  if (!box) {
    box = document.createElement('div');
    box.className = 'alert alert-danger network-error d-flex flex-wrap align-items-center gap-2';
    box.setAttribute('role', 'alert');
    box.innerHTML = '<span aria-hidden="true">✖</span><span class="flex-grow-1"></span>'
      + '<button type="button" class="btn btn-sm btn-outline-danger"></button>';
    form.prepend(box);
  }
  box.querySelector('span.flex-grow-1').textContent = msg.failed;
  const retry = box.querySelector('button');
  retry.textContent = msg.retry;
  retry.onclick = function () {
    box.remove();
    form.requestSubmit(submitter || undefined);
  };
}

document.addEventListener('submit', function (event) {
  if (event.defaultPrevented) return;

  const form = event.target;
  const submitter = event.submitter || form.querySelector('button[type="submit"]');

  if (form.method.toLowerCase() !== 'post' || form.dataset.verified === '1') {
    delete form.dataset.verified;
    setTimeout(function () { setLoading(submitter); }, 0);
    return;
  }

  event.preventDefault();
  if (form.dataset.checking === '1') return;
  form.dataset.checking = '1';

  checkServer().then(function (ok) {
    delete form.dataset.checking;
    if (ok) {
      form.dataset.verified = '1';
      form.requestSubmit(submitter || undefined);
    } else {
      showFailure(form, submitter);
    }
  });
});

function updateOnlineBanner() {
  let banner = document.getElementById('offline-banner');
  if (navigator.onLine) {
    if (banner) banner.remove();
    return;
  }
  if (!banner) {
    banner = document.createElement('div');
    banner.id = 'offline-banner';
    banner.className = 'alert alert-warning text-center rounded-0 mb-0';
    banner.setAttribute('role', 'status');
    banner.textContent = '⚠ ' + msg.offline;
    document.body.prepend(banner);
  }
}
window.addEventListener('online', updateOnlineBanner);
window.addEventListener('offline', updateOnlineBanner);
updateOnlineBanner();

window.addEventListener('pageshow', function () {
  document.querySelectorAll('button[data-label]').forEach(resetButton);
});

document.querySelectorAll('input[data-search]').forEach(function (input) {
  let timer;
  input.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { input.form.requestSubmit(); }, 400);
  });
  if (input.value !== '') {
    input.focus();
    input.setSelectionRange(input.value.length, input.value.length);
  }
});

document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
  select.addEventListener('change', function () { select.form.requestSubmit(); });
});