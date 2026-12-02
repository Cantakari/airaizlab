/**
 * RaízLab — Lógica del Generador de Ejercicios con IA, Editor en vivo y Vista Previa KaTeX.
 */

(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);

  const els = {
    alertGlobal: $('rl-alert-global'),

    // Barra de generación
    genCurso: $('gen-curso'),
    genEje: $('gen-eje'),
    genDificultad: $('gen-dificultad'),
    genTipo: $('gen-tipo'),
    genPrompt: $('gen-prompt'),
    btnGenerar: $('btn-generar-ia'),
    genSpinner: $('gen-spinner'),
    genBtnText: $('gen-btn-text'),

    // Editor
    editId: $('edit-id'),
    editCreadoIa: $('edit-creado-ia'),
    editorEstadoBadge: $('editor-estado-badge'),
    editTitulo: $('edit-titulo'),
    editCurso: $('edit-curso'),
    editEje: $('edit-eje'),
    editDificultad: $('edit-dificultad'),
    editTipo: $('edit-tipo'),
    editEnunciado: $('edit-enunciado'),
    bloqueAlternativas: $('bloque-alternativas'),
    listaAlternativas: $('lista-alternativas'),
    bloqueNumerica: $('bloque-numerica'),
    editRespuestaNumerica: $('edit-respuesta-numerica'),
    editPista1: $('edit-pista-1'),
    editPista2: $('edit-pista-2'),
    editSolucion: $('edit-solucion'),

    // Vista Previa Estudiante
    prevCurso: $('prev-curso'),
    prevEje: $('prev-eje'),
    prevDificultad: $('prev-dificultad'),
    prevTitulo: $('prev-titulo'),
    prevEnunciado: $('prev-enunciado'),
    prevOpciones: $('prev-opciones'),
    prevNumericaBox: $('prev-numerica-box'),
    prevInputNumerico: $('prev-input-numerico'),
    btnComprobar: $('btn-comprobar-preview'),
    btnRevelarPista: $('btn-revelar-pista'),
    prevPistasRestantes: $('prev-pistas-restantes'),
    btnVerSolucion: $('btn-ver-solucion'),
    btnReiniciarPreview: $('btn-reiniciar-preview'),
    prevFeedback: $('prev-feedback'),
    prevPistasContainer: $('prev-pistas-container'),
    prevSolucionContainer: $('prev-solucion-container'),

    // Guardado
    btnGuardarBorrador: $('btn-guardar-borrador'),
    btnGuardarBanco: $('btn-guardar-banco'),
    saveStatusHint: $('save-status-hint'),
  };

  const previewState = {
    opcionSeleccionada: null,
    intentosFallidos: 0,
    pistasMostradas: 0,
    solucionVisible: false,
    resuelto: false,
  };

  function mostrarAlerta(mensaje, tipo = 'success', incluirLinkBanco = false) {
    els.alertGlobal.className = `rl-alert ${tipo === 'error' ? 'rl-alert-error' : 'rl-alert-success'}`;
    els.alertGlobal.innerHTML = '';

    const texto = document.createElement('span');
    texto.textContent = mensaje;
    els.alertGlobal.appendChild(texto);

    if (incluirLinkBanco) {
      const link = document.createElement('a');
      link.href = 'banco_preguntas.php';
      link.className = 'rl-btn rl-btn-secondary rl-btn-sm';
      link.style.marginLeft = '12px';
      link.textContent = 'Ir al Banco de Preguntas';
      els.alertGlobal.appendChild(link);
    }
  }

  function ocultarAlerta() {
    els.alertGlobal.className = 'rl-alert rl-hidden';
    els.alertGlobal.textContent = '';
  }

  function renderizarKaTeX(elemento) {
    if (window.RaizLabUtils) {
      window.RaizLabUtils.renderizarKaTeX(elemento);
    }
  }

  function obtenerDatosEditor() {
    const tipo = els.editTipo.value;
    const alternativas = [];
    let respuestaCorrecta = '';

    if (tipo === 'opcion_multiple') {
      const filas = els.listaAlternativas.querySelectorAll('.rl-alt-item');
      filas.forEach((fila) => {
        const radio = fila.querySelector('input[type="radio"]');
        const input = fila.querySelector('.rl-alt-input');
        const letra = input.dataset.letra;
        const esCorrecta = Boolean(radio && radio.checked);
        if (esCorrecta) {
          respuestaCorrecta = letra;
        }
        alternativas.push({
          letra,
          texto: input.value.trim(),
          es_correcta: esCorrecta,
        });
      });
    } else {
      respuestaCorrecta = els.editRespuestaNumerica.value.trim();
    }

    return {
      id: parseInt(els.editId.value || '0', 10) || 0,
      creado_con_ia: els.editCreadoIa.value === '1' ? 1 : 0,
      titulo: els.editTitulo.value.trim(),
      curso_nivel: els.editCurso.value,
      eje_tematico: els.editEje.value,
      dificultad: els.editDificultad.value,
      tipo_respuesta: tipo,
      enunciado: els.editEnunciado.value.trim(),
      alternativas,
      respuesta_correcta: respuestaCorrecta,
      pistas: [els.editPista1.value.trim(), els.editPista2.value.trim()],
      solucion_paso_a_paso: els.editSolucion.value.trim(),
    };
  }

  function seleccionarEnSelect(selectEl, valor) {
    if (!valor) return;
    const existe = Array.from(selectEl.options).some((opt) => opt.value === valor);
    if (!existe) {
      const opt = document.createElement('option');
      opt.value = valor;
      opt.textContent = valor;
      selectEl.appendChild(opt);
    }
    selectEl.value = valor;
  }

  function actualizarVisibilidadTipo() {
    const esMultiple = els.editTipo.value === 'opcion_multiple';
    els.bloqueAlternativas.classList.toggle('rl-hidden', !esMultiple);
    els.bloqueNumerica.classList.toggle('rl-hidden', esMultiple);
  }

  function actualizarEstiloRadioCorrecto() {
    const filas = els.listaAlternativas.querySelectorAll('.rl-alt-item');
    filas.forEach((fila) => {
      const radio = fila.querySelector('input[type="radio"]');
      fila.classList.toggle('is-correct', Boolean(radio && radio.checked));
    });
  }

  function cargarEjercicioEnEditor(ej) {
    if (!ej || typeof ej !== 'object') return;

    els.editId.value = ej.id ? String(ej.id) : '0';
    els.editCreadoIa.value = ej.creado_con_ia === 0 ? '0' : '1';
    els.editTitulo.value = ej.titulo || '';

    const cursoPorDefecto = window.RAIZLAB_CURSO_DOCENTE || '5° Básico';
    seleccionarEnSelect(els.editCurso, ej.curso_nivel || cursoPorDefecto);
    seleccionarEnSelect(els.editEje, ej.eje_tematico || 'Números y Operaciones');
    seleccionarEnSelect(els.editDificultad, ej.dificultad || 'Media');
    seleccionarEnSelect(els.editTipo, ej.tipo_respuesta || 'opcion_multiple');

    els.editEnunciado.value = ej.enunciado || '';

    const alts = Array.isArray(ej.alternativas) ? ej.alternativas : [];
    const filas = els.listaAlternativas.querySelectorAll('.rl-alt-item');
    let algunaMarcada = false;

    filas.forEach((fila, idx) => {
      const radio = fila.querySelector('input[type="radio"]');
      const input = fila.querySelector('.rl-alt-input');
      const altData = alts[idx] || {};
      input.value = altData.texto || '';
      const esCorrecta = Boolean(altData.es_correcta) ||
        (ej.respuesta_correcta && input.dataset.letra === String(ej.respuesta_correcta).toUpperCase());
      radio.checked = esCorrecta;
      if (esCorrecta) algunaMarcada = true;
    });

    if (!algunaMarcada && filas[0]) {
      filas[0].querySelector('input[type="radio"]').checked = true;
    }

    els.editRespuestaNumerica.value = ej.tipo_respuesta === 'numerica' ? (ej.respuesta_correcta || '') : '';

    const pistas = Array.isArray(ej.pistas) ? ej.pistas : [];
    els.editPista1.value = pistas[0] || '';
    els.editPista2.value = pistas[1] || '';
    els.editSolucion.value = ej.solucion_paso_a_paso || '';

    if (ej.id) {
      els.editorEstadoBadge.textContent = ej.estado === 'publicado' ? 'Publicado #' + ej.id : 'Borrador #' + ej.id;
      els.editorEstadoBadge.className = ej.estado === 'publicado'
        ? 'rl-badge rl-badge-exito'
        : 'rl-badge rl-badge-dorado';
    } else if (String(ej.titulo || '').endsWith('(Copia)')) {
      els.editorEstadoBadge.textContent = 'Copia lista para editar (sin guardar)';
      els.editorEstadoBadge.className = 'rl-badge rl-badge-dorado';
    } else {
      els.editorEstadoBadge.textContent = 'Generado con IA (sin guardar)';
      els.editorEstadoBadge.className = 'rl-badge rl-badge-dorado';
    }

    actualizarVisibilidadTipo();
    actualizarEstiloRadioCorrecto();
    reiniciarPreview();
  }

  function renderizarPistasPreview(datos) {
    els.prevPistasContainer.innerHTML = '';
    const pistasDisponibles = datos.pistas.filter((p) => p !== '');
    const total = pistasDisponibles.length;
    const mostradas = Math.min(previewState.pistasMostradas, total);

    for (let i = 0; i < mostradas; i++) {
      const card = document.createElement('div');
      card.className = 'rl-hint-card';
      const strong = document.createElement('strong');
      strong.textContent = `Pista ${i + 1}: `;
      const span = document.createElement('span');
      span.textContent = pistasDisponibles[i];
      card.appendChild(strong);
      card.appendChild(span);
      els.prevPistasContainer.appendChild(card);
      renderizarKaTeX(card);
    }

    const restantes = Math.max(0, total - mostradas);
    els.prevPistasRestantes.textContent = String(restantes);
    els.btnRevelarPista.disabled = restantes === 0;
  }

  function renderizarSolucionPreview(datos) {
    if (!previewState.solucionVisible || !datos.solucion_paso_a_paso) {
      els.prevSolucionContainer.classList.add('rl-hidden');
      els.prevSolucionContainer.innerHTML = '';
      return;
    }

    els.prevSolucionContainer.classList.remove('rl-hidden');
    els.prevSolucionContainer.innerHTML = '';
    const titulo = document.createElement('strong');
    titulo.textContent = 'Solución paso a paso:';
    const cuerpo = document.createElement('div');
    cuerpo.style.marginTop = '6px';
    cuerpo.style.whiteSpace = 'pre-line';
    cuerpo.textContent = datos.solucion_paso_a_paso;
    els.prevSolucionContainer.appendChild(titulo);
    els.prevSolucionContainer.appendChild(cuerpo);
    renderizarKaTeX(els.prevSolucionContainer);
  }

  function actualizarPreview() {
    const datos = obtenerDatosEditor();

    els.prevCurso.textContent = datos.curso_nivel;
    els.prevEje.textContent = datos.eje_tematico;
    els.prevDificultad.textContent = datos.dificultad;
    els.prevTitulo.textContent = datos.titulo || 'Título del ejercicio';

    els.prevEnunciado.textContent = datos.enunciado ||
      'Escribe o genera un enunciado con expresiones LaTeX (por ejemplo: $\\sqrt{25} + 3^2$) para verlo aquí.';
    renderizarKaTeX(els.prevEnunciado);

    const esMultiple = datos.tipo_respuesta === 'opcion_multiple';
    els.prevOpciones.classList.toggle('rl-hidden', !esMultiple);
    els.prevNumericaBox.classList.toggle('rl-hidden', esMultiple);

    if (esMultiple) {
      els.prevOpciones.innerHTML = '';
      datos.alternativas.forEach((alt) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'rl-preview-option' +
          (previewState.opcionSeleccionada === alt.letra ? ' selected' : '');
        btn.dataset.letra = alt.letra;

        const badge = document.createElement('span');
        badge.className = 'rl-preview-option-letter';
        badge.textContent = alt.letra;

        const texto = document.createElement('span');
        texto.textContent = alt.texto || `Alternativa ${alt.letra}`;

        btn.appendChild(badge);
        btn.appendChild(texto);

        btn.addEventListener('click', () => {
          previewState.opcionSeleccionada = alt.letra;
          actualizarPreview();
        });

        els.prevOpciones.appendChild(btn);
        renderizarKaTeX(texto);
      });
    }

    renderizarPistasPreview(datos);
    renderizarSolucionPreview(datos);
  }

  function reiniciarPreview() {
    previewState.opcionSeleccionada = null;
    previewState.intentosFallidos = 0;
    previewState.pistasMostradas = 0;
    previewState.solucionVisible = false;
    previewState.resuelto = false;

    els.prevInputNumerico.value = '';
    els.prevFeedback.className = 'rl-feedback rl-hidden';
    els.prevFeedback.textContent = '';

    actualizarPreview();
  }

  function comprobarRespuestaEstudiante() {
    const datos = obtenerDatosEditor();
    let esCorrecta = false;

    if (datos.tipo_respuesta === 'opcion_multiple') {
      if (!previewState.opcionSeleccionada) {
        els.prevFeedback.className = 'rl-feedback formative';
        els.prevFeedback.textContent = 'Selecciona una alternativa antes de comprobar tu respuesta.';
        return;
      }
      esCorrecta = previewState.opcionSeleccionada === datos.respuesta_correcta;
    } else {
      const valorUsuario = els.prevInputNumerico.value.trim();
      if (valorUsuario === '') {
        els.prevFeedback.className = 'rl-feedback formative';
        els.prevFeedback.textContent = 'Ingresa un valor numérico para comprobar tu respuesta.';
        return;
      }
      esCorrecta = window.RaizLabUtils
        ? window.RaizLabUtils.compararRespuestaNumerica(valorUsuario, datos.respuesta_correcta)
        : valorUsuario.toLowerCase() === datos.respuesta_correcta.toLowerCase();
    }

    if (esCorrecta) {
      previewState.resuelto = true;
      previewState.solucionVisible = true;
      els.prevFeedback.className = 'rl-feedback success';
      els.prevFeedback.textContent = '¡Excelente razonamiento! Tu respuesta es correcta. Revisa el desarrollo paso a paso debajo.';
      renderizarSolucionPreview(datos);
      return;
    }

    // Reintento formativo no punitivo con desbloqueo progresivo de pistas
    previewState.intentosFallidos += 1;
    const totalPistas = datos.pistas.filter((p) => p !== '').length;

    if (previewState.pistasMostradas < totalPistas) {
      previewState.pistasMostradas += 1;
    }

    els.prevFeedback.className = 'rl-feedback formative';
    if (previewState.intentosFallidos === 1) {
      els.prevFeedback.textContent = 'Buen intento, aún no llegamos al resultado exacto. Activamos la Pista 1 para ayudarte a reintentar.';
    } else if (previewState.intentosFallidos === 2 && totalPistas >= 2) {
      els.prevFeedback.textContent = 'Vas por buen camino. Te mostramos la Pista 2 para afinar el cálculo y volver a intentarlo.';
    } else {
      els.prevFeedback.textContent = 'Sigue intentándolo con calma. Si quieres revisar el desarrollo completo, puedes presionar "Ver solución".';
    }

    renderizarPistasPreview(datos);
  }

  async function generarConIA() {
    ocultarAlerta();
    const prompt = els.genPrompt.value.trim();
    if (!prompt) {
      mostrarAlerta('Escribe una instrucción o tema para que Gemini genere el ejercicio.', 'error');
      els.genPrompt.focus();
      return;
    }

    els.btnGenerar.disabled = true;
    els.genSpinner.classList.remove('rl-hidden');
    els.genBtnText.textContent = 'Generando ejercicio...';

    try {
      const resp = await fetch('api/generar_ejercicio_ia.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          prompt,
          curso_nivel: els.genCurso.value,
          eje_tematico: els.genEje.value,
          dificultad: els.genDificultad.value,
          tipo_respuesta: els.genTipo.value,
        }),
      });

      const data = await resp.json();
      if (!resp.ok || !data.success) {
        throw new Error(data.error || 'No se pudo generar el ejercicio.');
      }

      const nuevo = data.ejercicio;
      nuevo.id = parseInt(els.editId.value || '0', 10) || 0;
      nuevo.creado_con_ia = 1;
      cargarEjercicioEnEditor(nuevo);
      mostrarAlerta('Ejercicio generado correctamente. Revísalo, pruébalo en la vista previa y guárdalo cuando estés conforme.', 'success');
    } catch (err) {
      mostrarAlerta(err.message || 'Ocurrió un error al comunicarse con Gemini.', 'error');
    } finally {
      els.btnGenerar.disabled = false;
      els.genSpinner.classList.add('rl-hidden');
      els.genBtnText.textContent = 'Generar con IA';
    }
  }

  async function asistirCampoConIA(campo, accion, botonTrigger = null) {
    ocultarAlerta();

    const mapaCampos = {
      pista_1: els.editPista1,
      pista_2: els.editPista2,
      solucion: els.editSolucion,
    };

    const textarea = mapaCampos[campo];
    if (!textarea) return;

    const datos = obtenerDatosEditor();
    const enunciado = datos.enunciado;
    if (!enunciado) {
      mostrarAlerta('Escribe primero el enunciado del ejercicio para que la IA pueda ayudarte', 'error');
      els.editEnunciado.focus();
      return;
    }

    const textoActual = textarea.value.trim();
    if (accion === 'mejorar' && !textoActual) {
      mostrarAlerta('Escribe primero un texto en este campo para poder mejorarlo, o usa "Sugerir con IA".', 'error');
      textarea.focus();
      return;
    }

    let respuestaContexto = datos.respuesta_correcta;
    if (datos.tipo_respuesta === 'opcion_multiple') {
      const altCorrecta = datos.alternativas.find((a) => a.es_correcta);
      if (altCorrecta && altCorrecta.texto) {
        respuestaContexto = `${altCorrecta.letra}) ${altCorrecta.texto}`;
      }
    }

    const botonesGrupo = Array.from(
      document.querySelectorAll(`.js-asistir-ia[data-campo="${campo}"]`)
    );
    const botonActivo = botonTrigger ||
      document.querySelector(`.js-asistir-ia[data-campo="${campo}"][data-accion="${accion}"]`);
    const textoOriginalBoton = botonActivo ? botonActivo.textContent : '';

    botonesGrupo.forEach((btn) => {
      btn.disabled = true;
    });
    if (botonActivo) {
      botonActivo.textContent = 'Generando...';
    }

    try {
      const resp = await fetch('api/asistir_campo_ia.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          campo,
          accion,
          enunciado,
          respuesta_correcta: respuestaContexto,
          curso_nivel: datos.curso_nivel,
          texto_actual: textoActual,
        }),
      });

      const data = await resp.json();
      if (!resp.ok || !data.success) {
        throw new Error(data.error || 'No se pudo generar asistencia para este campo.');
      }

      textarea.value = data.texto || '';
      actualizarPreview();
    } catch (err) {
      mostrarAlerta(err.message || 'Ocurrió un error al consultar la asistencia con IA.', 'error');
    } finally {
      botonesGrupo.forEach((btn) => {
        btn.disabled = false;
      });
      if (botonActivo) {
        botonActivo.textContent = textoOriginalBoton;
      }
    }
  }

  window.asistirCampoConIA = asistirCampoConIA;

  async function guardarEjercicio(estado) {
    ocultarAlerta();
    const datos = obtenerDatosEditor();
    datos.estado = estado;

    els.btnGuardarBorrador.disabled = true;
    els.btnGuardarBanco.disabled = true;
    els.saveStatusHint.textContent = 'Guardando en MySQL...';

    try {
      const resp = await fetch('api/guardar_ejercicio.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(datos),
      });

      const data = await resp.json();
      if (!resp.ok || !data.success) {
        throw new Error(data.error || 'No se pudo guardar el ejercicio.');
      }

      els.editId.value = String(data.id);
      els.editorEstadoBadge.textContent = estado === 'publicado'
        ? `Publicado #${data.id}`
        : `Borrador #${data.id}`;
      els.editorEstadoBadge.className = estado === 'publicado'
        ? 'rl-badge rl-badge-exito'
        : 'rl-badge rl-badge-dorado';

      els.saveStatusHint.textContent = `Último guardado: ID #${data.id} (${estado}).`;
      mostrarAlerta(data.message || 'Ejercicio guardado correctamente.', 'success', true);
    } catch (err) {
      els.saveStatusHint.textContent = 'Error al guardar.';
      mostrarAlerta(err.message || 'Error al guardar el ejercicio.', 'error');
    } finally {
      els.btnGuardarBorrador.disabled = false;
      els.btnGuardarBanco.disabled = false;
    }
  }

  function registrarEventos() {
    els.btnGenerar.addEventListener('click', generarConIA);

    document.querySelectorAll('.rl-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        els.genPrompt.value = chip.dataset.prompt || '';
        seleccionarEnSelect(els.genCurso, chip.dataset.curso);
        seleccionarEnSelect(els.genEje, chip.dataset.eje);
        seleccionarEnSelect(els.genDificultad, chip.dataset.dificultad);
        seleccionarEnSelect(els.genTipo, chip.dataset.tipo);
      });
    });

    const inputsEditor = [
      els.editTitulo,
      els.editCurso,
      els.editEje,
      els.editDificultad,
      els.editEnunciado,
      els.editRespuestaNumerica,
      els.editPista1,
      els.editPista2,
      els.editSolucion,
    ];
    inputsEditor.forEach((input) => {
      input.addEventListener('input', actualizarPreview);
      input.addEventListener('change', actualizarPreview);
    });

    els.editTipo.addEventListener('change', () => {
      actualizarVisibilidadTipo();
      reiniciarPreview();
    });

    els.listaAlternativas.addEventListener('input', actualizarPreview);
    els.listaAlternativas.addEventListener('change', () => {
      actualizarEstiloRadioCorrecto();
      actualizarPreview();
    });

    els.btnComprobar.addEventListener('click', comprobarRespuestaEstudiante);
    els.btnReiniciarPreview.addEventListener('click', reiniciarPreview);

    els.btnRevelarPista.addEventListener('click', () => {
      const datos = obtenerDatosEditor();
      const total = datos.pistas.filter((p) => p !== '').length;
      if (previewState.pistasMostradas < total) {
        previewState.pistasMostradas += 1;
        renderizarPistasPreview(datos);
      }
    });

    els.btnVerSolucion.addEventListener('click', () => {
      previewState.solucionVisible = !previewState.solucionVisible;
      renderizarSolucionPreview(obtenerDatosEditor());
    });

    els.btnGuardarBorrador.addEventListener('click', () => guardarEjercicio('borrador'));
    els.btnGuardarBanco.addEventListener('click', () => guardarEjercicio('publicado'));

    document.querySelectorAll('.js-asistir-ia').forEach((btn) => {
      btn.addEventListener('click', () => {
        asistirCampoConIA(btn.dataset.campo, btn.dataset.accion, btn);
      });
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const cursoPorDefecto = window.RAIZLAB_CURSO_DOCENTE || '5° Básico';
    registrarEventos();
    if (window.RAIZLAB_INITIAL_EXERCISE) {
      seleccionarEnSelect(els.genCurso, cursoPorDefecto);
      cargarEjercicioEnEditor(window.RAIZLAB_INITIAL_EXERCISE);
    } else {
      seleccionarEnSelect(els.genCurso, cursoPorDefecto);
      seleccionarEnSelect(els.editCurso, cursoPorDefecto);
      actualizarVisibilidadTipo();
      actualizarEstiloRadioCorrecto();
      actualizarPreview();
    }
  });
})();
