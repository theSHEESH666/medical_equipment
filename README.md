# Medical Equipment Maintenance System

A DBMS project by team **Code & Calibrate**, built with **MySQL** and **PHP**. It runs on localhost.

This is a simple web-based system to keep records of hospital medical equipment and their maintenance.
It replaces paper logbooks with a MySQL database, so staff can report faulty equipment, track repairs
and see which equipment is due for service.

![Dashboard](docs/dashboard.png)

## Features

1. **Admin login**
2. **Add, view, update and delete equipment**
3. **Department management**
4. **Fault reporting:** hospital staff can report a fault without logging in
5. **Repair and maintenance records**
6. **Service due date list:** the next service date is calculated automatically
7. **Search equipment** by tag, name, brand, model, department or status
8. **Dashboard summary**

## Tools and technologies

| Part | Used |
|---|---|
| Database | MySQL |
| Backend | PHP 8 with PDO |
| Frontend | HTML, CSS |
| Local server | Apache (XAMPP) |
| Database tool | phpMyAdmin |
| Editor and version control | VS Code, Git, GitHub |

## Database design

![ER diagram](docs/er-diagram.png)

| Table | What it stores |
|---|---|
| `admins` | Admin accounts. Passwords are hashed. |
| `departments` | Hospital departments |
| `equipment` | Every machine, its department and how often it needs a service |
| `faults` | Problems reported by the staff |
| `maintenance` | Every repair and regular service, with technician and cost |

Database features used:

- **Keys and constraints:** primary key, foreign key, `UNIQUE`, `CHECK`, `NOT NULL`, `ENUM`
- **Views:** `v_last_service`, `v_equipment`, `v_faults`
- **Stored procedure:** `sp_update_status`
- **Triggers:** `trg_fault_added`, `trg_fault_changed`, `trg_fault_deleted`, `trg_repair_added`, `trg_repair_deleted`
- **Queries:** `JOIN`, `LEFT JOIN`, `GROUP BY`, `COUNT`, `SUM`, `MAX`, date functions

### How the equipment status changes

| What happens | Fault status | Equipment status |
|---|---|---|
| Staff report a fault | Open | Faulty |
| Admin clicks "Start repair" | In Progress | Under Repair |
| Admin records the repair | Fixed | Working |

The equipment status is never typed by hand. The MySQL triggers set it.

## How to run on localhost

1. Install [XAMPP](https://www.apachefriends.org/) and open the **XAMPP Control Panel**.
2. Click **Start** for **Apache** and for **MySQL**.
3. Put this project folder in `C:\xampp\htdocs\` and name it `medical_equipment`.
4. Open <http://localhost/phpmyadmin>, click **Import**, choose `database/medical_equipment.sql`, and click the **Import** (or **Go**) button at the bottom.
5. Open <http://localhost/medical_equipment>.

Admin login for the demo: username `admin`, password `admin123`

If your MySQL has a password or uses another port, change it in `includes/config.php`.

## Folder structure

```
medical_equipment/
├── assets/                style.css and the font
├── database/              medical_equipment.sql (tables, views, triggers, sample data)
├── docs/                  ER diagram and screenshots
├── includes/              config, shared functions, icons, header, footer
├── login.php, logout.php
├── index.php              dashboard summary
├── equipment.php          list, search and delete
├── equipment_form.php     add and edit
├── equipment_view.php     details and history of one machine
├── departments.php
├── report_fault.php       open for all staff
├── faults.php             track repairs
├── maintenance.php, maintenance_form.php
└── service_due.php
```

The font is Atkinson Hyperlegible by the Braille Institute (SIL Open Font License). It is included in the project, so the website looks the same without internet.

## Team: Code & Calibrate

- 242400060
- 242400087
