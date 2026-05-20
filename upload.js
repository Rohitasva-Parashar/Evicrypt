document.addEventListener('DOMContentLoaded', () => {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const uploadForm = document.getElementById('uploadForm');
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');

    async function computeSHA512(file) {
        const buffer = await file.arrayBuffer();
        const hashBuffer = await crypto.subtle.digest('SHA-512', buffer);
        const hashArray = Array.from(new Uint8Array(hashBuffer));
        return hashArray.map(b => b.toString(16).padStart(2, '0')).join('');
    }

    dropZone.addEventListener('click', () => fileInput.click());
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = '#007BFF';
    });
    dropZone.addEventListener('dragleave', () => {
        dropZone.style.borderColor = 'rgba(0, 123, 255, 0.5)';
    });
    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.style.borderColor = 'rgba(0, 123, 255, 0.5)';
        if (e.dataTransfer.files.length) {
            fileInput.files = e.dataTransfer.files;
            updateFileList();
        }
    });

    fileInput.addEventListener('change', updateFileList);

    async function updateFileList() {
        fileList.innerHTML = '';
        for (const file of fileInput.files) {
            const hash = await computeSHA512(file);
            const fileItem = document.createElement('div');
            fileItem.className = 'file-item';
            fileItem.innerHTML = `
                <div>
                    <span class="file-name">${file.name}</span>
                </div>
                <div>
                    <span class="file-size">${(file.size / 1024).toFixed(2)} KB</span>
                    <span class="status">SHA-512 (client): ${hash}</span>
                </div>
            `;
            fileList.appendChild(fileItem);
        }
    }

    uploadForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        progressContainer.style.display = 'block';
        progressBar.style.width = '0%';

        const formData = new FormData(uploadForm);
        formData.append('file', fileInput.files[0]);

        try {
            const response = await fetch('upload.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.text();
            alert(result);
            progressBar.style.width = '100%';
        } catch (err) {
            alert(`Error: ${err.message}`);
        }
    });
});