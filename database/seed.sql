USE school_canteen_app;

INSERT INTO users (username, email, password_hash, role) VALUES
('student1', 'student1@school.test', '$2y$10$U33ZfxWGQujXPSaHgPaNMOq/8H/NWdPYomvCb2w7lUdraO1GP.18C', 'student'),
('canteen', 'canteen@school.test', '$2y$10$U33ZfxWGQujXPSaHgPaNMOq/8H/NWdPYomvCb2w7lUdraO1GP.18C', 'staff'),
('admin', 'admin@school.test', '$2y$10$U33ZfxWGQujXPSaHgPaNMOq/8H/NWdPYomvCb2w7lUdraO1GP.18C', 'admin')
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO menu_items (name, price, available, stock) VALUES
('Garden bowl', 4.50, 1, 18),
('Tomato & lentil soup', 3.25, 1, 14),
('Grilled veggie sandwich', 3.80, 1, 12),
('Rice and bean plate', 4.10, 1, 20),
('Seasonal fruit cup', 1.75, 1, 24)
ON DUPLICATE KEY UPDATE name = VALUES(name);
