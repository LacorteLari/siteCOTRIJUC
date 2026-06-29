// Auto-dismiss flash alerts
document.querySelectorAll('.alert').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .4s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 400);
  }, 4500);
});

// Uppercase plate inputs
document.querySelectorAll('input[name="placa"]').forEach(el => {
  el.addEventListener('input', () => { el.value = el.value.toUpperCase(); });
});
