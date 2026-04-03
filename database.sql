-- Create database
CREATE DATABASE book_reservation_system;
USE book_reservation_system;

-- Users table
CREATE TABLE Users (
    username VARCHAR(50) PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    mobile CHAR(10) NOT NULL
);

-- Category table
CREATE TABLE Category (
    category_code VARCHAR(10) PRIMARY KEY,
    description VARCHAR(255) NOT NULL
);

-- Books table
CREATE TABLE Books (
    isbn VARCHAR(20) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(255) NOT NULL,
    category_code VARCHAR(10),
    price DECIMAL(10,2),
    copies INT NOT NULL,
    FOREIGN KEY (category_code) REFERENCES Category(category_code)
);

-- Reserved Books table
CREATE TABLE Reserved_Books (
    isbn VARCHAR(20),
    username VARCHAR(50),
    reserved_date DATE NOT NULL,
    PRIMARY KEY (isbn, username),
    FOREIGN KEY (isbn) REFERENCES Books(isbn),
    FOREIGN KEY (username) REFERENCES Users(username)
);

-- Insert sample categories
INSERT INTO Category (category_code, description) VALUES
('FIC', 'Fiction'),
('BUS', 'Business'),
('SCI', 'Science'),
('TEC', 'Technology'),
('BIO', 'Biography');

-- Insert sample books
INSERT INTO Books (isbn, title, author, category_code, price, copies) VALUES
('1234567890', 'The Great Novel', 'John Author', 'FIC', 19.99, 5),
('2345678901', 'Business Mastery', 'Jane Entrepreneur', 'BUS', 29.99, 3),
('3456789012', 'Science Fundamentals', 'Dr. Researcher', 'SCI', 39.99, 4);