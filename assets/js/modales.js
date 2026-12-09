const abrirModal = (boton) => {
  const modal = document.getElementById(boton.dataset.abrir);
  if (!modal) {
    return;
  }
  const destino = modal.querySelector("[data-campo]");
  if (destino && boton.dataset.detalle) {
    destino.textContent = boton.dataset.detalle;
  }
  const identificador = modal.querySelector("input[data-id]");
  if (identificador && boton.dataset.id) {
    identificador.value = boton.dataset.id;
  }
  modal.showModal();
};

document.querySelectorAll("[data-abrir]").forEach((boton) => {
  boton.addEventListener("click", () => abrirModal(boton));
});

document.querySelectorAll("dialog").forEach((modal) => {
  modal.addEventListener("click", (evento) => {
    const area = modal.getBoundingClientRect();
    const fuera = evento.clientX < area.left || evento.clientX > area.right
      || evento.clientY < area.top || evento.clientY > area.bottom;
    if (evento.target === modal && fuera) {
      modal.close();
    }
  });
});

document.querySelectorAll("dialog button[form]").forEach((boton) => {
  boton.addEventListener("click", (evento) => {
    evento.preventDefault();
    boton.closest("dialog").close();
    boton.form.requestSubmit();
  });
});

document.querySelectorAll("dialog[data-abierto]").forEach((modal) => {
  modal.showModal();
});
