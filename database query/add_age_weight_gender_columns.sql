-- SQL script to add age, weight, and gender columns to users2 table
ALTER TABLE users2
ADD COLUMN age INT DEFAULT NULL,
ADD COLUMN weight FLOAT DEFAULT NULL,
ADD COLUMN gender VARCHAR(10) DEFAULT NULL;
