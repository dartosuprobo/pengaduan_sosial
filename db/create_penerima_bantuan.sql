-- Table penerima_bantuan
CREATE TABLE IF NOT EXISTS penerima_bantuan (
	id INT AUTO_INCREMENT PRIMARY KEY,
	nik VARCHAR(16) NOT NULL,
	kk VARCHAR(16),
	nama VARCHAR(200) NOT NULL,
	alamat TEXT,
	rt_rw VARCHAR(50),
	desa VARCHAR(120),
	kecamatan VARCHAR(120),
	kabupaten VARCHAR(120),
	jenis_bantuan VARCHAR(80) NOT NULL,
	keterangan TEXT,
	created_by INT,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
	INDEX idx_penerima_nik (nik),
	INDEX idx_penerima_wilayah (kabupaten, kecamatan, desa),
	INDEX idx_penerima_jenis (jenis_bantuan),
	CONSTRAINT fk_penerima_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
