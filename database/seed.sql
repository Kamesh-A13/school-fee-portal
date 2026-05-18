-- ============================================================
-- Fee Management Portal — Genuine Seed Data
-- ============================================================

USE `feeportal`;

-- ── Default Admin ────────────────────────────────────────────
-- Password: Admin@1234
INSERT INTO `admins` (`id`, `name`, `email`, `password`) VALUES
(1, 'Administrator', 'admin@feeportal.com', '$2y$10$j7HwMysrW75wnK3uNcvtP.syjQUo7MaT3zm2gwLFIFco1i5zCgBbe');

-- ── Realistic Classes ───────────────────────────────────────────
INSERT INTO `classes` (`id`, `name`, `description`, `total_fees`, `duration`, `is_active`) VALUES
(1, 'Class 10-A', 'Secondary Education - Class 10 (Science Section)', 50000.00, '1 Year', 1),
(2, 'Class 12-A', 'Higher Secondary Education - Class 12 (Commerce Section)', 60000.00, '1 Year', 1);

-- ── Realistic Installments ──────────────────────────────────────
INSERT INTO `installments` (`id`, `class_id`, `installment_number`, `label`, `amount`, `due_date`) VALUES
-- Class 10-A (Total: 50,000)
(1, 1, 1, 'Admission Fee', 20000.00, '2026-06-15'),
(2, 1, 2, 'Term 1 Fee',    15000.00, '2026-10-15'),
(3, 1, 3, 'Term 2 Fee',    15000.00, '2027-02-15'),
-- Class 12-A (Total: 60,000)
(4, 2, 1, 'Admission Fee', 25000.00, '2026-06-15'),
(5, 2, 2, 'Term 1 Fee',    20000.00, '2026-10-15'),
(6, 2, 3, 'Term 2 Fee',    15000.00, '2027-02-15');

-- ── Realistic Students ──────────────────────────────────────────
INSERT INTO `students` (`id`, `regno`, `name`, `email`, `phone`, `parent_name`, `dob`, `class_id`) VALUES
(1, 'REG2026001', 'Aditya Verma', 'aditya.verma@example.com', '9876543210', 'Rajesh Verma', '2011-04-15', 1),
(2, 'REG2026002', 'Ananya Iyer',  'ananya.iyer@example.com',  '9876543211', 'Srinivas Iyer', '2009-08-22', 2);

-- ── Realistic Enrollments ───────────────────────────────────────
INSERT INTO `enrollments` (`id`, `student_id`, `class_id`) VALUES
(1, 1, 1),
(2, 2, 2);

-- ── Realistic Payments ──────────────────────────────────────────
INSERT INTO `payments` (`id`, `enrollment_id`, `installment_id`, `razorpay_order_id`, `razorpay_payment_id`, `razorpay_signature`, `amount`, `status`, `payment_mode`, `offline_note`, `marked_by_admin`, `receipt_number`, `paid_at`, `created_at`) VALUES
-- Aditya Verma (Class 10-A) paid 1st installment offline
(1, 1, 1, NULL, NULL, NULL, 20000.00, 'paid', 'offline', 'Admission fee paid by cash at school office.', 1, 'REC-2026-0001', '2026-05-10 10:30:00', '2026-05-10 10:30:00'),
-- Ananya Iyer (Class 12-A) initiated 1st installment online (pending)
(2, 2, 4, 'order_PC12A_inst1', NULL, NULL, 25000.00, 'pending', 'online', NULL, NULL, NULL, NULL, '2026-05-18 09:15:00');
