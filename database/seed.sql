SET NAMES utf8mb4;

-- رمز همه حساب‌های نمونه: Test@1234
SET @pass = '$2y$10$ZwqbD5DuBRuqzgl3A0WZ6emE9tyUO74SAf/0/0ixHwYmgSS0WdUBm';

INSERT INTO settings (id, schoolName, academicYear, currentTerm)
VALUES (1, 'مدرسه نمونه', '1405-1406', 'first');

INSERT INTO grade_levels (id, name) VALUES
(1, 'هفتم'), (2, 'هشتم'), (3, 'نهم');

-- کلاس ۷۰۱ عمداً ظرفیت ۴ دارد تا خطای ظرفیت تست شود
INSERT INTO classes (id, gradeLevelId, name, capacity) VALUES
(1, 1, '701', 4),
(2, 1, '702', 30),
(3, 2, '801', 30),
(4, 2, '802', 30),
(5, 3, '901', 30),
(6, 3, '902', 30);

INSERT INTO users (id, nationalCode, firstName, lastName, fatherName, phoneNumber, password, role, status) VALUES
(1,  '0012345679', 'رضا',   'احمدی',   'محمد',  '09120000001', @pass, 'principal',    'active'),
(2,  '1234567891', 'مریم',  'کریمی',   'علی',   '09120000002', @pass, 'academic_vp',  'active'),
(3,  '3456789017', 'حسین',  'رضایی',   'احمد',  '09120000003', @pass, 'executive_vp', 'active'),
(4,  '4567890124', 'علی',   'محمدی',   'رضا',   '09121110004', @pass, 'student', 'active'),
(5,  '5678901230', 'سارا',  'حسینی',   'حسن',   '09121110005', @pass, 'student', 'active'),
(6,  '6789012346', 'امیر',  'کاظمی',   'مهدی',  '09121110006', @pass, 'student', 'active'),
(7,  '7890123450', 'نگار',  'موسوی',   'جواد',  '09121110007', @pass, 'student', 'active'),
(8,  '8901234564', 'پارسا', 'صادقی',   'اکبر',  '09121110008', @pass, 'student', 'active'),
(9,  '9012345677', 'ملیکا', 'نوری',    'ناصر',  '09121110009', @pass, 'student', 'active'),
(10, '0123456789', 'آرین',  'جعفری',   'کریم',  '09121110010', @pass, 'student', 'active'),
(11, '1357924682', 'هانیه', 'اکبری',   'سعید',  '09121110011', @pass, 'student', 'active'),
(12, '2468135792', 'کیان',  'فرهادی',  'بهرام', '09121110012', @pass, 'student', 'pending'),
(13, '1122334451', 'یاسمن', 'طاهری',   'فرید',  '09121110013', @pass, 'student', 'pending');

-- ۴ نفر در ۷۰۱ (پر)، ۲ نفر در ۸۰۱، ۱ نفر در ۹۰۱، ۱ نفر بدون کلاس
INSERT INTO student_profiles (userId, classId, guardianName, guardianPhone, address) VALUES
(4,  1,    'رضا محمدی',   '09131110004', 'تهران، خیابان ولیعصر'),
(5,  1,    'حسن حسینی',   '09131110005', 'تهران، خیابان آزادی'),
(6,  1,    'مهدی کاظمی',  '09131110006', 'تهران، خیابان انقلاب'),
(7,  1,    'جواد موسوی',  '09131110007', 'تهران، خیابان شریعتی'),
(8,  3,    'اکبر صادقی',  '09131110008', 'کرج، میدان اول'),
(9,  3,    'ناصر نوری',   '09131110009', 'کرج، گوهردشت'),
(10, 5,    'کریم جعفری',  '09131110010', 'تهران، پونک'),
(11, NULL, 'سعید اکبری',  '09131110011', 'تهران، تهرانپارس');

INSERT INTO teachers (id, firstName, lastName, specialty, phoneNumber) VALUES
(1, 'زهرا',   'شریفی',  'ریاضی',   '09140000001'),
(2, 'محسن',   'ابراهیمی','علوم',    '09140000002'),
(3, 'فاطمه',  'قاسمی',  'ادبیات',  '09140000003'),
(4, 'داود',   'رحیمی',  'زبان',    '09140000004'),
(5, 'نرگس',   'یوسفی',  'ریاضی',   '09140000005'),
(6, 'بهنام',  'مرادی',  'علوم',    '09140000006');

-- ۴ درس برای هر پایه (شناسه ۱ تا ۴ هفتم، ۵ تا ۸ هشتم، ۹ تا ۱۲ نهم)
INSERT INTO courses (gradeLevelId, name, coefficient) VALUES
(1, 'ریاضی', 3), (1, 'علوم تجربی', 3), (1, 'ادبیات فارسی', 3), (1, 'زبان انگلیسی', 2),
(2, 'ریاضی', 3), (2, 'علوم تجربی', 3), (2, 'ادبیات فارسی', 3), (2, 'زبان انگلیسی', 2),
(3, 'ریاضی', 3), (3, 'علوم تجربی', 3), (3, 'ادبیات فارسی', 3), (3, 'زبان انگلیسی', 2);

-- درس‌های هر کلاس با معلم (به‌صورت چرخشی بین ۶ معلم)
INSERT INTO class_courses (classId, courseId, teacherId)
SELECT c.id, co.id, ((c.id + co.id) % 6) + 1
FROM classes c
JOIN courses co ON co.gradeLevelId = c.gradeLevelId;

-- نمره نمونه فقط برای کلاس ۷۰۱ (بعضی زیر ۱۰ و بعضی زیر ۱۲ می‌شوند)
INSERT INTO grades (studentId, classCourseId, term, score, enteredBy)
SELECT sp.userId, cc.id, 'first', 8 + ((sp.userId * 7 + cc.id * 3) % 13), 3
FROM student_profiles sp
JOIN class_courses cc ON cc.classId = sp.classId
WHERE sp.classId = 1;

INSERT INTO attendance (studentId, attendanceDate, status, justified, recordedBy) VALUES
(4, CURDATE(),                       'absent', 0, 2),
(5, CURDATE(),                       'late',   0, 2),
(4, CURDATE() - INTERVAL 3 DAY,      'absent', 0, 2),
(6, CURDATE() - INTERVAL 2 DAY,      'absent', 0, 2);

INSERT INTO announcements (title, body, targetRole, createdBy) VALUES
('شروع نیم‌سال', 'نیم‌سال اول آغاز شد.', 'all', 1);