-- Create useful views for reporting and analytics

-- View for complaint statistics by category
CREATE VIEW complaint_stats_by_category AS
SELECT 
    category,
    COUNT(*) as total_complaints,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'In Progress' THEN 1 ELSE 0 END) as in_progress_count,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count
FROM complaints 
GROUP BY category;

-- View for monthly complaint trends
CREATE VIEW monthly_complaint_trends AS
SELECT 
    YEAR(submission_date) as year,
    MONTH(submission_date) as month,
    MONTHNAME(submission_date) as month_name,
    COUNT(*) as complaint_count,
    SUM(CASE WHEN status = 'Resolved' THEN 1 ELSE 0 END) as resolved_count
FROM complaints 
GROUP BY YEAR(submission_date), MONTH(submission_date)
ORDER BY year DESC, month DESC;

-- View for user complaint summary
CREATE VIEW user_complaint_summary AS
SELECT 
    u.user_id,
    u.name,
    u.email,
    COUNT(c.complaint_id) as total_complaints,
    SUM(CASE WHEN c.status = 'Pending' THEN 1 ELSE 0 END) as pending_complaints,
    SUM(CASE WHEN c.status = 'Resolved' THEN 1 ELSE 0 END) as resolved_complaints
FROM users u
LEFT JOIN complaints c ON u.user_id = c.user_id
GROUP BY u.user_id, u.name, u.email;
