-- =========================================================
-- DATABASE : klinik_sehat
-- Sistem Informasi Rekam Medis Elektronik - Klinik Sehat
-- Import file ini melalui phpMyAdmin / MySQL XAMPP.
-- =========================================================

CREATE DATABASE IF NOT EXISTS `klinik_sehat`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `klinik_sehat`;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `prescription_items`;
DROP TABLE IF EXISTS `prescriptions`;
DROP TABLE IF EXISTS `medicines`;
DROP TABLE IF EXISTS `medical_records`;
DROP TABLE IF EXISTS `vital_signs`;
DROP TABLE IF EXISTS `clinic_notifications`;
DROP TABLE IF EXISTS `visits`;
DROP TABLE IF EXISTS `doctors`;
DROP TABLE IF EXISTS `departments`;
DROP TABLE IF EXISTS `patients`;
DROP TABLE IF EXISTS `password_reset_tokens`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS=1;

-- 1. USERS
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('resepsionis','dokter','perawat','apoteker') NOT NULL DEFAULT 'resepsionis',
  `nohp` varchar(20) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. PATIENTS
CREATE TABLE `patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `medical_record_number` varchar(255) NOT NULL,
  `nik` varchar(16) NOT NULL,
  `name` varchar(255) NOT NULL,
  `age` tinyint unsigned NOT NULL,
  `gender` enum('Laki-laki','Perempuan') NOT NULL,
  `blood_type` enum('A','B','AB','O') DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `guarantor` enum('Umum','BPJS','Asuransi') NOT NULL DEFAULT 'Umum',
  `drug_allergy` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `patients_medical_record_number_unique` (`medical_record_number`),
  UNIQUE KEY `patients_nik_unique` (`nik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. DEPARTMENTS
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. DOCTORS
CREATE TABLE `doctors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `department_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `specialty` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `doctors_department_id_foreign` (`department_id`),
  CONSTRAINT `doctors_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. VISITS
CREATE TABLE `visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned NOT NULL,
  `visit_date` date NOT NULL,
  `schedule` time NOT NULL,
  `complaint` text DEFAULT NULL,
  `checked_in` tinyint(1) NOT NULL DEFAULT 0,
  `priority` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('Belum hadir','Menunggu TTV','Siap diperiksa','Dipanggil','Diperiksa','Selesai','Batal') NOT NULL DEFAULT 'Belum hadir',
  `queue_number` int unsigned DEFAULT NULL,
  `checked_in_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visits_patient_id_foreign` (`patient_id`),
  KEY `visits_department_id_foreign` (`department_id`),
  KEY `visits_doctor_id_foreign` (`doctor_id`),
  KEY `visits_visit_date_status_index` (`visit_date`,`status`),
  CONSTRAINT `visits_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `visits_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `visits_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. VITAL SIGNS (TTV & ANAMNESIS AWAL PERAWAT)
CREATE TABLE `vital_signs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `visit_id` bigint unsigned NOT NULL,
  `nurse_id` bigint unsigned DEFAULT NULL,
  `blood_pressure` varchar(30) DEFAULT NULL,
  `pulse` smallint unsigned DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `weight_height` varchar(50) DEFAULT NULL,
  `complaint` text DEFAULT NULL,
  `medical_history` varchar(255) DEFAULT NULL,
  `allergy_confirmed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `vital_signs_visit_id_unique` (`visit_id`),
  KEY `vital_signs_nurse_id_foreign` (`nurse_id`),
  CONSTRAINT `vital_signs_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vital_signs_nurse_id_foreign` FOREIGN KEY (`nurse_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. MEDICAL RECORDS (PEMERIKSAAN DOKTER & RIWAYAT MEDIS)
CREATE TABLE `medical_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `record_code` varchar(30) NOT NULL,
  `visit_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `department_name` varchar(100) DEFAULT 'Umum',
  `complaint` text NOT NULL,
  `physical_exam` text DEFAULT NULL,
  `diagnosis` varchar(255) NOT NULL,
  `action_education` text DEFAULT NULL,
  `ttv_summary` varchar(150) DEFAULT NULL,
  `rx_summary` text DEFAULT NULL,
  `examined_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `medical_records_record_code_unique` (`record_code`),
  KEY `medical_records_visit_id_foreign` (`visit_id`),
  KEY `medical_records_patient_id_foreign` (`patient_id`),
  KEY `medical_records_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `medical_records_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `medical_records_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `medical_records_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. MEDICINES (STOK OBAT FARMASI)
CREATE TABLE `medicines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `unit` varchar(30) NOT NULL DEFAULT 'tab',
  `stock` int unsigned NOT NULL DEFAULT 0,
  `min_stock` int unsigned NOT NULL DEFAULT 20,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `medicines_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. PRESCRIPTIONS (E-RESEP DOKTER -> APOTEKER)
CREATE TABLE `prescriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) NOT NULL,
  `visit_id` bigint unsigned DEFAULT NULL,
  `medical_record_id` bigint unsigned DEFAULT NULL,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `status` enum('Menunggu','Disiapkan','Siap','Diserahkan','Dikembalikan') NOT NULL DEFAULT 'Menunggu',
  `notes` text DEFAULT NULL,
  `dispensed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prescriptions_code_unique` (`code`),
  KEY `prescriptions_visit_id_foreign` (`visit_id`),
  KEY `prescriptions_medical_record_id_foreign` (`medical_record_id`),
  KEY `prescriptions_patient_id_foreign` (`patient_id`),
  KEY `prescriptions_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `prescriptions_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prescriptions_medical_record_id_foreign` FOREIGN KEY (`medical_record_id`) REFERENCES `medical_records` (`id`) ON DELETE SET NULL,
  CONSTRAINT `prescriptions_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prescriptions_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. PRESCRIPTION ITEMS (DETAIL ITEM OBAT PER E-RESEP)
CREATE TABLE `prescription_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `prescription_id` bigint unsigned NOT NULL,
  `medicine_id` bigint unsigned DEFAULT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dose` varchar(60) NOT NULL DEFAULT '1 tab',
  `rule` varchar(80) NOT NULL DEFAULT '3x/hari',
  `quantity` int unsigned NOT NULL DEFAULT 10,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `prescription_items_prescription_id_foreign` (`prescription_id`),
  KEY `prescription_items_medicine_id_foreign` (`medicine_id`),
  CONSTRAINT `prescription_items_prescription_id_foreign` FOREIGN KEY (`prescription_id`) REFERENCES `prescriptions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `prescription_items_medicine_id_foreign` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. NOTIFICATIONS
CREATE TABLE `clinic_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. PASSWORD RESET TOKENS
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- DATA AWAL DEMO (OTOMATIS TANGGAL HARI INI)
-- =========================================================

INSERT INTO `users` (`id`,`name`,`email`,`password`,`role`,`nohp`,`remember_token`,`created_at`,`updated_at`) VALUES
(1,'Sari Wulandari','resepsionis@kliniksihat.id','$2y$12$fiDbcAUQCoemc3qOyMd6N.UYBSyn3fRHYHmWQZF7bp1CXP/ic04Xy','resepsionis','081234567800',NULL,NOW(),NOW()),
(2,'dr. Andika Pratama','dokter@kliniksihat.id','$2y$12$fiDbcAUQCoemc3qOyMd6N.UYBSyn3fRHYHmWQZF7bp1CXP/ic04Xy','dokter','081234567801',NULL,NOW(),NOW()),
(3,'Rina Anggraini','perawat@kliniksihat.id','$2y$12$fiDbcAUQCoemc3qOyMd6N.UYBSyn3fRHYHmWQZF7bp1CXP/ic04Xy','perawat','081234567802',NULL,NOW(),NOW()),
(4,'Nisa Amelia','apoteker@kliniksihat.id','$2y$12$fiDbcAUQCoemc3qOyMd6N.UYBSyn3fRHYHmWQZF7bp1CXP/ic04Xy','apoteker','081234567803',NULL,NOW(),NOW());

INSERT INTO `departments` (`id`,`name`,`created_at`,`updated_at`) VALUES
(1,'Umum',NOW(),NOW()),
(2,'Gigi',NOW(),NOW()),
(3,'Anak',NOW(),NOW());

INSERT INTO `doctors` (`id`,`department_id`,`name`,`specialty`,`created_at`,`updated_at`) VALUES
(1,1,'dr. Andika Pratama','Dokter Umum',NOW(),NOW()),
(2,2,'drg. Bima Aditya','Dokter Gigi',NOW(),NOW()),
(3,3,'dr. Maya Sari','Dokter Anak',NOW(),NOW());

INSERT INTO `patients` (`id`,`medical_record_number`,`nik`,`name`,`age`,`gender`,`blood_type`,`phone`,`address`,`guarantor`,`drug_allergy`,`emergency_contact`,`created_at`,`updated_at`) VALUES
(1,'RM-00001','2626262226262266','Rizky Pratama',28,'Laki-laki','O','081234567801','Bandung','Umum',NULL,'Budi · 081230000001',NOW(),NOW()),
(2,'RM-00002','3273012201990002','Siti Nurhaliza',34,'Perempuan','A','081234567802','Bandung','Umum','Penisilin','Ahmad · 081230000002',NOW(),NOW()),
(3,'RM-00003','3273012301850003','Budi Santoso',41,'Laki-laki','B','081234567803','Bandung','Umum',NULL,NULL,NOW(),NOW()),
(4,'RM-00004','3273012406200004','Dewi Lestari',6,'Perempuan','O','081234567804','Bandung','Umum','Amoxicillin',NULL,NOW(),NOW()),
(5,'RM-00005','3273012501740005','Agus Setiawan',52,'Laki-laki','AB','081234567805','Bandung','Umum','Sulfa',NULL,NOW(),NOW()),
(6,'RM-00006','3273012604010006','Maya Putri',25,'Perempuan','A','081234567806','Bandung','BPJS',NULL,NULL,NOW(),NOW()),
(7,'RM-00007','3273012701890007','Hendra Wijaya',37,'Laki-laki','B','081234567807','Bandung','Umum',NULL,NULL,NOW(),NOW()),
(8,'RM-00008','3273012805230008','Nur Aini',3,'Perempuan','O','081234567808','Bandung','Umum',NULL,NULL,NOW(),NOW()),
(9,'RM-00009','3273012908810009','Lina Marlina',45,'Perempuan','A','081234567809','Bandung','Asuransi',NULL,NULL,NOW(),NOW()),
(10,'RM-00010','3273013001900010','Joko Santoso',36,'Laki-laki','O','081234567810','Bandung','Umum',NULL,NULL,NOW(),NOW()),
(11,'RM-00011','3273013101950011','Eka Wulandari',31,'Perempuan','B','081234567811','Bandung','Umum',NULL,NULL,NOW(),NOW());

INSERT INTO `visits` (`id`,`patient_id`,`department_id`,`doctor_id`,`visit_date`,`schedule`,`complaint`,`checked_in`,`priority`,`status`,`queue_number`,`checked_in_at`,`created_at`,`updated_at`) VALUES
(1,1,1,1,CURDATE(),'08:10:00','Nyeri menelan 3 hari, demam ringan',1,0,'Diperiksa',1,NOW(),NOW(),NOW()),
(2,2,1,1,CURDATE(),'08:25:00','Batuk dan demam 5 hari',1,0,'Siap diperiksa',2,NOW(),NOW(),NOW()),
(3,3,2,2,CURDATE(),'08:40:00','Gigi geraham nyeri sejak kemarin',1,0,'Menunggu TTV',3,NOW(),NOW(),NOW()),
(4,4,3,3,CURDATE(),'08:55:00','Demam dan pilek 2 hari',1,0,'Menunggu TTV',4,NOW(),NOW(),NOW()),
(5,5,1,1,CURDATE(),'09:10:00','Pusing dan tengkuk terasa berat',1,0,'Menunggu TTV',5,NOW(),NOW(),NOW()),
(6,6,1,1,CURDATE(),'09:25:00','Nyeri ulu hati setelah makan pedas',1,0,'Siap diperiksa',6,NOW(),NOW(),NOW()),
(7,7,2,2,CURDATE(),'09:40:00','Kontrol tambal gigi',0,0,'Belum hadir',7,NULL,NOW(),NOW()),
(8,8,3,3,CURDATE(),'09:50:00','Imunisasi rutin anak',0,0,'Belum hadir',8,NULL,NOW(),NOW()),
(9,9,1,1,CURDATE(),'07:50:00','Kontrol rutin hipertensi',1,0,'Selesai',9,NOW(),NOW(),NOW()),
(10,10,1,1,CURDATE(),'07:30:00','Mual dan perih di lambung',1,0,'Selesai',10,NOW(),NOW(),NOW()),
(11,11,1,1,CURDATE(),'10:30:00','Cek kesehatan berkala',0,0,'Belum hadir',11,NULL,NOW(),NOW());

INSERT INTO `vital_signs` (`id`,`visit_id`,`nurse_id`,`blood_pressure`,`pulse`,`temperature`,`weight_height`,`complaint`,`medical_history`,`allergy_confirmed`,`created_at`,`updated_at`) VALUES
(1,1,3,'120/80',78,36.8,'65 kg / 170 cm','Nyeri menelan 3 hari, demam ringan',NULL,1,NOW(),NOW()),
(2,2,3,'118/76',82,37.4,'58 kg / 160 cm','Batuk dan demam 5 hari',NULL,1,NOW(),NOW()),
(3,6,3,'110/70',76,36.6,'52 kg / 158 cm','Nyeri ulu hati setelah makan pedas',NULL,1,NOW(),NOW()),
(4,9,3,'130/85',74,36.7,'60 kg / 157 cm','Kontrol rutin hipertensi','Hipertensi',1,NOW(),NOW()),
(5,10,3,'122/80',79,36.9,'70 kg / 172 cm','Mual dan perih di lambung',NULL,1,NOW(),NOW());

INSERT INTO `medicines` (`id`,`name`,`unit`,`stock`,`min_stock`,`created_at`,`updated_at`) VALUES
(1,'Paracetamol 500 mg','tab',300,100,NOW(),NOW()),
(2,'Amoxicillin 500 mg','tab',8,40,NOW(),NOW()),
(3,'Ambroxol 30 mg','tab',10,50,NOW(),NOW()),
(4,'Cetirizine 10 mg','tab',120,40,NOW(),NOW()),
(5,'Amlodipine 5 mg','tab',90,40,NOW(),NOW()),
(6,'Antasida DOEN','tab',200,60,NOW(),NOW()),
(7,'Cotrimoxazole 480 mg','tab',25,20,NOW(),NOW());

INSERT INTO `medical_records` (`id`,`record_code`,`visit_id`,`patient_id`,`doctor_id`,`department_name`,`complaint`,`physical_exam`,`diagnosis`,`action_education`,`ttv_summary`,`rx_summary`,`examined_at`,`created_at`,`updated_at`) VALUES
(1,'KJ-000433',9,9,1,'Umum','Kontrol rutin, pusing ringan','TD 130/85, jantung dan paru normal','I10 — Hipertensi esensial','Edukasi diet rendah garam','130/85 · Nadi 74 · 36.7°C','Amlodipine 5 mg (1x1, 30 tab)',NOW(),NOW(),NOW()),
(2,'KJ-000432',10,10,1,'Umum','Mual dan perih di ulu hati','Nyeri tekan epigastrium ringan','K29.7 — Gastritis','Hindari makanan pedas dan asam','122/80 · Nadi 79 · 36.9°C','Paracetamol 500 mg (3x1, 10 tab), Antasida DOEN (3x1, 15 tab)',NOW(),NOW(),NOW()),
(3,'KJ-000412',NULL,1,1,'Umum','Nyeri menelan 3 hari, demam ringan','Faring hiperemis, tonsil T1-T1','J02.9 — Faringitis akut','Edukasi istirahat cukup, perbanyak minum','120/80 · Nadi 78 · 36.8°C','Paracetamol 500 mg (3x1, 10 tab), Cetirizine 10 mg (1x1, 5 tab)',DATE_SUB(NOW(), INTERVAL 14 DAY),NOW(),NOW()),
(4,'KJ-000395',NULL,5,1,'Umum','Pusing dan tengkuk berat','TD 160/100','I10 — Hipertensi esensial','Edukasi, kontrol 2 minggu','160/100 · Nadi 84 · 36.6°C','Amlodipine 5 mg (1x1, 30 tab)',DATE_SUB(NOW(), INTERVAL 30 DAY),NOW(),NOW()),
(5,'KJ-000380',NULL,2,1,'Umum','Batuk pilek 3 hari','Faring sedikit hiperemis','J06.9 — ISPA, tidak spesifik','Edukasi, banyak minum','116/76 · Nadi 80 · 37.0°C','Ambroxol 30 mg (3x1, 10 tab)',DATE_SUB(NOW(), INTERVAL 45 DAY),NOW(),NOW());

INSERT INTO `prescriptions` (`id`,`code`,`visit_id`,`medical_record_id`,`patient_id`,`doctor_id`,`status`,`notes`,`dispensed_at`,`created_at`,`updated_at`) VALUES
(1,'RX-0452',1,3,1,1,'Diserahkan','Diminum sesudah makan',NOW(),NOW(),NOW()),
(2,'RX-0453',7,NULL,7,2,'Menunggu','Kontrol 1 minggu lagi',NULL,NOW(),NOW()),
(3,'RX-0454',9,1,9,1,'Disiapkan','Diminum pagi hari',NULL,NOW(),NOW()),
(4,'RX-0455',10,2,10,1,'Siap','Antasida dikunyah sebelum makan',NULL,NOW(),NOW()),
(5,'RX-0456',5,4,5,1,'Menunggu','Perhatian: pasien memiliki riwayat alergi Sulfa',NULL,NOW(),NOW());

INSERT INTO `prescription_items` (`id`,`prescription_id`,`medicine_id`,`medicine_name`,`dose`,`rule`,`quantity`,`created_at`,`updated_at`) VALUES
(1,1,1,'Paracetamol 500 mg','1 tab','3x/hari',10,NOW(),NOW()),
(2,1,4,'Cetirizine 10 mg','1 tab','1x/hari',5,NOW(),NOW()),
(3,2,1,'Paracetamol 500 mg','1 tab','3x/hari',10,NOW(),NOW()),
(4,2,2,'Amoxicillin 500 mg','1 tab','3x/hari',15,NOW(),NOW()),
(5,3,5,'Amlodipine 5 mg','1 tab','1x/hari',30,NOW(),NOW()),
(6,4,1,'Paracetamol 500 mg','1 tab','3x/hari',10,NOW(),NOW()),
(7,4,6,'Antasida DOEN','1 tab','3x/hari',15,NOW(),NOW()),
(8,5,7,'Cotrimoxazole 480 mg','1 tab','2x/hari',10,NOW(),NOW()),
(9,5,1,'Paracetamol 500 mg','1 tab','3x/hari',10,NOW(),NOW());

INSERT INTO `clinic_notifications` (`id`,`title`,`message`,`is_read`,`created_at`,`updated_at`) VALUES
(1,'Nama mirip terdeteksi','Nama mirip: Budi Santoso dan Budi Setiawan. Periksa NIK sebelum membuat kunjungan agar data tidak tertukar.',0,NOW(),NOW()),
(2,'Pra-registrasi baru','Eka Wulandari melakukan pra-registrasi untuk poli Umum pukul 10:30.',0,NOW(),NOW()),
(3,'Pra-registrasi baru','Doni Saputra melakukan pra-registrasi untuk poli Gigi pukul 11:00.',0,NOW(),NOW());

ALTER TABLE `users` AUTO_INCREMENT=5;
ALTER TABLE `departments` AUTO_INCREMENT=4;
ALTER TABLE `doctors` AUTO_INCREMENT=4;
ALTER TABLE `patients` AUTO_INCREMENT=12;
ALTER TABLE `visits` AUTO_INCREMENT=12;
ALTER TABLE `vital_signs` AUTO_INCREMENT=6;
ALTER TABLE `medicines` AUTO_INCREMENT=8;
ALTER TABLE `medical_records` AUTO_INCREMENT=6;
ALTER TABLE `prescriptions` AUTO_INCREMENT=6;
ALTER TABLE `prescription_items` AUTO_INCREMENT=10;
ALTER TABLE `clinic_notifications` AUTO_INCREMENT=4;

-- Login demo (semua password: Sehat2026):
-- Resepsionis : resepsionis@kliniksihat.id
-- Dokter      : dokter@kliniksihat.id
-- Perawat     : perawat@kliniksihat.id
-- Apoteker    : apoteker@kliniksihat.id