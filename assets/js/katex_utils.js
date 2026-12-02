/**
 * Utilidades compartidas de renderizado KaTeX y evaluación formativa en RaízLab.
 */

(() => {
  'use strict';

  const DELIMITERS = [
    { left: '$$', right: '$$', display: true },
    { left: '$', right: '$', display: false },
    { left: '\\(', right: '\\)', display: false },
    { left: '\\[', right: '\\]', display: true },
  ];

  function renderizarKaTeX(elemento) {
    if (!elemento || typeof window.renderMathInElement !== 'function') {
      return;
    }
    window.renderMathInElement(elemento, {
      delimiters: DELIMITERS,
      throwOnError: false,
    });
  }

  function normalizarNumeroTexto(valor) {
    const limpio = String(valor || '').trim().replace(',', '.');
    if (limpio === '') return NaN;
    const num = Number(limpio);
    return Number.isFinite(num) ? num : NaN;
  }

  function compararRespuestaNumerica(valorUsuario, valorCorrecto) {
    const limpioUsuario = String(valorUsuario || '').trim();
    const limpioCorrecto = String(valorCorrecto || '').trim();
    const numUsuario = normalizarNumeroTexto(limpioUsuario);
    const numCorrecto = normalizarNumeroTexto(limpioCorrecto);

    if (!Number.isNaN(numUsuario) && !Number.isNaN(numCorrecto)) {
      return Math.abs(numUsuario - numCorrecto) < 1e-6;
    }
    return limpioUsuario.toLowerCase() === limpioCorrecto.toLowerCase();
  }

  window.RaizLabUtils = {
    renderizarKaTeX,
    compararRespuestaNumerica,
  };
})();
