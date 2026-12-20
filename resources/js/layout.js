/*
 * Sidebar: di layar kecil dibuka lewat tombol menu (drawer daisyUI, tanpa
 * JS). Di layar lebar bisa diciutkan; pilihan itu disimpan di cookie
 * sidebar_ciut supaya server langsung memasang kelasnya di halaman berikut.
 */
export function pasangLayout() {
    const root = document.documentElement;

    document.querySelectorAll('[data-ciutkan-sidebar]').forEach((tombol) => {
        tombol.addEventListener('click', () => {
            const ciut = root.classList.toggle('sidebar-ciut');
            document.cookie = `sidebar_ciut=${ciut ? '1' : '0'}; path=/; max-age=31536000; SameSite=Lax`;
        });
    });
}
