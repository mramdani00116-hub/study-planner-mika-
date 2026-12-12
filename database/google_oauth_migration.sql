-- Jalankan SEKALI pada database Study Planner yang sudah ada.
-- Database yang dipakai proyek saat ini: study_planner
USE study_planner;

ALTER TABLE users
  ADD COLUMN google_sub VARCHAR(255) NULL,
  ADD UNIQUE KEY uq_users_google_sub (google_sub);
