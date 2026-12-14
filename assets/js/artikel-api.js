const API_ARTIKEL_URL = '/lab10_php_oop/api/artikel.php';

async function loadArtikel() {
    const container = document.getElementById('daftar-artikel');
    if (!container) return;

    container.textContent = 'Memuat data...';

    try {
        const response = await fetch(API_ARTIKEL_URL, {
            method: 'GET',
            headers: { 'Accept': 'application/json' }
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            throw new Error(result.message || `HTTP ${response.status}`);
        }

        container.replaceChildren();

        if (!Array.isArray(result.data) || result.data.length === 0) {
            container.textContent = 'Belum ada artikel.';
            return;
        }

        result.data.forEach((artikel) => {
            const item = document.createElement('article');
            const judul = document.createElement('h3');
            const isi = document.createElement('p');
            judul.textContent = artikel.judul ?? '';
            isi.textContent = artikel.isi ?? '';
            item.append(judul, isi);
            container.appendChild(item);
        });
    } catch (error) {
        container.textContent = 'Gagal memuat data: ' + error.message;
        console.error(error);
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadArtikel();

    const form = document.getElementById('form-artikel');
    if (!form) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const pesan = document.getElementById('pesan-api');
        const payload = {
            judul: document.getElementById('judul').value.trim(),
            isi: document.getElementById('isi').value.trim()
        };

        if (!payload.judul || !payload.isi) {
            pesan.textContent = 'Judul dan isi wajib diisi.';
            return;
        }

        pesan.textContent = 'Mengirim data...';

        try {
            const response = await fetch(API_ARTIKEL_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify(payload)
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || `HTTP ${response.status}`);
            }

            pesan.textContent = result.message;
            form.reset();
            await loadArtikel();
        } catch (error) {
            pesan.textContent = 'Gagal: ' + error.message;
            console.error(error);
        }
    });
});
