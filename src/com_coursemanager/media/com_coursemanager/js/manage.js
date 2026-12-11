/* com_coursemanager: frontend manager area */
document.addEventListener('click', (event) => {
  if (event.target.closest('[data-cm-print]')) {
    window.print();
  }
});
