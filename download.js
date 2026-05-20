document.addEventListener('DOMContentLoaded', () => {
    const downloadForm = document.getElementById('downloadForm');
    const downloadResult = document.getElementById('downloadResult');

    async function computeSHA512(blob) {
        const buffer = await blob.arrayBuffer();
        const hashBuffer = await crypto.subtle.digest('SHA-512', buffer);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    }

    downloadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const evidenceId = e.target.evidence_id.value;

        try {
            const response = await fetch('download.php', {
                method: 'POST',
                body: new URLSearchParams({ evidence_id: evidenceId })
            });

            if (!response.ok) throw new Error('Download failed');

            // Backend returns JSON with file + hash
            const data = await response.json();

            // Create blob from base64 file
            const byteCharacters = atob(data.file_base64);
            const byteNumbers = new Array(byteCharacters.length);
            for (let i = 0; i < byteCharacters.length; i++) {
                byteNumbers[i] = byteCharacters.charCodeAt(i);
            }
            const byteArray = new Uint8Array(byteNumbers);
            const blob = new Blob([byteArray]);

            // Trigger download
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = data.filename;
            a.click();
            window.URL.revokeObjectURL(url);

            // Compute client hash
            const clientHash = await computeSHA512(blob);

            // Compare with backend hash
            if (clientHash === data.sha512_hash) {
                downloadResult.innerHTML = `<p style="color:#17A2B8">Verified. SHA-512: ${clientHash}</p>`;
            } else {
                downloadResult.innerHTML = `<p style="color:#DC3545">TAMPER DETECTED! Client hash: ${clientHash}, Backend hash: ${data.sha512_hash}</p>`;
            }
        } catch (err) {
            downloadResult.innerHTML = `<p style="color:#DC3545">Error: ${err.message}</p>`;
        }
    });
});