/**
 * Polling ringan: menjalankan task() tiap `ms` milidetik, hanya saat tab
 * terlihat dan tidak menumpuk request. Task hanya mengambil data kecil lalu
 * memperbarui bagian tertentu di halaman, bukan me-reload seluruh halaman.
 * Mengembalikan id interval (bisa dihentikan dengan clearInterval).
 */
function slPoll(task, ms) {
    var running = false;
    function tick() {
        if (document.hidden || running) return;
        running = true;
        Promise.resolve()
            .then(task)
            .catch(function () {})
            .then(function () { running = false; });
    }
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) tick();
    });
    return setInterval(tick, ms);
}
