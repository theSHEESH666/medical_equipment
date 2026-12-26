-- =====================================================
--  Medical Equipment Maintenance System
--  Team: Code & Calibrate
--  Database: MySQL
--
--  Import this file once. It creates everything.
--  To start again from zero, first run: DROP DATABASE medical_equipment;
-- =====================================================

CREATE DATABASE medical_equipment CHARACTER SET utf8mb4;
USE medical_equipment;

-- =====================================================
--  1. TABLES
-- =====================================================

CREATE TABLE admins (
    admin_id  INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username  VARCHAR(50)  NOT NULL UNIQUE,
    password  VARCHAR(255) NOT NULL
);

CREATE TABLE departments (
    department_id   INT AUTO_INCREMENT PRIMARY KEY,
    department_name VARCHAR(80) NOT NULL UNIQUE,
    location        VARCHAR(80) NOT NULL,
    phone           VARCHAR(20)
);

-- service_months: how often this machine needs a service, for example every 6 months.
CREATE TABLE equipment (
    equipment_id   INT AUTO_INCREMENT PRIMARY KEY,
    asset_tag      VARCHAR(20)  NOT NULL UNIQUE,
    equipment_name VARCHAR(100) NOT NULL,
    brand          VARCHAR(60)  NOT NULL,
    model          VARCHAR(60)  NOT NULL,
    department_id  INT          NOT NULL,
    purchase_date  DATE         NOT NULL,
    service_months INT          NOT NULL DEFAULT 6,
    status         ENUM('Working', 'Faulty', 'Under Repair', 'Retired') NOT NULL DEFAULT 'Working',
    CHECK (service_months > 0),
    FOREIGN KEY (department_id) REFERENCES departments(department_id)
);

CREATE TABLE faults (
    fault_id     INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id INT          NOT NULL,
    reported_by  VARCHAR(100) NOT NULL,
    problem      VARCHAR(255) NOT NULL,
    priority     ENUM('Low', 'Medium', 'High') NOT NULL DEFAULT 'Medium',
    reported_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status       ENUM('Open', 'In Progress', 'Fixed') NOT NULL DEFAULT 'Open',
    FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id)
);

-- One row for each repair or regular service.
-- fault_id is filled only when the work fixes a reported fault.
CREATE TABLE maintenance (
    maintenance_id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_id   INT           NOT NULL,
    fault_id       INT           NULL UNIQUE,
    work_type      ENUM('Service', 'Repair') NOT NULL,
    work_date      DATE          NOT NULL,
    technician     VARCHAR(100)  NOT NULL,
    work_done      VARCHAR(255)  NOT NULL,
    cost           DECIMAL(10,2) NOT NULL DEFAULT 0,
    CHECK (cost >= 0),
    FOREIGN KEY (equipment_id) REFERENCES equipment(equipment_id),
    FOREIGN KEY (fault_id)     REFERENCES faults(fault_id)
);

-- =====================================================
--  2. VIEWS
-- =====================================================

-- The last service date of each machine.
CREATE VIEW v_last_service AS
SELECT equipment_id, MAX(work_date) AS last_service
FROM maintenance
WHERE work_type = 'Service'
GROUP BY equipment_id;

-- Every machine with its department and its next service date.
-- If a machine was never serviced, we count from the purchase date.
CREATE VIEW v_equipment AS
SELECT e.equipment_id, e.asset_tag, e.equipment_name, e.brand, e.model,
       e.department_id, d.department_name, e.purchase_date, e.service_months, e.status,
       s.last_service,
       COALESCE(s.last_service, e.purchase_date) + INTERVAL e.service_months MONTH AS next_service,
       DATEDIFF(COALESCE(s.last_service, e.purchase_date) + INTERVAL e.service_months MONTH, CURDATE()) AS days_left
FROM equipment e
JOIN departments d         ON d.department_id = e.department_id
LEFT JOIN v_last_service s ON s.equipment_id = e.equipment_id;

-- Every fault with the machine and department names.
CREATE VIEW v_faults AS
SELECT f.fault_id, f.equipment_id, e.asset_tag, e.equipment_name, d.department_name,
       f.reported_by, f.problem, f.priority, f.reported_at, f.status
FROM faults f
JOIN equipment e   ON e.equipment_id = f.equipment_id
JOIN departments d ON d.department_id = e.department_id;

-- =====================================================
--  3. PROCEDURE AND TRIGGERS
--  They keep the equipment status correct automatically.
-- =====================================================

DELIMITER $$

-- Looks at the faults of one machine and sets its status.
CREATE PROCEDURE sp_update_status(IN p_equipment_id INT)
BEGIN
    DECLARE v_status VARCHAR(20) DEFAULT 'Working';

    IF EXISTS (SELECT 1 FROM faults WHERE equipment_id = p_equipment_id AND status = 'In Progress') THEN
        SET v_status = 'Under Repair';
    ELSEIF EXISTS (SELECT 1 FROM faults WHERE equipment_id = p_equipment_id AND status = 'Open') THEN
        SET v_status = 'Faulty';
    END IF;

    UPDATE equipment
    SET status = v_status
    WHERE equipment_id = p_equipment_id AND status <> 'Retired';
END$$

-- When a fault is reported, changed or deleted, update the machine status.
CREATE TRIGGER trg_fault_added
AFTER INSERT ON faults
FOR EACH ROW
BEGIN
    CALL sp_update_status(NEW.equipment_id);
END$$

CREATE TRIGGER trg_fault_changed
AFTER UPDATE ON faults
FOR EACH ROW
BEGIN
    CALL sp_update_status(NEW.equipment_id);
END$$

CREATE TRIGGER trg_fault_deleted
AFTER DELETE ON faults
FOR EACH ROW
BEGIN
    CALL sp_update_status(OLD.equipment_id);
END$$

-- When a repair is recorded for a fault, the fault becomes Fixed.
CREATE TRIGGER trg_repair_added
AFTER INSERT ON maintenance
FOR EACH ROW
BEGIN
    IF NEW.fault_id IS NOT NULL THEN
        UPDATE faults SET status = 'Fixed' WHERE fault_id = NEW.fault_id;
    END IF;
END$$

-- If that repair record is deleted, the fault is not fixed any more.
CREATE TRIGGER trg_repair_deleted
AFTER DELETE ON maintenance
FOR EACH ROW
BEGIN
    IF OLD.fault_id IS NOT NULL THEN
        UPDATE faults SET status = 'In Progress' WHERE fault_id = OLD.fault_id;
    END IF;
END$$

DELIMITER ;

-- =====================================================
--  4. SAMPLE DATA
--  Dates are counted from today, so the demo always works.
-- =====================================================

-- Log in with: admin / admin123
INSERT INTO admins (full_name, username, password) VALUES
('Hospital Admin', 'admin', '$2y$10$.ACzawMLcwAdMEcGFy5lXunjSXQYphj8LlvhK/J6shIQEMB/XvTAC');

INSERT INTO departments (department_name, location, phone) VALUES
('ICU',              'Building A, 3rd floor',    '101'),
('Emergency',        'Building A, Ground floor', '102'),
('Radiology',        'Building B, 1st floor',    '103'),
('Operation Theatre','Building A, 4th floor',    '104'),
('Pathology Lab',    'Building B, 2nd floor',    '105'),
('Neonatal Care',    'Building A, 2nd floor',    '106');

INSERT INTO equipment (asset_tag, equipment_name, brand, model, department_id, purchase_date, service_months) VALUES
('ICU-001', 'Ventilator',            'CareTech',  'CT-V200',  1, CURDATE() - INTERVAL 38 MONTH, 6),
('ICU-002', 'Patient Monitor',       'BioScan',   'PM-12',    1, CURDATE() - INTERVAL 30 MONTH, 12),
('ICU-003', 'Infusion Pump',         'CareTech',  'IP-50',    1, CURDATE() - INTERVAL 20 MONTH, 6),
('EMG-001', 'Defibrillator',         'HeartLine', 'D-300',    2, CURDATE() - INTERVAL 26 MONTH, 6),
('EMG-002', 'ECG Machine',           'BioScan',   'ECG-6',    2, CURDATE() - INTERVAL 41 MONTH, 12),
('EMG-003', 'Suction Machine',       'MedFlow',   'SM-10',    2, CURDATE() - INTERVAL 15 MONTH, 6),
('RAD-001', 'X-ray Machine',         'RayTech',   'XR-900',   3, CURDATE() - INTERVAL 52 MONTH, 6),
('RAD-002', 'Ultrasound Machine',    'RayTech',   'US-40',    3, CURDATE() - INTERVAL 22 MONTH, 12),
('OPT-001', 'Anaesthesia Machine',   'CareTech',  'AN-7',     4, CURDATE() - INTERVAL 33 MONTH, 6),
('OPT-002', 'Autoclave',             'SteriMax',  'AC-100',   4, CURDATE() - INTERVAL 28 MONTH, 3),
('LAB-001', 'Centrifuge',            'LabPro',    'CF-24',    5, CURDATE() - INTERVAL 19 MONTH, 12),
('LAB-002', 'Blood Analyzer',        'LabPro',    'BA-5',     5, CURDATE() - INTERVAL  9 MONTH, 6),
('NEO-001', 'Baby Incubator',        'CareTech',  'BI-3',     6, CURDATE() - INTERVAL 24 MONTH, 6),
('NEO-002', 'Phototherapy Unit',     'MedFlow',   'PT-8',     6, CURDATE() - INTERVAL  4 MONTH, 12);

-- The triggers set the equipment status for each of these rows.
INSERT INTO faults (fault_id, equipment_id, reported_by, problem, priority, reported_at) VALUES
(1,  1, 'Nurse Farhana',   'Alarm sounds without any reason',              'High',   CURDATE() - INTERVAL 70 DAY + INTERVAL 9 HOUR),
(2,  5, 'Dr. Kamal',       'Paper is not printing clearly',                'Low',    CURDATE() - INTERVAL 45 DAY + INTERVAL 11 HOUR),
(3,  9, 'Dr. Shirin',      'Gas pressure is lower than normal',            'High',   CURDATE() - INTERVAL 32 DAY + INTERVAL 8 HOUR),
(4,  7, 'Technician Raju', 'Image is blurry on the left side',             'High',   CURDATE() - INTERVAL  6 DAY + INTERVAL 10 HOUR),
(5,  3, 'Nurse Liza',      'Battery finishes in ten minutes',              'Medium', CURDATE() - INTERVAL  3 DAY + INTERVAL 14 HOUR),
(6,  6, 'Nurse Sumon',     'Suction power is very weak',                   'High',   CURDATE() - INTERVAL  1 DAY + INTERVAL 16 HOUR);

UPDATE faults SET status = 'In Progress' WHERE fault_id = 4;

INSERT INTO maintenance (equipment_id, fault_id, work_type, work_date, technician, work_done, cost) VALUES
( 1, NULL, 'Service', CURDATE() - INTERVAL 195 DAY, 'Hasan Ali',   'Changed filters and checked pressure',   2500),
( 1, 1,    'Repair',  CURDATE() - INTERVAL  68 DAY, 'Hasan Ali',   'Replaced the alarm sensor',              4200),
( 2, NULL, 'Service', CURDATE() - INTERVAL 120 DAY, 'Rubel Mia',   'Checked cables and display',             1200),
( 3, NULL, 'Service', CURDATE() - INTERVAL  90 DAY, 'Rubel Mia',   'Cleaned and tested the flow rate',        800),
( 4, NULL, 'Service', CURDATE() - INTERVAL 170 DAY, 'Hasan Ali',   'Tested the battery and shock output',    1800),
( 5, 2,    'Repair',  CURDATE() - INTERVAL  43 DAY, 'Rubel Mia',   'Replaced the printer head',              1500),
( 5, NULL, 'Service', CURDATE() - INTERVAL 200 DAY, 'Rubel Mia',   'Cleaned leads and checked signals',       900),
( 6, NULL, 'Service', CURDATE() - INTERVAL 100 DAY, 'Hasan Ali',   'Cleaned the motor and tubes',             700),
( 7, NULL, 'Service', CURDATE() - INTERVAL 110 DAY, 'Imran Khan',  'Checked the X-ray tube and safety lock', 6000),
( 8, NULL, 'Service', CURDATE() - INTERVAL 350 DAY, 'Imran Khan',  'Checked the probe and software',         3000),
( 9, 3,    'Repair',  CURDATE() - INTERVAL  30 DAY, 'Hasan Ali',   'Replaced the gas pressure valve',        5200),
( 9, NULL, 'Service', CURDATE() - INTERVAL 140 DAY, 'Hasan Ali',   'Full check of gas lines',                3500),
(10, NULL, 'Service', CURDATE() - INTERVAL 104 DAY, 'Imran Khan',  'Changed the door seal',                  1100),
(11, NULL, 'Service', CURDATE() - INTERVAL  60 DAY, 'Rubel Mia',   'Balanced the rotor',                      900),
(12, NULL, 'Service', CURDATE() - INTERVAL  25 DAY, 'Rubel Mia',   'Cleaned and set the readings',           2200),
(13, NULL, 'Service', CURDATE() - INTERVAL 160 DAY, 'Hasan Ali',   'Checked temperature control',            1600);
