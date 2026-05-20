// server.js
import express from 'express';
import multer from 'multer';
import crypto from 'crypto';
import fs from 'fs';
import mysql from 'mysql2/promise';

const app = express();
const upload = multer({ dest: 'uploads/' });

const db = await mysql.createConnection({
    host: process.env.DB_HOST || 'localhost',
    user: process.env.DB_USER || 'root',
    password: process.env.DB_PASSWORD || '',
    database: process.env.DB_DATABASE || 'evicrypt'
});

// Upload Evidence
app.post('/api/upload-evidence', upload.single('file'), async (req, res) => {
    const file = req.file;
    const userId = req.body.user_id || 'demo_user';

    // Compute SHA-512 hash
    const fileBuffer = await fs.promises.readFile(file.path);
    const hash = crypto.createHash('sha512').update(fileBuffer).digest('hex');

    // Insert into evidence
    const [result] = await db.execute(
        'INSERT INTO evidence (case_id, filename, sha512_hash, uploaded_by) VALUES (?, ?, ?, ?)',
        [req.body.case_id || 1, file.originalname, hash, userId]
    );

    // Insert immutable log
    await db.execute(
        'INSERT INTO evidence_logs (evidence_id, user_id, action) VALUES (?, ?, ?)',
        [result.insertId, userId, 'UPLOAD']
    );

    res.send(`Evidence uploaded with SHA-512 hash: ${hash}`);
});

// Download Evidence
app.post('/api/download-evidence', express.json(), async (req, res) => {
    const { evidence_id, user_id } = req.body;

    const [rows] = await db.execute('SELECT * FROM evidence WHERE evidence_id = ?', [evidence_id]);
    if (!rows.length) return res.status(404).send('Evidence not found');

    const evidence = rows[0];

    // Log download
    await db.execute(
        'INSERT INTO evidence_logs (evidence_id, user_id, action) VALUES (?, ?, ?)',
        [evidence_id, user_id, 'DOWNLOAD']
    );

    // For demo: just return filename + hash
    res.json({ filename: evidence.filename, sha512_hash: evidence.sha512_hash });
});

app.listen(8080, () => console.log('Server running on http://localhost:8080'));
