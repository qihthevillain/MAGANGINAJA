-- MAGANGIN AJA: menambahkan kontak PIC perusahaan untuk komunikasi pelamar.
-- Jalankan sekali pada database MAGANGIN AJA yang SUDAH ada.
ALTER TABLE companies
  ADD COLUMN contact_name VARCHAR(120) NULL AFTER website,
  ADD COLUMN contact_email VARCHAR(190) NULL AFTER contact_name,
  ADD COLUMN contact_phone VARCHAR(30) NULL AFTER contact_email;
