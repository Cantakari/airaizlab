/**
 * RaízLab — Lógica compartida de la barra superior institucional:
 * Restaurar base de ejercicios y resaltado de pestañas por ancla.
 */

(() => {
  'use strict';

  function actualizarTabPorHash() {
    const hash = window.location.hash;
    const tabs = document.querySelectorAll('.rl-nav-tabs .rl-tab');
    if (!tabs.length) return;

    if (hash === '#chatbot-pedagogico' || hash === '#exportar-xampp') {
      tabs.forEach((tab) => {
        const href = tab.getAttribute('href') || '';
        tab.classList.toggle('is-active', href.endsWith(hash));
      });
    }
  }

  document.addEventListener('DOMContentLoaded', () => {
    actualizarTabPorHash();
    window.addEventListener('hashchange', actualizarTabPorHash);

    const btnRestaurar = document.getElementById('btn-restaurar-base');
    if (!btnRestaurar) return;

    btnRestaurar.addEventListener('click', async () => {
      const confirmar = window.confirm(
        '¿Restaurar los ejercicios base de 5.° a 8.° Básico en tu Banco de Preguntas? No se sobrescribirán tus ejercicios existentes.'
      );
      if (!confirmar) return;

      const textoOriginal = btnRestaurar.textContent;
      btnRestaurar.disabled = true;
      btnRestaurar.textContent = 'Restaurando...';

      try {
        const resp = await fetch('api/restaurar_base.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
        });
        const data = await resp.json();
        if (!resp.ok || !data.success) {
          throw new Error(data.error || 'No se pudo restaurar la base.');
        }

        const pill = document.getElementById('nav-total-preguntas');
        if (pill && typeof data.total === 'number') {
          pill.innerHTML = `Banco activo: <strong>${data.total}</strong> preguntas`;
        }

        if (window.location.pathname.endsWith('banco_preguntas.php')) {
          window.alert(data.message);
          window.location.reload();
        } else {
          window.alert(data.message);
        }
      } catch (err) {
        window.alert(err.message || 'Error al restaurar la base de ejercicios.');
      } finally {
        btnRestaurar.disabled = false;
        btnRestaurar.textContent = textoOriginal;
      }
    });
  });
})();
