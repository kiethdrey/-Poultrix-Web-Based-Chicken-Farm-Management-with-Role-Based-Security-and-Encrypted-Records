-- Poultry Farm Management System Database Schema and Sample Data
CREATE DATABASE IF NOT EXISTS poultrix_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE poultrix_db;

-- Drop existing tables in reverse FK order (dev convenience)
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS PRODUCTION_RECORD;
DROP TABLE IF EXISTS FLOCK_RECORD;
DROP TABLE IF EXISTS FLOCK;
DROP TABLE IF EXISTS SALES;
DROP TABLE IF EXISTS EXPENSE;
DROP TABLE IF EXISTS INVENTORY;
DROP TABLE IF EXISTS FARM;
DROP TABLE IF EXISTS AUDIT_LOG;
DROP TABLE IF EXISTS USER;
DROP TABLE IF EXISTS ROLE;
SET FOREIGN_KEY_CHECKS=1;

-- Create ROLE table
CREATE TABLE ROLE (
    RoleID INT PRIMARY KEY AUTO_INCREMENT,
    RoleName VARCHAR(50) NOT NULL UNIQUE
);

-- Create USER table (with Gender and Address)
CREATE TABLE USER (
    UserID INT PRIMARY KEY AUTO_INCREMENT,
    Name VARCHAR(100) NOT NULL,
    Email VARCHAR(100) NOT NULL UNIQUE,
    PasswordHash VARCHAR(255) NOT NULL,
    Gender VARCHAR(50),
    Address TEXT,
    RoleID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (RoleID) REFERENCES ROLE(RoleID) ON DELETE RESTRICT
);

-- Create AUDIT_LOG table
CREATE TABLE AUDIT_LOG (
    LogID INT PRIMARY KEY AUTO_INCREMENT,
    UserID INT NOT NULL,
    Action VARCHAR(255) NOT NULL,
    Timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES USER(UserID) ON DELETE CASCADE
);

-- Create FARM table
CREATE TABLE FARM (
    FarmID INT PRIMARY KEY AUTO_INCREMENT,
    FarmName VARCHAR(100) NOT NULL,
    Location VARCHAR(255) NOT NULL,
    UserID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (UserID) REFERENCES USER(UserID) ON DELETE CASCADE
);

-- Create INVENTORY table
CREATE TABLE INVENTORY (
    InventoryID INT PRIMARY KEY AUTO_INCREMENT,
    ItemName VARCHAR(100) NOT NULL,
    Category VARCHAR(50) NOT NULL,
    Supplier VARCHAR(255) DEFAULT NULL,
    Quantity DECIMAL(10, 2) NOT NULL DEFAULT 0,
    Unit VARCHAR(20) NOT NULL,
    MinStock DECIMAL(10, 2) NOT NULL,
    MaxStock DECIMAL(10, 2) NOT NULL,
    Status VARCHAR(50) NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

;

-- Create INVENTORY_TRANSACTIONS table
CREATE TABLE `inventory_transactions` (
  `transaction_id` int(11) NOT NULL AUTO_INCREMENT,
  `item_id` int(11) NOT NULL,
  `transaction_type` enum('in','out') NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL,
  `transaction_date` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`transaction_id`),
  KEY `item_id` (`item_id`),
  CONSTRAINT `inventory_transactions_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`InventoryID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Create EXPENSE table
CREATE TABLE EXPENSE (
    ExpenseID INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    Category VARCHAR(50) NOT NULL,
    Amount DECIMAL(10, 2) NOT NULL,
    Description TEXT,
    Vendor VARCHAR(100),
    FarmID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (FarmID) REFERENCES FARM(FarmID) ON DELETE CASCADE
);

-- Create SALES table
CREATE TABLE SALES (
    SaleID INT PRIMARY KEY AUTO_INCREMENT,
    CustomerName VARCHAR(100),
    ProductType VARCHAR(100) NOT NULL,
    Quantity VARCHAR(50) NOT NULL,
    Amount DECIMAL(10, 2) NOT NULL,
    PaymentMethod VARCHAR(50),
    SaleDate TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FarmID INT NOT NULL,
    FOREIGN KEY (FarmID) REFERENCES FARM(FarmID) ON DELETE CASCADE
);

-- Create FLOCK table
CREATE TABLE FLOCK (
    FlockID INT PRIMARY KEY AUTO_INCREMENT,
    FlockName VARCHAR(100) NOT NULL,
    Breed VARCHAR(100) NOT NULL,
    StartDate DATE NOT NULL,
    Quantity INT NOT NULL,
    FarmID INT NOT NULL,
    IsActive BOOLEAN NOT NULL DEFAULT TRUE,
    HealthStatus VARCHAR(50) NOT NULL DEFAULT 'Good',
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (FarmID) REFERENCES FARM(FarmID) ON DELETE CASCADE
);

-- Create FLOCK_RECORD table
CREATE TABLE FLOCK_RECORD (
    RecordID INT PRIMARY KEY AUTO_INCREMENT,
    `Date` DATE NOT NULL,
    RecordType VARCHAR(50) NOT NULL,
    Quantity INT,
    Cost DECIMAL(10, 2),
    `Condition` VARCHAR(100),
    Medication VARCHAR(255),
    Notes TEXT,
    FlockID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (FlockID) REFERENCES FLOCK(FlockID) ON DELETE CASCADE
);

-- Create PRODUCTION_RECORD table
CREATE TABLE PRODUCTION_RECORD (
    ProductionID INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    EggCount INT NOT NULL DEFAULT 0,
    MortalityCount INT NOT NULL DEFAULT 0,
    FlockID INT NOT NULL,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (FlockID) REFERENCES FLOCK(FlockID) ON DELETE CASCADE
);

-- Create indexes for better query performance
CREATE INDEX idx_user_email ON USER(Email);
CREATE INDEX idx_user_role ON USER(RoleID);
CREATE INDEX idx_audit_user ON AUDIT_LOG(UserID);
CREATE INDEX idx_audit_timestamp ON AUDIT_LOG(`Timestamp`);
CREATE INDEX idx_farm_user ON FARM(UserID);
CREATE INDEX idx_expense_farm ON EXPENSE(FarmID);
CREATE INDEX idx_expense_date ON EXPENSE(`Date`);
CREATE INDEX idx_sales_farm ON SALES(FarmID);
CREATE INDEX idx_flock_farm ON FLOCK(FarmID);
CREATE INDEX idx_flock_record_flock ON FLOCK_RECORD(FlockID);
CREATE INDEX idx_flock_record_date ON FLOCK_RECORD(`Date`);
CREATE INDEX idx_production_flock ON PRODUCTION_RECORD(FlockID);
CREATE INDEX idx_production_date ON PRODUCTION_RECORD(`Date`);

-- Insert default roles
INSERT INTO ROLE (RoleName) VALUES
    ('Admin'),
    ('Farm Manager'),
    ('Worker'),
    ('Viewer');

-- Insert the single specified USER
INSERT INTO USER (Name, Email, PasswordHash, Gender, Address, RoleID) VALUES
('KIETH WILHELM JAN REY', 'kiethdrey@gmail.com', '$2y$10$Jh3.j1Z3108IcEdXODM3PeT2npwJIZva6SbN1GuOhEZN03NIBlSbu', 'N/A', '123 Server Lane', 1);

-- Insert sample AUDIT_LOG entries referencing the single user (UserID = 1)
INSERT INTO AUDIT_LOG (UserID, Action) VALUES
(1, 'Admin logged in'),
(1, 'Created new farm: Sunrise Poultry Farm'),
(1, 'Created new farm: Green Valley Farms'),
(1, 'Added new flock to Sunrise Poultry'),
(1, 'Updated inventory: Layer Feed'),
(1, 'System check performed');

-- Insert sample FARMS referencing the single user (UserID = 1)
INSERT INTO FARM (FarmName, Location, UserID) VALUES
('Sunrise Poultry Farm', '123 Rural Road, Springfield County', 1),
('Green Valley Farms', '456 Green Valley Lane, Riverside County', 1),
('Golden Egg Ranch', '789 Ranch Drive, Mountain View County', 1),
('Hillside Poultry', '321 Hill Street, Lakeside County', 1);

-- Insert sample INVENTORY items
INSERT INTO INVENTORY (ItemName, Category, Supplier, Quantity, Unit, MinStock, MaxStock, Status) VALUES
('Layer Feed - Protein 16%', 'Feed', 'Farm Supply Co.', 520, 'kg', 200, 1000, 'Good'),
('Broiler Starter Feed', 'Feed', 'Feed Masters Inc.', 150, 'kg', 200, 800, 'Low'),
('Antibiotics - Amoxicillin', 'Medicine', 'Vet Supplies Ltd.', 120, 'units', 50, 200, 'Good'),
('Layer Feed - Premium', 'Feed', 'Springfield Feeds', 2500.00, 'kg', 500, 3000, 'In Stock'),
('Broiler Starter Feed', 'Feed', 'Green Valley Grains', 1800.00, 'kg', 400, 2500, 'In Stock'),
('Grower Feed', 'Feed', 'Green Valley Grains', 1200.00, 'kg', 300, 2000, 'Low Stock'),
('Calcium Supplement', 'Supplements', 'NutriFarm', 300.00, 'kg', 50, 500, 'In Stock'),
('Multivitamin Mix', 'Supplements', 'NutriFarm', 150.00, 'kg', 25, 200, 'In Stock'),
('Antibiotic - Type A', 'Medication', 'PharmaVet Inc.', 50.00, 'bottles', 10, 100, 'In Stock'),
('Antibiotic - Type B', 'Medication', 'PharmaVet Inc.', 75.00, 'bottles', 15, 100, 'In Stock'),
('Vaccine - Newcastle', 'Medication', 'PharmaVet Inc.', 200.00, 'doses', 50, 500, 'In Stock'),
('Vaccine - Bronchitis', 'Medication', 'PharmaVet Inc.', 180.00, 'doses', 50, 500, 'In Stock'),
('Disinfectant Solution', 'Cleaning', 'CleanFarm', 500.00, 'liters', 100, 1000, 'In Stock'),
('Egg Cartons - Dozen', 'Packaging', 'Packaging Pros', 5000.00, 'units', 1000, 10000, 'In Stock'),
('Egg Cartons - Half Dozen', 'Packaging', 'Packaging Pros', 3000.00, 'units', 500, 5000, 'In Stock'),
('Feeders - Large', 'Equipment', 'FarmTech Solutions', 25.00, 'units', 10, 50, 'In Stock'),
('Waterers - Automatic', 'Equipment', 'FarmTech Solutions', 30.00, 'units', 10, 60, 'In Stock'),
('Heat Lamps', 'Equipment', 'Local Hardware', 15.00, 'units', 5, 30, 'Low Stock');

-- Insert sample EXPENSES
INSERT INTO EXPENSE (Date, Category, Amount, Description, Vendor, FarmID) VALUES
('2025-01-15', 'Feed', 4500.00, 'Purchase of 3 tons of layer feed', 'Springfield Feeds', 1),
('2025-01-18', 'Utilities', 850.00, 'Electricity bill for January', 'State Electric Co.', 1),
('2025-01-22', 'Medication', 350.00, 'Vaccination supplies', 'PharmaVet Inc.', 1),
('2025-02-01', 'Labor', 3200.00, 'Worker salaries for January', NULL, 1),
('2025-02-05', 'Feed', 3200.00, 'Purchase of broiler starter feed', 'Green Valley Grains', 2),
('2025-02-10', 'Maintenance', 1200.00, 'Repair of ventilation system', 'Local Hardware', 2),
('2025-02-15', 'Equipment', 2500.00, 'New automatic feeders', 'FarmTech Solutions', 3),
('2025-02-20', 'Utilities', 720.00, 'Water and electricity', 'AquaPower', 3),
('2025-03-01', 'Feed', 5200.00, 'Bulk feed purchase', 'Springfield Feeds', 1),
('2025-03-05', 'Medication', 480.00, 'Antibiotics and supplements', 'PharmaVet Inc.', 2),
('2025-03-12', 'Labor', 3500.00, 'Worker salaries for February', NULL, 1),
('2025-03-18', 'Packaging', 350.00, 'Egg cartons - 500 dozen', 'Packaging Pros', 1),
('2025-03-25', 'Equipment', 890.00, 'Replacement heat lamps', 'Local Hardware', 4),
('2025-04-02', 'Utilities', 920.00, 'Monthly utilities', 'State Electric Co.', 1);

-- Insert sample SALES
INSERT INTO SALES (CustomerName, ProductType, Quantity, Amount, PaymentMethod, SaleDate, FarmID) VALUES
('Local Market', 'Eggs', '100 dozen', 3500.00, 'Cash', '2025-10-15 10:30:00', 1),
('Restaurant Chain', 'Broiler Chicken', '50 kg', 7500.00, 'Bank Transfer', '2025-10-15 14:00:00', 2),
('Individual Customer', 'Eggs', '5 dozen', 200.00, 'Cash', '2025-10-16 09:00:00', 1),
('Local Bakery', 'Eggs', '20 dozen', 700.00, 'Check', '2025-10-17 11:00:00', 3),
('Supermarket', 'Layer Hens', '20', 4000.00, 'Bank Transfer', '2025-10-18 16:00:00', 4),
('Catering Service', 'Broiler Chicken', '30 kg', 4500.00, 'Cash', '2025-10-19 12:30:00', 2);


-- Insert sample FLOCKS
INSERT INTO FLOCK (FlockName, Breed, StartDate, Quantity, FarmID, IsActive) VALUES
('Flock A - Layer Hens', 'Rhode Island Red', '2024-08-15', 500, 1, TRUE),
('Flock B - Young Layers', 'Leghorn', '2024-09-01', 450, 1, TRUE),
('Flock C - Broilers', 'Plymouth Rock', '2024-10-10', 380, 2, TRUE),
('Flock D - Free Range', 'Sussex', '2024-07-20', 420, 2, TRUE),
('Flock E - New Batch', 'Orpington', '2025-01-15', 300, 3, TRUE),
('Flock F - Mixed', 'Wyandotte', '2024-11-05', 350, 3, TRUE),
('Flock G - Organic', 'Australorp', '2024-06-01', 400, 4, TRUE),
('Flock H - Dark Eggs', 'Marans', '2024-12-20', 280, 1, TRUE);

-- Insert sample FLOCK_RECORDS
INSERT INTO FLOCK_RECORD (Date, RecordType, Quantity, Cost, `Condition`, Medication, Notes, FlockID) VALUES
('2024-08-15', 'Initial Stock', 500, 5000.00, 'Healthy', NULL, 'New batch of day-old chicks', 1),
('2024-08-20', 'Vaccination', NULL, 250.00, 'Healthy', 'Newcastle Vaccine', 'First vaccination completed', 1),
('2024-09-01', 'Health Check', NULL, NULL, 'Healthy', NULL, 'Regular health inspection - all birds healthy', 1),
('2024-09-15', 'Mortality', 5, NULL, 'Normal', NULL, 'Natural mortality within expected range', 1),
('2024-10-01', 'Medication', NULL, 180.00, 'Minor respiratory issues', 'Antibiotic Type A', 'Preventive treatment', 1),
('2024-09-01', 'Initial Stock', 450, 4500.00, 'Healthy', NULL, 'Day-old chicks delivered', 2),
('2024-09-07', 'Vaccination', NULL, 220.00, 'Healthy', 'Bronchitis Vaccine', 'Scheduled vaccination', 2),
('2024-09-20', 'Mortality', 3, NULL, 'Normal', NULL, 'Expected early mortality', 2),
('2024-10-15', 'Health Check', NULL, NULL, 'Excellent', NULL, 'Flock showing good growth', 2),
('2024-10-10', 'Initial Stock', 380, 4180.00, 'Healthy', NULL, 'New flock established', 3),
('2024-10-17', 'Vaccination', NULL, 200.00, 'Healthy', 'Newcastle Vaccine', 'First round vaccination', 3),
('2024-11-01', 'Mortality', 4, NULL, 'Normal', NULL, 'Within acceptable range', 3),
('2024-11-20', 'Medication', NULL, 150.00, 'Good', 'Vitamin Supplement', 'Nutritional boost', 3),
('2024-07-20', 'Initial Stock', 420, 4620.00, 'Healthy', NULL, 'Summer batch started', 4),
('2024-07-28', 'Vaccination', NULL, 220.00, 'Healthy', 'Combined Vaccine', 'Standard protocol', 4),
('2024-08-15', 'Health Check', NULL, NULL, 'Good', NULL, 'Mid-growth inspection', 4),
('2024-09-10', 'Mortality', 6, NULL, 'Normal', NULL, 'Expected mortality', 4);

-- Insert sample PRODUCTION_RECORDS for the last 14 days (Oct 6, 2025 - Oct 19, 2025)
INSERT INTO PRODUCTION_RECORD (Date, EggCount, MortalityCount, FlockID) VALUES
-- Week 1
('2025-10-06', 425, 0, 1),('2025-10-06', 401, 0, 2),('2025-10-06', 378, 0, 4),('2025-10-06', 293, 0, 6),('2025-10-06', 352, 1, 7),
('2025-10-07', 428, 1, 1),('2025-10-07', 399, 0, 2),('2025-10-07', 381, 0, 4),('2025-10-07', 290, 0, 6),('2025-10-07', 355, 0, 7),
('2025-10-08', 430, 0, 1),('2025-10-08', 405, 1, 2),('2025-10-08', 375, 0, 4),('2025-10-08', 295, 1, 6),('2025-10-08', 350, 0, 7),
('2025-10-09', 422, 0, 1),('2025-10-09', 402, 0, 2),('2025-10-09', 380, 0, 4),('2025-10-09', 288, 0, 6),('2025-10-09', 358, 0, 7),
('2025-10-10', 435, 0, 1),('2025-10-10', 398, 0, 2),('2025-10-10', 382, 1, 4),('2025-10-10', 291, 0, 6),('2025-10-10', 360, 0, 7),
('2025-10-11', 431, 1, 1),('2025-10-11', 403, 0, 2),('2025-10-11', 379, 0, 4),('2025-10-11', 294, 0, 6),('2025-10-11', 354, 1, 7),
('2025-10-12', 429, 0, 1),('2025-10-12', 408, 0, 2),('2025-10-12', 383, 0, 4),('2025-10-12', 289, 0, 6),('2025-10-12', 359, 0, 7),
-- Week 2
('2025-10-13', 433, 0, 1),('2025-10-13', 410, 1, 2),('2025-10-13', 385, 0, 4),('2025-10-13', 296, 0, 6),('2025-10-13', 361, 0, 7),
('2025-10-14', 428, 0, 1),('2025-10-14', 407, 0, 2),('2025-10-14', 381, 0, 4),('2025-10-14', 292, 1, 6),('2025-10-14', 357, 0, 7),
('2025-10-15', 436, 1, 1),('2025-10-15', 412, 0, 2),('2025-10-15', 388, 0, 4),('2025-10-15', 298, 0, 6),('2025-10-15', 363, 1, 7),
('2025-10-16', 432, 0, 1),('2025-10-16', 415, 0, 2),('2025-10-16', 384, 1, 4),('2025-10-16', 295, 0, 6),('2025-10-16', 360, 0, 7),
('2025-10-17', 438, 0, 1),('2025-10-17', 411, 0, 2),('2025-10-17', 390, 0, 4),('2025-10-17', 300, 0, 6),('2025-10-17', 365, 0, 7),
('2025-10-18', 434, 0, 1),('2025-10-18', 414, 1, 2),('2025-10-18', 387, 0, 4),('2025-10-18', 297, 0, 6),('2025-10-18', 362, 0, 7),
('2025-10-19', 440, 0, 1),('2025-10-19', 418, 0, 2),('2025-10-19', 392, 0, 4),('2025-10-19', 301, 1, 6),('2025-10-19', 368, 0, 7);