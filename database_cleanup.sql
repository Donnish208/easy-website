-- WELFARE SYSTEM DATABASE CLEANUP AND RESET
-- Run this FIRST to clean up existing problematic tables

SET FOREIGN_KEY_CHECKS = 0;

-- Drop all existing tables in correct order to avoid foreign key issues
DROP TABLE IF EXISTS `user_subscriptions`;
DROP TABLE IF EXISTS `subscription_plans`;
DROP TABLE IF EXISTS `program_contributions`;
DROP TABLE IF EXISTS `beneficiary_donations`;
DROP TABLE IF EXISTS `cashbook_transactions`;
DROP TABLE IF EXISTS `bank_transactions`;
DROP TABLE IF EXISTS `expenses`;
DROP TABLE IF EXISTS `income`;
DROP TABLE IF EXISTS `expense_categories`;
DROP TABLE IF EXISTS `income_categories`;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `members`;

-- Drop any other welfare system related tables that might exist
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `receipts`;
DROP TABLE IF EXISTS `financial_reports`;
DROP TABLE IF EXISTS `member_payments`;
DROP TABLE IF EXISTS `welfare_payments`;

SET FOREIGN_KEY_CHECKS = 1;

-- Verify all tables are dropped
SHOW TABLES;