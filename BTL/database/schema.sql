
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Tài khoản quản trị và thông tin cá nhân
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS nguoi_dung (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ten_dang_nhap VARCHAR(50)  NOT NULL,
  mat_khau      VARCHAR(255) NOT NULL,
  ho_ten        VARCHAR(120) NOT NULL DEFAULT 'Quản trị viên',
  so_dien_thoai VARCHAR(25)  NULL,
  email         VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nguoi_dung_ten_dang_nhap (ten_dang_nhap)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thong_tin_ca_nhan (
  user_id       INT UNSIGNED NOT NULL,
  ho_ten        VARCHAR(120) NOT NULL,
  so_dien_thoai VARCHAR(25)  NULL,
  email         VARCHAR(255) NULL,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_thong_tin_ca_nhan_nguoi_dung
    FOREIGN KEY (user_id) REFERENCES nguoi_dung (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS auth_login_limits (
  ip_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  username_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  window_started_at BIGINT UNSIGNED NOT NULL,
  locked_until BIGINT UNSIGNED NULL,
  PRIMARY KEY (ip_hash, username_hash),
  KEY idx_auth_login_limits_window (window_started_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 1. lop (TV1)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS lop (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ma_lop    VARCHAR(20)  NOT NULL,
  ten_lop   VARCHAR(100) NOT NULL,
  khoa_hoc  VARCHAR(20)  NOT NULL,
  deleted_at DATETIME   NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_lop_ma_lop (ma_lop),
  KEY idx_lop_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. sinhvien (TV2) - lop_id là khóa ngoại tới lop.id
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sinhvien (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ma_sv      VARCHAR(20)  NOT NULL,
  ho_ten     VARCHAR(120) NOT NULL,
  gioi_tinh  VARCHAR(10)  NOT NULL DEFAULT 'Nam',
  ngay_sinh  DATE         NULL,
  dien_thoai VARCHAR(25)  NULL,
  lop_id     INT UNSIGNED NOT NULL,
  mat_khau   VARCHAR(255) NULL DEFAULT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 1,
  deleted_at DATETIME     NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_sinhvien_ma_sv (ma_sv),
  KEY idx_sv_deleted_lop (deleted_at, lop_id),
  CONSTRAINT fk_sinhvien_lop FOREIGN KEY (lop_id) REFERENCES lop (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. hocphan (TV3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hocphan (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ma_hp       VARCHAR(20)  NOT NULL,
  ten_hp      VARCHAR(120) NOT NULL,
  so_tin_chi  TINYINT UNSIGNED NOT NULL DEFAULT 3,
  deleted_at  DATETIME         NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_hocphan_ma_hp (ma_hp),
  KEY idx_hp_deleted (deleted_at),
  CONSTRAINT ck_hocphan_tin_chi CHECK (so_tin_chi > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. diem (TV4 & TV5)
--   diem_qt  : điểm quá trình (0-10), NULL khi chưa nhập
--   diem_thi : điểm thi (0-10), NULL khi chưa nhập
--   diem_tk  : điểm tổng kết = 0.4*diem_qt + 0.6*diem_thi (làm tròn 2 chữ số)
--   xep_loai : A (>=8.5), B (>=7.0), C (>=5.5), D (>=4.0), F (<4.0)
--   trang_thai (vòng đời điểm - bám sát Sơ đồ Trạng thái của TV5):
--       Chua_nhap -> Da_nhap -> Da_khoa
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS diem (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sinhvien_id  INT UNSIGNED NOT NULL,
  hocphan_id   INT UNSIGNED NOT NULL,
  diem_qt      DECIMAL(4,2) NULL,
  diem_thi     DECIMAL(4,2) NULL,
  diem_tk      DECIMAL(4,2) NULL,
  xep_loai     CHAR(1)      NULL,
  trang_thai   VARCHAR(10)  NOT NULL DEFAULT 'Chua_nhap',
  hoc_ky       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nam_hoc      VARCHAR(9)  NOT NULL DEFAULT '2025-2026',
  deleted_at   DATETIME     NULL DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_diem_deleted_at (deleted_at),
  KEY idx_diem_deleted_hp_hk_nh (deleted_at, hocphan_id, hoc_ky, nam_hoc),
  UNIQUE KEY uq_diem_sv_hp_hk_nh (sinhvien_id, hocphan_id, hoc_ky, nam_hoc),
  CONSTRAINT ck_diem_hoc_ky CHECK (hoc_ky IN (1, 2, 3)),
  CONSTRAINT ck_diem_qt   CHECK (diem_qt  IS NULL OR (diem_qt  >= 0 AND diem_qt  <= 10)),
  CONSTRAINT ck_diem_thi  CHECK (diem_thi IS NULL OR (diem_thi >= 0 AND diem_thi <= 10)),
  CONSTRAINT ck_diem_tk   CHECK (diem_tk  IS NULL OR (diem_tk  >= 0 AND diem_tk  <= 10)),
  CONSTRAINT ck_diem_xep_loai   CHECK (xep_loai IS NULL OR xep_loai IN ('A','B','C','D','F')),
  CONSTRAINT ck_diem_trang_thai CHECK (trang_thai IN ('Chua_nhap','Da_nhap','Da_khoa')),
  CONSTRAINT fk_diem_sinhvien FOREIGN KEY (sinhvien_id) REFERENCES sinhvien (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_diem_hocphan FOREIGN KEY (hocphan_id) REFERENCES hocphan (id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS thoi_khoa_bieu (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  lop_id INT UNSIGNED NULL,
  hocphan_id INT UNSIGNED NOT NULL,
  hoc_ky TINYINT UNSIGNED NOT NULL,
  nam_hoc VARCHAR(9) NOT NULL,
  thu TINYINT UNSIGNED NOT NULL,
  tiet_bat_dau TINYINT UNSIGNED NOT NULL,
  so_tiet TINYINT UNSIGNED NOT NULL DEFAULT 1,
  phong VARCHAR(60) NOT NULL DEFAULT '',
  giang_vien VARCHAR(120) NULL,
  PRIMARY KEY (id),
  KEY idx_tkb_lop_hoc_ky_nam (lop_id, hoc_ky, nam_hoc),
  KEY idx_tkb_hp_lop_nh_hk (hocphan_id, lop_id, nam_hoc, hoc_ky),
  CONSTRAINT fk_tkb_lop FOREIGN KEY (lop_id) REFERENCES lop (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_tkb_hocphan FOREIGN KEY (hocphan_id) REFERENCES hocphan (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS dang_ky_hocphan (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sinhvien_id INT UNSIGNED NOT NULL,
  hocphan_id INT UNSIGNED NOT NULL,
  hoc_ky TINYINT UNSIGNED NOT NULL,
  nam_hoc VARCHAR(9) NOT NULL,
  dang_ky_luc TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  trang_thai VARCHAR(20) NOT NULL DEFAULT 'Da_duyet',
  duyet_luc DATETIME NULL DEFAULT NULL,
  ly_do_tu_choi VARCHAR(255) NULL DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_dang_ky_sv_hp_hk_nh (sinhvien_id, hocphan_id, hoc_ky, nam_hoc),
  KEY idx_dang_ky_sv_hk_nh (sinhvien_id, hoc_ky, nam_hoc),
  CONSTRAINT fk_dang_ky_sinhvien FOREIGN KEY (sinhvien_id) REFERENCES sinhvien (id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_dang_ky_hocphan FOREIGN KEY (hocphan_id) REFERENCES hocphan (id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Dữ liệu mẫu (dữ liệu giả)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO lop (id, ma_lop, ten_lop, khoa_hoc) VALUES
  (1, 'CNTT01', 'Công nghệ thông tin 01', 'K62'),
  (2, 'CNTT02', 'Công nghệ thông tin 02', 'K62'),
  (3, 'KT01',   'Kế toán 01',             'K63');

INSERT IGNORE INTO sinhvien (id, ma_sv, ho_ten, gioi_tinh, ngay_sinh, lop_id) VALUES
  (1, 'SV001', 'Nguyễn Minh Anh', 'Nữ',  '2004-03-12', 1),
  (2, 'SV002', 'Trần Quốc Bảo',   'Nam', '2004-07-25', 2),
  (3, 'SV003', 'Lê Thu Hà',       'Nữ',  '2004-11-02', 1),
  (4, 'SV004', 'Phạm Đức Long',   'Nam', '2005-01-18', 3);

INSERT IGNORE INTO hocphan (id, ma_hp, ten_hp, so_tin_chi) VALUES
  (1, 'WEB101', 'Thiết kế Web',    3),
  (2, 'DBS101', 'Cơ sở dữ liệu',   3),
  (3, 'PHP101', 'Lập trình PHP',   4);

-- Điểm mẫu: đủ 3 trạng thái và các mức xếp loại; diem_tk/xep_loai khớp công thức.
INSERT IGNORE INTO diem (id, sinhvien_id, hocphan_id, diem_qt, diem_thi, diem_tk, xep_loai, trang_thai) VALUES
  (1, 1, 1, 8.00, 9.00, 8.60, 'A', 'Da_khoa'),
  (2, 1, 2, 7.00, 6.50, 6.70, 'C', 'Da_nhap'),
  (3, 2, 1, 9.00, 7.00, 7.80, 'B', 'Da_nhap'),
  (4, 2, 3, NULL, NULL, NULL, NULL, 'Chua_nhap'),
  (5, 3, 2, 4.00, 3.00, 3.40, 'F', 'Da_nhap'),
  (6, 3, 3, 6.00, 5.00, 5.40, 'D', 'Da_khoa');
