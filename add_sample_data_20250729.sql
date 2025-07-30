-- Add more CLASS_SCHEDULES (dates close to 29/07/2025)
INSERT INTO class_schedules (class_id, subject_id, teacher_id, salle_id, time_slot_id, academic_session_id, schedule_date, academic_subsession_id, created_at, updated_at)
VALUES
(2, 3, 2, 6, 26, 1, '2025-07-28', 1, NOW(), NOW()),
(2, 3, 2, 3, 25, 1, '2025-07-29', 1, NOW(), NOW()),
(2, 7, 6, 5, 15, 1, '2025-07-29', 1, NOW(), NOW()),
(2, 8, 7, 2, 1, 1, '2025-07-29', 1, NOW(), NOW());

-- Add more STUDENT_ATTENDANCE (for 28/07/2025 and 29/07/2025)
INSERT INTO student_attendance (student_id, class_id, subject_id, teacher_id, date, status, remarks, created_by, created_at, updated_at)
VALUES
(3, 2, 3, 2, '2025-07-28', 'present', '', 2, NOW(), NOW()),
(3, 2, 3, 2, '2025-07-29', 'present', '', 2, NOW(), NOW()),
(9, 2, 3, 2, '2025-07-28', 'absent', 'Sick', 2, NOW(), NOW()),
(9, 2, 3, 2, '2025-07-29', 'present', '', 2, NOW(), NOW());

-- Add more STUDENT_GRADES (for exams close to 29/07/2025, using unique (student_id, exam_schedule_id) pairs)
INSERT INTO student_grades (student_id, exam_schedule_id, marks_obtained, percentage, grade, remarks, created_by, created_at, updated_at)
VALUES
(3, 1, 16.00, 80.00, 'A', 'Excellent', 2, '2025-07-29', '2025-07-29'),
(9, 2, 14.00, 70.00, 'B', 'Good effort', 2, '2025-07-29', '2025-07-29');

-- Add more STUDENT_PAYMENTS (for July/August 2025)
INSERT INTO student_payments (student_id, payment_category_id, amount, payment_date, due_date, status, payment_method, transaction_id, remarks, created_by, created_at, updated_at)
VALUES
(3, 5, 500.00, '2025-07-29', '2025-08-29', 'paid', 'cash', 'TXN20250729A', '', 1, NOW(), NOW()),
(9, 9, 7000.00, '2025-07-29', '2025-08-29', 'paid', 'cash', 'TXN20250729B', '', 1, NOW(), NOW());

-- Add more MONTHLY_PAYMENTS (for July 2025)
INSERT INTO monthly_payments (student_id, payment_category_id, academic_session_id, month, year, amount, status, payment_date, due_date, payment_method, transaction_id, remarks, created_by, created_at, updated_at)
VALUES
(3, 5, 1, 7, 2025, 500.00, 'paid', '2025-07-29', '2025-08-29', 'cash', 'MTXN20250729A', '', 1, NOW(), NOW()),
(9, 9, 1, 7, 2025, 7000.00, 'paid', '2025-07-29', '2025-08-29', 'cash', 'MTXN20250729B', '', 1, NOW(), NOW());

-- Add more COURSE_VIEWS (for courses and users)
INSERT INTO course_views (course_id, user_id, viewed_at, ip_address, user_agent)
VALUES
(14, 5, '2025-07-29 10:00:00', '127.0.0.1', 'Mozilla/5.0'),
(13, 5, '2025-07-29 11:00:00', '127.0.0.1', 'Mozilla/5.0'),
(12, 5, '2025-07-29 12:00:00', '127.0.0.1', 'Mozilla/5.0');

-- Add more NOTIFICATIONS (for grades and courses)
INSERT INTO notifications (user_id, type_id, title, message, related_entity_type, related_entity_id, is_read, created_at)
VALUES
(15, 1, 'Grade Updated', 'Your grade has been updated for an exam.', 'grade', 1, 0, '2025-07-29 10:00:00'),
(23, 2, 'New Course Available', 'A new course has been added to your class.', 'course', 2, 0, '2025-07-29 11:00:00');

-- Add more EVENTS (for 29/07/2025)
INSERT INTO events (title, description, event_date, start_time, end_time, location, event_type, target_audience, class_id, is_active, created_by, created_at, updated_at)
VALUES
('Parent-Teacher Meeting', 'Meeting for parents and teachers', '2025-07-29', '17:00:00', '18:00:00', 'Salle 204', 'meeting', 'all', 2, 1, 1, NOW(), NOW());

-- Add more WEEKLY_TEMPLATE_SCHEDULES (for 29/07/2025, if you have templates)
INSERT INTO weekly_template_schedules (template_id, subject_id, teacher_id, salle_id, day_of_week, start_time, end_time, created_at)
VALUES
(1, 3, 2, 6, 'tuesday', '10:00:00', '11:00:00', NOW()),
(1, 8, 7, 2, 'tuesday', '11:00:00', '12:00:00', NOW());

-- Add more TICKETS (for 29/07/2025)
INSERT INTO tickets (ticket_number, title, description, category_id, priority, status, created_by, created_at, updated_at)
VALUES
('TCKT-20250729A', 'Schedule Issue', 'There is a conflict in the schedule.', 1, 'high', 'open', 2, '2025-07-29 09:00:00', '2025-07-29 09:00:00');

-- Add more TICKET_RESPONSES
INSERT INTO ticket_responses (ticket_id, response, created_by, created_at)
VALUES
((SELECT id FROM tickets WHERE ticket_number='TCKT-20250729A'), 'We are investigating the issue.', 1, '2025-07-29 10:00:00'); 