/*
 Navicat Premium Dump SQL

 Source Server         : LocalHost
 Source Server Type    : MySQL
 Source Server Version : 100432 (10.4.32-MariaDB)
 Source Host           : localhost:3306
 Source Schema         : hospitaldb_web

 Target Server Type    : MySQL
 Target Server Version : 100432 (10.4.32-MariaDB)
 File Encoding         : 65001

 Date: 02/12/2026 20:31:04
*/

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for appointment
-- ----------------------------
DROP TABLE IF EXISTS `appointment`;
CREATE TABLE `appointment`  (
  `AppointmentID` int NOT NULL AUTO_INCREMENT,
  `PatientID` int NOT NULL,
  `DoctorID` int NOT NULL,
  `AppointmentDate` datetime NOT NULL,
  `Reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `Status` enum('Scheduled','Completed','Cancelled') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Scheduled',
  PRIMARY KEY (`AppointmentID`) USING BTREE,
  INDEX `fk_appointment_patient`(`PatientID` ASC) USING BTREE,
  INDEX `fk_appointment_doctor`(`DoctorID` ASC) USING BTREE,
  CONSTRAINT `fk_appointment_doctor` FOREIGN KEY (`DoctorID`) REFERENCES `doctor` (`DoctorID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_appointment_patient` FOREIGN KEY (`PatientID`) REFERENCES `patient` (`PatientID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 34 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of appointment
-- ----------------------------
INSERT INTO `appointment` VALUES (1, 1, 1, '2026-01-02 10:00:00', 'Routine checkup', 'Completed');
INSERT INTO `appointment` VALUES (2, 2, 2, '2026-02-04 11:00:00', 'Chest discomfort', 'Completed');
INSERT INTO `appointment` VALUES (3, 3, 3, '2026-03-06 12:00:00', 'Skin irritation', 'Completed');
INSERT INTO `appointment` VALUES (4, 4, 4, '2026-04-08 13:00:00', 'Follow-up visit', 'Completed');
INSERT INTO `appointment` VALUES (5, 5, 5, '2026-05-10 14:00:00', 'Headache', 'Completed');
INSERT INTO `appointment` VALUES (6, 6, 6, '2026-06-12 15:00:00', 'Routine checkup', 'Completed');
INSERT INTO `appointment` VALUES (7, 7, 7, '2026-07-14 16:00:00', 'Chest discomfort', 'Completed');
INSERT INTO `appointment` VALUES (8, 8, 8, '2026-08-16 09:00:00', 'Skin irritation', 'Completed');
INSERT INTO `appointment` VALUES (9, 9, 9, '2026-09-18 10:00:00', 'Follow-up visit', 'Completed');
INSERT INTO `appointment` VALUES (10, 10, 10, '2026-01-20 11:00:00', 'Headache', 'Completed');
INSERT INTO `appointment` VALUES (11, 11, 1, '2026-02-22 12:00:00', 'Routine checkup', 'Completed');
INSERT INTO `appointment` VALUES (12, 12, 2, '2026-03-24 13:00:00', 'Chest discomfort', 'Completed');
INSERT INTO `appointment` VALUES (13, 13, 3, '2026-04-26 14:00:00', 'Skin irritation', 'Completed');
INSERT INTO `appointment` VALUES (14, 14, 4, '2026-05-01 15:00:00', 'Follow-up visit', 'Completed');
INSERT INTO `appointment` VALUES (15, 15, 5, '2026-06-03 16:00:00', 'Headache', 'Completed');
INSERT INTO `appointment` VALUES (16, 16, 6, '2026-07-05 09:00:00', 'Routine checkup', 'Completed');
INSERT INTO `appointment` VALUES (17, 17, 7, '2026-08-07 10:00:00', 'Chest discomfort', 'Completed');
INSERT INTO `appointment` VALUES (18, 18, 8, '2026-09-09 11:00:00', 'Skin irritation', 'Completed');
INSERT INTO `appointment` VALUES (19, 19, 9, '2026-01-11 12:00:00', 'Follow-up visit', 'Completed');
INSERT INTO `appointment` VALUES (20, 20, 10, '2026-02-13 13:00:00', 'Headache', 'Completed');
INSERT INTO `appointment` VALUES (21, 1, 1, '2026-03-15 14:00:00', 'Routine checkup', 'Scheduled');
INSERT INTO `appointment` VALUES (22, 2, 2, '2026-04-17 15:00:00', 'Chest discomfort', 'Scheduled');
INSERT INTO `appointment` VALUES (23, 3, 3, '2026-05-19 16:00:00', 'Skin irritation', 'Scheduled');
INSERT INTO `appointment` VALUES (24, 4, 4, '2026-06-21 09:00:00', 'Follow-up visit', 'Scheduled');
INSERT INTO `appointment` VALUES (25, 5, 5, '2026-07-23 10:00:00', 'Headache', 'Scheduled');
INSERT INTO `appointment` VALUES (26, 6, 6, '2026-08-25 11:00:00', 'Routine checkup', 'Cancelled');
INSERT INTO `appointment` VALUES (27, 7, 7, '2026-09-27 12:00:00', 'Chest discomfort', 'Cancelled');
INSERT INTO `appointment` VALUES (28, 8, 8, '2026-01-02 13:00:00', 'Skin irritation', 'Cancelled');
INSERT INTO `appointment` VALUES (29, 9, 9, '2026-02-04 14:00:00', 'Follow-up visit', 'Cancelled');
INSERT INTO `appointment` VALUES (30, 10, 10, '2026-03-06 15:00:00', 'Headache', 'Cancelled');

-- ----------------------------
-- Table structure for department
-- ----------------------------
DROP TABLE IF EXISTS `department`;
CREATE TABLE `department`  (
  `DepartmentID` int NOT NULL AUTO_INCREMENT,
  `DepartmentName` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Location` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `Phone` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  PRIMARY KEY (`DepartmentID`) USING BTREE,
  UNIQUE INDEX `DepartmentName`(`DepartmentName` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 9 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of department
-- ----------------------------
INSERT INTO `department` VALUES (1, 'Cardiology', 'Building A - Floor 2', '02-2741001');
INSERT INTO `department` VALUES (2, 'Dermatology', 'Building A - Floor 1', '02-2741002');
INSERT INTO `department` VALUES (3, 'Pediatrics', 'Building B - Floor 1', '02-2741003');
INSERT INTO `department` VALUES (4, 'Neurology', 'Building B - Floor 2', '02-2741004');
INSERT INTO `department` VALUES (5, 'Orthopedics', 'Building C - Floor 1', '02-2741005');
INSERT INTO `department` VALUES (6, 'General Medicine', 'Building A - Floor 3', '02-2741006');

-- ----------------------------
-- Table structure for doctor
-- ----------------------------
DROP TABLE IF EXISTS `doctor`;
CREATE TABLE `doctor`  (
  `DoctorID` int NOT NULL AUTO_INCREMENT,
  `FirstName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `LastName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Specialization` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Phone` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `Email` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `DepartmentID` int NOT NULL,
  PRIMARY KEY (`DoctorID`) USING BTREE,
  UNIQUE INDEX `Email`(`Email` ASC) USING BTREE,
  INDEX `fk_doctor_department`(`DepartmentID` ASC) USING BTREE,
  CONSTRAINT `fk_doctor_department` FOREIGN KEY (`DepartmentID`) REFERENCES `department` (`DepartmentID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 11 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of doctor
-- ----------------------------
INSERT INTO `doctor` VALUES (1, 'Ahmad', 'Khalil', 'Cardiology', '059-500-0001', 'doctor1@hospital.test', 1);
INSERT INTO `doctor` VALUES (2, 'Lina', 'Nasser', 'Cardiology', '059-500-0002', 'doctor2@hospital.test', 1);
INSERT INTO `doctor` VALUES (3, 'Sami', 'Odeh', 'Dermatology', '059-500-0003', 'doctor3@hospital.test', 2);
INSERT INTO `doctor` VALUES (4, 'Rana', 'Salem', 'Dermatology', '059-500-0004', 'doctor4@hospital.test', 2);
INSERT INTO `doctor` VALUES (5, 'Maha', 'Yousef', 'Pediatrics', '059-500-0005', 'doctor5@hospital.test', 3);
INSERT INTO `doctor` VALUES (6, 'Fadi', 'Haddad', 'Pediatrics', '059-500-0006', 'doctor6@hospital.test', 3);
INSERT INTO `doctor` VALUES (7, 'Nour', 'Issa', 'Neurology', '059-500-0007', 'doctor7@hospital.test', 4);
INSERT INTO `doctor` VALUES (8, 'Omar', 'Farah', 'Orthopedics', '059-500-0008', 'doctor8@hospital.test', 5);
INSERT INTO `doctor` VALUES (9, 'Hala', 'Mansour', 'General Medicine', '059-500-0009', 'doctor9@hospital.test', 6);
INSERT INTO `doctor` VALUES (10, 'Kareem', 'Awad', 'Cardiology', '059-500-0010', 'doctor10@hospital.test', 1);

-- ----------------------------
-- Table structure for medicalrecord
-- ----------------------------
DROP TABLE IF EXISTS `medicalrecord`;
CREATE TABLE `medicalrecord`  (
  `RecordID` int NOT NULL AUTO_INCREMENT,
  `PatientID` int NOT NULL,
  `DoctorID` int NOT NULL,
  `AppointmentID` int NOT NULL,
  `RecordDate` date NOT NULL,
  `Symptoms` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `Diagnosis` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `Treatment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  `Notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL,
  PRIMARY KEY (`RecordID`) USING BTREE,
  UNIQUE INDEX `AppointmentID`(`AppointmentID` ASC) USING BTREE,
  INDEX `fk_record_patient`(`PatientID` ASC) USING BTREE,
  INDEX `fk_record_doctor`(`DoctorID` ASC) USING BTREE,
  CONSTRAINT `fk_record_appointment` FOREIGN KEY (`AppointmentID`) REFERENCES `appointment` (`AppointmentID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_record_doctor` FOREIGN KEY (`DoctorID`) REFERENCES `doctor` (`DoctorID`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_record_patient` FOREIGN KEY (`PatientID`) REFERENCES `patient` (`PatientID`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 21 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of medicalrecord
-- ----------------------------
INSERT INTO `medicalrecord` VALUES (1, 1, 1, 1, '2026-01-02', 'Fatigue', 'Stable condition', 'Follow-up if symptoms continue', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (2, 2, 2, 2, '2026-02-04', 'Mild pain', 'Seasonal allergy', 'Medication as prescribed', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (3, 3, 3, 3, '2026-03-06', 'Skin redness', 'Mild dermatitis', 'Topical treatment', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (4, 4, 4, 4, '2026-04-08', 'Headache', 'Tension headache', 'Rest and hydration', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (5, 5, 5, 5, '2026-05-10', 'Routine screening', 'No acute findings', 'Routine monitoring', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (6, 6, 6, 6, '2026-06-12', 'Fatigue', 'Stable condition', 'Follow-up if symptoms continue', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (7, 7, 7, 7, '2026-07-14', 'Mild pain', 'Seasonal allergy', 'Medication as prescribed', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (8, 8, 8, 8, '2026-08-16', 'Skin redness', 'Mild dermatitis', 'Topical treatment', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (9, 9, 9, 9, '2026-09-18', 'Headache', 'Tension headache', 'Rest and hydration', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (10, 10, 10, 10, '2026-01-20', 'Routine screening', 'No acute findings', 'Routine monitoring', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (11, 11, 1, 11, '2026-02-22', 'Fatigue', 'Stable condition', 'Follow-up if symptoms continue', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (12, 12, 2, 12, '2026-03-24', 'Mild pain', 'Seasonal allergy', 'Medication as prescribed', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (13, 13, 3, 13, '2026-04-26', 'Skin redness', 'Mild dermatitis', 'Topical treatment', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (14, 14, 4, 14, '2026-05-01', 'Headache', 'Tension headache', 'Rest and hydration', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (15, 15, 5, 15, '2026-06-03', 'Routine screening', 'No acute findings', 'Routine monitoring', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (16, 16, 6, 16, '2026-07-05', 'Fatigue', 'Stable condition', 'Follow-up if symptoms continue', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (17, 17, 7, 17, '2026-08-07', 'Mild pain', 'Seasonal allergy', 'Medication as prescribed', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (18, 18, 8, 18, '2026-09-09', 'Skin redness', 'Mild dermatitis', 'Topical treatment', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (19, 19, 9, 19, '2026-01-11', 'Headache', 'Tension headache', 'Rest and hydration', 'Sample training data; not real patient information');
INSERT INTO `medicalrecord` VALUES (20, 20, 10, 20, '2026-02-13', 'Routine screening', 'No acute findings', 'Routine monitoring', 'Sample training data; not real patient information');

-- ----------------------------
-- Table structure for patient
-- ----------------------------
DROP TABLE IF EXISTS `patient`;
CREATE TABLE `patient`  (
  `PatientID` int NOT NULL AUTO_INCREMENT,
  `FirstName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `LastName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DateOfBirth` date NOT NULL,
  `Gender` enum('Male','Female','Other') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Phone` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `Email` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `Address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `BloodType` enum('A+','A-','B+','B-','AB+','AB-','O+','O-') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  PRIMARY KEY (`PatientID`) USING BTREE,
  UNIQUE INDEX `Email`(`Email` ASC) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 21 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of patient
-- ----------------------------
INSERT INTO `patient` VALUES (1, 'Tariq', 'Zaidan', '1973-02-02', 'Male', '059-600-0001', 'patient1@example.test', 'Bethlehem, Palestine', 'A+');
INSERT INTO `patient` VALUES (2, 'Mariam', 'Khalil', '1976-03-03', 'Female', '059-600-0002', 'patient2@example.test', 'Bethlehem, Palestine', 'O+');
INSERT INTO `patient` VALUES (3, 'Yazan', 'Nasser', '1979-04-04', 'Male', '059-600-0003', 'patient3@example.test', 'Bethlehem, Palestine', 'B+');
INSERT INTO `patient` VALUES (4, 'Rania', 'Odeh', '1982-05-05', 'Female', '059-600-0004', 'patient4@example.test', 'Bethlehem, Palestine', 'AB+');
INSERT INTO `patient` VALUES (5, 'Samer', 'Salem', '1985-06-06', 'Male', '059-600-0005', 'patient5@example.test', 'Bethlehem, Palestine', 'A-');
INSERT INTO `patient` VALUES (6, 'Dima', 'Yousef', '1988-07-07', 'Female', '059-600-0006', 'patient6@example.test', 'Bethlehem, Palestine', 'O-');
INSERT INTO `patient` VALUES (7, 'Khaled', 'Haddad', '1991-08-08', 'Male', '059-600-0007', 'patient7@example.test', 'Bethlehem, Palestine', 'B-');
INSERT INTO `patient` VALUES (8, 'Huda', 'Issa', '1994-09-09', 'Female', '059-600-0008', 'patient8@example.test', 'Bethlehem, Palestine', 'AB+');
INSERT INTO `patient` VALUES (9, 'Nidal', 'Farah', '1997-10-10', 'Male', '059-600-0009', 'patient9@example.test', 'Bethlehem, Palestine', 'O+');
INSERT INTO `patient` VALUES (10, 'Salwa', 'Mansour', '2000-11-11', 'Female', '059-600-0010', 'patient10@example.test', 'Bethlehem, Palestine', 'A+');
INSERT INTO `patient` VALUES (11, 'Firas', 'Awad', '2003-12-12', 'Male', '059-600-0011', 'patient11@example.test', 'Bethlehem, Palestine', 'B+');
INSERT INTO `patient` VALUES (12, 'Amal', 'Qasem', '1971-01-13', 'Female', '059-600-0012', 'patient12@example.test', 'Bethlehem, Palestine', 'O-');
INSERT INTO `patient` VALUES (13, 'Jamal', 'Darwish', '1974-02-14', 'Male', '059-600-0013', 'patient13@example.test', 'Bethlehem, Palestine', 'A-');
INSERT INTO `patient` VALUES (14, 'Nadine', 'Abu Ali', '1977-03-15', 'Female', '059-600-0014', 'patient14@example.test', 'Bethlehem, Palestine', 'AB-');
INSERT INTO `patient` VALUES (15, 'Bashar', 'Hussein', '1980-04-16', 'Male', '059-600-0015', 'patient15@example.test', 'Bethlehem, Palestine', 'O+');
INSERT INTO `patient` VALUES (16, 'Reem', 'Najjar', '1983-05-17', 'Female', '059-600-0016', 'patient16@example.test', 'Bethlehem, Palestine', 'B-');
INSERT INTO `patient` VALUES (17, 'Laith', 'Sabbagh', '1986-06-18', 'Male', '059-600-0017', 'patient17@example.test', 'Bethlehem, Palestine', 'A+');
INSERT INTO `patient` VALUES (18, 'Sana', 'Barakat', '1989-07-19', 'Female', '059-600-0018', 'patient18@example.test', 'Bethlehem, Palestine', 'O+');
INSERT INTO `patient` VALUES (19, 'Wael', 'Hamdan', '1992-08-20', 'Male', '059-600-0019', 'patient19@example.test', 'Bethlehem, Palestine', 'AB+');
INSERT INTO `patient` VALUES (20, 'Mona', 'Saleh', '1995-09-21', 'Female', '059-600-0020', 'patient20@example.test', 'Bethlehem, Palestine', 'B+');

-- ----------------------------
-- Table structure for users
-- ----------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users`  (
  `UserID` int NOT NULL AUTO_INCREMENT,
  `Username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PasswordHash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `FullName` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Role` enum('Administrator','Receptionist','Doctor') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `IsActive` tinyint(1) NOT NULL DEFAULT 1,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `DoctorID` int NULL DEFAULT NULL,
  PRIMARY KEY (`UserID`) USING BTREE,
  UNIQUE INDEX `Username`(`Username` ASC) USING BTREE,
  UNIQUE INDEX `DoctorID`(`DoctorID` ASC) USING BTREE,
  CONSTRAINT `fk_users_doctor` FOREIGN KEY (`DoctorID`) REFERENCES `doctor` (`DoctorID`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE = InnoDB AUTO_INCREMENT = 5 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of users
-- ----------------------------
INSERT INTO `users` VALUES (1, 'admin', '$2y$10$i3QwSEX9mawWPFWMEULhiuP/bSDu.o.BipAFAqan5cUEAXFYK8fW.', 'System Administrator', 'Administrator', 1, '2026-11-24 15:19:22', NULL);
INSERT INTO `users` VALUES (2, 'receptionist', '$2a$10$REPLACE.THIS.PLACEHOLDER.WITH.A.REAL.BCRYPT.HASH', 'Front Desk Receptionist', 'Receptionist', 1, '2026-11-24 15:19:22', NULL);
INSERT INTO `users` VALUES (3, 'doctor1', '$2y$10$zhUUnfjJutthU0gHIyJLq.8rYaBLt9PFgNowznd6OPpesBJIAYkVK', 'Dr. Ahmad Khalil', 'Doctor', 1, '2026-11-24 15:19:22', 1);
INSERT INTO `users` VALUES (4, 'reception_test', '$2y$10$fvfbgFr8CQopbY2C2GieM.XK3bfRaV4J0Av7w.Yewi6dK/9Upkl9O', 'Test Receptionist', 'Receptionist', 1, '2026-12-02 19:16:10', NULL);

SET FOREIGN_KEY_CHECKS = 1;
