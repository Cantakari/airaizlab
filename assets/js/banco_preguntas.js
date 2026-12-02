/**
 * RaízLab — Interactividad del Banco de Preguntas:
 * detalle/prueba interactiva con KaTeX, cambio de estado, eliminación y asignación/reutilización.
 */

(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);

  const els = {
    alert: $('rl-bank-alert'),
    bankList: $('bank-list'),
    countLabel: $('bank-count-label'),

    // Modal detalle / prueba
    modalDet: $('modal-detalle'),
    modalDetCerrar: $('modal-det-cerrar'),
    modalDetLoading: $('modal-det-loading'),
    modalDetBody: $('modal-det-body'),
    modalDetBadges: $('modal-det-badges'),
    modalDetTitulo: $('modal-det-titulo'),
    modalDetEnunciado: $('modal-det-enunciado'),
    modalDetOpciones: $('modal-det-opciones'),
    modalDetNumBox: $('modal-det-numerica-box'),
    modalDetInputNum: $('modal-det-input-num'),
    modalDetComprobar: $('modal-det-comprobar'),
    modalDetPista: $('modal-det-pista'),
    modalDetPistasRestantes: $('modal-det-pistas-restantes'),
    modalDetVerSolucion: $('modal-det-ver-solucion'),
    modalDetCopiar: $('modal-det-copiar'),
    modalDetFeedback: $('modal-det-feedback'),
    modalDetPistas: $('modal-det-pistas'),
    modalDetSolucion: $('modal-det-solucion'),
    modalDetAsig: $('modal-det-asignaciones'),

    // Modal asignar
    modalAsig: $('modal-asignar'),
    modalAsigCerrar: $('modal-asig-cerrar'),
    modalAsigCancelar: $('modal-asig-cancelar'),
    formAsignar: $('form-asignar'),
    asigEjId: $('asig-ejercicio-id'),
    asigEjNombre: $('asig-ejercicio-nombre'),
    asigTipo: $('asig-tipo'),
    asigCurso: $('asig-curso'),
    asigNombre: $('asig-nombre'),
    asigBtnGuardar: $('asig-btn-guardar'),

    // Chatbot pedagógico
    formChatbot: $('form-chatbot'),
    chatCurso: $('chat-curso'),
    chatMensaje: $('chat-mensaje'),
    chatBtnEnviar: $('chat-btn-enviar'),
    chatRespuesta: $('chat-respuesta'),
  };

  const modalState = {
    ejercicio: null,
    seleccionada: null,
    intentosFallidos: 0,
    pistasMostradas: 0,
    solucionVisible: false,
  };

  function renderKaTeX(el) {
    if (window.RaizLabUtils) {
      window.RaizLabUtils.renderizarKaTeX(el);
    }
  }

  function mostrarAlerta(mensaje, tipo = 'success') {
    els.alert.className = `rl-alert ${tipo === 'error' ? 'rl-alert-error' : 'rl-alert-success'}`;
    els.alert.textContent = mensaje;
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function crearBadge(texto, clase = 'rl-badge-muted') {
    const span = document.createElement('span');
    span.className = `rl-badge ${clase}`;
    span.textContent = texto;
    return span;
  }

  function renderizarPistasModal() {
    const ej = modalState.ejercicio;
    if (!ej) return;
    const pistas = (Array.isArray(ej.pistas) ? ej.pistas : []).filter((p) => String(p).trim() !== '');
    const mostradas = Math.min(modalState.pistasMostradas, pistas.length);

    els.modalDetPistas.innerHTML = '';
    for (let i = 0; i < mostradas; i++) {
      const card = document.createElement('div');
      card.className = 'rl-hint-card';
      const strong = document.createElement('strong');
      strong.textContent = `Pista ${i + 1}: `;
      const span = document.createElement('span');
      span.textContent = pistas[i];
      card.appendChild(strong);
      card.appendChild(span);
      els.modalDetPistas.appendChild(card);
      renderKaTeX(card);
    }

    const restantes = Math.max(0, pistas.length - mostradas);
    els.modalDetPistasRestantes.textContent = String(restantes);
    els.modalDetPista.disabled = restantes === 0;
  }

  function renderizarSolucionModal() {
    const ej = modalState.ejercicio;
    if (!ej || !modalState.solucionVisible) {
      els.modalDetSolucion.classList.add('rl-hidden');
      els.modalDetSolucion.innerHTML = '';
      return;
    }

    els.modalDetSolucion.classList.remove('rl-hidden');
    els.modalDetSolucion.innerHTML = '';

    const titulo = document.createElement('strong');
    titulo.textContent = 'Solución paso a paso:';
    const cuerpo = document.createElement('div');
    cuerpo.style.marginTop = '6px';
    cuerpo.style.whiteSpace = 'pre-line';
    cuerpo.textContent = ej.solucion_paso_a_paso || '';

    els.modalDetSolucion.appendChild(titulo);
    els.modalDetSolucion.appendChild(cuerpo);
    renderKaTeX(els.modalDetSolucion);
  }

  function renderizarOpcionesModal() {
    const ej = modalState.ejercicio;
    if (!ej) return;

    const esMultiple = ej.tipo_respuesta === 'opcion_multiple';
    els.modalDetOpciones.classList.toggle('rl-hidden', !esMultiple);
    els.modalDetNumBox.classList.toggle('rl-hidden', esMultiple);

    if (!esMultiple) return;

    els.modalDetOpciones.innerHTML = '';
    (ej.alternativas || []).forEach((alt) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rl-preview-option' +
        (modalState.seleccionada === alt.letra ? ' selected' : '');

      const badge = document.createElement('span');
      badge.className = 'rl-preview-option-letter';
      badge.textContent = alt.letra;

      const texto = document.createElement('span');
      texto.textContent = alt.texto;

      btn.appendChild(badge);
      btn.appendChild(texto);

      btn.addEventListener('click', () => {
        modalState.seleccionada = alt.letra;
        renderizarOpcionesModal();
      });

      els.modalDetOpciones.appendChild(btn);
      renderKaTeX(texto);
    });
  }

  function renderizarAsignacionesModal(asignaciones) {
    els.modalDetAsig.innerHTML = '';
    if (!Array.isArray(asignaciones) || asignaciones.length === 0) {
      const vacio = document.createElement('span');
      vacio.className = 'rl-label-hint';
      vacio.textContent = 'Este ejercicio aún no ha sido asignado a ninguna guía o evaluación.';
      els.modalDetAsig.appendChild(vacio);
      return;
    }

    const etiquetasTipo = {
      guia_practica: 'Guía de práctica',
      evaluacion: 'Evaluación',
      ticket_salida: 'Ticket de salida',
    };

    asignaciones.forEach((asig) => {
      const item = document.createElement('div');
      item.className = 'rl-assign-item';

      const izq = document.createElement('div');
      const strong = document.createElement('strong');
      strong.textContent = asig.nombre_actividad;
      const sub = document.createElement('span');
      sub.className = 'rl-label-hint';
      sub.style.marginLeft = '8px';
      sub.textContent = `${etiquetasTipo[asig.tipo_actividad] || asig.tipo_actividad} · ${asig.curso_destino}`;
      izq.appendChild(strong);
      izq.appendChild(sub);

      const fecha = document.createElement('span');
      fecha.className = 'rl-label-hint';
      fecha.textContent = asig.fecha_creacion;

      item.appendChild(izq);
      item.appendChild(fecha);
      els.modalDetAsig.appendChild(item);
    });
  }

  async function abrirModalDetalle(id) {
    els.modalDet.classList.remove('rl-hidden');
    els.modalDetLoading.classList.remove('rl-hidden');
    els.modalDetBody.classList.add('rl-hidden');

    modalState.ejercicio = null;
    modalState.seleccionada = null;
    modalState.intentosFallidos = 0;
    modalState.pistasMostradas = 0;
    modalState.solucionVisible = false;
    els.modalDetInputNum.value = '';
    els.modalDetFeedback.className = 'rl-feedback rl-hidden';

    try {
      const resp = await fetch(`api/obtener_ejercicio.php?id=${encodeURIComponent(id)}`);
      const data = await resp.json();
      if (!resp.ok || !data.success) {
        throw new Error(data.error || 'No se pudo cargar el ejercicio.');
      }

      const ej = data.ejercicio;
      modalState.ejercicio = ej;

      els.modalDetBadges.innerHTML = '';
      els.modalDetBadges.appendChild(crearBadge(
        ej.estado === 'publicado' ? 'Publicado' : 'Borrador',
        ej.estado === 'publicado' ? 'rl-badge-exito' : 'rl-badge-dorado'
      ));
      els.modalDetBadges.appendChild(crearBadge(ej.curso_nivel, 'rl-badge-burdeo'));
      els.modalDetBadges.appendChild(crearBadge(ej.eje_tematico, 'rl-badge-info'));
      els.modalDetBadges.appendChild(crearBadge(ej.dificultad, 'rl-badge-muted'));

      els.modalDetTitulo.textContent = `#${ej.id} · ${ej.titulo}`;
      els.modalDetEnunciado.textContent = ej.enunciado;
      renderKaTeX(els.modalDetEnunciado);

      renderizarOpcionesModal();
      renderizarPistasModal();
      renderizarSolucionModal();
      renderizarAsignacionesModal(data.asignaciones || []);

      els.modalDetLoading.classList.add('rl-hidden');
      els.modalDetBody.classList.remove('rl-hidden');
    } catch (err) {
      els.modalDet.classList.add('rl-hidden');
      mostrarAlerta(err.message || 'Error al cargar el detalle del ejercicio.', 'error');
    }
  }

  function comprobarEnModal() {
    const ej = modalState.ejercicio;
    if (!ej) return;

    let esCorrecta = false;
    if (ej.tipo_respuesta === 'opcion_multiple') {
      if (!modalState.seleccionada) {
        els.modalDetFeedback.className = 'rl-feedback formative';
        els.modalDetFeedback.textContent = 'Selecciona una alternativa para comprobar.';
        return;
      }
      esCorrecta = modalState.seleccionada === ej.respuesta_correcta;
    } else {
      const val = els.modalDetInputNum.value.trim();
      if (!val) {
        els.modalDetFeedback.className = 'rl-feedback formative';
        els.modalDetFeedback.textContent = 'Escribe una respuesta numérica para comprobar.';
        return;
      }
      esCorrecta = window.RaizLabUtils
        ? window.RaizLabUtils.compararRespuestaNumerica(val, ej.respuesta_correcta)
        : val.toLowerCase() === String(ej.respuesta_correcta).toLowerCase();
    }

    if (esCorrecta) {
      modalState.solucionVisible = true;
      els.modalDetFeedback.className = 'rl-feedback success';
      els.modalDetFeedback.textContent = '¡Respuesta correcta! Revisa la solución paso a paso debajo.';
      renderizarSolucionModal();
      return;
    }

    modalState.intentosFallidos += 1;
    const totalPistas = (ej.pistas || []).filter((p) => String(p).trim() !== '').length;
    if (modalState.pistasMostradas < totalPistas) {
      modalState.pistasMostradas += 1;
    }
    els.modalDetFeedback.className = 'rl-feedback formative';
    els.modalDetFeedback.textContent = modalState.intentosFallidos === 1
      ? 'Aún no llegas al resultado exacto. Activamos la Pista 1 para ayudarte.'
      : 'Buen esfuerzo, revisa las pistas disponibles y vuelve a intentarlo.';
    renderizarPistasModal();
  }

  async function ejecutarGestion(payload) {
    const resp = await fetch('api/gestionar_ejercicio.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const data = await resp.json();
    if (!resp.ok || !data.success) {
      throw new Error(data.error || 'No se pudo completar la acción.');
    }
    return data;
  }

  function actualizarContadorVisible() {
    if (!els.countLabel || !els.bankList) return;
    const total = els.bankList.querySelectorAll('.rl-bank-item:not(.rl-hidden)').length;
    els.countLabel.innerHTML = `Mostrando <strong>${total}</strong> ejercicio(s)`;
  }

  let ejeSeleccionado = '';

  function filtrarPorEje(eje) {
    ejeSeleccionado = ejeSeleccionado === eje ? '' : eje;

    document.querySelectorAll('.rl-eje-card').forEach((card) => {
      const cardEje = card.dataset.eje || '';
      card.classList.toggle('is-selected', ejeSeleccionado !== '' && cardEje === ejeSeleccionado);
    });

    document.querySelectorAll('[data-pregunta-eje]').forEach((item) => {
      const itemEje = item.dataset.preguntaEje || '';
      const visible = ejeSeleccionado === '' || itemEje === ejeSeleccionado;
      item.classList.toggle('rl-hidden', !visible);
    });

    actualizarContadorVisible();
  }

  function descargarArchivo(nombreArchivo, contenido, mimeType) {
    const blob = new Blob([contenido], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const enlace = document.createElement('a');
    enlace.href = url;
    enlace.download = nombreArchivo;
    document.body.appendChild(enlace);
    enlace.click();
    enlace.remove();
    URL.revokeObjectURL(url);
  }

  function obtenerPreguntasFiltradasExport() {
    const preguntas = Array.isArray(window.RAIZLAB_PREGUNTAS) ? window.RAIZLAB_PREGUNTAS : [];
    return ejeSeleccionado
      ? preguntas.filter((p) => p.eje_tematico === ejeSeleccionado)
      : preguntas;
  }

  function exportarJSON() {
    const filtradas = obtenerPreguntasFiltradasExport();
    descargarArchivo(
      'raizlab_5basico_banco.json',
      JSON.stringify(filtradas, null, 2),
      'application/json;charset=utf-8'
    );
  }

  function escaparSQL(valor) {
    return String(valor ?? '')
      .replace(/\\/g, '\\\\')
      .replace(/'/g, "''");
  }

  function exportarSQL() {
    const filtradas = obtenerPreguntasFiltradasExport();
    if (filtradas.length === 0) {
      descargarArchivo(
        'raizlab_5basico_export.sql',
        '-- Sin preguntas para exportar en el filtro actual.\n',
        'text/plain;charset=utf-8'
      );
      return;
    }

    const lineas = [
      'USE `raizlab`;',
      '',
      'INSERT INTO `banco_preguntas` (`profesor_id`, `titulo`, `curso_nivel`, `eje_tematico`, `dificultad`, `tipo_respuesta`, `enunciado`, `alternativas_json`, `respuesta_correcta`, `pistas_json`, `solucion_paso_a_paso`, `estado`, `creado_con_ia`) VALUES',
    ];

    const valores = filtradas.map((p) => {
      const altSql = p.tipo_respuesta === 'opcion_multiple' && Array.isArray(p.alternativas)
        ? `'${escaparSQL(JSON.stringify(p.alternativas))}'`
        : 'NULL';
      const pistasJson = JSON.stringify(Array.isArray(p.pistas) ? p.pistas : []);
      return `(1, '${escaparSQL(p.titulo)}', '${escaparSQL(p.curso_nivel)}', '${escaparSQL(p.eje_tematico)}', '${escaparSQL(p.dificultad || 'Media')}', '${escaparSQL(p.tipo_respuesta || 'opcion_multiple')}', '${escaparSQL(p.enunciado)}', ${altSql}, '${escaparSQL(p.respuesta_correcta || '')}', '${escaparSQL(pistasJson)}', '${escaparSQL(p.solucion_paso_a_paso || '')}', '${escaparSQL(p.estado || 'publicado')}', ${p.creado_con_ia ? 1 : 0})`;
    });

    lineas.push(valores.join(',\n') + ';');
    descargarArchivo('raizlab_5basico_export.sql', lineas.join('\n'), 'text/plain;charset=utf-8');
  }

  function abrirModalAsignar(id, titulo, curso) {
    els.asigEjId.value = String(id);
    els.asigEjNombre.textContent = `Ejercicio #${id}: ${titulo}`;
    if (curso && Array.from(els.asigCurso.options).some((o) => o.value === curso)) {
      els.asigCurso.value = curso;
    }
    els.asigNombre.value = '';
    els.modalAsig.classList.remove('rl-hidden');
    els.asigNombre.focus();
  }

  function registrarEventos() {
    document.querySelectorAll('.rl-katex-render').forEach(renderKaTeX);

    const preSeleccionada = document.querySelector('.rl-eje-card.is-selected');
    if (preSeleccionada) {
      ejeSeleccionado = preSeleccionada.dataset.eje || '';
    }

    document.querySelectorAll('.rl-eje-card').forEach((card) => {
      card.addEventListener('click', () => {
        filtrarPorEje(card.dataset.eje || '');
      });
    });

    const btnJson = $('btn-exportar-json');
    if (btnJson) btnJson.addEventListener('click', exportarJSON);

    const btnSql = $('btn-exportar-sql');
    if (btnSql) btnSql.addEventListener('click', exportarSQL);

    if (els.bankList) {
      els.bankList.addEventListener('click', async (ev) => {
        const btnDetalle = ev.target.closest('.js-btn-detalle');
        if (btnDetalle) {
          abrirModalDetalle(btnDetalle.dataset.id);
          return;
        }

        const btnAsignar = ev.target.closest('.js-btn-asignar');
        if (btnAsignar) {
          abrirModalAsignar(
            btnAsignar.dataset.id,
            btnAsignar.dataset.titulo,
            btnAsignar.dataset.curso
          );
          return;
        }

        const btnEstado = ev.target.closest('.js-btn-estado');
        if (btnEstado) {
          const card = btnEstado.closest('.rl-bank-item');
          const id = Number(btnEstado.dataset.id);
          const estadoActual = card.dataset.estado;
          const nuevoEstado = estadoActual === 'publicado' ? 'borrador' : 'publicado';
          btnEstado.disabled = true;

          try {
            const res = await ejecutarGestion({
              accion: 'cambiar_estado',
              id,
              estado: nuevoEstado,
            });
            card.dataset.estado = res.estado;
            const badge = card.querySelector('.js-estado-badge');
            const esPub = res.estado === 'publicado';
            badge.textContent = esPub ? 'Publicado' : 'Borrador';
            badge.className = `rl-badge js-estado-badge ${esPub ? 'rl-badge-exito' : 'rl-badge-dorado'}`;
            btnEstado.textContent = esPub ? 'Pasar a borrador' : 'Publicar';
            mostrarAlerta(res.message);
          } catch (err) {
            mostrarAlerta(err.message, 'error');
          } finally {
            btnEstado.disabled = false;
          }
          return;
        }

        const btnEliminar = ev.target.closest('.js-btn-eliminar');
        if (btnEliminar) {
          const id = Number(btnEliminar.dataset.id);
          const titulo = btnEliminar.dataset.titulo || `#${id}`;
          if (!window.confirm(`¿Eliminar el ejercicio "${titulo}" del Banco de Preguntas? Esta acción no se puede deshacer.`)) {
            return;
          }
          btnEliminar.disabled = true;
          try {
            const res = await ejecutarGestion({ accion: 'eliminar', id });
            const card = btnEliminar.closest('.rl-bank-item');
            if (card) card.remove();
            actualizarContadorVisible();
            const navPill = document.getElementById('nav-total-preguntas');
            if (navPill) {
              const actual = parseInt(navPill.textContent.replace(/\D+/g, ''), 10) || 0;
              navPill.innerHTML = `Banco activo: <strong>${Math.max(0, actual - 1)}</strong> preguntas`;
            }
            mostrarAlerta(res.message);
          } catch (err) {
            btnEliminar.disabled = false;
            mostrarAlerta(err.message, 'error');
          }
        }
      });
    }

    // Modal detalle eventos
    els.modalDetCerrar.addEventListener('click', () => els.modalDet.classList.add('rl-hidden'));
    els.modalDet.addEventListener('click', (ev) => {
      if (ev.target === els.modalDet) els.modalDet.classList.add('rl-hidden');
    });

    els.modalDetComprobar.addEventListener('click', comprobarEnModal);
    els.modalDetPista.addEventListener('click', () => {
      const ej = modalState.ejercicio;
      if (!ej) return;
      const total = (ej.pistas || []).filter((p) => String(p).trim() !== '').length;
      if (modalState.pistasMostradas < total) {
        modalState.pistasMostradas += 1;
        renderizarPistasModal();
      }
    });
    els.modalDetVerSolucion.addEventListener('click', () => {
      modalState.solucionVisible = !modalState.solucionVisible;
      renderizarSolucionModal();
    });
    els.modalDetCopiar.addEventListener('click', async () => {
      if (!modalState.ejercicio) return;
      const ej = modalState.ejercicio;
      let texto = `${ej.titulo}\n\n${ej.enunciado}`;
      if (ej.tipo_respuesta === 'opcion_multiple' && Array.isArray(ej.alternativas)) {
        texto += '\n\n' + ej.alternativas.map((a) => `${a.letra}) ${a.texto}`).join('\n');
      }
      try {
        await navigator.clipboard.writeText(texto);
        els.modalDetCopiar.textContent = '¡Copiado!';
        setTimeout(() => {
          els.modalDetCopiar.textContent = 'Copiar LaTeX';
        }, 1600);
      } catch (_) {
        mostrarAlerta('No se pudo acceder al portapapeles del navegador.', 'error');
      }
    });

    // Modal asignar eventos
    const cerrarAsig = () => els.modalAsig.classList.add('rl-hidden');
    els.modalAsigCerrar.addEventListener('click', cerrarAsig);
    els.modalAsigCancelar.addEventListener('click', cerrarAsig);
    els.modalAsig.addEventListener('click', (ev) => {
      if (ev.target === els.modalAsig) cerrarAsig();
    });

    els.formAsignar.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      const id = Number(els.asigEjId.value);
      const payload = {
        accion: 'asignar',
        id,
        tipo_actividad: els.asigTipo.value,
        curso_destino: els.asigCurso.value,
        nombre_actividad: els.asigNombre.value.trim(),
      };
      els.asigBtnGuardar.disabled = true;

      try {
        const res = await ejecutarGestion(payload);
        const card = els.bankList
          ? els.bankList.querySelector(`.rl-bank-item[data-id="${id}"]`)
          : null;
        if (card) {
          const badge = card.querySelector('.js-asig-badge');
          if (badge) {
            const actual = parseInt(badge.textContent.replace(/\D+/g, ''), 10) || 0;
            badge.textContent = `Reutilizado: ${actual + 1}`;
          }
        }
        cerrarAsig();
        mostrarAlerta(res.message);
      } catch (err) {
        mostrarAlerta(err.message, 'error');
      } finally {
        els.asigBtnGuardar.disabled = false;
      }
    });

    // Chatbot pedagógico
    document.querySelectorAll('.js-chat-chip').forEach((chip) => {
      chip.addEventListener('click', () => {
        if (els.chatMensaje) {
          els.chatMensaje.value = chip.dataset.msg || '';
          els.chatMensaje.focus();
        }
      });
    });

    if (els.formChatbot) {
      els.formChatbot.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const mensaje = els.chatMensaje.value.trim();
        if (!mensaje) {
          mostrarAlerta('Escribe una consulta para el Chatbot Pedagógico.', 'error');
          els.chatMensaje.focus();
          return;
        }

        const textoBtn = els.chatBtnEnviar.textContent;
        els.chatBtnEnviar.disabled = true;
        els.chatBtnEnviar.textContent = 'Consultando...';

        try {
          const resp = await fetch('api/chatbot_pedagogico.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              curso_nivel: els.chatCurso.value,
              mensaje,
            }),
          });
          const data = await resp.json();
          if (!resp.ok || !data.success) {
            throw new Error(data.error || 'No se pudo obtener respuesta del chatbot.');
          }

          els.chatRespuesta.classList.remove('rl-hidden');
          els.chatRespuesta.textContent = data.respuesta;
          renderKaTeX(els.chatRespuesta);
        } catch (err) {
          mostrarAlerta(err.message || 'Error al consultar el Chatbot Pedagógico.', 'error');
        } finally {
          els.chatBtnEnviar.disabled = false;
          els.chatBtnEnviar.textContent = textoBtn;
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', registrarEventos);
})();
