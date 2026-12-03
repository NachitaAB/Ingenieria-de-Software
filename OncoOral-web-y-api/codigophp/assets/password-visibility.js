document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-password-toggle]');
  if (!button) return;

  const field = button.closest('.password-field');
  const input = field?.querySelector('[data-password-input]');
  if (!input) return;

  const showPassword = input.type === 'password';
  input.type = showPassword ? 'text' : 'password';
  button.classList.toggle('is-visible', showPassword);
  button.setAttribute('aria-pressed', String(showPassword));
  button.setAttribute('aria-label', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
  button.setAttribute('title', showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña');
});
