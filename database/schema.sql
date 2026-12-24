CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nationalCode CHAR(10) NOT NULL UNIQUE,
    firstName VARCHAR(50) NOT NULL,
    lastName VARCHAR(50) NOT NULL,
    fatherName VARCHAR(50) NOT NULL,
    phoneNumber CHAR(11) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('principal','academic_vp','executive_vp','student') NOT NULL DEFAULT 'student',
    status ENUM('pending','active','rejected','inactive') NOT NULL DEFAULT 'pending',
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    id TINYINT NOT NULL DEFAULT 1 PRIMARY KEY,
    schoolName VARCHAR(100) NOT NULL,
    academicYear CHAR(9) NOT NULL,
    currentTerm ENUM('first','second') NOT NULL,
    CHECK (id = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE grade_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gradeLevelId INT NOT NULL,
    name VARCHAR(9) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    
    FOREIGN KEY (gradeLevelId)
        REFERENCES grade_levels(id)
        ON UPDATE CASCADE,

    UNIQUE (gradeLevelId, name),
    CHECK (capacity > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_profiles (
    userId INT PRIMARY KEY,
    classId INT,
    guardianName VARCHAR(100) NOT NULL DEFAULT '',
    guardianPhone CHAR(11) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (userId)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    FOREIGN KEY (classId)
        REFERENCES classes(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teachers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    firstName VARCHAR(50) NOT NULL,
    lastName VARCHAR(50) NOT NULL,
    specialty VARCHAR(50) NOT NULL,
    phoneNumber CHAR(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gradeLevelId INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    coefficient DECIMAL(3,1) NOT NULL,

    FOREIGN KEY (gradeLevelId)
        REFERENCES grade_levels(id)
        ON UPDATE CASCADE,
    UNIQUE (gradeLevelId, name),
    CHECK (coefficient BETWEEN 1 AND 4)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classId INT NOT NULL,
    courseId INT NOT NULL,    
    teacherId INT NULL,

    FOREIGN KEY (classId)
        REFERENCES classes(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (courseId)
        REFERENCES courses(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (teacherId)
        REFERENCES teachers(id)
        ON UPDATE CASCADE,
    UNIQUE (classId, courseId)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classId INT NOT NULL,
    classCourseId INT NOT NULL,
    dayOfWeek TINYINT UNSIGNED NOT NULL, -- 0 = Saturday, 4 = Wednesday
    period TINYINT UNSIGNED NOT NULL,

    FOREIGN KEY (classId)
        REFERENCES classes(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (classCourseId)
        REFERENCES class_courses(id)
        ON UPDATE CASCADE,
    UNIQUE (classId, dayOfWeek, period),
    CHECK (dayOfWeek BETWEEN 0 AND 4),
    CHECK (period BETWEEN 1 AND 6)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    studentId INT NOT NULL,
    classCourseId INT NOT NULL,
    term CHAR(6) NOT NULL,
    score DECIMAL(4,2) NOT NULL,
    enteredBy INT NOT NULL,
    recordedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (studentId)
        REFERENCES users(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (classCourseId)
        REFERENCES class_courses(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (enteredBy)
        REFERENCES users(id)
        ON UPDATE CASCADE,
    UNIQUE (studentId, classCourseId, term),
    CHECK (score BETWEEN 0 AND 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE term_status (
    classId INT,
    term CHAR(6) NOT NULL,
    status ENUM('open','approved') NOT NULL,
    updatedBy INT NOT NULL,

    PRIMARY KEY (classId, term),
    FOREIGN KEY (classId)
        REFERENCES classes(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (updatedBy)
        REFERENCES users(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    studentId INT NOT NULL,
    attendanceDate DATE NOT NULL,
    status ENUM('absent','late') NOT NULL,
    lateMinutes SMALLINT UNSIGNED NULL DEFAULT NULL,
    justified BOOLEAN NOT NULL DEFAULT FALSE,
    recordedBy INT NOT NULL,

    FOREIGN KEY (studentId)
        REFERENCES users(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (recordedBy)
        REFERENCES users(id)
        ON UPDATE CASCADE,
    UNIQUE (studentId, attendanceDate)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE absence_justifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    attendanceId INT NOT NULL UNIQUE,
    /* studentId INT NOT NULL, */
    status ENUM('pending','approved', 'rejected') NOT NULL,
    description VARCHAR(255) NOT NULL,
    storedName VARCHAR(255) NOT NULL,
    originalName VARCHAR(255) NOT NULL,
    reviewNote VARCHAR(255),
    reviewedBy INT NULL,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (attendanceId)
        REFERENCES attendance(id)
        ON UPDATE CASCADE
        ON DELETE CASCADE,
    /* FOREIGN KEY (studentId)
        REFERENCES users(id)
        ON UPDATE CASCADE, */
    FOREIGN KEY (reviewedBy)
        REFERENCES users(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    body TEXT NOT NULL,
    targetRole ENUM('all','academic_vp','executive_vp','student') NOT NULL,
    createdBy INT NOT NULL,
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (createdBy)
        REFERENCES users(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    userId INT,
    action VARCHAR(100) NOT NULL,
    details VARCHAR(255),
    createdAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (userId)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    classCourseId INT NOT NULL,
    examDate DATE NOT NULL,
    title VARCHAR(100) NOT NULL,

    FOREIGN KEY (classCourseId)
        REFERENCES class_courses(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE discipline_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    studentId INT NOT NULL,
    noteDate DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    recordedBy INT NOT NULL,

    FOREIGN KEY (studentId)
        REFERENCES users(id)
        ON UPDATE CASCADE,
    FOREIGN KEY (recordedBy)
        REFERENCES users(id)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
