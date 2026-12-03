(() => {
  "use strict";

  const link = document.createElement("a");
  link.className = "btn btn-primary dashboard-return";
  link.href = "index.html";
  link.setAttribute("aria-label", "Kembali ke Beranda MASAKin");
  link.innerHTML = '<span aria-hidden="true">←</span> Kembali ke Beranda';
  document.body.append(link);
})();
