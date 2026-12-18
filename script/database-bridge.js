(() => {
  "use strict";

  const ALAMAT_API = "../backend/api/data.php";
  const KUNCI_PENYIMPANAN = "masakin_mahasiswa1_v1";
  const daftarSkrip = [...document.querySelectorAll('script[type="application/x-masakin-app"]')];
  const setItemAsli = Storage.prototype.setItem;
  let antreanSimpan = Promise.resolve();
  let siap = false;
  let keadaanDatabase;

  function tampilkanKesalahan(pesan) {
    let pemberitahuan = document.getElementById("database-status");
    if (!pemberitahuan) {
      pemberitahuan = document.createElement("p");
      pemberitahuan.id = "database-status";
      pemberitahuan.setAttribute("role", "alert");
      pemberitahuan.style.cssText =
        "position:sticky;top:0;z-index:2000;margin:0;padding:.75rem 1rem;background:#fff0ed;color:#8a2e1f;text-align:center";
      document.body.prepend(pemberitahuan);
    }
    pemberitahuan.textContent = pesan;
  }

  function muatSkrip(indeks = 0) {
    if (indeks >= daftarSkrip.length) return;
    const elemenSkrip = document.createElement("script");
    elemenSkrip.src = daftarSkrip[indeks].dataset.src;
    elemenSkrip.onload = () => muatSkrip(indeks + 1);
    elemenSkrip.onerror = () =>
      tampilkanKesalahan(`Skrip ${daftarSkrip[indeks].dataset.src} gagal dimuat.`);
    document.body.append(elemenSkrip);
  }

  async function simpanKeDatabase() {
    const tanggapan = await fetch(ALAMAT_API, {
      method: "PUT",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(keadaanDatabase),
    });
    const hasil = await tanggapan.json();
    if (!tanggapan.ok) throw new Error(hasil.kesalahan || "Penyimpanan gagal.");
    const pemberitahuan = document.getElementById("database-status");
    if (pemberitahuan) pemberitahuan.remove();
  }

  function ubahResepKeFrontend(resep) {
    return {
      id: resep.id,
      category: resep.kategori,
      name: resep.nama,
      description: resep.deskripsi,
      photo: resep.foto || "",
      servings: resep.porsi,
      time: resep.waktu,
      favorite: resep.favorit,
      ingredients: (resep.bahan || []).map((bahan) =>
        typeof bahan === "string"
          ? bahan
          : {
              name: bahan.nama ?? "",
              quantity: bahan.jumlah ?? "",
              unit: bahan.satuan ?? "",
            },
      ),
      steps: resep.langkah || [],
    };
  }

  function ubahResepKeApi(resep) {
    return {
      id: resep.id,
      kategori: resep.category,
      nama: resep.name,
      deskripsi: resep.description || "",
      foto: resep.photo || "",
      porsi: resep.servings,
      waktu: resep.time,
      favorit: resep.favorite === true,
      bahan: (resep.ingredients || []).map((bahan) =>
        typeof bahan === "string"
          ? bahan
          : {
              nama: bahan.name ?? bahan.ingredient ?? "",
              jumlah: bahan.quantity ?? bahan.amount ?? "",
              satuan: bahan.unit ?? "",
            },
      ),
      langkah: resep.steps || [],
    };
  }

  function ubahBarangKeFrontend(barang) {
    return {
      name: barang.nama,
      source: barang.sumber || "",
      checked: barang.selesai === true,
    };
  }

  function ubahBarangKeApi(barang) {
    return {
      nama: barang.name,
      sumber: barang.source || "",
      selesai: barang.checked === true,
    };
  }

  // GitHub Pages hanya menjalankan berkas statis, jadi preview memakai data browser.
  if (location.hostname.endsWith("github.io")) {
    muatSkrip();
    return;
  }

  window.masakinDatabaseReady = fetch(ALAMAT_API, { headers: { Accept: "application/json" } })
    .then(async (tanggapan) => {
      const dataDariApi = await tanggapan.json();
      if (
        !tanggapan.ok ||
        !Array.isArray(dataDariApi.kategori) ||
        !Array.isArray(dataDariApi.resep)
      ) {
        throw new Error(dataDariApi.kesalahan || "Respons API tidak valid.");
      }
      const dataUntukFrontend = {
        categories: dataDariApi.kategori,
        recipes: dataDariApi.resep.map(ubahResepKeFrontend),
      };
      keadaanDatabase = {
        kategori: dataDariApi.kategori,
        resep: dataDariApi.resep,
        namaProfil:
          typeof dataDariApi.namaProfil === "string" ? dataDariApi.namaProfil : "Dapur keluarga",
        daftarBelanja: Array.isArray(dataDariApi.daftarBelanja) ? dataDariApi.daftarBelanja : [],
      };
      setItemAsli.call(localStorage, KUNCI_PENYIMPANAN, JSON.stringify(dataUntukFrontend));
      setItemAsli.call(localStorage, "masakin_profile_name_v1", keadaanDatabase.namaProfil);
      setItemAsli.call(
        localStorage,
        "masakin_shopping_list_v1",
        JSON.stringify(keadaanDatabase.daftarBelanja.map(ubahBarangKeFrontend)),
      );
      localStorage.removeItem("masakin_sample_data_v1");
      siap = true;
      Storage.prototype.setItem = function (kunci, nilai) {
        setItemAsli.call(this, kunci, nilai);
        if (this !== localStorage || !siap) return;
        if (kunci === KUNCI_PENYIMPANAN) {
          try {
            const dataResep = JSON.parse(String(nilai));
            keadaanDatabase.kategori = dataResep.categories;
            keadaanDatabase.resep = dataResep.recipes.map(ubahResepKeApi);
          } catch (kesalahan) {
            console.error("Data resep lokal tidak valid:", kesalahan);
            return;
          }
        } else if (kunci === "masakin_profile_name_v1") {
          keadaanDatabase.namaProfil = String(nilai);
        } else if (kunci === "masakin_shopping_list_v1") {
          try {
            keadaanDatabase.daftarBelanja = JSON.parse(String(nilai)).map(ubahBarangKeApi);
          } catch (kesalahan) {
            console.error("Data belanja lokal tidak valid:", kesalahan);
            return;
          }
        } else {
          return;
        }
        antreanSimpan = antreanSimpan
          .then(() => simpanKeDatabase())
          .catch((kesalahan) => {
            console.error("MASAKin gagal menyimpan ke database:", kesalahan);
            tampilkanKesalahan(`Gagal menyimpan ke database: ${kesalahan.message}`);
          });
      };
      muatSkrip();
      return dataDariApi;
    })
    .catch((kesalahan) => {
      console.error("MASAKin gagal terhubung ke API:", kesalahan);
      tampilkanKesalahan(
        `Tidak bisa terhubung ke database. Pastikan Apache, MySQL, dan API berjalan. ${kesalahan.message}`,
      );
      throw kesalahan;
    });
})();
