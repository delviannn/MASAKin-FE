(() => {
  "use strict";

  const MAX_DIMENSION = 800;
  const JPEG_DATA_URL = /^data:image\/jpeg;base64,[A-Za-z0-9+/]+={0,2}$/;
  const escapeHTML = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (character) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        })[character],
    );

  function source(value) {
    return typeof value === "string" && JPEG_DATA_URL.test(value) ? value : "";
  }

  function render(photo) {
    const image = source(photo);
    if (!image) return '<div class="recipe-image image-rice" aria-hidden="true"></div>';
    return `<div class="recipe-image" aria-hidden="true"><img class="recipe-image-photo" src="${escapeHTML(image)}" alt="" loading="lazy"></div>`;
  }

  function resize(file) {
    return new Promise((resolve, reject) => {
      const reader = new FileReader();
      reader.onerror = () => reject(reader.error || new Error("Foto gagal dibaca."));
      reader.onload = () => {
        const image = new Image();
        image.onerror = () => reject(new Error("Foto gagal dimuat."));
        image.onload = () => {
          const scale = Math.min(1, MAX_DIMENSION / Math.max(image.width, image.height));
          const canvas = document.createElement("canvas");
          canvas.width = Math.max(1, Math.round(image.width * scale));
          canvas.height = Math.max(1, Math.round(image.height * scale));
          const context = canvas.getContext("2d");
          if (!context) {
            reject(new Error("Canvas tidak tersedia."));
            return;
          }
          context.drawImage(image, 0, 0, canvas.width, canvas.height);
          resolve(canvas.toDataURL("image/jpeg", 0.75));
        };
        image.src = reader.result;
      };
      reader.readAsDataURL(file);
    });
  }

  function createEditor(afterElement, onError) {
    const field = document.createElement("div");
    field.className = "field field-wide";
    field.innerHTML =
      '<label for="recipe-photo">Foto resep</label>' +
      '<input id="recipe-photo" type="file" accept="image/*" class="form-control">' +
      '<img id="recipe-photo-preview" alt="Pratinjau foto resep" hidden ' +
      'style="display:block;max-width:240px;margin-top:10px;border-radius:12px">' +
      '<button type="button" id="recipe-photo-remove" ' +
      'class="btn btn-outline-secondary button button-secondary mt-2" hidden>Hapus foto</button>';
    afterElement.parentElement.insertAdjacentElement("afterend", field);

    const input = field.querySelector("#recipe-photo");
    const preview = field.querySelector("#recipe-photo-preview");
    const removeButton = field.querySelector("#recipe-photo-remove");
    let current = "";

    function set(value) {
      current = source(value);
      if (current) preview.src = current;
      else preview.removeAttribute("src");
      preview.hidden = !current;
      removeButton.hidden = !current;
      input.value = "";
    }

    input.addEventListener("change", async () => {
      const file = input.files[0];
      if (!file) return;
      if (!file.type.startsWith("image/")) {
        onError(new Error("File harus berupa gambar."));
        input.value = "";
        return;
      }

      input.disabled = true;
      try {
        set(await resize(file));
      } catch (error) {
        console.error("Foto gagal diproses:", error);
        onError(new Error("Foto gagal diproses. Coba gambar lain."));
        input.value = "";
      } finally {
        input.disabled = false;
      }
    });
    removeButton.addEventListener("click", () => set(""));

    return {
      get: () => current,
      set,
    };
  }

  window.MasakinFoto = Object.freeze({ createEditor, render, source });
})();
