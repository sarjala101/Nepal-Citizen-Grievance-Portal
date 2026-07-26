-- Insert sample data for testing

-- Insert sample admin
INSERT INTO admins (username, password, full_name) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Municipality Admin'),
('supervisor', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Department Supervisor');

-- Insert sample users
INSERT INTO users (name, email, password, phone, address) VALUES 
('Ram Bahadur Shrestha', 'ram@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9841234567', 'Kathmandu-15, Thamel'),
('Sita Kumari Poudel', 'sita@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9851234567', 'Lalitpur-8, Patan'),
('Hari Prasad Sharma', 'hari@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '9861234567', 'Bhaktapur-5, Durbar Square');

-- Insert sample complaints
INSERT INTO complaints (user_id, title, description, category, status, response) VALUES 
(1, 'Water Supply Issue in Thamel Area', 'There has been no water supply for the past 3 days in our locality. This is causing major inconvenience to residents.', 'Water & Sanitation', 'In Progress', 'We have identified the issue and repair work is in progress. Expected completion: 2 days.'),
(2, 'Broken Street Light on Main Road', 'The street light near Patan Hospital has been broken for over a week, making the area unsafe at night.', 'Electricity & Streetlights', 'Pending', NULL),
(3, 'Pothole on Ring Road', 'Large pothole on Ring Road near Kalanki causing traffic issues and vehicle damage.', 'Roads & Infrastructure', 'Resolved', 'Pothole has been filled and road surface repaired.'),
(1, 'Garbage Collection Delay', 'Garbage has not been collected from our area for 4 days. The waste is piling up and creating health hazards.', 'Waste Management', 'Pending', NULL);
