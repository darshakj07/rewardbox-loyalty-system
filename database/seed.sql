-- =====================================================================
-- RewardBox – Initial / Demo Seed Data
-- =====================================================================

USE `rewardbox`;

-- 1. Demo Administrator (Password: Admin@123)
-- Hash generated using password_hash('Admin@123', PASSWORD_BCRYPT)
INSERT INTO `users` (`name`, `email`, `phone`, `password_hash`, `role`, `status`, `current_points_balance`)
VALUES
('Factory Admin', 'admin@rewardbox.local', '+1-555-0199', '$2y$10$YFiE.stbseerr1v2EX4/7uNAZL0jC0pHflHjU3i6i1DNIMWBSZqpq', 'admin', 'active', 0)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 2. Demo Customer (Password: Customer@123)
-- Hash generated using password_hash('Customer@123', PASSWORD_BCRYPT)
INSERT INTO `users` (`name`, `email`, `phone`, `password_hash`, `role`, `status`, `current_points_balance`)
VALUES
('John Doe (Customer)', 'customer@rewardbox.local', '+1-555-0142', '$2y$10$XFEoqFmtLCMPZezWIW4dGOtPgPrfabVhivduIZ7609gQJTo9h2WEe', 'customer', 'active', 50)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 3. Demo Products
INSERT INTO `products` (`name`, `sku`, `description`, `points_per_box`, `is_active`)
VALUES
('Industrial Titanium Drill Bit Set (10-pc)', 'PRD-DRL-01', 'High-speed titanium coated steel drill bits for industrial metal and woodwork.', 25, 1),
('Heavy-Duty Angle Grinder Box (850W)', 'PRD-GRN-02', 'Professional 850-watt 115mm angle grinder packed in a protective box with safety accessories.', 50, 1),
('Precision Magnetic Screwdriver Kit', 'PRD-SCR-03', '48-piece precision screwdriver set for precision mechanics and electronics.', 15, 1)
ON DUPLICATE KEY UPDATE `points_per_box` = VALUES(`points_per_box`);

-- 4. Demo Rewards
INSERT INTO `rewards` (`name`, `description`, `points_required`, `stock_quantity`, `is_active`)
VALUES
('RewardBox Official Work Cap', 'High-quality breathable cotton cap with embroidered factory logo.', 50, 100, 1),
('Heavy-Duty Tool Bag (16-Inch)', 'Water-resistant multi-pocket tool bag with reinforced zipper and padded strap.', 120, 45, 1),
('Digital Multimeter with LCD Display', 'Precision auto-ranging multimeter for AC/DC voltage and current measurement.', 200, 20, 1),
('$25 Tools & Hardware Digital Voucher', 'Redeemable electronic gift certificate sent directly to verified customer email.', 250, 50, 1)
ON DUPLICATE KEY UPDATE `points_required` = VALUES(`points_required`);
