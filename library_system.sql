-- ===============================================
-- COMPLETE LIBRARY MANAGEMENT SYSTEM SQL (FIXED)
-- ===============================================

-- Drop database if exists (use with caution in production)
DROP DATABASE IF EXISTS library_management;

-- Create and use database
CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- =====================
-- Users table
-- =====================
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'student') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =====================
-- Books table
-- =====================
CREATE TABLE books (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    isbn VARCHAR(20),
    publication_year YEAR,
    publisher VARCHAR(255),
    category VARCHAR(100),
    total_copies INT DEFAULT 1,
    available_copies INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =====================
-- Members table
-- =====================
CREATE TABLE members (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NULL,
    member_id VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    membership_date DATE,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================
-- Borrow Records table
-- =====================
CREATE TABLE borrow_records (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE,
    status ENUM('borrowed', 'returned', 'overdue') DEFAULT 'borrowed',
    fine_amount DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE RESTRICT
);

-- =====================
-- Borrow Requests table
-- =====================
CREATE TABLE borrow_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    request_date DATE NOT NULL,
    notes TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    admin_notes TEXT,
    processed_by INT NULL,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
);

-- =====================
-- Indexes
-- =====================
CREATE INDEX idx_books_title ON books(title);
CREATE INDEX idx_books_author ON books(author);
CREATE INDEX idx_books_category ON books(category);
CREATE INDEX idx_members_name ON members(name);
CREATE INDEX idx_members_status ON members(status);
CREATE INDEX idx_borrow_records_status ON borrow_records(status);
CREATE INDEX idx_borrow_records_due_date ON borrow_records(due_date);
CREATE INDEX idx_borrow_records_book_member ON borrow_records(book_id, member_id);
CREATE INDEX idx_borrow_requests_status ON borrow_requests(status);
CREATE INDEX idx_borrow_requests_member ON borrow_requests(member_id);

-- =====================
-- Insert Default Users
-- =====================
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('student', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student');

-- =====================
-- Insert Sample Books
-- =====================
INSERT INTO books (title, author, isbn, publication_year, publisher, category, total_copies, available_copies) VALUES
('The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 1925, 'Scribner', 'Fiction', 5, 5),
('To Kill a Mockingbird', 'Harper Lee', '9780061120084', 1960, 'J.B. Lippincott & Co.', 'Fiction', 3, 3),
('1984', 'George Orwell', '9780451524935', 1949, 'Secker & Warburg', 'Science Fiction', 4, 4),
('Pride and Prejudice', 'Jane Austen', '9780141439518', 1813, 'T. Egerton', 'Romance', 2, 2),
('The Catcher in the Rye', 'J.D. Salinger', '9780316769174', 1951, 'Little, Brown and Company', 'Fiction', 3, 3),
('The Hobbit', 'J.R.R. Tolkien', '9780547928227', 1937, 'George Allen & Unwin', 'Fantasy', 4, 4),
('Brave New World', 'Aldous Huxley', '9780060850524', 1932, 'Chatto & Windus', 'Science Fiction', 3, 3),
('The Lord of the Rings', 'J.R.R. Tolkien', '9780544003415', 1954, 'George Allen & Unwin', 'Fantasy', 2, 2);

-- =====================
-- Insert Sample Members
-- =====================
INSERT INTO members (member_id, name, email, phone, address, membership_date, status, user_id) VALUES
('MEM2024001', 'John Smith', 'john.smith@email.com', '555-0101', '123 Main St, City, State', '2024-01-15', 'active', 2),
('MEM2024002', 'Sarah Johnson', 'sarah.j@email.com', '555-0102', '456 Oak Ave, City, State', '2024-01-20', 'active', NULL),
('MEM2024003', 'Mike Wilson', 'mike.wilson@email.com', '555-0103', '789 Pine Rd, City, State', '2024-02-01', 'active', NULL);

-- =====================
-- Insert Sample Borrow Records
-- =====================
INSERT INTO borrow_records (book_id, member_id, borrow_date, due_date, status) VALUES
(1, 1, '2024-03-01', '2024-03-15', 'returned'),
(2, 2, '2024-03-10', '2024-03-24', 'borrowed'),
(3, 3, '2024-02-25', '2024-03-10', 'overdue');

-- =====================
-- Insert Sample Borrow Requests
-- =====================
INSERT INTO borrow_requests (book_id, member_id, request_date, notes, status) VALUES
(4, 1, '2024-03-15', 'Need for literature class', 'pending'),
(5, 2, '2024-03-14', 'Personal reading', 'approved');

-- =====================
-- Create Dedicated Database User (Optional)
-- =====================
CREATE USER IF NOT EXISTS 'library_user'@'localhost' IDENTIFIED BY 'secure_password';
GRANT ALL PRIVILEGES ON library_management.* TO 'library_user'@'localhost';
FLUSH PRIVILEGES;

-- ===============================================
-- END OF SQL FILE
-- ===============================================
