
document.addEventListener("DOMContentLoaded", function () {
    const kartuFasilitas = document.querySelectorAll(
        ".fasilitas-card[data-modal]"
    );

    const semuaModal = document.querySelectorAll(
        ".modal-fasilitas"
    );

    let elemenTerakhir = null;

    function bukaModal(id) {
        const modal = document.getElementById(id);
        if (!modal) return;

        // Tutup modal lain jika masih terbuka
        semuaModal.forEach(function (item) {
            item.classList.remove("aktif");
        });

        elemenTerakhir = document.activeElement;
        modal.classList.add("aktif");
        document.body.style.overflow = "hidden";

        const tombolTutup = modal.querySelector(".modal-close");
        if (tombolTutup) tombolTutup.focus();
    }

    function tutupModal(modal) {
        modal.classList.remove("aktif");

        const masihTerbuka = document.querySelector(
            ".modal-fasilitas.aktif"
        );

        if (!masihTerbuka) {
            document.body.style.overflow = "";

            if (elemenTerakhir) {
                elemenTerakhir.focus();
            }
        }
    }

    // Setiap kartu membuka detail yang berbeda
    kartuFasilitas.forEach(function (kartu) {
        kartu.addEventListener("click", function () {
            bukaModal(kartu.dataset.modal);
        });

        // Bisa dibuka menggunakan keyboard
        kartu.addEventListener("keydown", function (event) {
            if (
                event.target !== kartu ||
                (event.key !== "Enter" && event.key !== " ")
            ) {
                return;
            }

            event.preventDefault();
            bukaModal(kartu.dataset.modal);
        });
    });

    // Tombol tutup dan klik area gelap di luar modal
    semuaModal.forEach(function (modal) {
        const tombolTutup = modal.querySelector(".modal-close");

        if (tombolTutup) {
            tombolTutup.addEventListener("click", function () {
                tutupModal(modal);
            });
        }

        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                tutupModal(modal);
            }
        });
    });

    // Tutup dengan tombol Escape
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            const modalAktif = document.querySelector(
                ".modal-fasilitas.aktif"
            );

            if (modalAktif) {
                tutupModal(modalAktif);
            }
        }
    });
});
