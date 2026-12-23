document.addEventListener('submit', (event) => {
  const form = event.target;

  if (form.matches('.vote-form')) {
    const card = form.closest('.issue-item');
    if (card) {
      card.querySelectorAll('.vote-form button').forEach((button) => {
        button.disabled = true;
      });
    }
  }

  if (form.matches('.delete-form') && !window.confirm('Are you sure you want to delete this?')) {
    event.preventDefault();
  }
});

function scrollHomeReports(distance) {
  const track = document.getElementById('incident-track');
  if (track) {
    track.scrollBy({ left: distance, behavior: 'smooth' });
  }
}

const flashMessage = document.querySelector('.flash-message');
if (flashMessage) {
  window.setTimeout(() => flashMessage.remove(), 3500);
}

document.addEventListener('click', (event) => {
  const toggle = event.target.closest('[data-password-toggle]');
  if (!toggle) {
    return;
  }

  const password = document.getElementById(toggle.dataset.passwordToggle);
  const isVisible = password.type === 'password';
  password.type = isVisible ? 'text' : 'password';
  toggle.textContent = isVisible ? 'Hide' : 'Show';
  toggle.setAttribute('aria-label', isVisible ? 'Hide password' : 'Show password');
  toggle.setAttribute('aria-pressed', String(isVisible));
});

const roleSelect = document.getElementById('role');
const roleHint = document.getElementById('role-hint');
if (roleSelect && roleHint) {
  const roleDescriptions = {
    citizen: 'Submit reports, follow updates, and support your community.',
    authority: 'Review community reports and share official updates.',
    admin: 'Manage CityFix accounts, reports, and announcements.'
  };
  const updateRoleHint = () => {
    roleHint.textContent = roleDescriptions[roleSelect.value] || roleDescriptions.citizen;
  };

  roleSelect.addEventListener('change', updateRoleHint);
  updateRoleHint();
}
