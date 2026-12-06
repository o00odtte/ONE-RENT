
/*
 * FILE: script.js
 * FUNGSI: Mengatur interaksi antarmuka website ONE RENT.
 * DIGUNAKAN PADA: Halaman Dashboard dan halaman menu yang memuat elemen terkait.
 *
 * PEMBAGIAN PENGGUNAAN:
 * 1. Tanggal, sidebar, dan notifikasi: digunakan pada halaman yang memiliki elemen tersebut.
 * 2. Form tambah, pencarian, detail, edit, dan hapus mobil: MENU DATA MOBIL.
 * 3. Modal tambah, edit, detail, hapus, pencarian, dan validasi alamat: MENU DATA PELANGGAN.
 */

// Menunggu sampai seluruh struktur HTML selesai dimuat sebelum menjalankan JavaScript.
document.addEventListener("DOMContentLoaded", function () {

    // ==================================================
    // BAGIAN UMUM: MENAMPILKAN TANGGAL
    // DIGUNAKAN PADA: HALAMAN DASHBOARD DAN HALAMAN LAIN
    // ==================================================

    // Mengambil elemen HTML yang memiliki ID currentDate.
    const dateElement = document.getElementById("currentDate");

    // Memeriksa apakah elemen tanggal ditemukan pada halaman.
    if (dateElement) {

        // Menampilkan tanggal saat ini dengan format bahasa Indonesia.
        // day digunakan untuk menampilkan tanggal.
        // month digunakan untuk menampilkan nama bulan.
        // year digunakan untuk menampilkan tahun.
        dateElement.textContent = new Date().toLocaleDateString("id-ID", {
            day: "numeric",
            month: "long",
            year: "numeric"
        });
    }


    // ==================================================
    // BAGIAN UMUM: SIDEBAR
    // DIGUNAKAN PADA: NAVIGASI MENU WEBSITE ONE RENT
    // ==================================================

    // Mengambil elemen sidebar berdasarkan ID sidebar.
    const sidebar = document.getElementById("sidebar");

    // Membuat fungsi toggleSidebar agar dapat dipanggil dari elemen HTML.
    window.toggleSidebar = function () {

        // Menambahkan atau menghapus class show pada sidebar.
        // Class show digunakan untuk menampilkan atau menyembunyikan sidebar.
        if (sidebar) sidebar.classList.toggle("show");
    };

    // Mengambil seluruh tombol yang memiliki class menu-toggle.
    document.querySelectorAll(".menu-toggle").forEach(button => {

        // Hindari klik dua kali jika tombol sudah memakai onclick

        // Memeriksa apakah tombol belum memiliki atribut onclick.
        // Pemeriksaan ini mencegah event klik dipasang dua kali pada tombol yang sama.
        if (!button.hasAttribute("onclick")) {

            // Menambahkan event click untuk menjalankan fungsi toggleSidebar.
            button.addEventListener("click", window.toggleSidebar);
        }
    });


    // ==================================================
    // BAGIAN UMUM: NOTIFIKASI
    // DIGUNAKAN PADA: HALAMAN YANG MENAMPILKAN PESAN NOTIFIKASI
    // ==================================================

    // Membuat fungsi closeAlert untuk menutup notifikasi secara otomatis atau manual.
    // Parameter alert merupakan elemen notifikasi yang akan ditutup.
    window.closeAlert = function (alert) {

        // Memeriksa apakah elemen notifikasi tersedia dan masih memiliki elemen induk.
        // Jika tidak, proses penutupan dihentikan.
        if (!alert || !alert.parentElement) return;

        // Mengatur animasi transisi agar notifikasi menghilang secara halus.
        alert.style.transition = "opacity .3s ease, transform .3s ease";

        // Mengubah transparansi notifikasi menjadi 0 sehingga terlihat menghilang.
        alert.style.opacity = "0";

        // Menggeser posisi notifikasi ke atas selama proses menghilang.
        alert.style.transform = "translateY(-8px)";

        // Menunggu selama 300 milidetik sebelum menghapus elemen notifikasi dari halaman.
        setTimeout(() => alert.remove(), 300);
    };

    // Mengambil seluruh elemen notifikasi dengan class yang telah ditentukan.
    document.querySelectorAll(
        ".alert-message, .customer-alert, .module-alert"
    ).forEach(alert => {

        // Menjalankan fungsi closeAlert setelah 3000 milidetik atau 3 detik.
        setTimeout(() => window.closeAlert(alert), 3000);
    });


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: FORM TAMBAH MOBIL
    // ==================================================

    // Mengambil elemen panel form tambah mobil.
    const formPanel = document.getElementById("carFormPanel");

    // Mengambil tombol yang digunakan untuk membuka form tambah mobil.
    const openForm = document.getElementById("openForm");

    // Memeriksa apakah tombol pembuka dan panel form tersedia.
    if (openForm && formPanel) {

        // Menambahkan event click pada tombol tambah mobil.
        openForm.addEventListener("click", function () {

            // Menambahkan class show agar form tambah mobil ditampilkan.
            formPanel.classList.add("show");

            // Mengarahkan tampilan halaman secara halus menuju posisi form tambah mobil.
            formPanel.scrollIntoView({ behavior: "smooth" });
        });
    }

    // Membuat fungsi untuk menyembunyikan form tambah mobil.
    function hideForm() {

        // Menghapus class show agar panel form disembunyikan jika elemennya tersedia.
        if (formPanel) formPanel.classList.remove("show");
    }

    // Menambahkan event click pada tombol closeForm untuk menutup form tambah mobil.
    // Operator ?. digunakan agar event hanya dipasang jika elemennya tersedia.
    document.getElementById("closeForm")?.addEventListener("click", hideForm);

    // Menambahkan event click pada tombol cancelForm untuk membatalkan dan menutup form.
    document.getElementById("cancelForm")?.addEventListener("click", hideForm);


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: PENCARIAN DAN FILTER DATA MOBIL
    // ==================================================

    // Mengambil elemen input pencarian mobil.
    const searchCar = document.getElementById("searchCar");

    // Mengambil elemen pilihan filter berdasarkan status mobil.
    const filterStatus = document.getElementById("filterStatus");

    // Mengambil bagian tbody pada tabel mobil.
    const tableBody = document.getElementById("carTableBody");

    // Mengambil elemen untuk menampilkan jumlah kendaraan yang ditemukan.
    const tableNote = document.getElementById("tableNote");

    // Membuat fungsi untuk melakukan pencarian dan penyaringan data mobil.
    function filterCars() {

        // Memeriksa apakah seluruh elemen yang diperlukan tersedia.
        // Jika salah satu tidak ditemukan, proses filter dihentikan.
        if (!searchCar || !filterStatus || !tableBody || !tableNote) return;

        // Mengambil kata kunci pencarian dan mengubahnya menjadi huruf kecil.
        const keyword = searchCar.value.toLowerCase();

        // Mengambil status yang dipilih pada filter dan mengubahnya menjadi huruf kecil.
        const status = filterStatus.value.toLowerCase();

        // Membuat variabel untuk menghitung jumlah kendaraan yang sesuai dengan filter.
        let jumlah = 0;

        // Mengambil seluruh baris tabel mobil dan memeriksanya satu per satu.
        tableBody.querySelectorAll("tr").forEach(row => {

            // Melewati baris yang tidak memiliki informasi status pada atribut data-status.
            if (!row.dataset.status) return;

            // Memeriksa apakah teks pada baris mengandung kata kunci pencarian.
            const cocokKeyword = row.textContent.toLowerCase().includes(keyword);

            // Memeriksa apakah status baris sesuai dengan status yang dipilih.
            // Jika filter status kosong, semua status dianggap sesuai.
            const cocokStatus = status === "" ||
                row.dataset.status.toLowerCase() === status;

            // Menampilkan baris jika kata kunci dan status sama-sama sesuai.
            // Jika tidak sesuai, baris akan disembunyikan.
            row.style.display = cocokKeyword && cocokStatus ? "" : "none";

            // Menambahkan jumlah kendaraan jika baris sesuai dengan kedua filter.
            if (cocokKeyword && cocokStatus) jumlah++;
        });

        // Menampilkan jumlah kendaraan yang sesuai dengan pencarian dan filter.
        tableNote.textContent = "Menampilkan " + jumlah + " kendaraan.";
    }

    // Menjalankan filterCars setiap kali isi pencarian mobil berubah.
    searchCar?.addEventListener("input", filterCars);

    // Menjalankan filterCars setiap kali pilihan status mobil berubah.
    filterStatus?.addEventListener("change", filterCars);


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: POPUP DETAIL MOBIL
    // ==================================================

    // Mengambil elemen popup detail mobil berdasarkan ID detailModal.
    const detailModal = document.getElementById("detailModal");

    // Mengambil seluruh tombol yang digunakan untuk membuka detail mobil.
    document.querySelectorAll(".detail-btn").forEach(button => {

        // Menjalankan fungsi ketika salah satu tombol detail diklik.
        button.addEventListener("click", function () {

            // Menampilkan ID mobil berdasarkan data yang tersimpan pada atribut data-id.
            document.getElementById("detailId").textContent = this.dataset.id;

            // Menampilkan merek mobil berdasarkan atribut data-merk.
            document.getElementById("detailMerk").textContent = this.dataset.merk;

            // Menampilkan plat kendaraan berdasarkan atribut data-plat.
            document.getElementById("detailPlat").textContent = this.dataset.plat;

            // Menampilkan jumlah tempat duduk berdasarkan atribut data-seat.
            document.getElementById("detailSeat").textContent = this.dataset.seat;

            // Mengubah tarif sewa menjadi format mata uang Indonesia.
            // Number() mengubah nilai tarif menjadi angka.
            // toLocaleString() menambahkan pemisah ribuan sesuai format Indonesia.
            document.getElementById("detailTarif").textContent =
                "Rp" + Number(this.dataset.tarif).toLocaleString("id-ID");

            // Menampilkan status mobil berdasarkan atribut data-status.
            document.getElementById("detailStatus").textContent = this.dataset.status;

            // Menambahkan class show agar popup detail mobil ditampilkan jika elemennya tersedia.
            detailModal?.classList.add("show");

            // Menonaktifkan scroll halaman utama selama popup sedang terbuka.
            document.body.style.overflow = "hidden";
        });
    });

    // Membuat fungsi untuk menutup popup detail mobil.
    function hideDetailModal() {

        // Menghapus class show agar popup detail disembunyikan.
        detailModal?.classList.remove("show");

        // Mengembalikan pengaturan scroll halaman seperti semula.
        document.body.style.overflow = "";
    }

    // Membuat fungsi hideDetailModal dapat dipanggil dari atribut HTML melalui window.
    window.hideDetailModal = hideDetailModal;

    // Menambahkan event click pada tombol closeDetail untuk menutup popup detail.
    document.getElementById("closeDetail")?.addEventListener("click", hideDetailModal);

    // Menambahkan event click pada tombol closeDetailBottom untuk menutup popup detail.
    document.getElementById("closeDetailBottom")?.addEventListener("click", hideDetailModal);


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: POPUP EDIT MOBIL
    // ==================================================

    // Mengambil elemen panel form edit mobil berdasarkan ID editFormPanel.
    const editFormPanel = document.getElementById("editFormPanel");

    // Mengambil seluruh tombol edit mobil pada halaman.
    document.querySelectorAll(".edit-btn").forEach(button => {

        // Menjalankan fungsi ketika salah satu tombol edit diklik.
        button.addEventListener("click", function () {

            // Mengisi input ID mobil dengan data dari atribut data-id tombol.
            document.getElementById("editId").value = this.dataset.id;

            // Mengisi input merek mobil dengan data dari atribut data-merk tombol.
            document.getElementById("editMerk").value = this.dataset.merk;

            // Mengisi input plat kendaraan dengan data dari atribut data-plat tombol.
            document.getElementById("editPlat").value = this.dataset.plat;

            // Mengisi input jumlah tempat duduk dengan data dari atribut data-seat tombol.
            document.getElementById("editSeat").value = this.dataset.seat;

            // Mengisi input tarif sewa dengan data dari atribut data-tarif tombol.
            document.getElementById("editTarif").value = this.dataset.tarif;

            // Mengisi pilihan status mobil dengan data dari atribut data-status tombol.
            document.getElementById("editStatus").value = this.dataset.status;

            // Menampilkan popup edit mobil jika panelnya tersedia.
            editFormPanel?.classList.add("show");

            // Menonaktifkan scroll halaman utama selama popup terbuka.
            document.body.style.overflow = "hidden";
        });
    });

    // Membuat fungsi untuk menutup popup form edit mobil.
    function hideEditForm() {

        // Menghapus class show agar popup edit disembunyikan.
        editFormPanel?.classList.remove("show");

        // Mengembalikan pengaturan scroll halaman seperti semula.
        document.body.style.overflow = "";
    }

    // Membuat fungsi hideEditForm dapat dipanggil dari atribut HTML melalui window.
    window.hideEditForm = hideEditForm;

    // Menambahkan event click pada tombol closeEditForm untuk menutup popup edit.
    document.getElementById("closeEditForm")?.addEventListener("click", hideEditForm);

    // Menambahkan event click pada tombol cancelEditForm untuk membatalkan proses edit.
    document.getElementById("cancelEditForm")?.addEventListener("click", hideEditForm);


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: POPUP HAPUS MOBIL
    // ==================================================

    // Mengambil elemen popup konfirmasi hapus mobil.
    const deleteModal = document.getElementById("deleteModal");

    // Mengambil seluruh tombol hapus mobil pada halaman.
    document.querySelectorAll(".delete-btn").forEach(button => {

        // Menjalankan fungsi ketika salah satu tombol hapus diklik.
        button.addEventListener("click", function () {

            // Mengisi input tersembunyi dengan ID mobil yang akan dihapus.
            document.getElementById("deleteCarId").value = this.dataset.id;

            // Menampilkan merek mobil pada bagian informasi popup.
            document.getElementById("deleteCarName").textContent = this.dataset.merk;

            // Menampilkan plat kendaraan pada bagian informasi popup.
            document.getElementById("deleteCarPlate").textContent = this.dataset.plat;

            // Menambahkan class show agar popup konfirmasi hapus ditampilkan.
            deleteModal?.classList.add("show");

            // Menonaktifkan scroll halaman utama selama popup terbuka.
            document.body.style.overflow = "hidden";
        });
    });

    // Membuat fungsi untuk menutup popup konfirmasi hapus mobil.
    function hideDeleteModal() {

        // Menghapus class show agar popup disembunyikan.
        deleteModal?.classList.remove("show");

        // Mengembalikan pengaturan scroll halaman seperti semula.
        document.body.style.overflow = "";
    }

    // Membuat fungsi hideDeleteModal dapat dipanggil dari atribut HTML melalui window.
    window.hideDeleteModal = hideDeleteModal;

    // Menambahkan event click pada tombol cancelDelete untuk membatalkan penghapusan.
    document.getElementById("cancelDelete")?.addEventListener("click", hideDeleteModal);


    // ==================================================
    // MENU DATA MOBIL
    // BAGIAN: MENUTUP POPUP JIKA AREA LUAR DIKLIK
    // ==================================================

    // Menggabungkan ketiga elemen popup mobil ke dalam satu array.
    // Popup yang diperiksa meliputi detail, edit, dan hapus mobil.
    [detailModal, editFormPanel, deleteModal].forEach(modal => {

        // Melewati elemen popup yang tidak ditemukan pada halaman.
        if (!modal) return;

        // Menambahkan event click pada setiap popup.
        modal.addEventListener("click", function (event) {

            // Memeriksa apakah bagian yang diklik adalah area luar isi popup.
            if (event.target === modal) {

                // Menghapus class show agar popup ditutup.
                modal.classList.remove("show");

                // Mengembalikan pengaturan scroll halaman seperti semula.
                document.body.style.overflow = "";
            }
        });
    });


    // ==================================================
    // BAGIAN UMUM: MENAMPILKAN IKON
    // DIGUNAKAN PADA: HALAMAN YANG MENGGUNAKAN LIBRARY LUCIDE
    // ==================================================

    // Memeriksa apakah library Lucide tersedia pada halaman.
    if (window.lucide) {

        // Membuat seluruh ikon Lucide pada elemen HTML ditampilkan.
        window.lucide.createIcons();
    }


// ==================================================
// FUNGSI BANTU MODAL PELANGGAN
// DIGUNAKAN PADA: MENU DATA PELANGGAN
// ==================================================

// Membuat fungsi untuk menampilkan popup pelanggan berdasarkan ID elemen.
// Parameter id berisi ID popup yang ingin ditampilkan.
function tampilkanModal(id) {

    // Mengambil elemen popup berdasarkan ID yang diberikan.
    const modal = document.getElementById(id);

    // Menghentikan proses jika elemen popup tidak ditemukan.
    if (!modal) return;

    // Menambahkan class show agar popup ditampilkan.
    modal.classList.add("show");

    // Menonaktifkan scroll halaman utama selama popup terbuka.
    document.body.style.overflow = "hidden";
}

// Membuat fungsi untuk menutup popup pelanggan berdasarkan ID elemen.
// Parameter id berisi ID popup yang ingin ditutup.
function tutupModal(id) {

    // Mengambil elemen popup berdasarkan ID yang diberikan.
    const modal = document.getElementById(id);

    // Menghentikan proses jika elemen popup tidak ditemukan.
    if (!modal) return;

    // Menghapus class show agar popup disembunyikan.
    modal.classList.remove("show");

    // Mengembalikan pengaturan scroll halaman seperti semula.
    document.body.style.overflow = "";
}


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: MODAL TAMBAH PELANGGAN
// ==================================================

// Membuat fungsi global untuk membuka popup tambah pelanggan.
window.openAddModal = function () {

    // Mengambil form pelanggan berdasarkan ID customerForm.
    const form = document.getElementById("customerForm");

    // Menghentikan proses jika form pelanggan tidak ditemukan.
    if (!form) return;

    // Mengosongkan seluruh input form ke kondisi awal.
    form.reset();

    // Menentukan halaman tujuan form ketika data dikirim.
    form.action = "pelanggan.php";

    // Mengubah judul popup menjadi Tambah Pelanggan.
    document.getElementById("customerFormTitle").textContent = "Tambah Pelanggan";

    // Mengosongkan ID pelanggan karena data yang dibuat merupakan data baru.
    document.getElementById("formId").value = "";

    // Mengatur nama tombol submit agar PHP mengenali aksi tambah pelanggan.
    document.getElementById("customerSubmit").name = "tambah_pelanggan";

    // Mengubah teks tombol submit menjadi Simpan.
    document.getElementById("customerSubmit").textContent = "Simpan";

    // Menghapus pesan validasi alamat sebelumnya.
    resetValidasiAlamat();

    // Menampilkan popup form tambah pelanggan.
    tampilkanModal("customerFormModal");
};


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: MODAL EDIT PELANGGAN
// ==================================================

// Membuat fungsi global untuk membuka popup edit pelanggan.
// Parameter button merupakan tombol edit yang diklik.
window.showEdit = function (button) {

    // Mengambil seluruh data pelanggan dari atribut data-* pada tombol.
    const data = button.dataset;

    // Mengambil form pelanggan yang akan digunakan untuk proses edit.
    const form = document.getElementById("customerForm");

    // Menghentikan proses jika form pelanggan tidak ditemukan.
    if (!form) return;

    // Mengosongkan form sebelum mengisi data pelanggan yang akan diedit.
    form.reset();

    // Menentukan halaman tujuan form ketika data edit dikirim.
    form.action = "pelanggan.php";

    // Mengubah judul popup menjadi Edit Pelanggan.
    document.getElementById("customerFormTitle").textContent = "Edit Pelanggan";

    // Mengisi input ID pelanggan dengan ID dari data yang dipilih.
    document.getElementById("formId").value = data.id;

    // Mengisi input nama pelanggan.
    document.getElementById("formNama").value = data.nama;

    // Mengisi input nomor HP pelanggan.
    document.getElementById("formHP").value = data.hp;

    // Mengisi input nomor KTP pelanggan.
    document.getElementById("formKTP").value = data.ktp;

    // Mengisi input nomor SIM A pelanggan.
    document.getElementById("formSIM").value = data.sim;

    // Mengisi input tanggal lahir pelanggan.
    document.getElementById("formTanggal").value = data.tanggal;

    // Mengisi input alamat pelanggan.
    document.getElementById("formAlamat").value = data.alamat;

    // Mengatur nama tombol submit agar PHP mengenali aksi edit pelanggan.
    document.getElementById("customerSubmit").name = "edit_pelanggan";

    // Mengubah teks tombol submit menjadi Simpan Perubahan.
    document.getElementById("customerSubmit").textContent = "Simpan Perubahan";

    // Menghapus pesan validasi alamat sebelumnya.
    resetValidasiAlamat();

    // Menampilkan popup form edit pelanggan.
    tampilkanModal("customerFormModal");
};


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: MODAL DETAIL PELANGGAN
// ==================================================

// Membuat fungsi global untuk menampilkan detail pelanggan.
// Parameter button merupakan tombol detail yang diklik.
window.showDetail = function (button) {

    // Mengambil seluruh informasi pelanggan dari atribut data-* pada tombol.
    const data = button.dataset;

    // Menampilkan ID pelanggan pada bagian detail popup.
    document.getElementById("detailId").textContent = data.id;

    // Menampilkan nama pelanggan.
    document.getElementById("detailNama").textContent = data.nama;

    // Menampilkan nomor HP pelanggan.
    document.getElementById("detailHP").textContent = data.hp;

    // Menampilkan nomor KTP pelanggan.
    document.getElementById("detailKTP").textContent = data.ktp;

    // Menampilkan nomor SIM A pelanggan.
    document.getElementById("detailSIM").textContent = data.sim;

    // Menampilkan tanggal lahir pelanggan.
    // Jika tanggal tidak tersedia, tanda '-' akan ditampilkan.
    document.getElementById("detailTanggal").textContent = data.tanggal || "-";

    // Menampilkan alamat pelanggan.
    // Jika alamat tidak tersedia, tanda '-' akan ditampilkan.
    document.getElementById("detailAlamat").textContent = data.alamat || "-";

    // Menampilkan popup detail pelanggan.
    tampilkanModal("customerDetailModal");
};


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: MODAL HAPUS PELANGGAN
// ==================================================

// Membuat fungsi global untuk menampilkan popup konfirmasi hapus pelanggan.
// Parameter button merupakan tombol hapus yang diklik.
window.showDelete = function (button) {

    // Mengambil informasi pelanggan dari atribut data-* pada tombol.
    const data = button.dataset;

    // Mengisi input tersembunyi dengan ID pelanggan yang akan dihapus.
    document.getElementById("hapusId").value = data.id;

    // Menampilkan nama pelanggan yang akan dihapus pada popup konfirmasi.
    document.getElementById("deleteNama").textContent = data.nama;

    // Menampilkan popup konfirmasi hapus pelanggan.
    tampilkanModal("customerDeleteModal");
};


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: MENUTUP SELURUH MODAL PELANGGAN
// ==================================================

// Membuat fungsi global untuk menutup popup form tambah atau edit pelanggan.
window.closeCustomerForm = function () {

    // Menutup popup form pelanggan.
    tutupModal("customerFormModal");
};

// Membuat fungsi global untuk menutup popup detail pelanggan.
window.closeDetailModal = function () {

    // Menutup popup detail pelanggan.
    tutupModal("customerDetailModal");
};

// Membuat fungsi global untuk menutup popup konfirmasi hapus pelanggan.
window.closeDeleteModal = function () {

    // Menutup popup hapus pelanggan.
    tutupModal("customerDeleteModal");
};


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: KLIK DI LUAR MODAL UNTUK MENUTUP POPUP
// ==================================================

// Mengambil seluruh elemen popup pelanggan yang memiliki class customer-modal.
document.querySelectorAll(".customer-modal").forEach(function (modal) {

    // Menambahkan event click pada setiap popup pelanggan.
    modal.addEventListener("click", function (event) {

        // Memeriksa apakah area yang diklik merupakan bagian luar isi popup.
        if (event.target === modal) {

            // Menghapus class show agar popup disembunyikan.
            modal.classList.remove("show");

            // Mengembalikan pengaturan scroll halaman seperti semula.
            document.body.style.overflow = "";
        }
    });
});


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: PENCARIAN DATA PELANGGAN
// ==================================================

// Mengambil elemen input pencarian pelanggan berdasarkan ID searchPelanggan.
const searchPelanggan = document.getElementById("searchPelanggan");

// Memeriksa apakah elemen pencarian pelanggan tersedia pada halaman.
if (searchPelanggan) {

    // Menambahkan event input agar pencarian berjalan setiap kali teks berubah.
    searchPelanggan.addEventListener("input", function () {

        // Mengambil kata kunci pencarian dan mengubahnya menjadi huruf kecil.
        const keyword = this.value.toLowerCase();

        // Mengambil seluruh baris data pelanggan pada tabel.
        const rows = document.querySelectorAll("#tablePelanggan tbody tr");

        // Membuat variabel untuk menghitung jumlah baris yang sesuai dengan pencarian.
        let ditemukan = 0;

        // Memeriksa seluruh baris pelanggan satu per satu.
        rows.forEach(function (row) {

            // Memeriksa apakah teks dalam baris mengandung kata kunci pencarian.
            const cocok = row.textContent.toLowerCase().includes(keyword);

            // Menampilkan baris jika sesuai dan menyembunyikannya jika tidak sesuai.
            row.style.display = cocok ? "" : "none";

            // Menambahkan jumlah data jika baris sesuai dengan kata kunci.
            if (cocok) ditemukan++;
        });

        // Mengambil elemen pesan yang digunakan ketika hasil pencarian kosong.
        const hasilKosong = document.getElementById("noSearchResult");

        // Memeriksa apakah elemen pesan hasil kosong tersedia.
        if (hasilKosong) {

            // Menampilkan pesan jika tidak ada data yang cocok.
            // Jika masih ada data yang sesuai, pesan disembunyikan.
            hasilKosong.style.display = ditemukan === 0 ? "block" : "none";
        }
    });
}


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: VALIDASI ALAMAT PELANGGAN
// ==================================================

// Mengambil input alamat pada form pelanggan.
const inputAlamat = document.getElementById("formAlamat");

// Mengambil elemen untuk menampilkan pesan kesalahan alamat.
const alamatError = document.getElementById("alamatError");

// Membuat fungsi untuk mengatur ulang validasi alamat ke kondisi awal.
function resetValidasiAlamat() {

    // Menghapus pesan validasi bawaan browser pada input alamat jika elemennya tersedia.
    if (inputAlamat) inputAlamat.setCustomValidity("");

    // Menyembunyikan pesan kesalahan alamat jika elemennya tersedia.
    if (alamatError) alamatError.style.display = "none";
}

// Membuat fungsi untuk memeriksa apakah alamat yang dimasukkan valid.
function validasiAlamat() {

    // Jika input alamat atau elemen pesan kesalahan tidak ditemukan,
    // fungsi mengembalikan nilai true.
    if (!inputAlamat || !alamatError) return true;

    // Mengambil isi alamat dan menghapus spasi di awal serta akhir.
    const alamat = inputAlamat.value.trim();

    // Memeriksa apakah alamat mengandung minimal satu huruf alfabet.
    const valid = /[a-zA-Z]/.test(alamat);

    // Menyembunyikan pesan jika alamat valid dan menampilkannya jika tidak valid.
    alamatError.style.display = valid ? "none" : "block";

    // Mengatur pesan validasi bawaan browser.
    // Jika alamat valid, pesan dikosongkan.
    // Jika tidak valid, browser menampilkan pesan bahwa alamat harus diisi dengan benar.
    inputAlamat.setCustomValidity(
        valid ? "" : "Alamat harus diisi dengan alamat yang valid."
    );

    // Mengembalikan hasil pemeriksaan alamat.
    // Nilai true berarti alamat valid, sedangkan false berarti tidak valid.
    return valid;
}

// Memeriksa apakah input alamat tersedia pada halaman.
if (inputAlamat) {

    // Menjalankan validasi setiap kali isi alamat berubah.
    inputAlamat.addEventListener("input", validasiAlamat);
}


// ==================================================
// MENU DATA PELANGGAN
// BAGIAN: VALIDASI ALAMAT SEBELUM FORM DIKIRIM
// ==================================================

// Mengambil form pelanggan berdasarkan ID customerForm.
const customerForm = document.getElementById("customerForm");

// Memeriksa apakah form pelanggan tersedia pada halaman.
if (customerForm) {

    // Menambahkan event submit untuk memeriksa alamat sebelum form dikirim.
    customerForm.addEventListener("submit", function (event) {

        // Memeriksa apakah alamat yang dimasukkan sudah valid.
        if (!validasiAlamat()) {

            // Mencegah form dikirim jika alamat tidak valid.
            event.preventDefault();

            // Memunculkan pesan validasi bawaan browser pada input alamat.
            inputAlamat.reportValidity();
        }
    });
}

// Mengakhiri fungsi yang dijalankan setelah seluruh struktur HTML selesai dimuat.
});
