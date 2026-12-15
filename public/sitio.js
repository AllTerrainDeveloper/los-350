const select = document.querySelector('#destino');
if (select) {
  const link = document.querySelector('#contacto');
  const status = document.querySelector('#estado');
  function contact() {
    link.hidden = !select.value;
    link.href = 'https://www.congreso.es/es/busqueda-de-diputados?p_p_id=diputadomodule&p_p_lifecycle=0&p_p_state=normal&p_p_mode=view&_diputadomodule_mostrarFicha=true&codParlamentario='+select.value+'&idLegislatura='+location.pathname.split('/')[1].toUpperCase();
    status.textContent = '';
  }
  select.onchange = contact;
  contact();
  document.querySelector('#copiar').onclick = async () => {
    const field = document.querySelector('#texto');
    if (!select.value) return status.textContent='Elige un representante.';
    if (!field.value.trim()) return status.textContent='Escribe tu pregunta.';
    try {
      await navigator.clipboard.writeText('A la atención de '+select.selectedOptions[0].text.split(' · ')[0]+':\n\n'+field.value);
      status.textContent='Pregunta copiada. Puedes enviarla por el canal oficial que elijas.';
    } catch {field.select(); status.textContent='Copia el texto seleccionado.';}
  };
}
function reveal() {
  const panel = document.getElementById(location.hash.slice(1));
  if (panel?.matches('details.case')) panel.open = true;
}
addEventListener('hashchange',reveal);
reveal();
