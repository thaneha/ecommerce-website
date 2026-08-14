-- ============================================================
-- Migration: add 'upi_demo' payment method (no Razorpay KYC needed)
-- Run this ONLY if you already imported the original schema.sql
-- before this update. Fresh imports of schema.sql already include this.
-- ============================================================
USE ecommerce_db;

ALTER TABLE orders
  MODIFY payment_method ENUM('razorpay','upi_demo','cod') NOT NULL DEFAULT 'upi_demo';
