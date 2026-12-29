// The eye button shows or hides the password in every password box.
document.querySelectorAll('.password').forEach((box) => {
  const input = box.querySelector('input');
  const button = box.querySelector('button');
  const set = (visible) => {
    input.type = visible ? 'text' : 'password';
    button.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
    button.classList.toggle('on', visible);
  };
  button.hidden = false;
  button.addEventListener('click', () => { set(input.type === 'password'); input.focus(); });
  input.form.addEventListener('submit', () => set(false));
});
